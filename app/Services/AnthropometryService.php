<?php

namespace App\Services;

use App\Models\AkgStandard;
use App\Models\User;

class AnthropometryService
{
    private static ?array $imtUReference = null;
    private static ?array $balitaReference = null;

    public function evaluate(?User $user, ?AkgStandard $akg = null, ?AkgStandard $baseWomanAkg = null): array
    {
        $umur = $user?->umur_tahun !== null ? (int) $user->umur_tahun : null;
        $umurBulan = null;
        $umurBulanRaw = $user?->umur_bulan !== null ? (int) $user->umur_bulan : null;
        if ($umur === null && $umurBulanRaw !== null) {
            $umur = intdiv(max(0, min(59, $umurBulanRaw)), 12);
        }
        if ($umur !== null && $umur < 5) {
            $umurBulan = $umurBulanRaw !== null
                ? max(0, min(59, $umurBulanRaw))
                : max(0, min(59, $umur * 12));
        }
        $kelompokUmur = $this->resolveAgeGroup($umur);
        $labelKelompokUmur = $this->ageGroupLabel($kelompokUmur);
        $effectiveAkg = $this->resolveEffectiveAkg($akg, $user, $baseWomanAkg);
        $akgCondition = $effectiveAkg['condition'];
        $baseAkg = $effectiveAkg['base_akg'];
        $additionAkg = $effectiveAkg['addition_akg'];
        $akgRefBb = ($baseAkg && $baseAkg->berat_badan_kg && (float) $baseAkg->berat_badan_kg > 0)
            ? (float) $baseAkg->berat_badan_kg
            : null;

        if (!$user || !$user->berat_badan_kg || !$user->tinggi_badan_cm) {
            return [
                'has_profile' => false,
                'jenis_kelamin' => $user?->jenis_kelamin,
                'jenis_kelamin_kode' => $user?->jenis_kelamin === 'L' ? 1 : ($user?->jenis_kelamin === 'P' ? 2 : null),
                'umur_tahun' => $umur,
                'umur_bulan' => $umurBulan,
                'umur_kelompok' => $kelompokUmur,
                'umur_kelompok_label' => $labelKelompokUmur,
                'akg_condition' => $akgCondition,
                'akg_effective_label' => $effectiveAkg['label'],
                'berat_badan_kg' => $user?->berat_badan_kg ? (float) $user->berat_badan_kg : null,
                'tinggi_badan_cm' => $user?->tinggi_badan_cm ? (float) $user->tinggi_badan_cm : null,
                'lingkar_pinggang_cm' => $user?->lingkar_pinggang_cm ? (float) $user->lingkar_pinggang_cm : null,
                'obesitas_sentral' => null,
                'obesitas_sentral_kode' => null,
                'imt' => null,
                'imt_mentah' => null,
                'imt_kategori' => null,
                'imt_kode' => null,
                'imt_z_score' => null,
                'metode_klasifikasi' => null,
                'klasifikasi_imt_berlaku' => null,
                'klasifikasi_dewasa_berlaku' => null,
                'klasifikasi_balita_berlaku' => null,
                'status_balita' => null,
                'risiko_komorbid' => null,
                'imt_badge_tone' => null,
                'catatan_usia' => $this->ageNote($kelompokUmur, $umur, $akgCondition),
                'bbi_kg' => null,
                'bb_adjusted_kg' => null,
                'akg_ref_bb_kg' => $akgRefBb,
                'bb_dasar_koreksi_kg' => null,
                'correction_factor' => 1.0,
                'koreksi_metode' => null,
                'koreksi_label' => null,
                'estimasi_energi_akg_kkal' => null,
                'target_terapi' => $this->emptyTherapyTarget(),
            ];
        }

        $gender = $user->jenis_kelamin === 'P' ? 'P' : 'L';
        $bb = (float) $user->berat_badan_kg;
        $tb = (float) $user->tinggi_badan_cm;
        $lp = $user->lingkar_pinggang_cm !== null ? (float) $user->lingkar_pinggang_cm : null;

        $isChild = $kelompokUmur === 'anak';
        $isElderly = $kelompokUmur === 'lansia';
        $isBalita = $isChild && $umur !== null && $umur < 5 && $umurBulan !== null;

        $tbMeter = $tb / 100.0;
        $imtMentah = $tbMeter > 0 ? $bb / ($tbMeter * $tbMeter) : 0.0;
        $imt = round($imtMentah, 2);

        $imtZScore = null;
        $metodeKlasifikasi = null;
        $klasifikasiBerlaku = true;
        $klasifikasiDewasaBerlaku = !$isChild;
        $klasifikasiBalitaBerlaku = false;
        $statusBalita = null;

        if ($isChild) {
            if ($isBalita) {
                $statusBalita = $this->classifyBalita($gender, (int) $umurBulan, $bb, $tb);
                if ($statusBalita !== null) {
                    $bbTb = $statusBalita['bb_tb'];
                    $kategori = $bbTb['kategori'];
                    $kode = $bbTb['kode'] + 11;
                    $risiko = 'Tidak dinilai dengan IMT';
                    $tone = $bbTb['tone'];
                    $metodeKlasifikasi = 'who_2006_balita';
                    $klasifikasiBerlaku = false;
                    $klasifikasiBalitaBerlaku = true;
                } else {
                    [$kategori, $kode, $risiko, $tone] = ['Perlu Penilaian', 6, 'Data di luar rentang acuan WHO 2006', 'slate'];
                    $metodeKlasifikasi = 'belum_tersedia';
                    $klasifikasiBerlaku = false;
                }
            } else {
                $imtU = $this->classifyImtU($gender, (int) $umur, $imtMentah);
                if ($imtU !== null) {
                    $kategori = $imtU['kategori'];
                    $kode = $imtU['kode'];
                    $risiko = $imtU['risiko'];
                    $tone = $imtU['tone'];
                    $imtZScore = $imtU['z_score'];
                    $metodeKlasifikasi = 'imt_u_who_2007';
                } else {
                    // Usia <5 tahun belum tercakup IMT/U; perlu indeks BB/U, TB/U, BB/TB.
                    [$kategori, $kode, $risiko, $tone] = ['Perlu Penilaian', 6, 'Gunakan BB/U, TB/U, BB/TB', 'slate'];
                    $metodeKlasifikasi = 'belum_tersedia';
                    $klasifikasiBerlaku = false;
                }
            }
        } else {
            [$kategori, $kode, $risiko, $tone] = $this->classifyImt($imtMentah);
            $metodeKlasifikasi = 'asia_pasifik_dewasa';
        }

        if ($isChild) {
            // Rumus Broca dan BB Adjusted tidak digunakan untuk anak/remaja.
            $bbi = null;
            $bbAdjusted = null;
            $bbDasar = $bb;
            $koreksiMetode = 'berat_badan_aktual_anak';
            $koreksiLabel = 'Berat Badan Aktual';
            $factor = $akgRefBb ? round($bbDasar / $akgRefBb, 4) : 1.0;
        } else {
            $bbi = $this->calculateBbi($gender, $tb, $akgRefBb ?? $bb);
            $bbAdjusted = round($bbi + 0.25 * ($bb - $bbi), 2);

            // Estimasi kebutuhan AKG terkoreksi BB (bukan target defisit terapi).
            if ($akgCondition === 'hamil') {
                // Saat hamil, BB aktual mencakup berat janin & cairan; gunakan BBI agar tidak double-counting dengan tambahan kalori kehamilan.
                $bbDasar = $bbi;
                $koreksiMetode = 'bbi_hamil';
                $koreksiLabel = 'Berat Badan Ideal (Pra-Hamil)';
            } elseif ($imtMentah >= 18.5 && $imtMentah < 23.0) {
                $bbDasar = $bb;
                $koreksiMetode = 'berat_badan_aktual';
                $koreksiLabel = 'Berat Badan Aktual';
            } elseif ($imtMentah >= 30.0) {
                $bbDasar = $bbAdjusted;
                $koreksiMetode = 'bb_adjusted';
                $koreksiLabel = 'Berat Badan Penyesuaian';
            } elseif ($isElderly && $imtMentah >= 23.0 && $imtMentah < 25.0) {
                // Pada lansia IMT optimal sedikit lebih tinggi; jangan turunkan ke BBI pada 23-24,9.
                $bbDasar = $bb;
                $koreksiMetode = 'berat_badan_aktual_lansia';
                $koreksiLabel = 'Berat Badan Aktual';
            } else {
                $bbDasar = $bbi;
                $koreksiMetode = 'bbi_broca';
                $koreksiLabel = 'Berat Badan Ideal';
            }

            $factor = $akgRefBb ? round($bbDasar / $akgRefBb, 4) : 1.0;
        }

        $obesitasSentral = null;
        $obesitasSentralKode = null;
        if (!$isChild && $akgCondition !== 'hamil' && $lp !== null && $lp > 0) {
            $limit = $gender === 'L' ? 90.0 : 80.0;
            $obesitasSentral = $lp > $limit;
            $obesitasSentralKode = $obesitasSentral ? 1 : 0;
        }

        $baseEnergy = ($baseAkg && $baseAkg->energi_kkal !== null) ? (float) $baseAkg->energi_kkal : null;
        $addEnergy = ($additionAkg && $additionAkg->energi_kkal !== null) ? (float) $additionAkg->energi_kkal : 0.0;
        $estimasiEnergiAkg = $baseEnergy !== null
            ? round(($baseEnergy * $factor) + $addEnergy, 1)
            : null;

        $targetTerapi = $this->buildTherapyTarget(
            $isChild,
            $isElderly,
            $imtMentah,
            $obesitasSentral,
            $bb,
            $bbi,
            $bbAdjusted,
            $estimasiEnergiAkg,
            $isChild ? $kategori : null,
            $akgCondition
        );

        return [
            'has_profile' => true,
            'jenis_kelamin' => $gender,
            'jenis_kelamin_kode' => $gender === 'L' ? 1 : 2,
            'umur_tahun' => $umur,
            'umur_bulan' => $umurBulan,
            'umur_kelompok' => $kelompokUmur,
            'umur_kelompok_label' => $labelKelompokUmur,
            'akg_condition' => $akgCondition,
            'akg_effective_label' => $effectiveAkg['label'],
            'berat_badan_kg' => round($bb, 2),
            'tinggi_badan_cm' => round($tb, 2),
            'lingkar_pinggang_cm' => $lp !== null ? round($lp, 2) : null,
            'obesitas_sentral' => $obesitasSentral,
            'obesitas_sentral_kode' => $obesitasSentralKode,
            'imt' => $imt,
            'imt_mentah' => round($imtMentah, 4),
            'imt_kategori' => $kategori,
            'imt_kode' => $kode,
            'imt_z_score' => $imtZScore,
            'metode_klasifikasi' => $metodeKlasifikasi,
            'klasifikasi_imt_berlaku' => $klasifikasiBerlaku,
            'klasifikasi_dewasa_berlaku' => $klasifikasiDewasaBerlaku,
            'klasifikasi_balita_berlaku' => $klasifikasiBalitaBerlaku,
            'status_balita' => $statusBalita,
            'risiko_komorbid' => $risiko,
            'imt_badge_tone' => $tone,
            'catatan_usia' => $this->ageNote($kelompokUmur, $umur, $akgCondition),
            'bbi_kg' => $bbi,
            'bb_adjusted_kg' => $bbAdjusted,
            'akg_ref_bb_kg' => $akgRefBb,
            'bb_dasar_koreksi_kg' => round($bbDasar, 2),
            'correction_factor' => $factor,
            'koreksi_metode' => $koreksiMetode,
            'koreksi_label' => $koreksiLabel,
            'estimasi_energi_akg_kkal' => $estimasiEnergiAkg,
            'target_terapi' => $targetTerapi,
        ];
    }

    /**
     * @return array{0: string, 1: int, 2: string, 3: string}
     */
    public function classifyImt(float $imt): array
    {
        if ($imt < 18.5) {
            return ['BB Kurang', 1, 'Rendah (risiko sakit lain meningkat)', 'sky'];
        }
        if ($imt < 23.0) {
            return ['Normal', 2, 'Rata-rata', 'emerald'];
        }
        if ($imt < 25.0) {
            return ['BB Lebih', 3, 'Meningkat', 'amber'];
        }
        if ($imt < 30.0) {
            return ['Obesitas I', 4, 'Sedang', 'orange'];
        }

        return ['Obesitas II', 5, 'Berat', 'rose'];
    }

    /**
     * Klasifikasi IMT/U anak usia 5-17 tahun memakai LMS WHO 2007 (Permenkes 2/2020).
     *
     * @return array{kategori: string, kode: int, risiko: string, tone: string, z_score: float}|null
     */
    public function classifyImtU(string $gender, int $umurTahun, float $imtMentah): ?array
    {
        if ($umurTahun < 5 || $umurTahun >= 18 || $imtMentah <= 0) {
            return null;
        }

        $month = max(61, min(228, $umurTahun * 12));
        $ref = $this->imtUReference()[$gender === 'P' ? 'P' : 'L'][(string) $month] ?? null;
        if ($ref === null) {
            return null;
        }

        [$l, $m, $s] = $ref;
        $rawZ = $this->lmsZScore($imtMentah, $l, $m, $s);
        $z = round($rawZ, 2);

        if ($rawZ < -3.0) {
            return ['kategori' => 'Gizi Buruk', 'kode' => 7, 'risiko' => 'Sangat tinggi', 'tone' => 'rose', 'z_score' => $z];
        }
        if ($rawZ < -2.0) {
            return ['kategori' => 'Gizi Kurang', 'kode' => 8, 'risiko' => 'Meningkat', 'tone' => 'sky', 'z_score' => $z];
        }
        if ($rawZ <= 1.0) {
            return ['kategori' => 'Gizi Baik', 'kode' => 9, 'risiko' => 'Rendah', 'tone' => 'emerald', 'z_score' => $z];
        }
        if ($rawZ <= 2.0) {
            return ['kategori' => 'Gizi Lebih', 'kode' => 10, 'risiko' => 'Meningkat', 'tone' => 'amber', 'z_score' => $z];
        }

        return ['kategori' => 'Obesitas', 'kode' => 11, 'risiko' => 'Tinggi', 'tone' => 'rose', 'z_score' => $z];
    }

    /**
     * Klasifikasi balita <5 tahun memakai LMS WHO 2006 (Permenkes 2/2020):
     * BB/U, PB/U atau TB/U, dan BB/PB atau BB/TB.
     *
     * @return array<string, mixed>|null
     */
    public function classifyBalita(string $gender, int $umurBulan, float $beratKg, float $tinggiCm): ?array
    {
        if ($umurBulan < 0 || $umurBulan >= 60 || $beratKg <= 0 || $tinggiCm <= 0) {
            return null;
        }

        $ref = $this->balitaReference()[$gender === 'P' ? 'P' : 'L'] ?? null;
        if (!is_array($ref) || $ref === []) {
            return null;
        }

        $wfa = $ref['wfa'][(string) $umurBulan] ?? null;
        $lhfaTable = $umurBulan < 24 ? 'lhfa_0_2' : 'lhfa_2_5';
        $lhfa = $ref[$lhfaTable][(string) $umurBulan] ?? null;
        $wflTableKey = $umurBulan < 24 ? 'wfl' : 'wfh';
        $wfl = $ref[$wflTableKey] ?? null;

        if (!$wfa || !$lhfa || !is_array($wfl)) {
            return null;
        }

        $zBbU = $this->lmsZScore($beratKg, $wfa[0], $wfa[1], $wfa[2]);
        $zTbU = $this->lmsZScore($tinggiCm, $lhfa[0], $lhfa[1], $lhfa[2]);
        $zBbTb = $this->zScoreFromCmTable($wfl, $tinggiCm, $beratKg);
        if ($zBbTb === null) {
            return null;
        }

        return [
            'metode' => 'who_2006_balita',
            'umur_bulan' => $umurBulan,
            'label_tb_u' => $umurBulan < 24 ? 'PB/U' : 'TB/U',
            'label_bb_tb' => $umurBulan < 24 ? 'BB/PB' : 'BB/TB',
            'bb_u' => $this->classifyBbU($zBbU),
            'tb_u' => $this->classifyTbU($zTbU),
            'bb_tb' => $this->classifyBbTb($zBbTb),
        ];
    }

    /**
     * @return array{kategori: string, kode: int, tone: string, z_score: float}
     */
    private function classifyBbU(float $rawZ): array
    {
        $z = round($rawZ, 2);
        if ($rawZ < -3.0) {
            return ['kategori' => 'Berat Badan Sangat Kurang', 'kode' => 1, 'tone' => 'rose', 'z_score' => $z];
        }
        if ($rawZ < -2.0) {
            return ['kategori' => 'Berat Badan Kurang', 'kode' => 2, 'tone' => 'sky', 'z_score' => $z];
        }
        if ($rawZ <= 1.0) {
            return ['kategori' => 'Berat Badan Normal', 'kode' => 3, 'tone' => 'emerald', 'z_score' => $z];
        }

        return ['kategori' => 'Risiko Berat Badan Lebih', 'kode' => 4, 'tone' => 'amber', 'z_score' => $z];
    }

    /**
     * @return array{kategori: string, kode: int, tone: string, z_score: float}
     */
    private function classifyTbU(float $rawZ): array
    {
        $z = round($rawZ, 2);
        if ($rawZ < -3.0) {
            return ['kategori' => 'Sangat Pendek', 'kode' => 1, 'tone' => 'rose', 'z_score' => $z];
        }
        if ($rawZ < -2.0) {
            return ['kategori' => 'Pendek', 'kode' => 2, 'tone' => 'sky', 'z_score' => $z];
        }
        if ($rawZ <= 3.0) {
            return ['kategori' => 'Normal', 'kode' => 3, 'tone' => 'emerald', 'z_score' => $z];
        }

        return ['kategori' => 'Tinggi', 'kode' => 4, 'tone' => 'amber', 'z_score' => $z];
    }

    /**
     * @return array{kategori: string, kode: int, tone: string, z_score: float}
     */
    private function classifyBbTb(float $rawZ): array
    {
        $z = round($rawZ, 2);
        if ($rawZ < -3.0) {
            return ['kategori' => 'Gizi Buruk', 'kode' => 1, 'tone' => 'rose', 'z_score' => $z];
        }
        if ($rawZ < -2.0) {
            return ['kategori' => 'Gizi Kurang', 'kode' => 2, 'tone' => 'sky', 'z_score' => $z];
        }
        if ($rawZ <= 1.0) {
            return ['kategori' => 'Gizi Baik', 'kode' => 3, 'tone' => 'emerald', 'z_score' => $z];
        }
        if ($rawZ <= 2.0) {
            return ['kategori' => 'Risiko Gizi Lebih', 'kode' => 4, 'tone' => 'amber', 'z_score' => $z];
        }
        if ($rawZ <= 3.0) {
            return ['kategori' => 'Gizi Lebih', 'kode' => 5, 'tone' => 'orange', 'z_score' => $z];
        }

        return ['kategori' => 'Obesitas', 'kode' => 6, 'tone' => 'rose', 'z_score' => $z];
    }

    private function zScoreFromCmTable(array $table, float $tinggiCm, float $beratKg): ?float
    {
        if ($table === []) {
            return null;
        }

        $min = null;
        $max = null;
        foreach (array_keys($table) as $key) {
            $v = (float) $key;
            $min = $min === null ? $v : min($min, $v);
            $max = $max === null ? $v : max($max, $v);
        }
        if ($min === null || $max === null) {
            return null;
        }
        if ($tinggiCm < $min || $tinggiCm > $max) {
            return null;
        }

        $c = $tinggiCm;
        $low = floor($c * 2.0) / 2.0;
        $high = min($max, $low + 0.5);
        $keyAt = static fn (float $v): string => abs($v - round($v)) < 1e-9
            ? (string) (int) round($v)
            : number_format($v, 1, '.', '');

        $lowRef = $table[$keyAt($low)] ?? null;
        if ($lowRef === null) {
            return null;
        }
        $zLow = $this->lmsZScore($beratKg, $lowRef[0], $lowRef[1], $lowRef[2]);
        if ($high <= $low) {
            return $zLow;
        }

        $highRef = $table[$keyAt($high)] ?? null;
        if ($highRef === null) {
            return $zLow;
        }
        $zHigh = $this->lmsZScore($beratKg, $highRef[0], $highRef[1], $highRef[2]);
        $ratio = ($c - $low) / ($high - $low);

        return $zLow + ($zHigh - $zLow) * $ratio;
    }

    private function lmsZScore(float $x, float $l, float $m, float $s): float
    {
        if (abs($l) < 1e-10) {
            $z = log($x / $m) / $s;
        } else {
            $z = (pow($x / $m, $l) - 1.0) / ($l * $s);
        }

        if ($z > 3.0) {
            $sd2 = $this->lmsValue($l, $m, $s, 2.0);
            $sd3 = $this->lmsValue($l, $m, $s, 3.0);
            if ($sd3 > $sd2) {
                $z = 3.0 + ($x - $sd3) / ($sd3 - $sd2);
            }
        } elseif ($z < -3.0) {
            $sd2Neg = $this->lmsValue($l, $m, $s, -2.0);
            $sd3Neg = $this->lmsValue($l, $m, $s, -3.0);
            if ($sd2Neg > $sd3Neg) {
                $z = -3.0 - ($sd3Neg - $x) / ($sd2Neg - $sd3Neg);
            }
        }

        return $z;
    }

    private function lmsValue(float $l, float $m, float $s, float $z): float
    {
        if (abs($l) < 1e-10) {
            return $m * exp($s * $z);
        }

        return $m * pow(1.0 + $l * $s * $z, 1.0 / $l);
    }

    private function imtUReference(): array
    {
        if (self::$imtUReference === null) {
            $path = resource_path('data/imt_u_who_2007.json');
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            self::$imtUReference = is_array($decoded) ? $decoded : ['L' => [], 'P' => []];
        }

        return self::$imtUReference;
    }

    private function balitaReference(): array
    {
        if (self::$balitaReference === null) {
            $path = resource_path('data/balita_who_2006.json');
            $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            self::$balitaReference = is_array($decoded) ? $decoded : ['L' => [], 'P' => []];
        }

        return self::$balitaReference;
    }

    public function resolveAgeGroup(?int $umur): ?string
    {
        if ($umur === null) {
            return null;
        }
        if ($umur < 18) {
            return 'anak';
        }
        if ($umur <= 39) {
            return 'dewasa_muda';
        }
        if ($umur <= 64) {
            return 'dewasa';
        }

        return 'lansia';
    }

    public function ageGroupLabel(?string $group): ?string
    {
        return match ($group) {
            'anak' => 'Anak/Remaja (<18 tahun)',
            'dewasa_muda' => 'Dewasa Muda (18-39 tahun)',
            'dewasa' => 'Dewasa (40-64 tahun)',
            'lansia' => 'Lansia (>=65 tahun)',
            default => null,
        };
    }

    public function ageNote(?string $group, ?int $umur = null, ?string $akgCondition = null): ?string
    {
        if ($akgCondition === 'hamil') {
            return 'Profil Hamil aktif: kebutuhan dihitung dari AKG dasar Perempuan ditambah kebutuhan kehamilan (Permenkes 28/2019). Lingkar pinggang dan target defisit kalori tidak digunakan selama kehamilan.';
        }
        if ($akgCondition === 'menyusui') {
            return 'Profil Menyusui aktif: kebutuhan dihitung dari AKG dasar Perempuan ditambah kebutuhan laktasi (Permenkes 28/2019). Defisit kalori ketat tidak disarankan agar produksi ASI terjaga.';
        }

        if ($group === 'anak') {
            if ($umur !== null && $umur < 5) {
                return 'Anak di bawah 5 tahun dinilai dengan BB/U, PB/U atau TB/U, dan BB/PB atau BB/TB.';
            }

            return 'Status gizi anak memakai IMT/U sesuai umur dan jenis kelamin.';
        }

        return match ($group) {
            'lansia' => 'Usia 65 tahun ke atas: IMT normal bisa sedikit lebih tinggi. Target penurunan BB perlu hati-hati.',
            default => null,
        };
    }

    public function resolveAkgCondition(?AkgStandard $akg): ?string
    {
        if (!$akg) {
            return null;
        }
        $kat = mb_strtolower(trim((string) $akg->kategori));
        if (str_contains($kat, 'hamil')) {
            return 'hamil';
        }
        if (str_contains($kat, 'menyusui')) {
            return 'menyusui';
        }

        return null;
    }

    public function resolveBaseWomanAkg(?User $user = null): ?AkgStandard
    {
        $umur = $user?->umur_tahun !== null ? (int) $user->umur_tahun : 25;
        $group = match (true) {
            $umur <= 12 => '10 - 12 tahun',
            $umur <= 15 => '13 - 15 tahun',
            $umur <= 18 => '16 - 18 tahun',
            $umur <= 29 => '19 - 29 tahun',
            $umur <= 49 => '30 - 49 tahun',
            $umur <= 64 => '50 - 64 tahun',
            $umur <= 80 => '65 - 80 tahun',
            default => '80+ tahun',
        };
        if ($umur < 10) {
            $group = '19 - 29 tahun';
        }

        return AkgStandard::where('kategori', 'Perempuan')
            ->where('kelompok_umur', $group)
            ->first()
            ?? AkgStandard::where('kategori', 'Perempuan')
                ->where('kelompok_umur', '19 - 29 tahun')
                ->first();
    }

    /**
     * Memecah profil AKG tambahan (Hamil/Menyusui) menjadi AKG dasar Perempuan + tambahan Permenkes 2019.
     *
     * @return array{condition: ?string, is_additional: bool, base_akg: ?AkgStandard, addition_akg: ?AkgStandard, label: ?string}
     */
    public function resolveEffectiveAkg(?AkgStandard $akg, ?User $user = null, ?AkgStandard $baseWomanOverride = null): array
    {
        if (!$akg) {
            return [
                'condition' => null,
                'is_additional' => false,
                'base_akg' => null,
                'addition_akg' => null,
                'label' => null,
            ];
        }

        $condition = $this->resolveAkgCondition($akg);
        if ($condition === null) {
            return [
                'condition' => null,
                'is_additional' => false,
                'base_akg' => $akg,
                'addition_akg' => null,
                'label' => "{$akg->kategori} ({$akg->kelompok_umur})",
            ];
        }

        $base = $baseWomanOverride ?: $this->resolveBaseWomanAkg($user);
        $condTitle = $condition === 'hamil' ? 'Hamil' : 'Menyusui';
        $label = $base
            ? "{$base->kategori} ({$base->kelompok_umur}) + {$condTitle} ({$akg->kelompok_umur})"
            : "{$condTitle} ({$akg->kelompok_umur})";

        return [
            'condition' => $condition,
            'is_additional' => true,
            'base_akg' => $base ?: $akg,
            'addition_akg' => $base ? $akg : null,
            'label' => $label,
        ];
    }

    public function calculateBbi(string $gender, float $tinggiCm, float $fallbackKg): float
    {
        if ($tinggiCm <= 100.0) {
            return round($fallbackKg, 2);
        }

        $applyReduction = ($gender === 'L' && $tinggiCm >= 160.0) || ($gender === 'P' && $tinggiCm >= 150.0);
        $bbi = $applyReduction ? ($tinggiCm - 100.0) * 0.9 : ($tinggiCm - 100.0);

        return round(max(10.0, $bbi), 2);
    }

    public function resolveAkgForDemographics(string $jenisKelamin, int $umurTahun, ?int $umurBulan = null): ?AkgStandard
    {
        if ($umurTahun <= 9) {
            if ($umurBulan !== null && $umurBulan >= 0) {
                $group = match (true) {
                    $umurBulan <= 5 => '0 - 5 bulan',
                    $umurBulan <= 11 => '6 - 11 bulan',
                    $umurBulan <= 47 => '1 - 3 tahun',
                    $umurBulan <= 71 => '4 - 6 tahun',
                    default => '7 - 9 tahun',
                };
            } else {
                $group = match (true) {
                    $umurTahun <= 3 => '1 - 3 tahun',
                    $umurTahun <= 6 => '4 - 6 tahun',
                    default => '7 - 9 tahun',
                };
            }

            return AkgStandard::where('kategori', 'Bayi / Anak')
                ->where('kelompok_umur', $group)
                ->first();
        }

        $kategori = $jenisKelamin === 'P' ? 'Perempuan' : 'Laki-laki';
        $group = match (true) {
            $umurTahun <= 12 => '10 - 12 tahun',
            $umurTahun <= 15 => '13 - 15 tahun',
            $umurTahun <= 18 => '16 - 18 tahun',
            $umurTahun <= 29 => '19 - 29 tahun',
            $umurTahun <= 49 => '30 - 49 tahun',
            $umurTahun <= 64 => '50 - 64 tahun',
            $umurTahun <= 80 => '65 - 80 tahun',
            default => '80+ tahun',
        };

        return AkgStandard::where('kategori', $kategori)
            ->where('kelompok_umur', $group)
            ->first();
    }

    public function classifyAdequacy(?float $percent): array
    {
        if ($percent === null) {
            return ['label' => '-', 'code' => null, 'tone' => 'slate'];
        }
        if ($percent < 80.0) {
            return ['label' => 'Kurang', 'code' => 1, 'tone' => 'amber'];
        }
        if ($percent <= 110.0) {
            return ['label' => 'Cukup', 'code' => 2, 'tone' => 'emerald'];
        }

        return ['label' => 'Lebih', 'code' => 3, 'tone' => 'rose'];
    }

    public function classifySodiumAdequacy(?float $percent): array
    {
        if ($percent === null) {
            return ['label' => '-', 'code' => null, 'tone' => 'slate'];
        }
        if ($percent < 80.0) {
            return ['label' => 'Aman', 'code' => 1, 'tone' => 'emerald'];
        }
        if ($percent <= 100.0) {
            return ['label' => 'Waspada', 'code' => 2, 'tone' => 'amber'];
        }

        return ['label' => 'Berlebih', 'code' => 3, 'tone' => 'rose'];
    }

    public function evaluateMacroDistribution(array $macroEnergyPercent): array
    {
        $specs = [
            'karbohidrat' => ['pct' => (float) ($macroEnergyPercent['karbohidrat_pct'] ?? 0), 'min' => 55.0, 'max' => 65.0, 'range' => '55-65%', 'strict_max' => false],
            'protein' => ['pct' => (float) ($macroEnergyPercent['protein_pct'] ?? 0), 'min' => 10.0, 'max' => 15.0, 'range' => '10-15%', 'strict_max' => false],
            'lemak' => ['pct' => (float) ($macroEnergyPercent['lemak_pct'] ?? 0), 'min' => 20.0, 'max' => 30.0, 'range' => '20-<30%', 'strict_max' => true],
        ];

        $result = [];
        foreach ($specs as $key => $s) {
            $pct = round($s['pct'], 1);
            if ($pct <= 0.0) {
                $status = '-';
                $tone = 'slate';
            } elseif ($pct < $s['min']) {
                $status = 'Kurang';
                $tone = 'sky';
            } elseif ($pct > $s['max'] || ($s['strict_max'] && $pct >= $s['max'])) {
                $status = 'Berlebih';
                $tone = 'amber';
            } else {
                $status = 'Seimbang';
                $tone = 'emerald';
            }

            $result[$key] = [
                'percent' => $pct,
                'recommended' => $s['range'],
                'status' => $status,
                'tone' => $tone,
            ];
        }

        return $result;
    }

    private function emptyTherapyTarget(): array
    {
        return [
            'berlaku' => false,
            'indikasi_penurunan_bb' => false,
            'alasan' => 'Data antropometri belum lengkap.',
            'defisit_kkal_per_hari' => null,
            'lemak_maks_persen' => null,
            'target_turun_bb_persen_6bulan' => null,
            'target_turun_bb_kg_6bulan' => null,
            'laju_penurunan_kg_per_minggu' => null,
            'estimasi_energi_kkal' => null,
            'rule_of_thumb' => null,
            'catatan' => null,
        ];
    }

    private function buildTherapyTarget(
        bool $isChild,
        bool $isElderly,
        float $imtMentah,
        ?bool $obesitasSentral,
        float $bb,
        ?float $bbi,
        ?float $bbAdjusted,
        ?float $estimasiEnergiAkg,
        ?string $anakKategori = null,
        ?string $akgCondition = null
    ): array {
        $base = [
            'berlaku' => false,
            'indikasi_penurunan_bb' => false,
            'alasan' => '',
            'defisit_kkal_per_hari' => 500,
            'lemak_maks_persen' => 30,
            'target_turun_bb_persen_6bulan' => [5, 10],
            'target_turun_bb_kg_6bulan' => [
                'min' => round($bb * 0.05, 2),
                'max' => round($bb * 0.10, 2),
            ],
            'laju_penurunan_kg_per_minggu' => [0.5, 1.0],
            'estimasi_energi_kkal' => null,
            'rule_of_thumb' => null,
            'catatan' => 'Target terapi ditampilkan terpisah dari estimasi kebutuhan AKG.',
        ];

        if ($akgCondition === 'hamil' || $akgCondition === 'menyusui') {
            $base['defisit_kkal_per_hari'] = null;
            $base['lemak_maks_persen'] = null;
            $base['target_turun_bb_persen_6bulan'] = null;
            $base['target_turun_bb_kg_6bulan'] = null;
            $base['laju_penurunan_kg_per_minggu'] = null;
            $base['alasan'] = $akgCondition === 'hamil'
                ? 'Target penurunan berat badan tidak berlaku selama kehamilan. Fokus pada pemenuhan gizi ibu dan janin.'
                : 'Selama menyusui, target defisit kalori tidak direkomendasikan tanpa pengawasan tenaga kesehatan agar produksi ASI tetap terjaga.';
            $base['catatan'] = $akgCondition === 'hamil'
                ? 'Kehamilan bukan indikasi diet defisit kalori.'
                : 'Konsultasikan pengaturan berat badan pascamelahirkan dengan tenaga kesehatan.';

            return $base;
        }

        if ($isChild) {
            $base['defisit_kkal_per_hari'] = null;
            $base['lemak_maks_persen'] = null;
            $base['target_turun_bb_persen_6bulan'] = null;
            $base['target_turun_bb_kg_6bulan'] = null;
            $base['laju_penurunan_kg_per_minggu'] = null;
            $base['alasan'] = in_array($anakKategori, ['Gizi Lebih', 'Obesitas'], true)
                ? 'Perlu pendampingan tenaga kesehatan. Target defisit kalori dewasa tidak dipakai pada anak.'
                : 'Fokus pada pemantauan tumbuh kembang anak.';
            $base['catatan'] = 'Jangan pakai target defisit dewasa pada anak tanpa evaluasi tenaga kesehatan.';

            return $base;
        }

        $indikasi = false;
        if ($imtMentah >= 25.0) {
            $indikasi = true;
            $base['alasan'] = 'IMT 25 ke atas: perlu terapi penurunan berat badan.';
        } elseif ($imtMentah >= 23.0 && $imtMentah < 27.5 && $obesitasSentral === true) {
            $indikasi = true;
            $base['alasan'] = 'IMT 23–27,5 dengan obesitas sentral: perlu terapi penurunan berat badan.';
        } elseif ($imtMentah >= 23.0 && $imtMentah < 27.5) {
            $base['alasan'] = 'Belum ada obesitas sentral. Periksa penyakit penyerta lain bila perlu.';
        } else {
            $base['alasan'] = 'Tidak perlu terapi penurunan berat badan rutin.';
        }

        $base['berlaku'] = $indikasi;
        $base['indikasi_penurunan_bb'] = $indikasi;

        if ($indikasi && $estimasiEnergiAkg !== null) {
            $base['estimasi_energi_kkal'] = round(max(0.0, $estimasiEnergiAkg - 500.0), 1);
        }

        if ($imtMentah >= 25.0) {
            $useAdjusted = $imtMentah >= 30.0;
            $dasarBb = $useAdjusted ? $bbAdjusted : $bbi;
            if ($dasarBb !== null) {
                $base['rule_of_thumb'] = [
                    'dasar' => $useAdjusted ? 'BB adjusted' : 'BB ideal',
                    'bb_dasar_kg' => round($dasarBb, 2),
                    'min_kkal' => round($dasarBb * 20.0, 1),
                    'max_kkal' => round($dasarBb * 30.0, 1),
                    'keterangan' => 'Rule-of-thumb 20-30 kkal/kg BB ideal (IMT 25-30) atau BB adjusted (IMT >30) hanya untuk konteks klinis/rawat inap sesuai KMK 509/2025 hal. 73, bukan target harian umum.',
                ];
            }
        }

        if ($isElderly) {
            $base['catatan'] .= ' Pada lansia, penurunan BB harus lebih hati-hati.';
        }

        return $base;
    }
}
