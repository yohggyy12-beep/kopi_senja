<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AkunSeeder extends Seeder
{
    /**
     * Menyiapkan akun uji Manajer, Kasir, dan Pelanggan.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['nama_pengguna' => 'manager'],
            [
                'nama' => 'Rani',
                'peran' => 'manager',
                'kata_sandi' => 'Manajer#123',
                'wajib_ganti_kata_sandi' => false,
            ]
        );

        User::updateOrCreate(
            ['nama_pengguna' => 'kasir'],
            [
                'nama' => 'Rudi',
                'peran' => 'kasir',
                'kata_sandi' => 'Kasir#124',
                'wajib_ganti_kata_sandi' => false,
            ]
        );

        // Cari dengan nomor telepon atau username lama agar seeder
        // tetap idempotent pada database yang sudah pernah di-seed.
        $pelanggan = User::query()
            ->where('nomor_telepon', '08123456789')
            ->orWhere('nama_pengguna', '08123456789')
            ->first();

        if (!$pelanggan) {
            $pelanggan = new User();
        }

        $pelanggan->fill([
            'nama' => 'UjiPelanggan',
            'nama_pengguna' => null,
            'nomor_telepon' => '08123456789',
            'email' => null,
            'kata_sandi' => 'Pelanggan#125',
            'peran' => 'pelanggan',
            'wajib_ganti_kata_sandi' => false,
        ]);

        $pelanggan->save();
    }
}
