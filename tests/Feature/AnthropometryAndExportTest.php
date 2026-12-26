<?php

namespace Tests\Feature;

use App\Models\AkgStandard;
use App\Models\User;
use App\Services\AnthropometryService;
use App\Services\NutritionCalculatorService;
use App\Services\SpssExcelExportService;
use Tests\TestCase;
use ZipArchive;

class AnthropometryAndExportTest extends TestCase
{
    public function test_anthropometry_service_classifies_imt_waist_bbi_and_adjusted_weight(): void
    {
        $svc = new AnthropometryService();
        $akgMale = new AkgStandard([
            'kategori' => 'Laki-laki',
            'kelompok_umur' => '19 - 29 tahun',
            'berat_badan_kg' => 60,
            'tinggi_badan_cm' => 168,
            'energi_kkal' => 2650,
        ]);

        $normalUser = new User([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 21,
            'berat_badan_kg' => 64,
            'tinggi_badan_cm' => 170,
            'lingkar_pinggang_cm' => 84,
        ]);
        $normalEval = $svc->evaluate($normalUser, $akgMale);
        $this->assertTrue($normalEval['has_profile']);
        $this->assertEquals(22.15, $normalEval['imt']);
        $this->assertEquals('Normal', $normalEval['imt_kategori']);
        $this->assertEquals(2, $normalEval['imt_kode']);
        $this->assertFalse($normalEval['obesitas_sentral']);
        $this->assertEquals(63.0, $normalEval['bbi_kg']);
        $this->assertEquals(64.0, $normalEval['bb_dasar_koreksi_kg']);
        $this->assertEquals(round(64 / 60, 4), $normalEval['correction_factor']);

        $obese2User = new User([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 24,
            'berat_badan_kg' => 95,
            'tinggi_badan_cm' => 170,
            'lingkar_pinggang_cm' => 102,
        ]);
        $obese2Eval = $svc->evaluate($obese2User, $akgMale);
        $this->assertEquals('Obesitas II', $obese2Eval['imt_kategori']);
        $this->assertEquals(5, $obese2Eval['imt_kode']);
        $this->assertTrue($obese2Eval['obesitas_sentral']);
        $this->assertEquals(1, $obese2Eval['obesitas_sentral_kode']);
        $this->assertEquals(71.0, $obese2Eval['bb_adjusted_kg']);
        $this->assertEquals(71.0, $obese2Eval['bb_dasar_koreksi_kg']);

        $macroBalance = $svc->evaluateMacroDistribution([
            'karbohidrat_pct' => 58.6,
            'protein_pct' => 15.5,
            'lemak_pct' => 25.9,
        ]);
        $this->assertEquals('Seimbang', $macroBalance['karbohidrat']['status']);
        $this->assertEquals('Berlebih', $macroBalance['protein']['status']);
        $this->assertEquals('Seimbang', $macroBalance['lemak']['status']);

        $fatAt30 = $svc->evaluateMacroDistribution([
            'karbohidrat_pct' => 55.0,
            'protein_pct' => 15.0,
            'lemak_pct' => 30.0,
        ]);
        $this->assertEquals('Berlebih', $fatAt30['lemak']['status']);
        $this->assertEquals('20-<30%', $fatAt30['lemak']['recommended']);
    }

    public function test_imt_classification_uses_raw_value_and_boundaries(): void
    {
        $svc = new AnthropometryService();
        $akg = $this->maleAkg();

        $cases = [
            // [berat kg, tinggi cm, expected category, expected code, expected displayed imt]
            [53.4, 170, 'BB Kurang', 1, 18.48],
            [53.5, 170, 'Normal', 2, 18.51],
            [66.4, 170, 'Normal', 2, 22.98],
            [66.47, 170, 'BB Lebih', 3, 23.0],
            [72.24, 170, 'BB Lebih', 3, 25.0],
            [72.25, 170, 'Obesitas I', 4, 25.0],
            [86.6, 170, 'Obesitas I', 4, 29.97],
            [86.8, 170, 'Obesitas II', 5, 30.03],
        ];

        foreach ($cases as [$bb, $tb, $expectedCategory, $expectedCode, $expectedDisplay]) {
            $user = new User([
                'jenis_kelamin' => 'L',
                'umur_tahun' => 25,
                'berat_badan_kg' => $bb,
                'tinggi_badan_cm' => $tb,
            ]);
            $eval = $svc->evaluate($user, $akg);
            $this->assertSame($expectedCategory, $eval['imt_kategori'], "BB {$bb} kg");
            $this->assertSame($expectedCode, $eval['imt_kode'], "BB {$bb} kg");
            $this->assertEquals($expectedDisplay, $eval['imt'], "BB {$bb} kg");
            $this->assertTrue($eval['klasifikasi_imt_berlaku']);
            $this->assertNotNull($eval['imt_mentah']);
        }
    }

    public function test_waist_cutoff_boundaries_for_adult_male_and_female(): void
    {
        $svc = new AnthropometryService();
        $akg = $this->maleAkg();

        $maleAt90 = new User([
            'jenis_kelamin' => 'L', 'umur_tahun' => 30,
            'berat_badan_kg' => 64, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 90,
        ]);
        $this->assertFalse($svc->evaluate($maleAt90, $akg)['obesitas_sentral']);

        $maleOver90 = new User([
            'jenis_kelamin' => 'L', 'umur_tahun' => 30,
            'berat_badan_kg' => 64, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 90.1,
        ]);
        $this->assertTrue($svc->evaluate($maleOver90, $akg)['obesitas_sentral']);

        $femaleAt80 = new User([
            'jenis_kelamin' => 'P', 'umur_tahun' => 30,
            'berat_badan_kg' => 55, 'tinggi_badan_cm' => 160, 'lingkar_pinggang_cm' => 80,
        ]);
        $this->assertFalse($svc->evaluate($femaleAt80, $akg)['obesitas_sentral']);

        $femaleOver80 = new User([
            'jenis_kelamin' => 'P', 'umur_tahun' => 30,
            'berat_badan_kg' => 55, 'tinggi_badan_cm' => 160, 'lingkar_pinggang_cm' => 80.1,
        ]);
        $this->assertTrue($svc->evaluate($femaleOver80, $akg)['obesitas_sentral']);
    }

    public function test_child_under_18_does_not_use_adult_classification_or_broca(): void
    {
        $svc = new AnthropometryService();
        $akgChild = new AkgStandard([
            'kategori' => 'Bayi / Anak',
            'kelompok_umur' => '7 - 9 tahun',
            'berat_badan_kg' => 27,
            'tinggi_badan_cm' => 130,
            'energi_kkal' => 1650,
        ]);

        $child = new User([
            'jenis_kelamin' => 'P',
            'umur_tahun' => 9,
            'berat_badan_kg' => 35,
            'tinggi_badan_cm' => 140,
            'lingkar_pinggang_cm' => 85,
        ]);
        $eval = $svc->evaluate($child, $akgChild);

        $this->assertSame('anak', $eval['umur_kelompok']);
        $this->assertTrue($eval['klasifikasi_imt_berlaku']);
        $this->assertFalse($eval['klasifikasi_dewasa_berlaku']);
        $this->assertSame('imt_u_who_2007', $eval['metode_klasifikasi']);
        $this->assertSame('Gizi Baik', $eval['imt_kategori']);
        $this->assertSame(9, $eval['imt_kode']);
        $this->assertSame('emerald', $eval['imt_badge_tone']);
        $this->assertEqualsWithDelta(0.81, $eval['imt_z_score'], 0.02);
        $this->assertNull($eval['bbi_kg']);
        $this->assertNull($eval['bb_adjusted_kg']);
        $this->assertNull($eval['obesitas_sentral']);
        $this->assertSame('berat_badan_aktual_anak', $eval['koreksi_metode']);
        $this->assertEquals(35.0, $eval['bb_dasar_koreksi_kg']);
        $this->assertEquals(round(35 / 27, 4), $eval['correction_factor']);
        $this->assertNotNull($eval['catatan_usia']);
        $this->assertStringContainsString('IMT/U', $eval['catatan_usia']);
        $this->assertFalse($eval['target_terapi']['berlaku']);
        $this->assertNull($eval['target_terapi']['defisit_kkal_per_hari']);
        $this->assertNull($eval['target_terapi']['estimasi_energi_kkal']);
    }

    public function test_child_under_five_uses_who_2006_indices_not_imt_u_or_broca(): void
    {
        $svc = new AnthropometryService();
        $akg = new AkgStandard([
            'kategori' => 'Bayi / Anak', 'kelompok_umur' => '4 - 6 tahun',
            'berat_badan_kg' => 19, 'energi_kkal' => 1400,
        ]);
        $child = new User([
            'jenis_kelamin' => 'L', 'umur_tahun' => 4, 'umur_bulan' => 48,
            'berat_badan_kg' => 18, 'tinggi_badan_cm' => 105,
        ]);
        $eval = $svc->evaluate($child, $akg);

        $this->assertSame('anak', $eval['umur_kelompok']);
        $this->assertSame(48, $eval['umur_bulan']);
        $this->assertFalse($eval['klasifikasi_imt_berlaku']);
        $this->assertFalse($eval['klasifikasi_dewasa_berlaku']);
        $this->assertTrue($eval['klasifikasi_balita_berlaku']);
        $this->assertSame('who_2006_balita', $eval['metode_klasifikasi']);
        $this->assertSame('Gizi Baik', $eval['imt_kategori']);
        $this->assertSame(14, $eval['imt_kode']);
        $this->assertNull($eval['imt_z_score']);
        $this->assertSame('TB/U', $eval['status_balita']['label_tb_u']);
        $this->assertSame('BB/TB', $eval['status_balita']['label_bb_tb']);
        $this->assertSame('Berat Badan Normal', $eval['status_balita']['bb_u']['kategori']);
        $this->assertSame('Normal', $eval['status_balita']['tb_u']['kategori']);
        $this->assertSame('Gizi Baik', $eval['status_balita']['bb_tb']['kategori']);
        $this->assertEqualsWithDelta(0.75, $eval['status_balita']['bb_u']['z_score'], 0.02);
        $this->assertEqualsWithDelta(0.40, $eval['status_balita']['tb_u']['z_score'], 0.02);
        $this->assertEqualsWithDelta(0.77, $eval['status_balita']['bb_tb']['z_score'], 0.02);
        $this->assertNull($eval['bbi_kg']);
        $this->assertNull($eval['bb_adjusted_kg']);
        $this->assertNull($eval['obesitas_sentral']);
        $this->assertSame('berat_badan_aktual_anak', $eval['koreksi_metode']);
        $this->assertFalse($eval['target_terapi']['berlaku']);
        $this->assertNull($eval['target_terapi']['estimasi_energi_kkal']);
        $this->assertStringContainsString('BB/U', $eval['catatan_usia']);

        // Balita di bawah 24 bulan memakai label PB/U dan BB/PB.
        $infant = new User([
            'jenis_kelamin' => 'P', 'umur_tahun' => 1, 'umur_bulan' => 12,
            'berat_badan_kg' => 8.9, 'tinggi_badan_cm' => 74,
        ]);
        $infantEval = $svc->evaluate($infant, new AkgStandard([
            'kategori' => 'Bayi / Anak', 'kelompok_umur' => '1 - 3 tahun',
            'berat_badan_kg' => 13, 'energi_kkal' => 1350,
        ]));
        $this->assertSame('PB/U', $infantEval['status_balita']['label_tb_u']);
        $this->assertSame('BB/PB', $infantEval['status_balita']['label_bb_tb']);
        $this->assertSame('Gizi Baik', $infantEval['imt_kategori']);
        $this->assertSame('Berat Badan Normal', $infantEval['status_balita']['bb_u']['kategori']);
        $this->assertSame('Normal', $infantEval['status_balita']['tb_u']['kategori']);
    }

    public function test_balita_who_2006_categories_follow_permenkes_cutoffs(): void
    {
        $svc = new AnthropometryService();

        // Laki-laki 48 bulan, PB/TB 105 cm: batas -3SD=13.198, -2SD=14.283, +1SD=18.362, +2SD=20.070, +3SD=22.000.
        $bbTbCases = [
            [13.1, 'Gizi Buruk', 1],
            [13.3, 'Gizi Kurang', 2],
            [16.0, 'Gizi Baik', 3],
            [19.0, 'Risiko Gizi Lebih', 4],
            [21.0, 'Gizi Lebih', 5],
            [23.0, 'Obesitas', 6],
        ];
        foreach ($bbTbCases as [$bb, $kategori, $kode]) {
            $status = $svc->classifyBalita('L', 48, $bb, 105);
            $this->assertNotNull($status);
            $this->assertSame($kategori, $status['bb_tb']['kategori'], "BB {$bb} kg");
            $this->assertSame($kode, $status['bb_tb']['kode'], "BB {$bb} kg");
        }

        // BB/U 48 bulan: batas -3SD=11.240, -2SD=12.713, +1SD=18.591.
        $bbUCases = [
            [10.0, 'Berat Badan Sangat Kurang', 1],
            [12.0, 'Berat Badan Kurang', 2],
            [16.0, 'Berat Badan Normal', 3],
            [20.0, 'Risiko Berat Badan Lebih', 4],
        ];
        foreach ($bbUCases as [$bb, $kategori, $kode]) {
            $status = $svc->classifyBalita('L', 48, $bb, 105);
            $this->assertSame($kategori, $status['bb_u']['kategori'], "BB {$bb} kg");
            $this->assertSame($kode, $status['bb_u']['kode'], "BB {$bb} kg");
        }

        // TB/U 48 bulan: batas -3SD=90.745, -2SD=94.939, +3SD=115.909.
        $tbUCases = [
            [88.0, 'Sangat Pendek', 1],
            [93.0, 'Pendek', 2],
            [103.0, 'Normal', 3],
            [118.0, 'Tinggi', 4],
        ];
        foreach ($tbUCases as [$tb, $kategori, $kode]) {
            $status = $svc->classifyBalita('L', 48, 16.0, $tb);
            $this->assertSame($kategori, $status['tb_u']['kategori'], "TB {$tb} cm");
            $this->assertSame($kode, $status['tb_u']['kode'], "TB {$tb} cm");
        }

        // Tinggi di luar rentang tabel BB/TB tidak dipaksa memakai batas tabel.
        $this->assertNull($svc->classifyBalita('L', 30, 14.0, 64.0));
    }

    public function test_balita_age_resolves_month_based_akg_group(): void
    {
        $svc = new AnthropometryService();

        $this->assertSame('0 - 5 bulan', $svc->resolveAkgForDemographics('L', 0, 3)?->kelompok_umur);
        $this->assertSame('6 - 11 bulan', $svc->resolveAkgForDemographics('L', 0, 8)?->kelompok_umur);
        $this->assertSame('1 - 3 tahun', $svc->resolveAkgForDemographics('L', 2, 24)?->kelompok_umur);
        $this->assertSame('4 - 6 tahun', $svc->resolveAkgForDemographics('L', 4, 48)?->kelompok_umur);
    }

    public function test_child_imt_u_categories_follow_permenkes_cutoffs(): void
    {
        $svc = new AnthropometryService();

        // Laki-laki 5 tahun (61 bulan): SD3neg=12.118, SD2neg=13.031, +1SD=16.645, +2SD=18.259.
        $this->assertSame('Gizi Buruk', $svc->classifyImtU('L', 5, 11.8)['kategori']);
        $this->assertSame('Gizi Kurang', $svc->classifyImtU('L', 5, 12.5)['kategori']);
        $this->assertSame('Gizi Baik', $svc->classifyImtU('L', 5, 15.0)['kategori']);
        $this->assertSame('Gizi Lebih', $svc->classifyImtU('L', 5, 17.0)['kategori']);
        $this->assertSame('Obesitas', $svc->classifyImtU('L', 5, 19.0)['kategori']);
    }

    public function test_older_adult_uses_actual_weight_for_overweight_band_and_gets_note(): void
    {
        $svc = new AnthropometryService();
        $akg = $this->maleAkg();

        // IMT 24.09 (BB Lebih) pada lansia: jangan diturunkan ke BBI.
        $lansia = new User([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 70,
            'berat_badan_kg' => 68,
            'tinggi_badan_cm' => 168,
        ]);
        $eval = $svc->evaluate($lansia, $akg);
        $this->assertSame('lansia', $eval['umur_kelompok']);
        $this->assertSame('BB Lebih', $eval['imt_kategori']);
        $this->assertSame('berat_badan_aktual_lansia', $eval['koreksi_metode']);
        $this->assertEquals(68.0, $eval['bb_dasar_koreksi_kg']);
        $this->assertEquals(round(68 / 60, 4), $eval['correction_factor']);
        $this->assertNotNull($eval['catatan_usia']);
        $this->assertStringContainsString('65 tahun', $eval['catatan_usia']);

        // IMT 26.57 (Obesitas I) pada lansia tetap memakai BBI untuk estimasi AKG.
        $lansiaObese = new User([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 70,
            'berat_badan_kg' => 75,
            'tinggi_badan_cm' => 168,
        ]);
        $eval2 = $svc->evaluate($lansiaObese, $akg);
        $this->assertSame('Obesitas I', $eval2['imt_kategori']);
        $this->assertEquals(61.2, $eval2['bbi_kg']);
        $this->assertSame('bbi_broca', $eval2['koreksi_metode']);
    }

    public function test_therapy_target_is_separate_from_corrected_akg_estimate(): void
    {
        $svc = new AnthropometryService();
        $akg = $this->maleAkg();
        $obese = new User([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 24,
            'berat_badan_kg' => 95,
            'tinggi_badan_cm' => 170,
            'lingkar_pinggang_cm' => 102,
        ]);

        $eval = $svc->evaluate($obese, $akg);
        $this->assertSame('Obesitas II', $eval['imt_kategori']);
        $this->assertEquals(1.1833, $eval['correction_factor']);
        $this->assertEquals(3135.7, $eval['estimasi_energi_akg_kkal']);
        $this->assertTrue($eval['target_terapi']['berlaku']);
        $this->assertTrue($eval['target_terapi']['indikasi_penurunan_bb']);
        $this->assertEquals(500, $eval['target_terapi']['defisit_kkal_per_hari']);
        $this->assertEquals(30, $eval['target_terapi']['lemak_maks_persen']);
        $this->assertEquals(2635.7, $eval['target_terapi']['estimasi_energi_kkal']);
        $this->assertLessThan($eval['estimasi_energi_akg_kkal'], $eval['target_terapi']['estimasi_energi_kkal']);
        $this->assertEquals('BB adjusted', $eval['target_terapi']['rule_of_thumb']['dasar']);
        $this->assertEquals(1420.0, $eval['target_terapi']['rule_of_thumb']['min_kkal']);
        $this->assertEquals(2130.0, $eval['target_terapi']['rule_of_thumb']['max_kkal']);
        $this->assertStringContainsString('bukan target defisit', $this->menuSummary($obese, $akg)['akg_evaluation']['catatan']);

        $summary = $this->menuSummary($obese, $akg);
        $this->assertEquals(3135.7, $summary['akg_evaluation']['targets']['energi_kkal']);
        $this->assertEquals(2635.7, $summary['akg_evaluation']['target_terapi']['estimasi_energi_kkal']);

        // BB Lebih 23-24,9 tanpa obesitas sentral belum rutin diindikasikan.
        $overweightNoWaist = new User([
            'jenis_kelamin' => 'L', 'umur_tahun' => 24,
            'berat_badan_kg' => 69, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 85,
        ]);
        $noIndication = $svc->evaluate($overweightNoWaist, $akg);
        $this->assertSame('BB Lebih', $noIndication['imt_kategori']);
        $this->assertFalse($noIndication['target_terapi']['indikasi_penurunan_bb']);
        $this->assertNull($noIndication['target_terapi']['estimasi_energi_kkal']);

        // BB Lebih dengan obesitas sentral memenuhi indikasi KMK.
        $overweightCentral = new User([
            'jenis_kelamin' => 'L', 'umur_tahun' => 24,
            'berat_badan_kg' => 69, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 95,
        ]);
        $indicated = $svc->evaluate($overweightCentral, $akg);
        $this->assertTrue($indicated['target_terapi']['indikasi_penurunan_bb']);
        $this->assertNotNull($indicated['target_terapi']['estimasi_energi_kkal']);
    }

    public function test_frontend_imt_preview_matches_backend_for_boundary_child_and_obesity_cases(): void
    {
        $node = trim((string) shell_exec('command -v node 2>/dev/null'));
        if ($node === '') {
            $this->markTestSkipped('Node.js tidak tersedia untuk uji paritas frontend-backend.');
        }

        $svc = new AnthropometryService();
        $akg = $this->maleAkg();
        $akgPayload = [
            'kategori' => 'Laki-laki',
            'kelompok_umur' => '19 - 29 tahun',
            'berat_badan_kg' => 60,
            'energi_kkal' => 2650,
            'protein_g' => 65,
            'lemak_total_g' => 75,
            'karbohidrat_g' => 430,
            'natrium_mg' => 1500,
        ];

        $cases = [
            ['jenis_kelamin' => 'L', 'umur_tahun' => 25, 'berat_badan_kg' => 72.24, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 85],
            ['jenis_kelamin' => 'L', 'umur_tahun' => 25, 'berat_badan_kg' => 72.25, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 85],
            ['jenis_kelamin' => 'L', 'umur_tahun' => 24, 'berat_badan_kg' => 95, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 102],
            ['jenis_kelamin' => 'L', 'umur_tahun' => 70, 'berat_badan_kg' => 68, 'tinggi_badan_cm' => 168, 'lingkar_pinggang_cm' => 86],
            ['jenis_kelamin' => 'L', 'umur_tahun' => 24, 'berat_badan_kg' => 69, 'tinggi_badan_cm' => 170, 'lingkar_pinggang_cm' => 95],
        ];

        $script = 'const fs = require("fs"), vm = require("vm");'
            . 'const code = fs.readFileSync(process.argv[1], "utf8");'
            . 'const sandbox = { window: {}, Math, Number, String };'
            . 'sandbox.globalThis = sandbox;'
            . 'vm.runInNewContext(code, sandbox);'
            . 'const payload = JSON.parse(process.argv[2]);'
            . 'const out = payload.cases.map(c => sandbox.window.computeImtPreview(c.form, payload.akg));'
            . 'process.stdout.write(JSON.stringify(out));';

        $payload = json_encode([
            'akg' => $akgPayload,
            'cases' => array_map(fn ($c) => ['form' => $c], $cases),
        ]);

        $cmd = escapeshellarg($node) . ' -e ' . escapeshellarg($script) . ' '
            . escapeshellarg(base_path('public/js/imt-preview.js')) . ' '
            . escapeshellarg($payload);
        $raw = shell_exec($cmd);
        $previews = json_decode((string) $raw, true);
        $this->assertIsArray($previews, 'Output Node tidak valid: ' . (string) $raw);
        $this->assertCount(count($cases), $previews);

        foreach ($cases as $idx => $form) {
            $user = new User($form);
            $backend = $svc->evaluate($user, $akg);
            $frontend = $previews[$idx];

            $this->assertTrue($frontend['valid']);
            $this->assertEqualsWithDelta($backend['imt'], $frontend['imt'], 0.0001, "IMT case {$idx}");
            $this->assertSame($backend['imt_kategori'], $frontend['kategori'], "Kategori case {$idx}");
            $this->assertSame($backend['imt_kode'], $frontend['kategoriKode'], "Kode case {$idx}");
            $this->assertEqualsWithDelta($backend['correction_factor'], $frontend['factor'], 0.00001, "Faktor case {$idx}");
            $this->assertEqualsWithDelta($backend['bb_dasar_koreksi_kg'], $frontend['refWeight'], 0.0001, "BB dasar case {$idx}");
            $this->assertSame($backend['koreksi_metode'], $frontend['koreksiMetode'], "Metode case {$idx}");
            $this->assertEqualsWithDelta(
                $backend['estimasi_energi_akg_kkal'],
                $frontend['estimasiEnergiAkg'],
                0.05,
                "Estimasi energi case {$idx}"
            );
            $this->assertSame($backend['target_terapi']['indikasi_penurunan_bb'], $frontend['indikasiTerapi'], "Indikasi case {$idx}");
            $this->assertEqualsWithDelta(
                $backend['target_terapi']['estimasi_energi_kkal'],
                $frontend['targetTerapiEnergi'],
                0.05,
                "Energi terapi case {$idx}"
            );
            $this->assertEqualsWithDelta(
                $backend['target_terapi']['target_turun_bb_kg_6bulan']['min'] ?? 0,
                $frontend['targetTurunKg']['min'],
                0.01,
                "Target turun min case {$idx}"
            );
        }

        // Kasus anak juga harus sama-sama tidak memakai klasifikasi dewasa/Broca.
        $childForm = [
            'jenis_kelamin' => 'P', 'umur_tahun' => 9,
            'berat_badan_kg' => 35, 'tinggi_badan_cm' => 140, 'lingkar_pinggang_cm' => 85,
        ];
        $childAkg = new AkgStandard([
            'kategori' => 'Bayi / Anak', 'kelompok_umur' => '7 - 9 tahun',
            'berat_badan_kg' => 27, 'energi_kkal' => 1650,
            'protein_g' => 40, 'lemak_total_g' => 55, 'karbohidrat_g' => 250, 'natrium_mg' => 1200,
        ]);
        $childPayload = json_encode([
            'akg' => [
                'kategori' => 'Bayi / Anak', 'kelompok_umur' => '7 - 9 tahun',
                'berat_badan_kg' => 27, 'energi_kkal' => 1650,
                'protein_g' => 40, 'lemak_total_g' => 55, 'karbohidrat_g' => 250, 'natrium_mg' => 1200,
            ],
            'cases' => [['form' => $childForm]],
        ]);
        $childRaw = shell_exec(escapeshellarg($node) . ' -e ' . escapeshellarg($script) . ' '
            . escapeshellarg(base_path('public/js/imt-preview.js')) . ' ' . escapeshellarg($childPayload));
        $childFrontend = json_decode((string) $childRaw, true)[0];
        $childBackend = $svc->evaluate(new User($childForm), $childAkg);
        $this->assertSame($childBackend['imt_kategori'], $childFrontend['kategori']);
        $this->assertSame(9, $childFrontend['kategoriKode']);
        $this->assertSame('imt_u_who_2007', $childFrontend['metodeKlasifikasi']);
        $this->assertFalse($childFrontend['klasifikasiDewasaBerlaku']);
        $this->assertEqualsWithDelta($childBackend['imt_z_score'], $childFrontend['imtZScore'], 0.01);
        $this->assertNull($childFrontend['bbi']);
        $this->assertSame('berat_badan_aktual_anak', $childFrontend['koreksiMetode']);
        $this->assertEqualsWithDelta($childBackend['correction_factor'], $childFrontend['factor'], 0.00001);
        $this->assertFalse($childFrontend['indikasiTerapi']);
        $this->assertNull($childFrontend['targetTerapiEnergi']);
    }

    public function test_frontend_imt_preview_matches_backend_for_balita_cases(): void
    {
        $node = trim((string) shell_exec('command -v node 2>/dev/null'));
        if ($node === '') {
            $this->markTestSkipped('Node.js tidak tersedia untuk uji paritas frontend-backend.');
        }

        $svc = new AnthropometryService();
        $cases = [
            ['jenis_kelamin' => 'L', 'umur_tahun' => 4, 'umur_bulan' => 48, 'berat_badan_kg' => 18, 'tinggi_badan_cm' => 105],
            ['jenis_kelamin' => 'P', 'umur_tahun' => 1, 'umur_bulan' => 12, 'berat_badan_kg' => 8.9, 'tinggi_badan_cm' => 74],
            ['jenis_kelamin' => 'L', 'umur_tahun' => 0, 'umur_bulan' => 8, 'berat_badan_kg' => 8.5, 'tinggi_badan_cm' => 70],
            ['jenis_kelamin' => 'L', 'umur_tahun' => 4, 'umur_bulan' => 48, 'berat_badan_kg' => 23, 'tinggi_badan_cm' => 105],
        ];

        $akg = new AkgStandard([
            'kategori' => 'Bayi / Anak', 'kelompok_umur' => '4 - 6 tahun',
            'berat_badan_kg' => 19, 'energi_kkal' => 1400,
            'protein_g' => 25, 'lemak_total_g' => 50, 'karbohidrat_g' => 220, 'natrium_mg' => 900,
        ]);
        $akgPayload = [
            'kategori' => 'Bayi / Anak', 'kelompok_umur' => '4 - 6 tahun',
            'berat_badan_kg' => 19, 'energi_kkal' => 1400,
            'protein_g' => 25, 'lemak_total_g' => 50, 'karbohidrat_g' => 220, 'natrium_mg' => 900,
        ];

        $script = 'const fs = require("fs"), vm = require("vm");'
            . 'const code = fs.readFileSync(process.argv[1], "utf8");'
            . 'const sandbox = { window: {}, Math, Number, String };'
            . 'sandbox.globalThis = sandbox;'
            . 'vm.runInNewContext(code, sandbox);'
            . 'const payload = JSON.parse(process.argv[2]);'
            . 'const out = payload.cases.map(c => sandbox.window.computeImtPreview(c.form, payload.akg));'
            . 'process.stdout.write(JSON.stringify(out));';

        $payload = json_encode([
            'akg' => $akgPayload,
            'cases' => array_map(fn ($c) => ['form' => $c], $cases),
        ]);

        $raw = shell_exec(escapeshellarg($node) . ' -e ' . escapeshellarg($script) . ' '
            . escapeshellarg(base_path('public/js/imt-preview.js')) . ' ' . escapeshellarg($payload));
        $previews = json_decode((string) $raw, true);
        $this->assertIsArray($previews, 'Output Node tidak valid: ' . (string) $raw);
        $this->assertCount(count($cases), $previews);

        foreach ($cases as $idx => $form) {
            $backend = $svc->evaluate(new User($form), $akg);
            $frontend = $previews[$idx];

            $this->assertTrue($frontend['valid']);
            $this->assertSame('who_2006_balita', $frontend['metodeKlasifikasi'], "Metode case {$idx}");
            $this->assertTrue($frontend['klasifikasiBalitaBerlaku'], "Balita berlaku case {$idx}");
            $this->assertFalse($frontend['klasifikasiDewasaBerlaku'], "Dewasa tidak berlaku case {$idx}");
            $this->assertFalse($frontend['klasifikasiBerlaku'], "IMT dewasa tidak berlaku case {$idx}");
            $this->assertSame($backend['umur_bulan'], $frontend['umurBulan'], "Umur bulan case {$idx}");
            $this->assertSame($backend['imt_kategori'], $frontend['kategori'], "Kategori case {$idx}");
            $this->assertSame($backend['imt_kode'], $frontend['kategoriKode'], "Kode case {$idx}");
            $this->assertNull($frontend['imtZScore']);
            $this->assertNull($frontend['bbi']);
            $this->assertSame('berat_badan_aktual_anak', $frontend['koreksiMetode']);
            $this->assertFalse($frontend['indikasiTerapi']);
            $this->assertNull($frontend['targetTerapiEnergi']);

            $bStatus = $backend['status_balita'];
            $fStatus = $frontend['statusBalita'];
            $this->assertSame($bStatus['label_tb_u'], $fStatus['label_tb_u'], "Label TB/U case {$idx}");
            $this->assertSame($bStatus['label_bb_tb'], $fStatus['label_bb_tb'], "Label BB/TB case {$idx}");
            foreach (['bb_u', 'tb_u', 'bb_tb'] as $key) {
                $this->assertSame($bStatus[$key]['kategori'], $fStatus[$key]['kategori'], "{$key} kategori case {$idx}");
                $this->assertSame($bStatus[$key]['kode'], $fStatus[$key]['kode'], "{$key} kode case {$idx}");
                $this->assertEqualsWithDelta($bStatus[$key]['z_score'], $fStatus[$key]['z_score'], 0.001, "{$key} z case {$idx}");
            }
        }
    }

    private function maleAkg(): AkgStandard
    {
        return new AkgStandard([
            'kategori' => 'Laki-laki',
            'kelompok_umur' => '19 - 29 tahun',
            'berat_badan_kg' => 60,
            'tinggi_badan_cm' => 168,
            'energi_kkal' => 2650,
            'protein_g' => 65,
            'lemak_total_g' => 75,
            'karbohidrat_g' => 430,
            'serat_g' => 37,
            'natrium_mg' => 1500,
            'kalium_mg' => 4700,
            'kalsium_mg' => 1000,
            'besi_mg' => 9,
            'vit_c_mg' => 90,
        ]);
    }

    private function menuSummary(User $user, AkgStandard $akg): array
    {
        return (new NutritionCalculatorService())->summarizeLoggedItems([], $akg, $user);
    }

    public function test_excel_builder_produces_valid_multisheet_ooxml_with_numeric_cells(): void
    {
        $exporter = new SpssExcelExportService(
            new NutritionCalculatorService(),
            new AnthropometryService()
        );

        $path = $exporter->buildWorkbook([
            [
                'name' => 'Data_Responden',
                'headers' => ['NIM', 'Nama', 'IMT', 'Kategori_IMT_Kode', 'Total_Energi_kkal'],
                'rows' => [
                    ['23050879', 'Budi Santoso', 22.15, 2, 1850.5],
                ],
            ],
            [
                'name' => 'Data_PerLog',
                'headers' => ['Log_ID', 'Energi_kkal'],
                'rows' => [[1, 685.2]],
            ],
            [
                'name' => 'Kamus_Variabel',
                'headers' => ['Nama_Variabel', 'Label'],
                'rows' => [['IMT', 'Indeks Massa Tubuh']],
            ],
        ]);

        try {
            $entries = $this->readZipEntries($path);

            $this->assertArrayHasKey('xl/workbook.xml', $entries);
            $workbookXml = $entries['xl/workbook.xml'];
            $this->assertStringContainsString('Data_Responden', $workbookXml);
            $this->assertStringContainsString('Data_PerLog', $workbookXml);
            $this->assertStringContainsString('Kamus_Variabel', $workbookXml);

            $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $entries);
            $sheet1Xml = $entries['xl/worksheets/sheet1.xml'];
            $parsed = simplexml_load_string($sheet1Xml);
            $this->assertNotFalse($parsed);
            $this->assertStringContainsString('<v>22.15</v>', $sheet1Xml);
            $this->assertStringContainsString('<v>1850.5</v>', $sheet1Xml);
        } finally {
            @unlink($path);
        }
    }

    /**
     * @return array<string, string>
     */
    private function readZipEntries(string $path): array
    {
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($path) === true);
            $entries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                $entries[$name] = (string) $zip->getFromIndex($i);
            }
            $zip->close();

            return $entries;
        }

        $raw = (string) file_get_contents($path);
        $entries = [];
        $offset = 0;
        $len = strlen($raw);

        while ($offset + 30 <= $len) {
            $sig = unpack('V', substr($raw, $offset, 4))[1];
            if ($sig !== 0x04034b50) {
                break;
            }
            $hdr = unpack('vver/vflag/vmethod/vtime/vdate/Vcrc/Vcomp/Vuncomp/vnameLen/vextraLen', substr($raw, $offset + 4, 26));
            $nameStart = $offset + 30;
            $name = substr($raw, $nameStart, $hdr['nameLen']);
            $dataStart = $nameStart + $hdr['nameLen'] + $hdr['extraLen'];
            $payload = substr($raw, $dataStart, $hdr['comp']);
            $content = $hdr['method'] === 8 ? (string) gzinflate($payload) : $payload;
            $this->assertSame($hdr['uncomp'], strlen($content));
            $this->assertSame($hdr['crc'] & 0xFFFFFFFF, crc32($content) & 0xFFFFFFFF);
            $entries[$name] = $content;
            $offset = $dataStart + $hdr['comp'];
        }

        return $entries;
    }

    public function test_anthropometry_and_excel_export_endpoints_and_rbac(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $dosen = User::where('email', 'dosen@uym.ac.id')->firstOrFail();

        $this->actingAs($mhs)->postJson('/api/profile/anthropometry', [
            'jenis_kelamin' => 'L',
            'umur_tahun' => 21,
            'berat_badan_kg' => 64,
            'tinggi_badan_cm' => 170,
            'lingkar_pinggang_cm' => 84,
        ])->assertOk()
            ->assertJsonPath('saved', true)
            ->assertJsonPath('anthropometry.imt', 22.15)
            ->assertJsonPath('anthropometry.imt_kategori', 'Normal');

        $this->actingAs($mhs)->get('/api/menu/logs/export-xlsx')->assertOk();
        $this->actingAs($mhs)->get('/api/dosen/recap/export-xlsx')->assertStatus(403);
        $this->actingAs($mhs)->get("/api/dosen/recap/{$mhs->id}/export-xlsx")->assertStatus(403);

        $this->actingAs($dosen)->get('/api/dosen/recap/export-xlsx')->assertOk();
        $this->actingAs($dosen)->get("/api/dosen/recap/{$mhs->id}/export-xlsx")->assertOk();
    }

    public function test_excel_export_columns_align_with_new_separated_therapy_fields(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $mhs->update([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 24,
            'berat_badan_kg' => 95,
            'tinggi_badan_cm' => 170,
            'lingkar_pinggang_cm' => 102,
        ]);

        $exporter = new SpssExcelExportService(
            new NutritionCalculatorService(),
            new AnthropometryService()
        );
        $path = $exporter->exportSingleStudent($mhs->fresh());

        try {
            $entries = $this->readZipEntries($path);
            $sheet1 = $entries['xl/worksheets/sheet1.xml'];
            $headers = $this->xlsxRowValues($sheet1, 1);
            $data = $this->xlsxRowValues($sheet1, 2);
            $byHeader = [];
            foreach ($headers as $col => $header) {
                $byHeader[$header] = $data[$col] ?? null;
            }

            $this->assertSame('', $byHeader['Umur_Bulan'] ?? '');
            $this->assertSame('Dewasa Muda (18-39 tahun)', $byHeader['Kelompok_Umur']);
            $this->assertEquals(2, $byHeader['Kelompok_Umur_Kode']);
            $this->assertSame('Obesitas II', $byHeader['Kategori_IMT']);
            $this->assertEquals(5, $byHeader['Kategori_IMT_Kode']);
            $this->assertSame('asia_pasifik_dewasa', $byHeader['Metode_Klasifikasi_IMT']);
            $this->assertSame('', $byHeader['IMT_ZScore'] ?? '');
            $this->assertSame('bb_adjusted', $byHeader['Metode_Koreksi_BB']);
            $this->assertEquals(1, $byHeader['Indikasi_Terapi_BB_Kode']);
            $this->assertEquals(2635.7, $byHeader['Target_Terapi_Energi_kkal']);
            $this->assertEquals(1420, $byHeader['RuleOfThumb_Min_kkal']);
            $this->assertEquals(2130, $byHeader['RuleOfThumb_Max_kkal']);
            $this->assertStringContainsString('bukan ketetapan KMK 509/2025', $entries['xl/worksheets/sheet3.xml']);
        } finally {
            @unlink($path);
        }
    }

    public function test_excel_export_includes_child_imt_u_zscore_and_blank_adult_fields(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $original = $mhs->only(['jenis_kelamin', 'umur_tahun', 'berat_badan_kg', 'tinggi_badan_cm', 'lingkar_pinggang_cm']);
        $mhs->update([
            'jenis_kelamin' => 'P',
            'umur_tahun' => 9,
            'berat_badan_kg' => 35,
            'tinggi_badan_cm' => 140,
            'lingkar_pinggang_cm' => 70,
        ]);

        $exporter = new SpssExcelExportService(
            new NutritionCalculatorService(),
            new AnthropometryService()
        );

        $path = null;
        try {
            $path = $exporter->exportSingleStudent($mhs->fresh());
            $entries = $this->readZipEntries($path);
            $sheet1 = $entries['xl/worksheets/sheet1.xml'];
            $headers = $this->xlsxRowValues($sheet1, 1);
            $data = $this->xlsxRowValues($sheet1, 2);
            $byHeader = [];
            foreach ($headers as $col => $header) {
                $byHeader[$header] = $data[$col] ?? null;
            }

            $this->assertSame('', $byHeader['Umur_Bulan'] ?? '');
            $this->assertSame('Anak/Remaja (<18 tahun)', $byHeader['Kelompok_Umur']);
            $this->assertEquals(1, $byHeader['Kelompok_Umur_Kode']);
            $this->assertSame('Gizi Baik', $byHeader['Kategori_IMT']);
            $this->assertSame('', $byHeader['BB_U_Kategori'] ?? '');
            $this->assertSame('', $byHeader['TB_U_Kategori'] ?? '');
            $this->assertSame('', $byHeader['BB_TB_Kategori'] ?? '');
            $this->assertEquals(9, $byHeader['Kategori_IMT_Kode']);
            $this->assertSame('imt_u_who_2007', $byHeader['Metode_Klasifikasi_IMT']);
            $this->assertEqualsWithDelta(0.81, (float) $byHeader['IMT_ZScore'], 0.02);
            $this->assertSame('', $byHeader['BBI_kg'] ?? '');
            $this->assertSame('', $byHeader['BB_Adjusted_kg'] ?? '');
            $this->assertSame('berat_badan_aktual_anak', $byHeader['Metode_Koreksi_BB']);
            $this->assertSame('', $byHeader['Indikasi_Terapi_BB_Kode'] ?? '');
            $this->assertSame('', $byHeader['Obesitas_Sentral_Kode'] ?? '');
            $this->assertStringContainsString('IMT/U', $entries['xl/worksheets/sheet3.xml']);
        } finally {
            if ($path !== null) {
                @unlink($path);
            }
            $mhs->update($original);
        }
    }

    public function test_excel_export_includes_balita_who_2006_columns(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $original = $mhs->only(['jenis_kelamin', 'umur_tahun', 'umur_bulan', 'berat_badan_kg', 'tinggi_badan_cm', 'lingkar_pinggang_cm']);
        $mhs->update([
            'jenis_kelamin' => 'L',
            'umur_tahun' => 4,
            'umur_bulan' => 48,
            'berat_badan_kg' => 18,
            'tinggi_badan_cm' => 105,
            'lingkar_pinggang_cm' => null,
        ]);

        $exporter = new SpssExcelExportService(
            new NutritionCalculatorService(),
            new AnthropometryService()
        );

        $path = null;
        try {
            $path = $exporter->exportSingleStudent($mhs->fresh());
            $entries = $this->readZipEntries($path);
            $sheet1 = $entries['xl/worksheets/sheet1.xml'];
            $headers = $this->xlsxRowValues($sheet1, 1);
            $data = $this->xlsxRowValues($sheet1, 2);
            $byHeader = [];
            foreach ($headers as $col => $header) {
                $byHeader[$header] = $data[$col] ?? null;
            }

            $this->assertEquals(48, $byHeader['Umur_Bulan']);
            $this->assertSame('Anak/Remaja (<18 tahun)', $byHeader['Kelompok_Umur']);
            $this->assertSame('who_2006_balita', $byHeader['Metode_Klasifikasi_IMT']);
            $this->assertSame('Gizi Baik', $byHeader['Kategori_IMT']);
            $this->assertEquals(14, $byHeader['Kategori_IMT_Kode']);
            $this->assertSame('', $byHeader['IMT_ZScore'] ?? '');
            $this->assertSame('Berat Badan Normal', $byHeader['BB_U_Kategori']);
            $this->assertEquals(3, $byHeader['BB_U_Kode']);
            $this->assertEqualsWithDelta(0.75, (float) $byHeader['BB_U_ZScore'], 0.02);
            $this->assertSame('Normal', $byHeader['TB_U_Kategori']);
            $this->assertEquals(3, $byHeader['TB_U_Kode']);
            $this->assertSame('Gizi Baik', $byHeader['BB_TB_Kategori']);
            $this->assertEquals(3, $byHeader['BB_TB_Kode']);
            $this->assertSame('', $byHeader['BBI_kg'] ?? '');
            $this->assertSame('', $byHeader['BB_Adjusted_kg'] ?? '');
            $this->assertSame('', $byHeader['Indikasi_Terapi_BB_Kode'] ?? '');
            $this->assertSame('', $byHeader['Obesitas_Sentral_Kode'] ?? '');
        } finally {
            if ($path !== null) {
                @unlink($path);
            }
            $mhs->update($original);
        }
    }

    public function test_anthropometry_endpoint_requires_umur_bulan_for_child_under_five(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $original = $mhs->only(['jenis_kelamin', 'umur_tahun', 'umur_bulan', 'berat_badan_kg', 'tinggi_badan_cm', 'lingkar_pinggang_cm', 'akg_standard_id']);

        try {
            $this->actingAs($mhs)->postJson('/api/profile/anthropometry', [
                'jenis_kelamin' => 'L',
                'umur_tahun' => 2,
                'berat_badan_kg' => 12,
                'tinggi_badan_cm' => 88,
            ])->assertStatus(422)
                ->assertJsonValidationErrors('umur_bulan');

            $this->actingAs($mhs)->postJson('/api/profile/anthropometry', [
                'jenis_kelamin' => 'L',
                'umur_tahun' => 0,
                'umur_bulan' => 8,
                'berat_badan_kg' => 8.5,
                'tinggi_badan_cm' => 70,
            ])->assertOk()
                ->assertJsonPath('saved', true)
                ->assertJsonPath('anthropometry.umur_bulan', 8)
                ->assertJsonPath('anthropometry.umur_tahun', 0)
                ->assertJsonPath('anthropometry.metode_klasifikasi', 'who_2006_balita')
                ->assertJsonPath('anthropometry.klasifikasi_balita_berlaku', true);

            $fresh = $mhs->fresh();
            $this->assertSame(0, $fresh->umur_tahun);
            $this->assertSame(8, $fresh->umur_bulan);

            // Untuk usia >=5 tahun, umur_bulan dikosongkan.
            $this->actingAs($mhs)->postJson('/api/profile/anthropometry', [
                'jenis_kelamin' => 'L',
                'umur_tahun' => 21,
                'umur_bulan' => 8,
                'berat_badan_kg' => 64,
                'tinggi_badan_cm' => 170,
            ])->assertOk()
                ->assertJsonPath('anthropometry.umur_bulan', null)
                ->assertJsonPath('anthropometry.umur_tahun', 21);
        } finally {
            $mhs->update($original);
        }
    }

    /**
     * @return array<string, string>
     */
    private function xlsxRowValues(string $sheetXml, int $rowNumber): array
    {
        $dom = new \DOMDocument();
        $this->assertTrue($dom->loadXML($sheetXml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $row = $xpath->query("//m:sheetData/m:row[@r='{$rowNumber}']")->item(0);
        $this->assertNotNull($row, "Baris {$rowNumber} tidak ditemukan");

        $values = [];
        foreach ($xpath->query('m:c', $row) as $cell) {
            /** @var \DOMElement $cell */
            $col = preg_replace('/\d+/', '', $cell->getAttribute('r'));
            if ($cell->getAttribute('t') === 'inlineStr') {
                $t = $xpath->query('m:is/m:t', $cell)->item(0);
                $values[$col] = $t ? $t->textContent : '';
            } else {
                $v = $xpath->query('m:v', $cell)->item(0);
                $values[$col] = $v ? $v->textContent : '';
            }
        }

        return $values;
    }
}
