<?php

namespace Tests\Feature;

use App\Models\AkgStandard;
use App\Models\User;
use App\Services\AnthropometryService;
use App\Services\NutritionCalculatorService;
use Tests\TestCase;

class AkgPregnancyAndSodiumLogicTest extends TestCase
{
    public function test_pregnancy_akg_combines_base_woman_akg_plus_addition_and_disables_deficit_and_waist(): void
    {
        $hamilT2 = AkgStandard::where('kategori', 'LIKE', 'Hamil%')
            ->where('kelompok_umur', '14 - 27 minggu')
            ->firstOrFail();

        // Ibu hamil 25 th, TB 161.1 cm (BBI ~55 kg = BB acuan Perempuan 19-29 th -> factor ~1.0), BB hamil 68 kg
        $user = new User([
            'jenis_kelamin' => 'P',
            'umur_tahun' => 25,
            'berat_badan_kg' => 68.0,
            'tinggi_badan_cm' => 161.11,
            'lingkar_pinggang_cm' => 94.0,
        ]);

        $calc = new NutritionCalculatorService();
        $res = $calc->calculateMenu([
            ['kode_pangan' => 'AP0001', 'berat_g' => 150],
        ], $hamilT2->id, $user);

        $antro = $res['anthropometry'];
        $eval = $res['akg_evaluation'];

        $this->assertSame('hamil', $antro['akg_condition']);
        $this->assertSame('bbi_hamil', $antro['koreksi_metode']);
        $this->assertNull($antro['obesitas_sentral']);
        $this->assertFalse($antro['target_terapi']['berlaku']);
        $this->assertFalse($antro['target_terapi']['indikasi_penurunan_bb']);
        $this->assertNull($antro['target_terapi']['estimasi_energi_kkal']);

        // Perempuan 19-29 th (2250 kkal, P 60g, Na 1500mg, K 4700mg, Ca 1000mg, Fe 18mg, Vit C 75mg)
        // + Hamil T2 (+300 kkal, +10g P, +0 Na, +0 K, +200 Ca, +9 Fe, +10 Vit C)
        $this->assertEqualsWithDelta(2550.0, $eval['targets']['energi_kkal'], 1.5);
        $this->assertEqualsWithDelta(70.0, $eval['targets']['protein_total_g'], 0.2);
        $this->assertEquals(1500.0, $eval['targets']['natrium_mg']);
        $this->assertEquals(4700.0, $eval['targets']['kalium_mg']);
        $this->assertEquals(1200.0, $eval['targets']['kalsium_mg']);
        $this->assertEquals(27.0, $eval['targets']['besi_mg']);
        $this->assertEquals(85.0, $eval['targets']['vit_c_mg']);
        $this->assertStringContainsString('Perempuan (19 - 29 tahun) + Hamil (14 - 27 minggu)', $eval['label']);
    }

    public function test_lactation_akg_combines_base_woman_akg_by_age_plus_lactation_addition(): void
    {
        $menyusui1 = AkgStandard::where('kategori', 'LIKE', 'Menyusui%')
            ->where('kelompok_umur', '6 bulan pertama')
            ->firstOrFail();

        // Ibu menyusui 34 th -> basis Perempuan 30-49 th (BB 56 kg, E 2150, P 60, Na 1500, K 4700, Ca 1000, Fe 18, Vit C 75)
        // + Menyusui 6 bulan pertama (+330 E, +20 P, +0 Na, +400 K, +200 Ca, +0 Fe, +45 Vit C)
        $user = new User([
            'jenis_kelamin' => 'P',
            'umur_tahun' => 34,
            'berat_badan_kg' => 56.0,
            'tinggi_badan_cm' => 158.0,
        ]);

        $calc = new NutritionCalculatorService();
        $res = $calc->calculateMenu([
            ['kode_pangan' => 'AP0001', 'berat_g' => 150],
        ], $menyusui1->id, $user);

        $eval = $res['akg_evaluation'];
        $this->assertSame('menyusui', $res['anthropometry']['akg_condition']);
        $this->assertFalse($res['anthropometry']['target_terapi']['berlaku']);
        $this->assertEquals(2480.0, $eval['targets']['energi_kkal']);
        $this->assertEquals(80.0, $eval['targets']['protein_total_g']);
        $this->assertEquals(1500.0, $eval['targets']['natrium_mg']);
        $this->assertEquals(5100.0, $eval['targets']['kalium_mg']);
        $this->assertEquals(1200.0, $eval['targets']['kalsium_mg']);
        $this->assertEquals(18.0, $eval['targets']['besi_mg']);
        $this->assertEquals(120.0, $eval['targets']['vit_c_mg']);
        $this->assertStringContainsString('Perempuan (30 - 49 tahun) + Menyusui (6 bulan pertama)', $eval['label']);
    }

    public function test_sodium_and_micronutrients_are_not_distorted_by_body_weight_factor_and_low_sodium_is_safe(): void
    {
        $akgWoman = AkgStandard::where('kategori', 'Perempuan')
            ->where('kelompok_umur', '19 - 29 tahun')
            ->firstOrFail();

        // Perempuan bertubuh kecil (46 kg / 155 cm -> IMT 19.15 Normal -> factor = 46/55 = 0.8364)
        $petite = new User([
            'jenis_kelamin' => 'P',
            'umur_tahun' => 22,
            'berat_badan_kg' => 46.0,
            'tinggi_badan_cm' => 155.0,
        ]);

        $calc = new NutritionCalculatorService();
        $res = $calc->calculateMenu([
            ['kode_pangan' => 'AP0001', 'berat_g' => 100],
        ], $akgWoman->id, $petite);

        $eval = $res['akg_evaluation'];
        // Energi & Makro ikut factor < 1
        $this->assertLessThan(2250.0, $eval['targets']['energi_kkal']);
        // Natrium & Vitamin/Mineral tetap sesuai AKG standar umur/gender (tidak dipotong karena BB ringan!)
        $this->assertEquals(1500.0, $eval['targets']['natrium_mg']);
        $this->assertEquals(4700.0, $eval['targets']['kalium_mg']);
        $this->assertEquals(1000.0, $eval['targets']['kalsium_mg']);
        $this->assertEquals(18.0, $eval['targets']['besi_mg']);
        $this->assertEquals(75.0, $eval['targets']['vit_c_mg']);

        // Natrium rendah harus dilabeli "Aman", bukan "Kurang".
        $this->assertSame('Aman', $eval['adequacy_categories']['natrium_mg']['label']);
    }

    public function test_dbmp_matching_does_not_flag_fresh_chicken_meat_as_high_purine(): void
    {
        $akgMale = AkgStandard::where('kategori', 'Laki-laki')
            ->where('kelompok_umur', '19 - 29 tahun')
            ->firstOrFail();

        $calc = new NutritionCalculatorService();
        $freshChicken = $calc->calculateMenu([
            ['kode_pangan' => 'FR0005', 'berat_g' => 100], // Ayam, daging, segar
        ], $akgMale->id);

        $this->assertNotContains('Tinggi Purin', $freshChicken['items'][0]['flags']);

        $chickenLiver = $calc->calculateMenu([
            ['kode_pangan' => 'FR0007', 'berat_g' => 100], // Ayam, hati, segar
        ], $akgMale->id);

        $this->assertContains('Tinggi Purin', $chickenLiver['items'][0]['flags']);
    }

    public function test_balita_36_to_47_months_resolves_to_1_to_3_years_akg_group(): void
    {
        $svc = new AnthropometryService();
        $this->assertSame('1 - 3 tahun', $svc->resolveAkgForDemographics('L', 3, 36)?->kelompok_umur);
        $this->assertSame('1 - 3 tahun', $svc->resolveAkgForDemographics('P', 3, 47)?->kelompok_umur);
        $this->assertSame('4 - 6 tahun', $svc->resolveAkgForDemographics('L', 4, 48)?->kelompok_umur);
    }
}
