<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'id'       => Str::uuid(),
            'name'     => 'Admin User',
            'email'    => 'admin@example.com',
            'password' => 'password',
            'role'     => 'admin',
        ]);

        User::create([
            'id'       => Str::uuid(),
            'name'     => 'Technician One',
            'email'    => 'tech1@example.com',
            'password' => 'password',
            'role'     => 'technician',
        ]);

        User::create([
            'id'       => Str::uuid(),
            'name'     => 'Technician Two',
            'email'    => 'tech2@example.com',
            'password' => 'password',
            'role'     => 'technician',
        ]);
    }
}
