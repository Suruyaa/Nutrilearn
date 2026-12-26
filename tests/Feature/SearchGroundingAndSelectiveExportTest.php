<?php

namespace Tests\Feature;

use App\Models\AkgStandard;
use App\Models\FoodTkpi;
use App\Models\MealLog;
use App\Models\User;
use Database\Seeders\QaTestUserSeeder;
use SimpleXMLElement;
use Tests\TestCase;
use ZipArchive;

class SearchGroundingAndSelectiveExportTest extends TestCase
{
    public function test_food_search_does_not_match_daging_ayam_or_sapi_to_ham(): void
    {
        $ayam = FoodTkpi::search('Daging ayam', 5);
        $this->assertNotEmpty($ayam);
        $firstAyam = mb_strtolower($ayam->first()->nama_pangan);
        $this->assertStringContainsString('ayam', $firstAyam);
        $this->assertStringContainsString('daging', $firstAyam);
        $this->assertNotSame('ham', $firstAyam);

        $sapi = FoodTkpi::search('Daging sapi', 5);
        $this->assertNotEmpty($sapi);
        $firstSapi = mb_strtolower($sapi->first()->nama_pangan);
        $this->assertStringContainsString('sapi', $firstSapi);
        $this->assertNotSame('ham', $firstSapi);

        $kacang = FoodTkpi::search('Kacang tanah', 5);
        $this->assertNotEmpty($kacang);
        $this->assertStringStartsWith('kacang tanah,', mb_strtolower($kacang->first()->nama_pangan));

        // Pencarian frasa multi-kata ("sate ayam") hanya menampilkan hasil yang memuat kedua kata,
        // tidak ikut menarik "Mie ayam", "Sate Bandeng", atau "Ayam, hati, segar".
        $sateAyam = FoodTkpi::search('sate ayam', 15);
        $this->assertCount(1, $sateAyam);
        $this->assertSame('Sate ayam', $sateAyam->first()->nama_pangan);

        // Fallback tetap bekerja jika kata tambahan tidak ada di TKPI (mis. "sate ayam madura").
        $sateMadura = FoodTkpi::search('sate ayam madura', 5);
        $this->assertNotEmpty($sateMadura);
        $this->assertSame('Sate ayam', $sateMadura->first()->nama_pangan);
    }

    public function test_mahasiswa_can_view_own_log_detail_and_export_selected_logs_only(): void
    {
        $akg = AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->firstOrFail();

        $student = User::create([
            'username' => 'test_sel_mhs',
            'name' => 'Mahasiswa Uji Selektif',
            'email' => 'test.selektif@uym.ac.id',
            'password' => 'secret123',
            'role' => 'mahasiswa',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'local',
            'akg_standard_id' => $akg->id,
            'jenis_kelamin' => 'L',
            'umur_tahun' => 22,
            'berat_badan_kg' => 68.0,
            'tinggi_badan_cm' => 170.0,
        ]);

        $other = User::create([
            'username' => 'test_sel_other',
            'name' => 'Mahasiswa Lain',
            'email' => 'test.other@uym.ac.id',
            'password' => 'secret123',
            'role' => 'mahasiswa',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'local',
            'akg_standard_id' => $akg->id,
        ]);

        try {
            $log1 = $this->createLog($student, $akg->id, 'pagi', 'Sarapan Uji', 'AP0001', 'Nasi', 150, 270);
            $log2 = $this->createLog($student, $akg->id, 'siang', 'Siang Uji', 'FP0128', 'Ayam, daging, bakar', 100, 250);
            $otherLog = $this->createLog($other, $akg->id, 'malam', 'Log Orang Lain', 'AP0001', 'Nasi', 100, 180);

            // 1. Mahasiswa bisa melihat detail log pribadinya
            $detailRes = $this->actingAs($student)->getJson('/api/menu/logs/detail');
            $detailRes->assertOk()
                ->assertJsonPath('student.id', $student->id)
                ->assertJsonCount(2, 'logs');

            // 2. Ekspor hanya 1 log terpilih
            $singleRes = $this->actingAs($student)->get('/api/menu/logs/export-xlsx?log_ids=' . $log2->id);
            $singleRes->assertOk();
            $filePath = $singleRes->baseResponse->getFile()->getPathname();
            $perLogIds = $this->extractPerLogIds($filePath);
            $this->assertSame([(string) $log2->id], $perLogIds);

            // 3. Ekspor semua log (tanpa log_ids)
            $allRes = $this->actingAs($student)->get('/api/menu/logs/export-xlsx');
            $allRes->assertOk();
            $allFilePath = $allRes->baseResponse->getFile()->getPathname();
            $allIds = $this->extractPerLogIds($allFilePath);
            sort($allIds);
            $expected = [(string) $log1->id, (string) $log2->id];
            sort($expected);
            $this->assertSame($expected, $allIds);

            // 4. Tidak bisa mengekspor log milik user lain (anti-IDOR)
            $idorRes = $this->actingAs($student)->get('/api/menu/logs/export-xlsx?log_ids=' . $otherLog->id);
            $idorRes->assertStatus(422);
        } finally {
            MealLog::whereIn('user_id', [$student->id, $other->id])->delete();
            User::whereIn('id', [$student->id, $other->id])->delete();
        }
    }

    public function test_qa_seeder_creates_tour_exempt_student_with_sample_logs(): void
    {
        $this->seed(QaTestUserSeeder::class);

        $qa = User::where('email', 'qa.mahasiswa@uym.ac.id')->first();
        $this->assertNotNull($qa);
        $this->assertFalse($qa->needsOnboarding());
        $this->assertGreaterThanOrEqual(2, $qa->mealLogs()->count());
    }

    private function createLog(
        User $user,
        int $akgId,
        string $mealType,
        string $dishName,
        string $kode,
        string $nama,
        float $berat,
        float $energi
    ): MealLog {
        $log = MealLog::create([
            'user_id' => $user->id,
            'session_key' => 'user_' . $user->id,
            'akg_standard_id' => $akgId,
            'log_date' => now()->toDateString(),
            'meal_type' => $mealType,
            'dish_name' => $dishName,
            'source' => 'manual',
        ]);

        $log->items()->create([
            'kode_pangan' => $kode,
            'nama_pangan' => $nama,
            'berat_g' => $berat,
            'energi_kkal' => $energi,
            'protein_g' => 10,
            'lemak_g' => 5,
            'karbohidrat_g' => 30,
            'serat_g' => 2,
            'natrium_mg' => 120,
            'kalium_mg' => 200,
            'micronutrients_json' => [
                'energi_kkal' => $energi,
                'protein_total_g' => 10,
                'lemak_g' => 5,
                'karbohidrat_g' => 30,
                'serat_g' => 2,
                'natrium_mg' => 120,
                'kalium_mg' => 200,
            ],
        ]);

        return $log;
    }

    /**
     * @return string[]
     */
    private function extractPerLogIds(string $xlsxPath): array
    {
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($xlsxPath) === true);
        $xmlContent = $zip->getFromName('xl/worksheets/sheet2.xml');
        $zip->close();
        $this->assertIsString($xmlContent);

        $xml = new SimpleXMLElement($xmlContent);
        $xml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rows = $xml->xpath('//s:sheetData/s:row');
        $ids = [];
        foreach ($rows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $row->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $firstCell = $row->xpath('./s:c[1]/s:v');
            if (!empty($firstCell)) {
                $ids[] = (string) $firstCell[0];
            }
        }

        return $ids;
    }
}
