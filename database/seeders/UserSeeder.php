<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@relieflink.test'],
            [
                'organization_name' => 'ReliefLink Administration',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone_number' => '03-1111-0001',
                'account_status' => 'VERIFIED',
            ]
        );

        foreach ([1, 2, 3] as $i) {
            User::firstOrCreate(
                ['email' => "requester{$i}@relieflink.test"],
                [
                    'organization_name' => "Kampung Example Community {$i}",
                    'password' => Hash::make('password'),
                    'role' => 'requester',
                    'phone_number' => "012-000-000{$i}",
                    'account_status' => 'VERIFIED',
                ]
            );
        }

        foreach ([1, 2] as $i) {
            User::firstOrCreate(
                ['email' => "provider{$i}@relieflink.test"],
                [
                    'organization_name' => "Example Relief Organisation {$i}",
                    'password' => Hash::make('password'),
                    'role' => 'provider',
                    'phone_number' => "013-000-000{$i}",
                    'account_status' => 'VERIFIED',
                ]
            );
        }

        // One provider deliberately left PENDING so verification
        // enforcement (FR9/TC06) can be demonstrated and tested.
        User::firstOrCreate(
            ['email' => 'provider3@relieflink.test'],
            [
                'organization_name' => 'Example Relief Organisation 3',
                'password' => Hash::make('password'),
                'role' => 'provider',
                'phone_number' => '013-000-0003',
                'account_status' => 'PENDING',
            ]
        );

        // Personal demo accounts for the project owner (one per role,
        // all VERIFIED so the provider can commit immediately).
        foreach ([
            ['mikhaelmibon.admin@gmail.com', 'admin', 'Mikhael Mibon (Admin)'],
            ['mikhaelmibon.requester@gmail.com', 'requester', 'Mikhael Mibon (Requester)'],
            ['mikhaelmibon.provider@gmail.com', 'provider', 'Mikhael Mibon (Provider)'],
        ] as [$email, $role, $name]) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'organization_name' => $name,
                    'password' => Hash::make('12121212'),
                    'role' => $role,
                    'phone_number' => '012-000-0000',
                    'account_status' => 'VERIFIED',
                ]
            );
        }
    }
}
