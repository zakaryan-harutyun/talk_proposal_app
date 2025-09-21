<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Enums\RoleName;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $speakerRole = Role::getByName(RoleName::SPEAKER);
        $reviewerRole = Role::getByName(RoleName::REVIEWER);
        $adminRole = Role::getByName(RoleName::ADMINISTRATOR);

        User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
        ]);

        User::create([
            'name' => 'John Reviewer',
            'email' => 'reviewer@example.com',
            'password' => Hash::make('password'),
            'role_id' => $reviewerRole->id,
        ]);

        User::create([
            'name' => 'Alice Speaker',
            'email' => 'speaker@example.com',
            'password' => Hash::make('password'),
            'role_id' => $speakerRole->id,
        ]);
    }
}