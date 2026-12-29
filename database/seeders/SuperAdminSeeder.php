<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\SuperAdmin;


class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        // these accounts have well-known passwords: never create them on a real server
        if (!app()->environment('local', 'testing')) {
            $this->command?->warn(class_basename($this) . ' skipped: only runs when APP_ENV is local.');

            return;
        }

        SuperAdmin::create([
            'name' => 'Super Admin',
            'email' => 'ronniewarrior09@gmail.com',
            'password' => Hash::make('superadmin'),
        ]);
    }
}
