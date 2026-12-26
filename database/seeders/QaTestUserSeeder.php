<?php

namespace Database\Seeders;

use App\Models\AkgStandard;
use App\Models\MealLog;
use App\Models\User;
use App\Services\NutritionCalculatorService;
use Illuminate\Database\Seeder;

class QaTestUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) env('QA_TEST_PASSWORD', 'QaTest!2026');
        $defaultAkg = AkgStandard::where('kategori', 'Laki-laki')
            ->where('kelompok_umur', '19 - 29 tahun')
            ->first();

        $accounts = [
            [
                'username' => 'qa_mhs01',
                'name' => 'QA Mahasiswa Testing',
                'email' => 'qa.mahasiswa@uym.ac.id',
                'role' => 'mahasiswa',
                'prodi' => 'Ilmu Gizi',
                'jenis_kelamin' => 'L',
                'umur_tahun' => 22,
                'berat_badan_kg' => 72.0,
                'tinggi_badan_cm' => 172.0,
                'lingkar_pinggang_cm' => 84.0,
                'akg_standard_id' => $defaultAkg?->id,
                'skip_guided_tour' => true,
            ],
            [
                'username' => 'qa_dosen01',
                'name' => 'QA Dosen Testing',
                'email' => 'qa.dosen@uym.ac.id',
                'role' => 'dosen',
                'prodi' => 'Ilmu Gizi',
                'skip_guided_tour' => true,
            ],
            [
                'username' => 'qa_admin01',
                'name' => 'QA Admin Testing',
                'email' => 'qa.admin@uym.ac.id',
                'role' => 'admin',
                'prodi' => 'Ilmu Gizi',
                'skip_guided_tour' => true,
            ],
            [
                'username' => 'qa_mhs_tour',
                'name' => 'QA Mahasiswa Uji Tour',
                'email' => 'qa.tour@uym.ac.id',
                'role' => 'mahasiswa',
                'prodi' => 'Ilmu Gizi',
                'skip_guided_tour' => false,
            ],
        ];

        $qaStudent = null;

        foreach ($accounts as $acc) {
            $skipTour = (bool) $acc['skip_guided_tour'];
            $user = User::updateOrCreate(
                ['email' => $acc['email']],
                array_merge($acc, [
                    'auth_provider' => 'local',
                    'password' => $password,
                ])
            );

            if ($skipTour) {
                $updates = ['skip_guided_tour' => true];
                if ($user->onboarding_completed_at === null) {
                    $updates['onboarding_completed_at'] = now();
                }
                if ($user->compose_tour_completed_at === null) {
                    $updates['compose_tour_completed_at'] = now();
                }
                $user->forceFill($updates)->save();
            } else {
                // Akun khusus uji tour selalu siap menampilkan guided tour.
                $user->forceFill([
                    'skip_guided_tour' => false,
                    'onboarding_completed_at' => null,
                    'compose_tour_completed_at' => null,
                ])->save();
            }

            if ($acc['username'] === 'qa_mhs01') {
                $qaStudent = $user;
            }
        }

        if ($qaStudent && $qaStudent->mealLogs()->count() === 0) {
            $this->seedSampleLogs($qaStudent, $defaultAkg?->id);
        }
    }

    private function seedSampleLogs(User $student, ?int $akgId): void
    {
        $calculator = app(NutritionCalculatorService::class);
        $today = now()->toDateString();

        $sampleLogs = [
            [
                'log_date' => $today,
                'meal_type' => 'pagi',
                'dish_name' => 'Nasi + Telur Dadar',
                'source' => 'manual',
                'items' => [
                    ['kode_pangan' => 'AP0001', 'berat_g' => 150, 'urt_label' => '1 piring sedang'],
                    ['kode_pangan' => 'HP0001', 'berat_g' => 60, 'urt_label' => '1 butir'],
                ],
            ],
            [
                'log_date' => $today,
                'meal_type' => 'siang',
                'dish_name' => 'Sate Ayam Madura dengan Lontong',
                'source' => 'scan',
                'items' => [
                    ['kode_pangan' => 'FP0128', 'berat_g' => 90, 'urt_label' => '6 tusuk'],
                    ['kode_pangan' => 'AP0368', 'berat_g' => 100, 'urt_label' => '1 buah'],
                    ['kode_pangan' => 'CP0012', 'berat_g' => 30, 'urt_label' => '2 sdm bumbu kacang'],
                    ['kode_pangan' => 'NP0005', 'berat_g' => 15, 'urt_label' => '1 sdm'],
                ],
            ],
        ];

        foreach ($sampleLogs as $entry) {
            $calc = $calculator->calculateMenu($entry['items'], $akgId, $student);
            if (empty($calc['items'])) {
                continue;
            }

            $log = MealLog::create([
                'user_id' => $student->id,
                'session_key' => 'user_' . $student->id,
                'akg_standard_id' => $akgId,
                'log_date' => $entry['log_date'],
                'meal_type' => $entry['meal_type'],
                'dish_name' => $entry['dish_name'],
                'source' => $entry['source'],
            ]);

            foreach ($calc['items'] as $item) {
                $n = $item['nutrients'];
                $log->items()->create([
                    'kode_pangan' => $item['kode_pangan'],
                    'nama_pangan' => $item['nama_pangan'],
                    'berat_g' => $item['berat_g'],
                    'urt_label' => $item['urt_label'],
                    'energi_kkal' => $n['energi_kkal'] ?? 0,
                    'protein_g' => $n['protein_total_g'] ?? 0,
                    'lemak_g' => $n['lemak_g'] ?? 0,
                    'karbohidrat_g' => $n['karbohidrat_g'] ?? 0,
                    'serat_g' => $n['serat_g'] ?? 0,
                    'natrium_mg' => $n['natrium_mg'] ?? 0,
                    'kalium_mg' => $n['kalium_mg'] ?? 0,
                    'micronutrients_json' => $n,
                ]);
            }
        }
    }
}
