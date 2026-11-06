<?php

namespace Database\Seeders;

use App\enum\Permissions;
use App\Models\User;
use App\service\interface\IPermissionService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(IPermissionService $permissionsService): void
    {
        // User::factory(10)->create();

        $user = User::factory()->create([
            'name' => 'Test',
            'surname' => 'User',
            'pilot_number' =>  str_pad(001, 3, '0', STR_PAD_LEFT),
            'email' => 'test@example.com',
            'country_code' => 1,
            'password' => Hash::make('12345678'),
            'nearest_icao' => 'KJFK'
        ]);

        foreach(Permissions::cases() as $permission) {
            $permissionsService->givePermissionToUser($permission, $user);
        }
    }
}
