<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->insert([
            [
                'name' => 'Admin',
                'email' => 'admin@example.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ],
            [
                'name' => 'Sales',
                'email' => 'sales@example.com',
                'password' => Hash::make('password'),
                'role' => 'sales',
            ],
            [
                'name' => 'Collection One',
                'email' => 'collection1@example.com',
                'password' => Hash::make('password'),
                'role' => 'collection',
            ],
            [
                'name' => 'Collection Two',
                'email' => 'collection2@example.com',
                'password' => Hash::make('password'),
                'role' => 'collection',
            ],
        ]);
    }
}
