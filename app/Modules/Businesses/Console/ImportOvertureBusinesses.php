<?php

namespace App\Modules\Businesses\Console;

use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Support\OvertureClassifier;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Data\MetroData;
use Illuminate\Console\Command;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

/**
 * Adds local businesses near each hub from Overture Maps places (free, CDLA Permissive
 * 2.0 / Apache 2.0, no share-alike), read with the free DuckDB tool straight from Overture's
 * public cloud files. Merges with places already imported from OpenStreetMap: a place
 * already listed only gets a missing phone or website. Owner-claimed places are never touched.
 *
 *   php artisan businesses:import-overture --metro=dallas
 */
class ImportOvertureBusinesses extends Command
{
    protected $signature = 'businesses:import-overture
        {--metro=* : Hub slugs (default: every hub)}
        {--file= : Read an already downloaded CSV instead of running DuckDB}
        {--dry-run : Show what would be saved}';

    protected $description = 'Import local businesses near each hub from Overture Maps places';

    public function handle(GeoDirectory $geo): int
    {
        $slugs = (array) $this->option('metro');
        $metros = array_values(array_filter($geo->metros(), fn (MetroData $m) => $slugs === [] || in_array($m->slug, $slugs, true)));

        $release = $this->option('file') ? 'local file' : $this->release();
        if ($release === null) {
            $this->error('Could not find the latest Overture release. Set OVERTURE_RELEASE, e.g. 2026-11-18.0');

            return self::FAILURE;
        }
        $this->info("Overture release: {$release}");

        // One pass over Overture's files for all chosen hubs: the cost is reading the data,
        // not the number of hubs.
        $csv = $this->option('file') ?: $this->download($metros, $release);
        if ($csv === null) {
            $this->error('The Overture download failed.');

            return self::FAILURE;
        }

        $total = 0;
        foreach ($this->rows($csv) as $row) {
            $total += $this->save($row, $geo) ? 1 : 0;
        }

        $this->info("Done: {$total} places added or refreshed.");

        return self::SUCCESS;
    }

    /** The newest release, from config or Overture's catalog. */
    private function release(): ?string
    {
        $configured = (string) config('funasia.businesses.overture.release', 'latest');
        if ($configured !== 'latest') {
            return $configured;
        }
        try {
            $latest = Http::timeout(20)->get('https://stac.overturemaps.org/catalog.json')->throw()->json('latest');

            return is_string($latest) && preg_match('/^\d{4}-\d{2}-\d{2}\.\d+$/', $latest) ? $latest : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Run DuckDB once for the given hubs; returns the path of a CSV, or null.
     *
     * @param  list<MetroData>  $metros
     */
    private function download(array $metros, string $release): ?string
    {
        $out = storage_path('app/private/overture-places.csv');
        @mkdir(dirname($out), 0775, true);

        // Each hub's area as a box; a place inside any of them qualifies.
        $boxes = [];
        foreach ($metros as $metro) {
            $lat = $metro->radiusMiles / 69.0;
            $lng = $metro->radiusMiles / (69.0 * max(cos(deg2rad($metro->latitude)), 0.01));
            $boxes[] = sprintf('(bbox.xmin BETWEEN %F AND %F AND bbox.ymin BETWEEN %F AND %F)',
                $metro->longitude - $lng, $metro->longitude + $lng, $metro->latitude - $lat, $metro->latitude + $lat);
        }
        if ($boxes === []) {
            return null;
        }
        $sql = sprintf(<<<'SQL'
            INSTALL httpfs; LOAD httpfs; CREATE OR REPLACE SECRET overture (TYPE s3, REGION 'us-west-2');
            COPY (
              SELECT id,
                     names.primary AS name,
                     coalesce(taxonomy.primary, '') AS category,
                     coalesce(array_to_string(taxonomy.hierarchy, '/'), '') AS hierarchy,
                     (bbox.ymin + bbox.ymax) / 2 AS lat,
                     (bbox.xmin + bbox.xmax) / 2 AS lng,
                     addresses[1].freeform AS street,
                     addresses[1].locality AS locality,
                     addresses[1].region AS region,
                     addresses[1].country AS country,
                     phones[1] AS phone,
                     websites[1] AS website,
                     confidence
              FROM read_parquet('s3://overturemaps-us-west-2/release/%s/theme=places/type=place/*', hive_partitioning=1)
              WHERE (%s)
                AND coalesce(operating_status, 'open') <> 'permanently_closed'
                AND coalesce(confidence, 0) >= %F
                AND names.primary IS NOT NULL
                AND regexp_matches(coalesce(array_to_string(taxonomy.hierarchy, '/'), '') || '/' || coalesce(taxonomy.primary, ''), '(%s)')
            ) TO '%s' (FORMAT csv, HEADER);
            SQL,
            $release,
            implode(' OR ', $boxes),
            (float) config('funasia.businesses.overture.min_confidence', 0.5),
            OvertureClassifier::PREFILTER,
            str_replace('\\', '/', $out),
        );

        $timeout = (int) config('funasia.businesses.overture.timeout', 14400);
        try {
            $result = Process::timeout($timeout)->input($sql)->run([(string) config('funasia.businesses.overture.duckdb', 'duckdb'), '-csv']);
        } catch (ProcessTimedOutException) {
            $this->line("DuckDB was still reading Overture's files after {$timeout} seconds. A server with a faster connection, or a larger OVERTURE_TIMEOUT, is needed.");

            return null;
        }
        if (! $result->successful() || ! is_file($out)) {
            $this->line(trim($result->errorOutput()) ?: trim($result->output()));

            return null;
        }

        return $out;
    }

    /** @return iterable<array<string, string>> */
    private function rows(string $path): iterable
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return;
        }
        $header = fgetcsv($handle, escape: '');
        while ($header !== false && ($row = fgetcsv($handle, escape: '')) !== false) {
            if (count($row) === count($header)) {
                yield array_combine($header, array_map(fn ($v) => (string) $v, $row));
            }
        }
        fclose($handle);
    }

    /** @param array<string, string> $row */
    private function save(array $row, GeoDirectory $geo): bool
    {
        $name = trim($row['name'] ?? '');
        $lat = (float) ($row['lat'] ?? 0);
        $lng = (float) ($row['lng'] ?? 0);
        if ($name === '' || ! in_array($row['country'] ?? '', ['US', 'CA'], true) || $lat === 0.0) {
            return false;
        }

        $category = OvertureClassifier::classify($row['category'] ?? '', $row['hierarchy'] ?? '');
        if ($category === null) {
            return false;
        }

        $phone = trim($row['phone'] ?? '') ?: null;
        $website = trim($row['website'] ?? '');
        $website = Str::startsWith($website, ['http://', 'https://']) ? Str::limit($website, 300, '') : null;

        // Already listed (from OpenStreetMap or an owner) close by with a similar name: only fill gaps.
        $twin = Business::query()->where('source_ref', '!=', 'overture:'.$row['id'])
            ->whereBetween('latitude', [$lat - 0.001, $lat + 0.001])
            ->whereBetween('longitude', [$lng - 0.0013, $lng + 0.0013])
            ->get()
            ->first(fn (Business $b) => self::sameName($b->name, $name));
        if ($twin !== null) {
            if (! $twin->isClaimed() && ! $this->option('dry-run')) {
                $twin->forceFill(array_filter([
                    'phone' => $twin->phone ?? ($phone !== null ? Str::limit($phone, 30, '') : null),
                    'website' => $twin->website ?? $website,
                ]))->save();
            }

            return false;
        }

        $city = $geo->nearestCity($lat, $lng);
        if ($city === null) {
            return false;
        }
        $ref = 'overture:'.$row['id'];
        if (Business::query()->where('source_ref', $ref)->first()?->isClaimed()) {
            return false; // the owner keeps their details
        }

        $address = implode(', ', array_filter([trim($row['street'] ?? ''), trim($row['locality'] ?? '') ?: $city->name, trim($row['region'] ?? '') ?: $city->regionCode]));
        $attributes = [
            'name' => Str::limit($name, 160, ''),
            'slug' => Str::limit(Str::slug($name), 150, '') ?: 'place',
            'category' => $category,
            'phone' => $phone !== null ? Str::limit($phone, 30, '') : null,
            'website' => $website,
            'address' => Str::limit($address, 300, ''),
            'city_id' => $city->id,
            'metro_id' => $city->metroId,
            'country_code' => $city->countryCode,
            'latitude' => $lat,
            'longitude' => $lng,
            'source' => 'overture',
        ];

        if ($this->option('dry-run')) {
            $this->line(" · {$attributes['name']} ({$category->value}) [{$row['category']}]");

            return true;
        }

        Business::query()->updateOrCreate(['source_ref' => $ref], $attributes);

        return true;
    }

    /** "Karachi Kitchen" = "KARACHI KITCHEN LLC" = "Karachi Kitchen & Grill" (first two words). */
    public static function sameName(string $a, string $b): bool
    {
        $norm = fn (string $s) => array_slice(array_values(array_filter(explode(' ', (string) preg_replace('/[^a-z0-9 ]/', '', Str::lower(Str::ascii($s)))), fn ($w) => ! in_array($w, ['the', 'llc', 'inc', 'ltd', 'and'], true))), 0, 2);

        return $norm($a) !== [] && $norm($a) === $norm($b);
    }
}
