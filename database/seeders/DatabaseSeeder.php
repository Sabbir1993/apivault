<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Team;
use App\Models\Workspace;
use App\Models\Collection;
use App\Models\Request;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create User
        $user = User::create([
            'name' => 'Sabbir Hosain Chowdury',
            'email' => 'sabbir.hosain@sslwireless.com',
            'password' => Hash::make('Password@1'),
        ]);

        // 2. Create Team (Auto-created by AuthController usually, but manual here)
        $team = Team::create([
            'name' => 'Sabbir\'s Team',
            'slug' => 'sabbir-team',
            'owner_id' => $user->id,
        ]);
        $team->users()->attach($user, ['role' => 'Super Admin']);

        // 3. Create Workspace
        $workspace = Workspace::create([
            'team_id' => $team->id,
            'name' => 'My API Workspace',
            'visibility' => 'team',
        ]);
    }
}
