<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('INITIAL_ADMIN_EMAIL');
        $password = env('INITIAL_ADMIN_PASSWORD');
        if (!$email || !$password) return;
        User::firstOrCreate(['email' => $email], [
            'name' => env('INITIAL_ADMIN_NAME', 'Administrador'), 'password' => $password, 'role' => 'admin',
        ]);
    }
}
