<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'name' => 'Colleen Logan',
            'email' => 'colleen@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->call([
            CountrySeeder::class,
            CategorySeeder::class,
        ]);
    }
}
