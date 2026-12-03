<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'username' => 'admin',
                'name' => 'Admin Nutrilearn UYM',
                'email' => 'admin@uym.ac.id',
                'role' => 'admin',
                'prodi' => 'Ilmu Gizi',
                'password' => 'admin123',
            ],
            [
                'username' => 'dosen01',
                'name' => 'Dosen Gizi UYM',
                'email' => 'dosen@uym.ac.id',
                'role' => 'dosen',
                'prodi' => 'Ilmu Gizi',
                'password' => 'dosen123',
            ],
            [
                'username' => '23050001',
                'name' => 'Mahasiswa Gizi UYM',
                'email' => 'mahasiswa@uym.ac.id',
                'role' => 'mahasiswa',
                'prodi' => 'Ilmu Gizi',
                'password' => 'mahasiswa123',
            ],
        ];

        foreach ($accounts as $acc) {
            User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'username' => $acc['username'],
                    'name' => $acc['name'],
                    'role' => $acc['role'],
                    'prodi' => $acc['prodi'],
                    'auth_provider' => 'local',
                    'password' => $acc['password'],
                ]
            );
        }
    }
}
