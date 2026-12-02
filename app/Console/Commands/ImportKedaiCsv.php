<?php

namespace App\Console\Commands;

use App\Models\BahanBaku;
use App\Models\DetailResep;
use App\Models\Menu;
use App\Support\Import\CsvValueNormalizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportKedaiCsv extends Command
{
    protected $signature = 'kedai:import-csv {--dir= : Direktori khusus file CSV}';

    protected $aliases = ['app:import-kedai-csv', 'import:kedai'];

    protected $description = 'Mengimpor data bahan baku, menu, dan resep dari file CSV';

    public function handle(): int
    {
        $this->info('Memulai import data CSV Kedai Kopi Senja.');

        $baseDir = $this->option('dir')
            ? rtrim($this->option('dir'), '/\\')
            : database_path('import/original');

        $paths = [
            'bahan' => $baseDir . DIRECTORY_SEPARATOR . 'bahan.csv',
            'menu' => $baseDir . DIRECTORY_SEPARATOR . 'menu.csv',
            'resep' => $baseDir . DIRECTORY_SEPARATOR . 'resep.csv',
        ];

        foreach ($paths as $label => $path) {
            if (!is_file($path)) {
                $this->error('File ' . $label . ' tidak ditemukan: ' . $path);
                return Command::FAILURE;
            }
        }

        $normalizedDir = database_path('import/normalized');
        $reportsDir = database_path('import/reports');

        foreach ([$normalizedDir, $reportsDir] as $directory) {
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                $this->error('Direktori tidak dapat dibuat: ' . $directory);
                return Command::FAILURE;
            }
        }

        $bahanRows = $this->readCsv($paths['bahan']);
        $menuRows = $this->readCsv($paths['menu']);
        $resepRows = $this->readCsv($paths['resep']);

        $this->info(
            'Ditemukan: ' . count($bahanRows) . ' bahan, '
            . count($menuRows) . ' menu, dan '
            . count($resepRows) . ' baris resep.'
        );

        $report = [
            'bahan_count' => 0,
            'menu_count' => 0,
            'resep_count' => 0,
            'skipped_rows' => [],
        ];

        $normalizedBahan = [];
        $normalizedMenu = [];
        $normalizedResep = [];

        DB::transaction(function () use (
            $bahanRows,
            $menuRows,
            $resepRows,
            &$report,
            &$normalizedBahan,
            &$normalizedMenu,
            &$normalizedResep
        ): void {
            $this->line('[1/3] Menyimpan bahan baku...');

            foreach ($bahanRows as $row) {
                $nama = trim($row['nama_bahan'] ?? '');
                $normalizedName = CsvValueNormalizer::normalizeName($nama);

                $converted = CsvValueNormalizer::toBaseUnit(
                    (float) ($row['stok_awal'] ?? 0),
                    (string) ($row['satuan'] ?? '')
                );

                $price = CsvValueNormalizer::pricePerBaseUnit(
                    (float) ($row['harga_per_satuan'] ?? 0),
                    (float) $converted['factor']
                );

                BahanBaku::updateOrCreate(
                    ['nama_normalisasi' => $normalizedName],
                    [
                        'nama' => $nama,
                        'kode_pemasok' => !empty($row['kode']) ? trim($row['kode']) : null,
                        'satuan_dasar' => $converted['base_unit'],
                        'jumlah_stok' => $converted['quantity'],
                        'stok_minimum' => 0,
                        'harga_per_satuan_dasar' => $price,
                        'tanggal_pembaruan_harga_pemasok' => now()->toDateString(),
                    ]
                );

                $normalizedBahan[] = [
                    'kode' => $row['kode'] ?? '',
                    'nama' => $nama,
                    'nama_normalisasi' => $normalizedName,
                    'stok_awal' => $converted['quantity'],
                    'satuan_dasar' => $converted['base_unit'],
                    'harga_per_satuan_dasar' => $price,
                ];

                $report['bahan_count']++;
            }

            $this->line('[2/3] Menyimpan menu...');

            $menuMap = [];

            foreach ($menuRows as $row) {
                $namaMenu = trim($row['nama_menu'] ?? '');
                $menu = Menu::updateOrCreate(
                    ['nama' => $namaMenu],
                    [
                        'kategori' => trim($row['kategori'] ?? ''),
                        'harga_jual' => (float) ($row['harga_jual'] ?? 0),
                        'status_aktif' => true,
                        'resep_lengkap' => false,
                    ]
                );

                $kodeMenu = trim($row['kode'] ?? '');
                $menuMap[$kodeMenu] = $menu;

                $normalizedMenu[] = [
                    'kode' => $kodeMenu,
                    'nama' => $namaMenu,
                    'kategori' => trim($row['kategori'] ?? ''),
                    'harga_jual' => (float) ($row['harga_jual'] ?? 0),
                ];

                $report['menu_count']++;
            }

            $this->line('[3/3] Menyimpan detail resep...');

            $menuRecipeCount = [];
            $incompleteMenus = [];
            $lineNumber = 1;

            foreach ($resepRows as $row) {
                $lineNumber++;

                $kodeMenu = trim($row['kode_menu'] ?? '');
                $namaBahanRaw = trim($row['nama_bahan'] ?? '');
                $takaranRaw = (float) ($row['takaran'] ?? 0);
                $satuanRaw = trim($row['satuan'] ?? '');

                $menu = $menuMap[$kodeMenu] ?? null;

                if (!$menu) {
                    $report['skipped_rows'][] = [
                        'nama_file' => 'resep.csv',
                        'nomor_baris' => $lineNumber,
                        'kode_menu' => $kodeMenu,
                        'nama_bahan' => $namaBahanRaw,
                        'alasan' => 'Kode menu tidak ditemukan pada menu.csv.',
                    ];
                    continue;
                }

                $normalizedName = CsvValueNormalizer::normalizeName($namaBahanRaw);
                $resolvedName = CsvValueNormalizer::resolveAlias($normalizedName);

                $bahan = BahanBaku::query()
                    ->where('nama_normalisasi', $resolvedName)
                    ->first();

                if (!$bahan) {
                    $incompleteMenus[$menu->id] = true;

                    $report['skipped_rows'][] = [
                        'nama_file' => 'resep.csv',
                        'nomor_baris' => $lineNumber,
                        'kode_menu' => $kodeMenu,
                        'nama_bahan' => $namaBahanRaw,
                        'alasan' => 'Bahan baku tidak ditemukan pada data bahan.csv.',
                    ];

                    $normalizedResep[] = [
                        'kode_menu' => $kodeMenu,
                        'nama_bahan_asli' => $namaBahanRaw,
                        'nama_bahan_normalisasi' => $resolvedName,
                        'takaran' => $takaranRaw,
                        'satuan_dasar' => $satuanRaw,
                        'status' => 'Dilewati: bahan tidak ditemukan',
                    ];

                    continue;
                }

                $converted = CsvValueNormalizer::toBaseUnit($takaranRaw, $satuanRaw);

                if ($converted['base_unit'] !== $bahan->satuan_dasar) {
                    $incompleteMenus[$menu->id] = true;

                    $report['skipped_rows'][] = [
                        'nama_file' => 'resep.csv',
                        'nomor_baris' => $lineNumber,
                        'kode_menu' => $kodeMenu,
                        'nama_bahan' => $namaBahanRaw,
                        'alasan' => 'Satuan resep tidak sesuai dengan satuan dasar bahan.',
                    ];

                    $normalizedResep[] = [
                        'kode_menu' => $kodeMenu,
                        'nama_bahan_asli' => $namaBahanRaw,
                        'nama_bahan_normalisasi' => $resolvedName,
                        'takaran' => $converted['quantity'],
                        'satuan_dasar' => $converted['base_unit'],
                        'status' => 'Dilewati: satuan tidak cocok',
                    ];

                    continue;
                }

                DetailResep::updateOrCreate(
                    [
                        'menu_id' => $menu->id,
                        'bahan_baku_id' => $bahan->id,
                    ],
                    [
                        'jumlah_per_porsi' => $converted['quantity'],
                    ]
                );

                $normalizedResep[] = [
                    'kode_menu' => $kodeMenu,
                    'nama_bahan_asli' => $namaBahanRaw,
                    'nama_bahan_normalisasi' => $resolvedName,
                    'takaran' => $converted['quantity'],
                    'satuan_dasar' => $converted['base_unit'],
                    'status' => 'Tersimpan',
                ];

                $menuRecipeCount[$menu->id] = ($menuRecipeCount[$menu->id] ?? 0) + 1;
                $report['resep_count']++;
            }

            foreach ($menuMap as $menu) {
                $hasRecipeItems = ($menuRecipeCount[$menu->id] ?? 0) > 0;
                $hasIncompleteItem = isset($incompleteMenus[$menu->id]);

                $menu->update([
                    'resep_lengkap' => $hasRecipeItems && !$hasIncompleteItem,
                ]);
            }
        });

        $this->writeCsv(
            $normalizedDir . DIRECTORY_SEPARATOR . 'bahan-normalized.csv',
            ['kode', 'nama', 'nama_normalisasi', 'stok_awal', 'satuan_dasar', 'harga_per_satuan_dasar'],
            $normalizedBahan
        );

        $this->writeCsv(
            $normalizedDir . DIRECTORY_SEPARATOR . 'menu-normalized.csv',
            ['kode', 'nama', 'kategori', 'harga_jual'],
            $normalizedMenu
        );

        $this->writeCsv(
            $normalizedDir . DIRECTORY_SEPARATOR . 'resep-normalized.csv',
            ['kode_menu', 'nama_bahan_asli', 'nama_bahan_normalisasi', 'takaran', 'satuan_dasar', 'status'],
            $normalizedResep
        );

        // Kolom "alasan" sama dengan key yang disimpan pada setiap baris laporan.
        $this->writeCsv(
            $reportsDir . DIRECTORY_SEPARATOR . 'import-report.csv',
            ['nama_file', 'nomor_baris', 'kode_menu', 'nama_bahan', 'alasan'],
            $report['skipped_rows']
        );

        $this->newLine();
        $this->info('Import CSV berhasil diselesaikan!');
        $this->table(
            ['Komponen', 'Jumlah tersimpan'],
            [
                ['Bahan baku', $report['bahan_count']],
                ['Menu', $report['menu_count']],
                ['Detail resep berhasil dipetakan', $report['resep_count']],
            ]
        );

        if ($report['skipped_rows'] !== []) {
            $this->warn('Beberapa baris resep dilewati. Periksa database/import/reports/import-report.csv.');
        }

        return Command::SUCCESS;
    }

    /**
     * Membaca file CSV menjadi array asosiatif.
     *
     * @return array<int, array<string, string>>
     */
    protected function readCsv(string $filePath): array
    {
        if (!is_file($filePath) || ($handle = fopen($filePath, 'r')) === false) {
            throw new RuntimeException('File CSV tidak dapat dibuka: ' . $filePath);
        }

        $rows = [];
        $header = null;

        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            if ($header === null) {
                if (isset($data[0])) {
                    $data[0] = preg_replace('/^\x{EF}\x{BB}\x{BF}/u', '', $data[0]);
                }

                $header = array_map('trim', $data);
                continue;
            }

            if (count($data) === count($header)) {
                $rows[] = array_combine($header, array_map('trim', $data));
            }
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Menulis data hasil normalisasi ke file CSV.
     *
     * @param array<int, string> $headers
     * @param array<int, array<string, mixed>> $rows
     */
    protected function writeCsv(string $filePath, array $headers, array $rows): void
    {
        $handle = fopen($filePath, 'w');

        if ($handle === false) {
            throw new RuntimeException('File laporan tidak dapat dibuat: ' . $filePath);
        }

        fputcsv($handle, $headers);

        foreach ($rows as $row) {
            $values = [];

            foreach ($headers as $header) {
                $values[] = $row[$header] ?? '';
            }

            fputcsv($handle, $values);
        }

        fclose($handle);
    }
}
