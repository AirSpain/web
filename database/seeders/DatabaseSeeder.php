<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test',
            'surname' => 'User',
            'pilot_number' =>  str_pad(225, 3, '0', STR_PAD_LEFT),
            'email' => 'test@example.com',
            'country_code' => 1
        ]);
    }
}
