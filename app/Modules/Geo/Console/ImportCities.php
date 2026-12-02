<?php

namespace App\Modules\Geo\Console;

use App\Modules\Geo\Actions\AssignCitiesToMetros;
use App\Modules\Geo\Models\Country;
use App\Modules\Geo\Models\Region;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Imports every US and Canadian town with 1,000+ people from GeoNames.
 *
 * GeoNames data is CC BY 4.0: "commercial usage is allowed" with credit to GeoNames
 * (shown in the site footer). Re-running updates existing rows by GeoNames id.
 */
class ImportCities extends Command
{
    protected $signature = 'geo:import-cities
        {--file= : A local cities1000.txt or cities1000.zip instead of downloading}
        {--admin1= : A local admin1CodesASCII.txt instead of downloading}';

    protected $description = 'Import all US and Canadian towns (population 1,000+) from GeoNames';

    private const CITIES_URL = 'https://download.geonames.org/export/dump/cities1000.zip';

    private const ADMIN1_URL = 'https://download.geonames.org/export/dump/admin1CodesASCII.txt';

    private const COUNTRIES = ['US', 'CA'];

    public function handle(AssignCitiesToMetros $assign): int
    {
        $regions = $this->regionIds();
        if ($regions === []) {
            $this->components->error('No states or provinces found. Run `php artisan db:seed` first.');

            return self::FAILURE;
        }

        $admin1 = $this->admin1Names();
        $citiesFile = $this->citiesFile();

        $this->components->info('Reading '.basename($citiesFile).' …');
        $handle = fopen($citiesFile, 'r');
        if ($handle === false) {
            throw new RuntimeException("Cannot open {$citiesFile}");
        }

        $batch = [];
        $imported = 0;
        $skipped = 0;
        $usedSlugs = [];

        while (($line = fgets($handle)) !== false) {
            $f = explode("\t", rtrim($line, "\r\n"));
            if (count($f) < 19 || ! in_array($f[8], self::COUNTRIES, true) || $f[6] !== 'P') {
                continue;
            }

            // admin1 code: "TX" for US states, "08" for Ontario; map via the admin1 names file.
            $regionName = $admin1["{$f[8]}.{$f[10]}"] ?? null;
            $regionId = $regionName !== null ? ($regions[$f[8].'|'.Str::lower($regionName)] ?? null) : null;
            $regionId ??= $regions[$f[8].'|code:'.$f[10]] ?? null;

            if ($regionId === null) {
                $skipped++;

                continue;
            }

            $name = $f[1];
            $slug = rtrim(Str::limit(Str::slug($f[2] !== '' ? $f[2] : $name), 64, ''), '-') ?: 'place-'.$f[0];
            $key = $regionId.'|'.$slug;
            if (isset($usedSlugs[$key]) && $usedSlugs[$key] !== $f[0]) {
                $slug .= '-'.$f[0]; // two towns with the same name in one state
            }
            $usedSlugs[$regionId.'|'.$slug] = $f[0];

            $batch[] = [
                'geonames_id' => (int) $f[0],
                'region_id' => $regionId,
                'name' => Str::limit($name, 180, ''),
                'slug' => $slug,
                'latitude' => (float) $f[4],
                'longitude' => (float) $f[5],
                'population' => (int) $f[14],
                'timezone' => $f[17] ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) === 1000) {
                $imported += $this->flush($batch);
                $batch = [];
            }
        }
        fclose($handle);
        $imported += $this->flush($batch);

        $this->components->info("Imported or updated {$imported} towns".($skipped ? " ({$skipped} without a known state or province skipped)" : '').'.');

        $changed = $assign->handle();
        $this->components->info("Assigned metro hubs ({$changed} towns changed hub).");

        return self::SUCCESS;
    }

    /**
     * Upsert by GeoNames id. Seeded hub cities (no GeoNames id yet) are matched by
     * region + slug first, so they gain the id instead of being duplicated.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function flush(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        foreach ($rows as $row) {
            DB::table('cities')
                ->whereNull('geonames_id')
                ->where('region_id', $row['region_id'])
                ->where('slug', $row['slug'])
                ->update(['geonames_id' => $row['geonames_id']]);
        }

        DB::table('cities')->upsert(
            $rows,
            ['geonames_id'],
            ['region_id', 'name', 'latitude', 'longitude', 'population', 'timezone', 'updated_at'],
        );

        return count($rows);
    }

    /**
     * "US|texas" => id, and "US|code:TX" => id for direct code matches.
     *
     * @return array<string, int>
     */
    private function regionIds(): array
    {
        $map = [];
        $countries = Country::query()->whereIn('code', self::COUNTRIES)->pluck('code', 'id');

        foreach (Region::query()->whereIn('country_id', $countries->keys())->get() as $region) {
            $country = $countries[$region->country_id];
            $map[$country.'|'.Str::lower($region->name)] = $region->id;
            $map[$country.'|code:'.$region->code] = $region->id;
        }

        return $map;
    }

    /**
     * "CA.08" => "Ontario"
     *
     * @return array<string, string>
     */
    private function admin1Names(): array
    {
        $path = $this->option('admin1') ?: $this->download(self::ADMIN1_URL, 'admin1CodesASCII.txt');
        $names = [];

        foreach (file((string) $path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            $f = explode("\t", $line);
            if (count($f) >= 3) {
                $names[$f[0]] = $f[2]; // ASCII name
            }
        }

        return $names;
    }

    private function citiesFile(): string
    {
        $path = $this->option('file') ?: $this->download(self::CITIES_URL, 'cities1000.zip');

        if (! str_ends_with(Str::lower((string) $path), '.zip')) {
            return (string) $path;
        }

        $zip = new ZipArchive;
        if ($zip->open((string) $path) !== true) {
            throw new RuntimeException("Cannot open {$path}");
        }
        $dir = storage_path('app/geonames');
        $zip->extractTo($dir, 'cities1000.txt');
        $zip->close();

        return $dir.DIRECTORY_SEPARATOR.'cities1000.txt';
    }

    private function download(string $url, string $name): string
    {
        $dir = storage_path('app/geonames');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $target = $dir.DIRECTORY_SEPARATOR.$name;

        if (is_file($target) && filemtime($target) > time() - 86400) {
            return $target; // fresh enough; GeoNames asks clients not to re-download needlessly
        }

        $this->components->info("Downloading {$url} …");
        Http::timeout(300)->withHeaders(['User-Agent' => 'FunAsia-geo-import/1.0'])->sink($target)->get($url)->throw();

        return $target;
    }
}
