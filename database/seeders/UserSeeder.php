<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User; // Import model User
use Illuminate\Support\Facades\Hash; // Untuk hashing password
use Illuminate\Support\Str; // Untuk string random

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // User Admin
        User::create([
            'username' => 'admin_rasa',
            'email' => 'admin@ruangrasa.com',
            'password' => Hash::make('password_admin'), // Password kuat untuk admin
            'role' => 'admin',
            'avatar_url' => 'https://api.dicebear.com/8.x/pixel-art/svg?seed=AdminRasa',
            'email_verified_at' => now(),
            'username_change_count' => 0, // Default 0
        ]);

        // User Biasa (sudah memenuhi syarat 3 jurnal)
        User::create([
            'username' => 'user_biasa',
            'email' => 'user@ruangrasa.com',
            'password' => Hash::make('password_user'),
            'role' => 'user',
            'avatar_url' => 'https://api.dicebear.com/8.x/pixel-art/svg?seed=UserBiasa',
            'email_verified_at' => now(),
            'username_change_count' => 0,
        ]);

        // User Kedua (belum memenuhi syarat 3 jurnal)
        User::create([
            'username' => 'user_kedua',
            'email' => 'user2@ruangrasa.com',
            'password' => Hash::make('password_user'),
            'role' => 'user',
            'avatar_url' => 'https://api.dicebear.com/8.x/pixel-art/svg?seed=UserKedua',
            'email_verified_at' => now(),
            'username_change_count' => 0,
        ]);

        // Buat beberapa user dummy dengan factory
        User::factory(10)->create(); // Membutuhkan UserFactory
    }
}
