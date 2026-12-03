<?php

namespace App\Modules\Geo\Console;

use App\Modules\Geo\Models\Airport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use SplFileObject;
use SplTempFileObject;
use Throwable;

/**
 * Airports with scheduled passenger flights in the US and Canada, from OurAirports
 * (public domain, updated nightly). Run monthly; existing rows are refreshed.
 */
class ImportAirports extends Command
{
    protected $signature = 'geo:import-airports {--file= : A local copy of airports.csv instead of downloading}';

    protected $description = 'Import US and Canadian airports with scheduled flights from OurAirports';

    public const SOURCE = 'https://davidmegginson.github.io/ourairports-data/airports.csv';

    public function handle(): int
    {
        // Read the 80,000-row file line by line: loading it whole needs more memory than shared hosts allow.
        try {
            if ($this->option('file')) {
                $csv = new SplFileObject((string) $this->option('file'));
            } else {
                $csv = new SplTempFileObject;
                $csv->fwrite(Http::timeout(120)->withUserAgent('FunAsia.net airport importer')->get(self::SOURCE)->throw()->body());
                $csv->rewind();
            }
        } catch (Throwable $e) {
            $this->error('Could not download OurAirports data: '.$e->getMessage());

            return self::FAILURE;
        }

        $header = $csv->fgetcsv(escape: '\\') ?: [];
        $saved = 0;

        while (! $csv->eof() && is_array($row = $csv->fgetcsv(escape: '\\'))) {
            if (count($row) !== count($header)) {
                continue;
            }
            $a = array_combine($header, $row);
            if (! in_array($a['iso_country'] ?? '', ['US', 'CA'], true)
                || ! in_array($a['type'] ?? '', ['large_airport', 'medium_airport'], true)
                || ($a['scheduled_service'] ?? '') !== 'yes'
                || ! preg_match('/^[A-Z]{3}$/', $a['iata_code'] ?? '')) {
                continue;
            }

            Airport::query()->updateOrCreate(['iata' => $a['iata_code']], [
                'name' => mb_substr($a['name'], 0, 160),
                'municipality' => $a['municipality'] !== '' ? mb_substr($a['municipality'], 0, 120) : null,
                'region_code' => (string) preg_replace('/^[A-Z]{2}-/', '', $a['iso_region']),
                'country_code' => $a['iso_country'],
                'size' => $a['type'] === 'large_airport' ? 'large' : 'medium',
                'latitude' => (float) $a['latitude_deg'],
                'longitude' => (float) $a['longitude_deg'],
            ]);
            $saved++;
        }

        $this->info("Saved {$saved} airports.");

        return self::SUCCESS;
    }
}
