<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => config('khabar.admin.email')],
            [
                'name' => 'Admin',
                'password' => Hash::make(config('khabar.admin.password')),
            ],
        );

        $this->call(DemoContentSeeder::class);
    }
}
