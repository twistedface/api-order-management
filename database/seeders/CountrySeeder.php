<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['name' => 'United States', 'short_code' => 'US'],
            ['name' => 'United Kingdom', 'short_code' => 'UK'],
            ['name' => 'France', 'short_code' => 'FR'],
            ['name' => 'Germany', 'short_code' => 'DE'],
            ['name' => 'Tunisia', 'short_code' => 'TN'],
            ['name' => 'Canada', 'short_code' => 'CA'],
        ];

        foreach ($countries as $country) {
            Country::firstOrCreate(
                ['short_code' => $country['short_code']],
                ['name' => $country['name']]
            );
        }
    }
}
