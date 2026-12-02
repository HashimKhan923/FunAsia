<?php

namespace App\Modules\Community\Console;

use App\Modules\Community\Models\Festival;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * US and Canadian national public holidays from Nager.Date (free, no key). Only holidays
 * that apply to the whole country; names in config('funasia.holidays.exclude') are left
 * out (religious holidays: the site has no religious content). A holiday on the same day
 * in both countries becomes one entry. Dates staff edited are kept.
 */
class ImportHolidays extends Command
{
    protected $signature = 'holidays:import {--years=2 : This year and how many after it}';

    protected $description = 'Import US and Canadian public holidays into the holiday calendar';

    public const SOURCE = 'https://date.nager.at/api/v3/PublicHolidays/%d/%s';

    public function handle(): int
    {
        $exclude = array_map('mb_strtolower', (array) config('funasia.holidays.exclude', []));
        $rename = (array) config('funasia.holidays.rename', []);
        $added = 0;

        for ($year = (int) now()->year; $year <= (int) now()->year + (int) $this->option('years'); $year++) {
            foreach (['US', 'CA'] as $country) {
                try {
                    $holidays = Http::timeout(30)->acceptJson()->get(sprintf(self::SOURCE, $year, $country))->throw()->json();
                } catch (Throwable $e) {
                    $this->warn("{$country} {$year}: ".$e->getMessage());

                    continue;
                }

                foreach (is_array($holidays) ? $holidays : [] as $h) {
                    if (! ($h['global'] ?? false) || ! in_array('Public', (array) ($h['types'] ?? []), true)) {
                        continue; // regional, bank-only or observance days
                    }
                    $name = (string) ($rename[$country][$h['name']] ?? $h['name']);
                    if (in_array(mb_strtolower($name), $exclude, true) || in_array(mb_strtolower((string) $h['name']), $exclude, true)) {
                        continue;
                    }
                    $added += $this->save($name, (string) $h['date'], strtolower($country)) ? 1 : 0;
                }
            }
        }

        $this->info("Added {$added} holidays.");

        return self::SUCCESS;
    }

    private function save(string $name, string $date, string $country): bool
    {
        $existing = Festival::query()->where('name', $name)->whereDate('starts_on', $date)->first();
        if ($existing !== null) {
            if (! in_array($country, $existing->communities, true)) {
                $existing->update(['communities' => [...$existing->communities, $country]]);
            }

            return false;
        }

        Festival::query()->create([
            'name' => $name,
            'starts_on' => $date,
            'communities' => [$country],
            'description' => __('Public holiday'),
            'date_confirmed' => true,
        ]);

        return true;
    }
}
