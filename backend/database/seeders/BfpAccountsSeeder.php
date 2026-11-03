<?php

namespace Database\Seeders;

use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BfpAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureLocalDatabase();

        DB::transaction(function (): void {
            /*
             * Find or create the existing Naujan Fire Station.
             * Existing station information is preserved.
             */
            $station = Station::firstOrNew([
                'code' => 'BFP-NAUJAN',
            ]);

            $stationDefaults = [
                'name' => 'Naujan Fire Station',
                'address' => 'Naujan, Oriental Mindoro',
                'contact_number' => '',
                'latitude' => 13.3233,
                'longitude' => 121.3028,
                'coverage_area' => 'Municipality of Naujan',
                'operating_status' => 'operational',
                'is_active' => true,
                'province' => 'Oriental Mindoro',
                'municipality_city' => 'Naujan',
            ];

            foreach ($stationDefaults as $column => $value) {
                if (
                    $station->{$column} === null ||
                    $station->{$column} === ''
                ) {
                    $station->{$column} = $value;
                }
            }

            $station->save();

            /*
             * Define the four BFP demo accounts.
             */
            $accounts = [
                [
                    'name' => 'Provincial BFP Administrator',
                    'email' => 'provincialadmin@bfp.gov.ph',
                    'role' => Roles::PROVINCIAL_BFP_ADMINISTRATOR,
                    'position' => 'Provincial BFP Administrator',
                    'station_id' => null,
                ],
                [
                    'name' => 'Provincial Operations Administrator',
                    'email' => 'provincialoperationsadmin@bfp.gov.ph',
                    'role' => Roles::PROVINCIAL_OPERATIONS_ADMIN,
                    'position' => 'Provincial Operations Administrator',
                    'station_id' => null,
                ],
                [
                    'name' => 'Municipal BFP Administrator',
                    'email' => 'municipaladmin@bfp.gov.ph',
                    'role' => Roles::MUNICIPAL_BFP_ADMINISTRATOR,
                    'position' => 'Municipal BFP Administrator',
                    'station_id' => $station->id,
                ],
                [
                    'name' => 'BFP Personnel',
                    'email' => 'bfppersonnel@bfp.gov.ph',
                    'role' => Roles::BFP_PERSONNEL,
                    'position' => 'BFP Personnel',
                    'station_id' => $station->id,
                ],
            ];

            $users = [];

            foreach ($accounts as $account) {
                $user = User::firstOrNew([
                    'email' => $account['email'],
                ]);

                $isNewAccount = ! $user->exists;

                $user->name = $account['name'];
                $user->role = $account['role'];
                $user->department = 'Bureau of Fire Protection';
                $user->position = $account['position'];
                $user->province = 'Oriental Mindoro';
                $user->station_id = $account['station_id'];

                $user->is_active = true;
                $user->password_login_enabled = true;
                $user->email_verified_at ??= now();

                /*
                 * Set the demo password only for newly created accounts.
                 * Existing account passwords will not be overwritten.
                 */
                if ($isNewAccount) {
                    $user->password = 'password';
                }

                $user->save();

                $users[$account['email']] = $user;
            }

            /*
             * Link the municipal administrator to Naujan Fire Station.
             */
            $station->municipal_admin_id =
                $users['municipaladmin@bfp.gov.ph']->id;

            $station->save();
        });

        $this->command?->info('Four BFP demo accounts have been created or updated.');
        $this->command?->info('Naujan Fire Station relationships have been configured.');
        $this->command?->warn('New demo accounts use the password: password');
    }

    /**
     * Prevent demo accounts from being seeded into a hosted database.
     */
    private function ensureLocalDatabase(): void
    {
        $connectionName = config('database.default');

        $connection = config(
            "database.connections.{$connectionName}",
            []
        );

        $driver = $connection['driver'] ?? null;
        $host = strtolower((string) ($connection['host'] ?? ''));

        $isLocalDatabase = $driver === 'sqlite'
            || in_array($host, [
                '127.0.0.1',
                'localhost',
                '::1',
            ], true);

        if (app()->environment('production') || ! $isLocalDatabase) {
            throw new RuntimeException(
                'BfpAccountsSeeder is restricted to local development. '
                . 'Use APP_ENV=local and a local database connection. '
                . 'Demo accounts must not be created in the hosted database.'
            );
        }
    }
}