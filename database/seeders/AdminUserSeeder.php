<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = env('ADMIN_NAME', 'Admin');
        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = env('ADMIN_PASSWORD', 'password');

        if (!User::where('email', $email)->exists()) {
            User::create([
                'name' => $name,
                'email'=> $email,
                'password' => bcrypt($password),
            ]);
            $this->command->info("Admin created: {$email}");
        } else {
            $this->command->warn("User {$email} already exists. Skipped.");
        }
    }
}
