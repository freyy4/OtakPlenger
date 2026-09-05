<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Panggil seeder cabang & editor yang sudah dibuat sebelumnya
        $this->call([
            BranchSeeder::class,
            EditorSeeder::class,
        ]);

        // Buat User Admin Utama
        User::firstOrCreate(
            ['email' => 'faridsyifa@otakplenger.com'],
            [
                'name'     => 'Farid Syifa',
                'password' => Hash::make('@r3kjakarta'),
            ]
        );
    }
}