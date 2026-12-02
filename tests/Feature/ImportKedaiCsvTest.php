<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\DetailResep;
use App\Models\Menu;
use Database\Seeders\DemoStateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportKedaiCsvTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_kedai_csv_and_demo_state_matches_phase_04_checklist(): void
    {
        $this->artisan('kedai:import-csv')
            ->expectsOutputToContain('Import CSV berhasil diselesaikan!')
            ->assertSuccessful();

        $this->assertEquals(20, BahanBaku::count());
        $this->assertEquals(14, Menu::count());
        $this->assertEquals(63, DetailResep::count());

        $this->assertDatabaseHas('bahan_baku', [
            'nama_normalisasi' => 'biji kopi arabika',
            'satuan_dasar' => 'g',
            'jumlah_stok' => 5000,
            'harga_per_satuan_dasar' => 180,
            'stok_minimum' => 0,
        ]);

        $this->assertDatabaseHas('bahan_baku', [
            'nama_normalisasi' => 'susu uht',
            'satuan_dasar' => 'ml',
            'jumlah_stok' => 20000,
            'harga_per_satuan_dasar' => 18,
            'stok_minimum' => 0,
        ]);

        $this->assertDatabaseHas('menus', [
            'nama' => 'Flat White',
            'resep_lengkap' => true,
        ]);

        $this->assertDatabaseHas('menus', [
            'nama' => 'Latte',
            'resep_lengkap' => false,
        ]);

        $this->assertDatabaseHas('menus', [
            'nama' => 'Mocha',
            'resep_lengkap' => false,
        ]);

        $this->seed(DemoStateSeeder::class);

        $susu = BahanBaku::where('nama_normalisasi', 'susu uht')->first();
        $this->assertNotNull($susu);
        $this->assertEquals(300, $susu->jumlah_stok);

        $this->seed(DemoStateSeeder::class);
        $this->assertEquals(300, $susu->fresh()->jumlah_stok);

        $this->artisan('kedai:import-csv')->assertSuccessful();

        $this->assertEquals(20, BahanBaku::count());
        $this->assertEquals(14, Menu::count());
        $this->assertEquals(63, DetailResep::count());

        $this->assertFileExists(database_path('import/normalized/bahan-normalized.csv'));
        $this->assertFileExists(database_path('import/normalized/menu-normalized.csv'));
        $this->assertFileExists(database_path('import/normalized/resep-normalized.csv'));
        $this->assertFileExists(database_path('import/reports/import-report.csv'));

        $reportContent = file_get_contents(
            database_path('import/reports/import-report.csv')
        );

        $this->assertStringContainsString('Susu oat', $reportContent);
        $this->assertStringContainsString('Sirup vanila', $reportContent);
        $this->assertStringContainsString('resep.csv', $reportContent);
    }
}
