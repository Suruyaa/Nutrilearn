<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class IngestNutritionData extends Command
{
    protected $signature = 'nutrilearn:ingest {--fresh : Truncate nutrition tables before importing}';
    protected $description = 'Import TKPI, NutriSurvey (indo.fta), DBMP PERSAGI, and AKG Permenkes 2019 CSVs into MariaDB';

    public function handle(): int
    {
        $dataDir = database_path('data');
        if (!is_dir($dataDir)) {
            $this->error("Directory not found: {$dataDir}");
            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            DB::table('foods_tkpi')->truncate();
            DB::table('foods_nutrisurvey')->truncate();
            DB::table('dbmp_exchanges')->truncate();
            DB::table('akg_standards')->truncate();
        }

        $this->ingestTkpi("{$dataDir}/pangan_tkpi_master.csv");
        $this->ingestNutrisurvey("{$dataDir}/foods_nutrisurvey.csv");
        $this->ingestDbmp("{$dataDir}/dbmp_persagi.csv");
        $this->ingestAkg("{$dataDir}/akg_permenkes_2019.csv");

        $this->info('All nutrition datasets ingested cleanly into MariaDB.');
        return self::SUCCESS;
    }

    private function toFloat(?string $val): ?float
    {
        if ($val === null) {
            return null;
        }
        $val = trim($val);
        if ($val === '' || $val === '-') {
            return null;
        }
        // Normalize Indonesian comma decimal (e.g. "4,4" -> "4.4")
        $val = str_replace(',', '.', $val);
        return is_numeric($val) ? (float) $val : null;
    }

    private function readCsv(string $path): array
    {
        if (!file_exists($path)) {
            $this->warn("File skipped (not found): {$path}");
            return [];
        }

        $rows = [];
        if (($handle = fopen($path, 'r')) !== false) {
            $header = fgetcsv($handle);
            if (!$header) {
                fclose($handle);
                return [];
            }
            // Strip UTF-8 BOM from first header cell
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);

            while (($line = fgetcsv($handle)) !== false) {
                if (count($line) !== count($header)) {
                    continue;
                }
                $rows[] = array_combine($header, $line);
            }
            fclose($handle);
        }

        return $rows;
    }

    private function ingestTkpi(string $path): void
    {
        $rows = $this->readCsv($path);
        if (empty($rows)) {
            return;
        }

        $numericCols = [
            'bdd_persen', 'air_g', 'energi_kkal', 'protein_total_g', 'protein_hewani_g', 'protein_nabati_g',
            'lemak_g', 'karbohidrat_g', 'serat_g', 'abu_g', 'kalsium_mg', 'fosfor_mg', 'besi_mg',
            'magnesium_mg', 'natrium_mg', 'kalium_mg', 'tembaga_mg', 'seng_mg', 'selenium_mcg',
            'vit_a_mcg', 'retinol_mcg', 'beta_karoten_mcg', 'karoten_total_mcg',
            'thiamin_b1_mg', 'riboflavin_b2_mg', 'niasin_b3_mg', 'vit_c_mg',
            'folat_mcg', 'asam_folat_mcg', 'dfe_mcg', 'vit_b12_mcg', 'vit_d_mcg', 'vit_e_mg', 'vit_k_mcg',
        ];

        $batch = [];
        $count = 0;
        foreach ($rows as $r) {
            $kode = trim($r['kode_pangan'] ?? '');
            if ($kode === '' || $kode === 'NO.') {
                continue;
            }
            $record = [
                'kode_pangan' => $kode,
                'nama_pangan' => trim($r['nama_pangan'] ?? ''),
                'nama_latin' => trim($r['nama_latin'] ?? '') ?: null,
                'kelompok' => trim($r['kelompok'] ?? '') ?: null,
                'tipe_bahan' => trim($r['tipe_bahan'] ?? '') ?: null,
                'sumber_data' => trim($r['sumber_data'] ?? '') ?: null,
            ];
            foreach ($numericCols as $col) {
                $val = $this->toFloat($r[$col] ?? null);
                $record[$col] = ($col === 'bdd_persen' && $val === null) ? 100.0 : $val;
            }
            $batch[] = $record;
            $count++;

            if (count($batch) >= 250) {
                DB::table('foods_tkpi')->upsert($batch, ['kode_pangan']);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            DB::table('foods_tkpi')->upsert($batch, ['kode_pangan']);
        }
        $this->line("  [TKPI] Upserted {$count} records.");
    }

    private function ingestNutrisurvey(string $path): void
    {
        $rows = $this->readCsv($path);
        if (empty($rows)) {
            return;
        }

        $batch = [];
        $count = 0;
        foreach ($rows as $r) {
            $kode = trim($r['kode_ns'] ?? '');
            if ($kode === '') {
                continue;
            }
            $batch[] = [
                'kode_ns' => $kode,
                'nama_pangan' => trim($r['nama_pangan'] ?? ''),
                'energi_kkal' => $this->toFloat($r['energi_kkal'] ?? null),
                'air_g' => $this->toFloat($r['air_g'] ?? null),
                'protein_g' => $this->toFloat($r['protein_g'] ?? null),
                'lemak_g' => $this->toFloat($r['lemak_g'] ?? null),
                'karbohidrat_g' => $this->toFloat($r['karbohidrat_g'] ?? null),
                'tkpi_match_kode' => trim($r['tkpi_match_kode'] ?? '') ?: null,
            ];
            $count++;
            if (count($batch) >= 250) {
                DB::table('foods_nutrisurvey')->upsert($batch, ['kode_ns']);
                $batch = [];
            }
        }
        if (!empty($batch)) {
            DB::table('foods_nutrisurvey')->upsert($batch, ['kode_ns']);
        }
        $this->line("  [NutriSurvey indo.fta] Upserted {$count} records.");
    }

    private function ingestDbmp(string $path): void
    {
        $rows = $this->readCsv($path);
        if (empty($rows)) {
            return;
        }

        DB::table('dbmp_exchanges')->truncate();
        $batch = [];
        foreach ($rows as $r) {
            $batch[] = [
                'golongan' => trim($r['golongan'] ?? ''),
                'sub_golongan' => trim($r['sub_golongan'] ?? '') ?: null,
                'standar_kalori_kkal' => $this->toFloat($r['standar_kalori_kkal'] ?? '0') ?? 0,
                'standar_protein_g' => $this->toFloat($r['standar_protein_g'] ?? '0') ?? 0,
                'standar_lemak_g' => $this->toFloat($r['standar_lemak_g'] ?? '0') ?? 0,
                'standar_karbohidrat_g' => $this->toFloat($r['standar_karbohidrat_g'] ?? '0') ?? 0,
                'bahan_makanan' => trim($r['bahan_makanan'] ?? ''),
                'berat_g' => $this->toFloat($r['berat_g'] ?? null),
                'urt' => trim($r['urt'] ?? '') ?: null,
                'keterangan' => trim($r['keterangan'] ?? '') ?: null,
                'tinggi_natrium' => strtolower(trim($r['tinggi_natrium'] ?? '')) === 'true',
                'tinggi_kalium' => strtolower(trim($r['tinggi_kalium'] ?? '')) === 'true',
                'tinggi_purin' => strtolower(trim($r['tinggi_purin'] ?? '')) === 'true',
                'tinggi_kolesterol' => strtolower(trim($r['tinggi_kolesterol'] ?? '')) === 'true',
                'serat_level' => trim($r['serat_level'] ?? '') ?: null,
            ];
        }
        DB::table('dbmp_exchanges')->insert($batch);
        $this->line('  [DBMP PERSAGI] Inserted ' . count($batch) . ' records.');
    }

    private function ingestAkg(string $path): void
    {
        $rows = $this->readCsv($path);
        if (empty($rows)) {
            return;
        }

        DB::table('akg_standards')->truncate();
        $batch = [];
        foreach ($rows as $r) {
            $batch[] = [
                'kategori' => trim($r['Kategori'] ?? ''),
                'kelompok_umur' => trim($r['Kelompok Umur'] ?? ''),
                'berat_badan_kg' => $this->toFloat($r['BeratBadan (kg)'] ?? null),
                'tinggi_badan_cm' => $this->toFloat($r['TinggiBadan (cm)'] ?? null),
                'energi_kkal' => $this->toFloat($r['Energi (kkal)'] ?? null),
                'protein_g' => $this->toFloat($r['Protein (g)'] ?? null),
                'lemak_total_g' => $this->toFloat($r['LemakTotal (g)'] ?? null),
                'lemak_omega6_g' => $this->toFloat($r['LemakOmega 6 (g)'] ?? null),
                'lemak_omega3_g' => $this->toFloat($r['LemakOmega 3 (g)'] ?? null),
                'karbohidrat_g' => $this->toFloat($r['Karbohidrat (g)'] ?? null),
                'serat_g' => $this->toFloat($r['Serat (g)'] ?? null),
                'air_ml' => $this->toFloat($r['Air (ml)'] ?? null),
                'vit_a_re' => $this->toFloat($r['VitaminA (RE)'] ?? null),
                'vit_d_mcg' => $this->toFloat($r['VitaminD (μg)'] ?? null),
                'vit_e_mcg' => $this->toFloat($r['Vitamin E(α-tokoferol) (μg)'] ?? null),
                'vit_k_mcg' => $this->toFloat($r['Vitamin K(filokuinon) (μg)'] ?? null),
                'vit_b1_mg' => $this->toFloat($r['Vitamin B1(Tiamina) (mg)'] ?? null),
                'vit_b2_mg' => $this->toFloat($r['Vitamin B2(Riboflavin) (mg)'] ?? null),
                'vit_b3_mg' => $this->toFloat($r['Vitamin B3(Niasin) (mg)'] ?? null),
                'vit_b5_mg' => $this->toFloat($r['Vitamin B5(Pantotenat) (mg)'] ?? null),
                'vit_b6_mg' => $this->toFloat($r['Vitamin B6(Piridoksina) (mg)'] ?? null),
                'vit_b7_mcg' => $this->toFloat($r['Vitamin B7(Biotin) (μg)'] ?? null),
                'vit_b9_mcg' => $this->toFloat($r['Vitamin B9(Folat) (μg)'] ?? null),
                'vit_b12_mcg' => $this->toFloat($r['Vitamin B12(Kobalamin) (μg)'] ?? null),
                'kolin_mg' => $this->toFloat($r['Kolin(C5H14NO) (mg)'] ?? null),
                'vit_c_mg' => $this->toFloat($r['VitaminC (mg)'] ?? null),
                'kalsium_mg' => $this->toFloat($r['Kalsium(Ca) (mg)'] ?? null),
                'fosfor_mg' => $this->toFloat($r['Fosfor(P) (mg)'] ?? null),
                'magnesium_mg' => $this->toFloat($r['Magnesium(Mg) (mg)'] ?? null),
                'natrium_mg' => $this->toFloat($r['Natrium(Na) (mg)'] ?? null),
                'kalium_mg' => $this->toFloat($r['Kalium(K) (mg)'] ?? null),
                'mangan_mg' => $this->toFloat($r['Mangan(Mn) (mg)'] ?? null),
                'tembaga_mcg' => $this->toFloat($r['Tembaga(Cu) (μg)'] ?? null),
                'kromium_mcg' => $this->toFloat($r['Kromium(Cr) (μg)'] ?? null),
                'besi_mg' => $this->toFloat($r['Besi(Fe) (mg)'] ?? null),
                'iodium_mcg' => $this->toFloat($r['Iodium(I) (μg)'] ?? null),
                'seng_mg' => $this->toFloat($r['Seng(Zn) (mg)'] ?? null),
                'selenium_mcg' => $this->toFloat($r['Selenium(Se) (μg)'] ?? null),
                'fluor_mg' => $this->toFloat($r['Fluor(F) (mg)'] ?? null),
                'klor_mg' => $this->toFloat($r['Klor(Cl) (mg)'] ?? null),
            ];
        }
        DB::table('akg_standards')->insert($batch);
        $this->line('  [AKG Permenkes 2019] Inserted ' . count($batch) . ' records.');
    }
}
