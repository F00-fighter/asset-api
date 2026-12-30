<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::factory()->create([
            'name' => 'Employee One',
            'email' => 'employee1@example.com',
            'password' => 'password',
            'role' => 'employee',
        ]);

        User::factory()->create([
            'name' => 'Employee Two',
            'email' => 'employee2@example.com',
            'password' => 'password',
            'role' => 'employee',
        ]);

        $assets = [
            ['asset_tag' => 'LPT-001', 'name' => 'ThinkPad T14', 'category' => 'laptop', 'status' => 'available'],
            ['asset_tag' => 'LPT-002', 'name' => 'MacBook Air M3', 'category' => 'laptop', 'status' => 'available'],
            ['asset_tag' => 'PRJ-001', 'name' => 'Epson EB-X51', 'category' => 'projector', 'status' => 'available'],
            ['asset_tag' => 'LPT-003', 'name' => 'Dell Latitude 5420', 'category' => 'laptop', 'status' => 'maintenance'],
            ['asset_tag' => 'MON-001', 'name' => 'LG 24in Monitor', 'category' => 'monitor', 'status' => 'retired'],
        ];

        foreach ($assets as $asset) {
            Asset::create($asset);
        }
    }
}