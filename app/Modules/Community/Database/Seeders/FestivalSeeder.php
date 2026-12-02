<?php

namespace App\Modules\Community\Database\Seeders;

use App\Modules\Community\Models\Festival;
use Illuminate\Database\Seeder;

/**
 * Starter holiday calendar: US and Canadian national public holidays, December 2026 to
 * December 2027. `php artisan holidays:import` keeps it going (monthly). No religious
 * holidays: the site has no religious content. Idempotent; staff edits are kept.
 */
class FestivalSeeder extends Seeder
{
    public function run(): void
    {
        // [name, greeting, date, countries]
        $holidays = [
            ["New Year's Day", 'Happy New Year', '2027-01-01', ['us', 'ca']],
            ['Martin Luther King Jr. Day', null, '2027-01-18', ['us']],
            ["Presidents' Day", null, '2027-02-15', ['us']],
            ['Victoria Day', null, '2027-05-24', ['ca']],
            ['Memorial Day', null, '2027-05-31', ['us']],
            ['Juneteenth', null, '2027-06-18', ['us']],
            ['Canada Day', 'Happy Canada Day', '2027-07-01', ['ca']],
            ['Independence Day', 'Happy Fourth of July', '2027-07-05', ['us']],
            ['Labor Day', null, '2027-09-06', ['us']],
            ['Labour Day', null, '2027-09-06', ['ca']],
            ['National Day for Truth and Reconciliation', null, '2027-09-30', ['ca']],
            ['Thanksgiving', 'Happy Thanksgiving', '2027-10-11', ['ca']],
            ['Veterans Day', null, '2027-11-11', ['us']],
            ['Remembrance Day', null, '2027-11-11', ['ca']],
            ['Thanksgiving Day', 'Happy Thanksgiving', '2027-11-25', ['us']],
        ];

        foreach ($holidays as [$name, $greeting, $date, $countries]) {
            if (Festival::query()->where('name', $name)->whereDate('starts_on', $date)->exists()) {
                continue;
            }
            Festival::query()->create([
                'name' => $name,
                'greeting' => $greeting,
                'starts_on' => $date,
                'communities' => $countries,
                'description' => 'Public holiday',
                'date_confirmed' => true,
            ]);
        }
    }
}
