<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $user = User::create([
            'name' => 'Yehia',
            'email' => 'ye@gmail.com',
            'password' => Hash::make('123456789'),
        ]);

        $user->subjects()->create(['name' => 'Math']);
    }
}
