<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin User', 'email' => 'admin@example.com', 'password' => 'password', 'role' => 'admin'],
            ['name' => 'Employee One', 'email' => 'employee1@example.com', 'password' => 'password', 'role' => 'employee'],
            ['name' => 'Employee Two', 'email' => 'employee2@example.com', 'password' => 'password', 'role' => 'employee'],
        ];

        foreach ($users as $data) {
            if (! User::where('email', $data['email'])->exists()) {
                User::forceCreate([
                    ...$data,
                    'email_verified_at' => now(),
                ]);
            }
        }

        $assets = [
            ['asset_tag' => 'LPT-001', 'name' => 'ThinkPad T14', 'category' => 'laptop', 'status' => 'available'],
            ['asset_tag' => 'LPT-002', 'name' => 'MacBook Air M3', 'category' => 'laptop', 'status' => 'available'],
            ['asset_tag' => 'PRJ-001', 'name' => 'Epson EB-X51', 'category' => 'projector', 'status' => 'available'],
            ['asset_tag' => 'LPT-003', 'name' => 'Dell Latitude 5420', 'category' => 'laptop', 'status' => 'maintenance'],
            ['asset_tag' => 'MON-001', 'name' => 'LG 24in Monitor', 'category' => 'monitor', 'status' => 'retired'],
        ];

        foreach ($assets as $asset) {
            Asset::firstOrCreate(
                ['asset_tag' => $asset['asset_tag']],
                $asset,
            );
        }
    }
}