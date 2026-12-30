<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Portfolio demo seeding is restricted to local/testing environments.');
        }

        $password = (string) getenv('DEMO_STAFF_PASSWORD');

        if (strlen($password) < 12) {
            throw new RuntimeException('Set DEMO_STAFF_PASSWORD to a unique local-only password of at least 12 characters before seeding.');
        }

        foreach ([
            ['name' => 'Demo Administrator', 'username' => 'demo-admin', 'role' => 'admin'],
            ['name' => 'Demo Election Officer', 'username' => 'demo-officer', 'role' => 'ec'],
        ] as $staff) {
            User::query()->firstOrCreate(
                ['username' => $staff['username']],
                [...$staff, 'email' => null, 'password' => Hash::make($password)]
            );
        }
    }
}
