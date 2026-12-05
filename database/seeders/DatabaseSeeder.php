<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin User', 'password' => 'password']
        );

        User::firstOrCreate(
            ['email' => 'colleen@example.com'],
            ['name' => 'Colleen Logan', 'password' => 'password']
        );

        $this->call([
            CountrySeeder::class,
            CategorySeeder::class,
            DemoSeeder::class,
        ]);
    }
}
