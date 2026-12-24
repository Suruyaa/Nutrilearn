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
}
