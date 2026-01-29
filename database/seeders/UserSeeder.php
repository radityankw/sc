<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nik' => 'HRD001',
            'nama' => 'Andi',
            'password' => Hash::make('password'), 
            'role' => 'HRD',
            'departemen' => 'HRD',
            'tglMasuk' => '2020-01-01',
            'manager_nik' => null, 
        ]);

        User::create([
            'nik' => 'HRD002',
            'nama' => 'Budi',
            'password' => Hash::make('password'), 
            'role' => 'HRD',
            'departemen' => 'HRD',
            'tglMasuk' => '2020-01-01',
            'manager_nik' => null, 
        ]);

        User::create([
            'nik' => 'MGR001',
            'nama' => 'Eko',
            'password' => Hash::make('password'), 
            'role' => 'Manager',
            'departemen' => 'Keuangan',
            'tglMasuk' => '2023-01-01',
            'manager_nik' => null, 
        ]);

        User::create([
            'nik' => 'STF001',
            'nama' => 'Fani',
            'password' => Hash::make('password'), 
            'role' => 'Staff',
            'departemen' => 'Keuangan',
            'tglMasuk' => '2024-01-01',
            'manager_nik' => 'MGR001', 
        ]);

    }
}