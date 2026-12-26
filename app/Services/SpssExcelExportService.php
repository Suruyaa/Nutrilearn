<?php

namespace App\Services;

use App\Models\AkgStandard;
use App\Models\MealLog;
use App\Models\User;
use RuntimeException;
use ZipArchive;

class SpssExcelExportService
{
    private const MEAL_TYPE_CODES = [
        'pagi' => 1,
        'siang' => 2,
        'malam' => 3,
        'selingan' => 4,
    ];

    private const SOURCE_CODES = [
        'manual' => 1,
        'scan' => 2,
    ];

    public function __construct(
        private readonly NutritionCalculatorService $calculator,
        private readonly AnthropometryService $anthropometry
    ) {}

    public function exportAllStudentsRecap(): string
    {
        $students = User::where('role', 'mahasiswa')
            ->with(['akgStandard', 'mealLogs.items'])
            ->orderBy('name')
            ->get();

        return $this->buildStudentsWorkbook($students);
    }

    /**
     * @param int[]|null $logIds
     */
    public function exportSingleStudent(User $student, ?array $logIds = null): string
    {
        $student->loadMissing(['akgStandard', 'mealLogs.items']);

        return $this->buildStudentsWorkbook(collect([$student]), $logIds);
    }

    /**
     * @param iterable<int, User> $students
     * @param int[]|null $onlyLogIds
     */
    private function buildStudentsWorkbook(iterable $students, ?array $onlyLogIds = null): string
    {
        $filteredLogIds = $onlyLogIds !== null
            ? array_values(array_unique(array_filter(array_map('intval', $onlyLogIds), fn (int $id) => $id > 0)))
            : null;
        $defaultAkg = AkgStandard::where('kategori', 'Laki-laki')
            ->where('kelompok_umur', '19 - 29 tahun')
            ->first();

        $respondentHeaders = [
            'NIM', 'Nama', 'Email', 'Jenis_Kelamin_Kode', 'Jenis_Kelamin', 'Umur_Thn', 'Umur_Bulan',
            'Kelompok_Umur', 'Kelompok_Umur_Kode',
            'BB_kg', 'TB_cm', 'Lingkar_Pinggang_cm', 'Obesitas_Sentral_Kode',
            'IMT', 'IMT_ZScore', 'BB_U_ZScore', 'BB_U_Kode', 'BB_U_Kategori',
            'TB_U_ZScore', 'TB_U_Kode', 'TB_U_Kategori', 'BB_TB_ZScore', 'BB_TB_Kode', 'BB_TB_Kategori',
            'Metode_Klasifikasi_IMT', 'Kategori_IMT_Kode', 'Kategori_IMT', 'BBI_kg', 'BB_Adjusted_kg', 'Metode_Koreksi_BB', 'Faktor_Koreksi_BB',
            'Profil_AKG', 'Jumlah_Log', 'Jumlah_Hari_Log',
            'Indikasi_Terapi_BB_Kode', 'Target_Terapi_Energi_kkal', 'RuleOfThumb_Min_kkal', 'RuleOfThumb_Max_kkal',
            'Target_Energi_kkal', 'Total_Energi_kkal', 'Rata_Harian_Energi_kkal', 'Persen_AKG_Energi', 'Status_Energi_Kode',
            'Target_Protein_g', 'Total_Protein_g', 'Persen_AKG_Protein', 'Status_Protein_Kode', 'Persen_Energi_Protein',
            'Target_Lemak_g', 'Total_Lemak_g', 'Persen_AKG_Lemak', 'Status_Lemak_Kode', 'Persen_Energi_Lemak',
            'Target_Karbo_g', 'Total_Karbo_g', 'Persen_AKG_Karbo', 'Status_Karbo_Kode', 'Persen_Energi_Karbo',
            'Total_Air_g', 'Total_Protein_Hewani_g', 'Total_Protein_Nabati_g',
            'Total_Serat_g', 'Persen_AKG_Serat',
            'Total_Natrium_mg', 'Persen_AKG_Natrium',
            'Total_Kalium_mg', 'Persen_AKG_Kalium', 'Rasio_Na_K',
            'Total_Kalsium_mg', 'Total_Fosfor_mg', 'Total_Besi_mg', 'Total_Magnesium_mg',
            'Total_Tembaga_mg', 'Total_Seng_mg', 'Total_Selenium_mcg',
            'Total_Vit_A_mcg', 'Total_Karoten_Total_mcg',
            'Total_Vit_B1_mg', 'Total_Vit_B2_mg', 'Total_Vit_B3_mg',
            'Total_Vit_C_mg', 'Total_Folat_mcg', 'Total_Vit_B12_mcg',
            'Total_Vit_D_mcg', 'Total_Vit_E_mg', 'Total_Vit_K_mcg',
        ];

        $perLogHeaders = [
            'Log_ID', 'NIM', 'Nama', 'Tanggal_Log', 'Waktu_Makan_Kode', 'Waktu_Makan',
            'Sumber_Kode', 'Nama_Hidangan', 'Daftar_Bahan', 'Total_Berat_g',
            'Energi_kkal', 'Persen_AKG_Energi', 'Air_g',
            'Protein_g', 'Persen_AKG_Protein', 'Persen_Energi_Protein',
            'Protein_Hewani_g', 'Protein_Nabati_g',
            'Lemak_g', 'Persen_AKG_Lemak', 'Persen_Energi_Lemak',
            'Karbohidrat_g', 'Persen_AKG_Karbo', 'Persen_Energi_Karbo',
            'Serat_g', 'Natrium_mg', 'Persen_AKG_Natrium', 'Kalium_mg', 'Rasio_Na_K',
            'Kalsium_mg', 'Fosfor_mg', 'Besi_mg', 'Magnesium_mg',
            'Tembaga_mg', 'Seng_mg', 'Selenium_mcg',
            'Vit_A_mcg', 'Karoten_Total_mcg',
            'Vit_B1_mg', 'Vit_B2_mg', 'Vit_B3_mg',
            'Vit_C_mg', 'Folat_mcg', 'Vit_B12_mcg',
            'Vit_D_mcg', 'Vit_E_mg', 'Vit_K_mcg',
        ];

        $respondentRows = [];
        $perLogRows = [];

        foreach ($students as $student) {
            $akg = $student->akgStandard;
            if (!$akg && $student->umur_tahun !== null) {
                $akg = $this->anthropometry->resolveAkgForDemographics(
                    $student->jenis_kelamin === 'P' ? 'P' : 'L',
                    (int) $student->umur_tahun,
                    $student->umur_bulan !== null ? (int) $student->umur_bulan : null
                );
            }
            $akg = $akg ?: $defaultAkg;
            $logs = $student->mealLogs;
            if ($filteredLogIds !== null) {
                $logs = $logs->whereIn('id', $filteredLogIds);
            }
            $logs = $logs->sortBy([
                ['log_date', 'asc'],
                ['created_at', 'asc'],
            ]);

            $allItems = $logs->flatMap(fn (MealLog $log) => $log->items);
            $summary = $this->calculator->summarizeLoggedItems($allItems, $akg, $student);
            $antro = $summary['anthropometry'];
            $totals = $summary['totals'];
            $targets = $summary['akg_evaluation']['targets'] ?? [];
            $pcts = $summary['akg_evaluation']['percentages'] ?? [];
            $adequacy = $summary['akg_evaluation']['adequacy_categories'] ?? [];
            $macroPct = $summary['macro_energy_percent'];

            $uniqueDays = $logs->pluck('log_date')->filter()->unique()->count();
            $dailyAvgEnergy = $uniqueDays > 0 ? round($totals['energi_kkal'] / $uniqueDays, 2) : 0.0;

            $dailyPctEnergy = ($uniqueDays > 0 && ($targets['energi_kkal'] ?? 0) > 0)
                ? round(($dailyAvgEnergy / $targets['energi_kkal']) * 100, 1)
                : ($pcts['energi_kkal'] ?? null);
            $dailyEnergyStatus = $uniqueDays > 0
                ? $this->anthropometry->classifyAdequacy($dailyPctEnergy)
                : ['code' => null];

            $therapy = $antro['target_terapi'] ?? [];
            $ruleOfThumb = $therapy['rule_of_thumb'] ?? null;
            $statusBalita = $antro['status_balita'] ?? null;
            $bbU = is_array($statusBalita['bb_u'] ?? null) ? $statusBalita['bb_u'] : [];
            $tbU = is_array($statusBalita['tb_u'] ?? null) ? $statusBalita['tb_u'] : [];
            $bbTb = is_array($statusBalita['bb_tb'] ?? null) ? $statusBalita['bb_tb'] : [];
            $imtClassApplicable = (bool) ($antro['klasifikasi_dewasa_berlaku'] ?? false);
            $therapyIndicationCode = $imtClassApplicable
                ? (!empty($therapy['indikasi_penurunan_bb']) ? 1 : 0)
                : null;

            $respondentRows[] = [
                $student->username ?: '',
                $student->name,
                $student->email,
                $antro['jenis_kelamin_kode'],
                $antro['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($antro['jenis_kelamin'] === 'P' ? 'Perempuan' : ''),
                $antro['umur_tahun'],
                $antro['umur_bulan'] ?? null,
                $antro['umur_kelompok_label'] ?? '',
                $this->ageGroupCode($antro['umur_kelompok'] ?? null),
                $antro['berat_badan_kg'],
                $antro['tinggi_badan_cm'],
                $antro['lingkar_pinggang_cm'],
                $antro['obesitas_sentral_kode'],
                $antro['imt'],
                $antro['imt_z_score'] ?? null,
                $bbU['z_score'] ?? null,
                $bbU['kode'] ?? null,
                $bbU['kategori'] ?? '',
                $tbU['z_score'] ?? null,
                $tbU['kode'] ?? null,
                $tbU['kategori'] ?? '',
                $bbTb['z_score'] ?? null,
                $bbTb['kode'] ?? null,
                $bbTb['kategori'] ?? '',
                $antro['metode_klasifikasi'] ?? '',
                $antro['imt_kode'],
                $antro['imt_kategori'] ?? '',
                $antro['bbi_kg'],
                $antro['bb_adjusted_kg'],
                $antro['koreksi_metode'] ?? '',
                $antro['correction_factor'],
                $summary['akg_evaluation']['label'] ?? '',
                $logs->count(),
                $uniqueDays,
                $therapyIndicationCode,
                $therapy['estimasi_energi_kkal'] ?? null,
                $ruleOfThumb['min_kkal'] ?? null,
                $ruleOfThumb['max_kkal'] ?? null,
                $targets['energi_kkal'] ?? null,
                $totals['energi_kkal'],
                $dailyAvgEnergy,
                $dailyPctEnergy,
                $dailyEnergyStatus['code'] ?? null,
                $targets['protein_total_g'] ?? null,
                $totals['protein_total_g'],
                $pcts['protein_total_g'] ?? null,
                $adequacy['protein_total_g']['code'] ?? null,
                $macroPct['protein_pct'],
                $targets['lemak_g'] ?? null,
                $totals['lemak_g'],
                $pcts['lemak_g'] ?? null,
                $adequacy['lemak_g']['code'] ?? null,
                $macroPct['lemak_pct'],
                $targets['karbohidrat_g'] ?? null,
                $totals['karbohidrat_g'],
                $pcts['karbohidrat_g'] ?? null,
                $adequacy['karbohidrat_g']['code'] ?? null,
                $macroPct['karbohidrat_pct'],
                $totals['air_g'],
                $totals['protein_hewani_g'],
                $totals['protein_nabati_g'],
                $totals['serat_g'],
                $pcts['serat_g'] ?? null,
                $totals['natrium_mg'],
                $pcts['natrium_mg'] ?? null,
                $totals['kalium_mg'],
                $pcts['kalium_mg'] ?? null,
                $summary['na_k_ratio'],
                $totals['kalsium_mg'],
                $totals['fosfor_mg'],
                $totals['besi_mg'],
                $totals['magnesium_mg'],
                $totals['tembaga_mg'],
                $totals['seng_mg'],
                $totals['selenium_mcg'],
                $totals['vit_a_mcg'],
                $totals['karoten_total_mcg'],
                $totals['thiamin_b1_mg'],
                $totals['riboflavin_b2_mg'],
                $totals['niasin_b3_mg'],
                $totals['vit_c_mg'],
                $totals['folat_mcg'],
                $totals['vit_b12_mcg'],
                $totals['vit_d_mcg'],
                $totals['vit_e_mg'],
                $totals['vit_k_mcg'],
            ];

            foreach ($logs as $log) {
                $logSummary = $this->calculator->summarizeLoggedItems($log->items, $akg, $student);
                $lt = $logSummary['totals'];
                $lp = $logSummary['akg_evaluation']['percentages'] ?? [];
                $lm = $logSummary['macro_energy_percent'];

                $ingredientsLabel = $log->items
                    ->map(fn ($it) => "{$it->nama_pangan} ({$it->berat_g}g)")
                    ->implode('; ');
                $totalWeight = round((float) $log->items->sum('berat_g'), 2);

                $perLogRows[] = [
                    $log->id,
                    $student->username ?: '',
                    $student->name,
                    (string) $log->log_date,
                    self::MEAL_TYPE_CODES[$log->meal_type] ?? null,
                    (string) $log->meal_type,
                    self::SOURCE_CODES[$log->source] ?? 1,
                    (string) ($log->dish_name ?? ''),
                    $ingredientsLabel,
                    $totalWeight,
                    $lt['energi_kkal'],
                    $lp['energi_kkal'] ?? null,
                    $lt['air_g'],
                    $lt['protein_total_g'],
                    $lp['protein_total_g'] ?? null,
                    $lm['protein_pct'],
                    $lt['protein_hewani_g'],
                    $lt['protein_nabati_g'],
                    $lt['lemak_g'],
                    $lp['lemak_g'] ?? null,
                    $lm['lemak_pct'],
                    $lt['karbohidrat_g'],
                    $lp['karbohidrat_g'] ?? null,
                    $lm['karbohidrat_pct'],
                    $lt['serat_g'],
                    $lt['natrium_mg'],
                    $lp['natrium_mg'] ?? null,
                    $lt['kalium_mg'],
                    $logSummary['na_k_ratio'],
                    $lt['kalsium_mg'],
                    $lt['fosfor_mg'],
                    $lt['besi_mg'],
                    $lt['magnesium_mg'],
                    $lt['tembaga_mg'],
                    $lt['seng_mg'],
                    $lt['selenium_mcg'],
                    $lt['vit_a_mcg'],
                    $lt['karoten_total_mcg'],
                    $lt['thiamin_b1_mg'],
                    $lt['riboflavin_b2_mg'],
                    $lt['niasin_b3_mg'],
                    $lt['vit_c_mg'],
                    $lt['folat_mcg'],
                    $lt['vit_b12_mcg'],
                    $lt['vit_d_mcg'],
                    $lt['vit_e_mg'],
                    $lt['vit_k_mcg'],
                ];
            }
        }

        $codebookHeaders = ['Nama_Variabel', 'Label', 'Tipe_Data', 'Keterangan_Kode'];
        $codebookRows = [
            ['Jenis_Kelamin_Kode', 'Jenis Kelamin', 'Nominal', '1 = Laki-laki; 2 = Perempuan'],
            ['Kelompok_Umur_Kode', 'Kelompok Umur', 'Ordinal', '1 = Anak/Remaja (<18 th); 2 = Dewasa Muda (18-39 th); 3 = Dewasa (40-64 th); 4 = Lansia (>=65 th)'],
            ['Umur_Bulan', 'Umur dalam Bulan', 'Scale', 'Total bulan untuk balita <5 th (0-59); kosong untuk >=5 th'],
            ['Obesitas_Sentral_Kode', 'Status Obesitas Sentral', 'Nominal', '0 = Normal; 1 = Obesitas Sentral (L > 90 cm, P > 80 cm); kosong untuk <18 th'],
            ['IMT', 'Indeks Massa Tubuh (kg/m2)', 'Scale', 'BB (kg) / (TB (m))^2; pembulatan 2 desimal untuk tampilan/ekspor'],
            ['Metode_Klasifikasi_IMT', 'Metode Klasifikasi IMT', 'Nominal', 'asia_pasifik_dewasa (>=18 th, KMK 509/2025 Tabel 3.1); imt_u_who_2007 (5-17 th, IMT/U WHO 2007/Permenkes 2/2020); who_2006_balita (<5 th, BB/U, PB/TB/U, BB/PB/TB WHO 2006/Permenkes 2/2020)'],
            ['IMT_ZScore', 'Z-score IMT/U', 'Scale', 'Z-score IMT menurut umur (WHO 2007) untuk usia 5-17 th; kosong untuk dewasa/lansia/balita'],
            ['BB_U_ZScore', 'Z-score BB/U', 'Scale', 'Z-score Berat Badan menurut Umur (WHO 2006/Permenkes 2/2020) untuk balita <5 th; kosong untuk >=5 th'],
            ['BB_U_Kode', 'Kategori BB/U', 'Ordinal', '1 = Berat Badan Sangat Kurang (<-3 SD); 2 = Berat Badan Kurang (-3 s.d. <-2 SD); 3 = Berat Badan Normal (-2 s.d. +1 SD); 4 = Risiko Berat Badan Lebih (>+1 SD)'],
            ['TB_U_ZScore', 'Z-score PB/U atau TB/U', 'Scale', 'Z-score Panjang/Tinggi Badan menurut Umur (WHO 2006/Permenkes 2/2020) untuk balita <5 th; PB/U <24 bln, TB/U 24-59 bln'],
            ['TB_U_Kode', 'Kategori PB/U atau TB/U', 'Ordinal', '1 = Sangat Pendek (<-3 SD); 2 = Pendek (-3 s.d. <-2 SD); 3 = Normal (-2 s.d. +3 SD); 4 = Tinggi (>+3 SD)'],
            ['BB_TB_ZScore', 'Z-score BB/PB atau BB/TB', 'Scale', 'Z-score Berat Badan menurut Panjang/Tinggi Badan (WHO 2006/Permenkes 2/2020) untuk balita <5 th; BB/PB <24 bln, BB/TB 24-59 bln'],
            ['BB_TB_Kode', 'Kategori BB/PB atau BB/TB', 'Ordinal', '1 = Gizi Buruk (<-3 SD); 2 = Gizi Kurang (-3 s.d. <-2 SD); 3 = Gizi Baik (-2 s.d. +1 SD); 4 = Risiko Gizi Lebih (>+1 s.d. +2 SD); 5 = Gizi Lebih (>+2 s.d. +3 SD); 6 = Obesitas (>+3 SD)'],
            ['Kategori_IMT_Kode', 'Kategori IMT atau Status Gizi Balita', 'Ordinal', 'Dewasa (KMK 509/2025 Tabel 3.1): 1 = BB Kurang (<18.5); 2 = Normal (18.5-22.9); 3 = BB Lebih (23.0-24.9); 4 = Obesitas I (25.0-29.9); 5 = Obesitas II (>=30.0). Anak 5-17 th (IMT/U Permenkes 2/2020): 7 = Gizi Buruk (<-3 SD); 8 = Gizi Kurang (-3 s.d. <-2 SD); 9 = Gizi Baik (-2 s.d. <=+1 SD); 10 = Gizi Lebih (>+1 s.d. <=+2 SD); 11 = Obesitas (>+2 SD). Balita <5 th (BB/PB atau BB/TB WHO 2006/Permenkes 2/2020): 12 = Gizi Buruk; 13 = Gizi Kurang; 14 = Gizi Baik; 15 = Risiko Gizi Lebih; 16 = Gizi Lebih; 17 = Obesitas; 6 = Perlu Penilaian (data acuan tidak tersedia)'],
            ['BBI_kg', 'Berat Badan Ideal (kg)', 'Scale', 'Rumus Broca modifikasi (rumus praktis, bukan ketetapan KMK 509/2025); kosong untuk <18 th'],
            ['BB_Adjusted_kg', 'Berat Badan Penyesuaian (kg)', 'Scale', 'BBI + 0.25 * (BB Aktual - BBI) (adaptasi praktis; KMK 509/2025 hanya menyebut istilah BB adjusted pada konteks klinis); kosong untuk <18 th'],
            ['Metode_Koreksi_BB', 'Metode Dasar Koreksi AKG', 'Nominal', 'aktual; bbi_broca; bb_adjusted; berat_badan_aktual_anak; berat_badan_aktual_lansia'],
            ['Faktor_Koreksi_BB', 'Faktor Koreksi Target AKG', 'Scale', 'Estimasi BB dasar koreksi / BB referensi tabel AKG; bukan target defisit terapi'],
            ['Indikasi_Terapi_BB_Kode', 'Indikasi Terapi Penurunan BB', 'Nominal', '0 = Tidak; 1 = Ya (IMT >=25 atau IMT 23-27.5 dengan obesitas sentral, usia dewasa/lansia); kosong = tidak berlaku (<18 th)'],
            ['Target_Terapi_Energi_kkal', 'Estimasi Energi Target Terapi (kkal)', 'Scale', 'Estimasi kebutuhan AKG terkoreksi - 500 kkal/hari bila memenuhi indikasi terapi penurunan BB (KMK 509/2025); bukan target harian umum'],
            ['RuleOfThumb_Min_kkal', 'Rule-of-Thumb Terapi Minimum (kkal)', 'Scale', '20 kkal/kg BB ideal (IMT 25-30) atau BB adjusted (IMT >30); hanya konteks klinis/rawat inap KMK 509/2025 hal. 73'],
            ['RuleOfThumb_Max_kkal', 'Rule-of-Thumb Terapi Maksimum (kkal)', 'Scale', '30 kkal/kg BB ideal (IMT 25-30) atau BB adjusted (IMT >30); hanya konteks klinis/rawat inap KMK 509/2025 hal. 73'],
            ['Target_Energi_kkal', 'Estimasi Target AKG Terkoreksi (kkal)', 'Scale', 'Estimasi kebutuhan AKG terkoreksi BB; bukan target defisit penurunan berat badan'],
            ['Status_Energi_Kode', 'Tingkat Kecukupan Energi', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Status_Protein_Kode', 'Tingkat Kecukupan Protein', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Status_Lemak_Kode', 'Tingkat Kecukupan Lemak', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Status_Karbo_Kode', 'Tingkat Kecukupan Karbohidrat', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Persen_Energi_Karbo', 'Proporsi Energi Karbohidrat (%)', 'Scale', 'Anjuran Pedoman Gizi Seimbang: 55-65%'],
            ['Persen_Energi_Protein', 'Proporsi Energi Protein (%)', 'Scale', 'Anjuran Pedoman Gizi Seimbang: 10-15%'],
            ['Persen_Energi_Lemak', 'Proporsi Energi Lemak (%)', 'Scale', 'Anjuran 20-<30%; restriksi terapi obesitas KMK 509/2025: <30% total kalori (30,0% dihitung berlebih)'],
            ['Waktu_Makan_Kode', 'Waktu Makan', 'Nominal', '1 = Pagi; 2 = Siang; 3 = Malam; 4 = Selingan'],
            ['Sumber_Kode', 'Sumber Input Log', 'Nominal', '1 = Manual (Menu Composer); 2 = Scan Foto'],
            ['Rasio_Na_K', 'Rasio Natrium terhadap Kalium', 'Scale', 'Natrium (mg) / Kalium (mg)'],
        ];

        return $this->buildWorkbook([
            ['name' => 'Data_Responden', 'headers' => $respondentHeaders, 'rows' => $respondentRows],
            ['name' => 'Data_PerLog', 'headers' => $perLogHeaders, 'rows' => $perLogRows],
            ['name' => 'Kamus_Variabel', 'headers' => $codebookHeaders, 'rows' => $codebookRows],
        ]);
    }

    private function ageGroupCode(?string $group): ?int
    {
        return match ($group) {
            'anak' => 1,
            'dewasa_muda' => 2,
            'dewasa' => 3,
            'lansia' => 4,
            default => null,
        };
    }

    /**
     * Build a standards-compliant OOXML .xlsx file using ZipArchive when available,
     * with a zero-dependency pure-PHP PKZIP fallback when ext-zip is not installed.
     *
     * @param array<int, array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}> $sheets
     */
    public function buildWorkbook(array $sheets): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'nutrilearn_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Unable to allocate temporary file for Excel export.');
        }

        $entries = [
            '[Content_Types].xml' => $this->buildContentTypesXml(count($sheets)),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml($sheets),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(count($sheets)),
            'xl/styles.xml' => $this->buildStylesXml(),
        ];

        foreach ($sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $entries["xl/worksheets/sheet{$sheetNum}.xml"] = $this->buildWorksheetXml(
                $sheet['headers'],
                $sheet['rows'],
                $idx === 0
            );
        }

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                @unlink($tmpPath);
                throw new RuntimeException('Unable to initialize ZipArchive for Excel export.');
            }
            foreach ($entries as $entryName => $content) {
                $zip->addFromString($entryName, $content);
            }
            $zip->close();
        } else {
            $binary = $this->buildPurePhpZip($entries);
            if (file_put_contents($tmpPath, $binary) === false) {
                @unlink($tmpPath);
                throw new RuntimeException('Unable to write Excel export file.');
            }
        }

        return $tmpPath;
    }

    /**
     * Pure-PHP PKZIP writer (UTF-8, DEFLATE via gzdeflate with STORE fallback).
     *
     * @param array<string, string> $entries
     */
    private function buildPurePhpZip(array $entries): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $dosTime = 0x0000;
        $dosDate = 0x5421;
        $canDeflate = function_exists('gzdeflate');

        foreach ($entries as $name => $data) {
            $uncompressedLen = strlen($data);
            $crc = crc32($data);
            $method = 0;
            $payload = $data;

            if ($canDeflate) {
                $deflated = gzdeflate($data, 6);
                if ($deflated !== false) {
                    $method = 8;
                    $payload = $deflated;
                }
            }

            $compressedLen = strlen($payload);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0
            );

            $localData .= $localHeader . $name . $payload;

            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $nameLen + $compressedLen;
        }

        $entryCount = count($entries);
        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $entryCount,
            $entryCount,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }

    private function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(array $sheets): string
    {
        $sheetNodes = '';
        foreach ($sheets as $idx => $sheet) {
            $sheetId = $idx + 1;
            $name = $this->escapeXml(mb_substr($sheet['name'], 0, 31));
            $sheetNodes .= '<sheet name="' . $name . '" sheetId="' . $sheetId . '" r:id="rId' . $sheetId . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetNodes . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $stylesRelId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId' . $stylesRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildWorksheetXml(array $headers, array $rows, bool $tabSelected): string
    {
        $colCount = count($headers);
        $widths = [];
        foreach ($headers as $i => $h) {
            $widths[$i] = max(12, min(42, mb_strlen((string) $h) + 4));
        }

        foreach ($rows as $row) {
            foreach ($row as $i => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $len = mb_strlen((string) $val) + 3;
                if ($len > ($widths[$i] ?? 12)) {
                    $widths[$i] = min(44, $len);
                }
            }
        }

        $colsXml = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $colNum = $i + 1;
            $w = $widths[$i] ?? 14;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';
        $sheetData .= '<row r="1">';
        foreach ($headers as $cIdx => $header) {
            $ref = $this->colLetter($cIdx) . '1';
            $sheetData .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t>' . $this->escapeXml((string) $header) . '</t></is></c>';
        }
        $sheetData .= '</row>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 2;
            $sheetData .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $ref = $this->colLetter($cIdx) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $numStr = is_nan((float) $val) || is_infinite((float) $val) ? '0' : (string) $val;
                    $sheetData .= '<c r="' . $ref . '"><v>' . $numStr . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . $this->escapeXml((string) $val) . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        $selectedAttr = $tabSelected ? ' tabSelected="1"' : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView' . $selectedAttr . ' workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . $colsXml
            . $sheetData
            . '</worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)) . $letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    private function escapeXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
