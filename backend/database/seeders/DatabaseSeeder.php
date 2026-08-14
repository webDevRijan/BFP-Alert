<?php

namespace Database\Seeders;

use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(EmergencyResponseSeeder::class);

        $naujanStation = Station::query()->updateOrCreate(
            ['code' => 'BFP-NAUJAN'],
            [
                'name' => 'Naujan Fire Station',
                'address' => 'Naujan, Oriental Mindoro',
                'contact_number' => '',
                'latitude' => 13.3233,
                'longitude' => 121.3028,
                'coverage_area' => 'Municipality of Naujan',
                'operating_status' => 'operational',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'citizen@example.com'],
            [
                'name' => 'Test Citizen',
                'password' => Hash::make('password'),
                'role' => Roles::CITIZEN,
                'phone' => '+639123456789',
                'address' => 'Naujan, Oriental Mindoro',
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'personnel@bfp.gov.ph'],
            [
                'name' => 'BFP Personnel',
                'password' => Hash::make('password'),
                'role' => Roles::BFP_PERSONNEL,
                'phone' => '+639111111111',
                'address' => 'Naujan Fire Station',
                'department' => 'Operations',
                'position' => 'Fire Officer',
                'station_id' => $naujanStation->id,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@bfp.gov.ph'],
            [
                'name' => 'BFP Administrator',
                'password' => Hash::make('password'),
                'role' => Roles::BFP_ADMINISTRATOR,
                'phone' => '+639987654321',
                'address' => 'Naujan Fire Station',
                'department' => 'Administration',
                'position' => 'Municipal Fire Administrator',
                'station_id' => $naujanStation->id,
                'is_active' => true,
            ]
        );

        // The system-administrator role is optional. It is created only when
        // credentials are intentionally supplied through the backend .env file.
        if (env('SYSTEM_ADMIN_EMAIL') && env('SYSTEM_ADMIN_PASSWORD')) {
            User::query()->updateOrCreate(
                ['email' => env('SYSTEM_ADMIN_EMAIL')],
                [
                    'name' => env('SYSTEM_ADMIN_NAME', 'BFP-Alert System Administrator'),
                    'password' => Hash::make(env('SYSTEM_ADMIN_PASSWORD')),
                    'role' => Roles::SYSTEM_ADMINISTRATOR,
                    'department' => 'Information Technology',
                    'position' => 'System Administrator',
                    'is_active' => true,
                ]
            );
        }
    }
}
