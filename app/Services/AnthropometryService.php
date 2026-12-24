<?php

namespace App\Services;

use App\Models\AkgStandard;
use App\Models\User;

class AnthropometryService
{
    public function evaluate(?User $user, ?AkgStandard $akg = null): array
    {
        if (!$user || !$user->berat_badan_kg || !$user->tinggi_badan_cm) {
            return [
                'has_profile' => false,
                'jenis_kelamin' => $user?->jenis_kelamin,
                'jenis_kelamin_kode' => $user?->jenis_kelamin === 'L' ? 1 : ($user?->jenis_kelamin === 'P' ? 2 : null),
                'umur_tahun' => $user?->umur_tahun,
                'berat_badan_kg' => $user?->berat_badan_kg ? (float) $user->berat_badan_kg : null,
                'tinggi_badan_cm' => $user?->tinggi_badan_cm ? (float) $user->tinggi_badan_cm : null,
                'lingkar_pinggang_cm' => $user?->lingkar_pinggang_cm ? (float) $user->lingkar_pinggang_cm : null,
                'obesitas_sentral' => null,
                'obesitas_sentral_kode' => null,
                'imt' => null,
                'imt_kategori' => null,
                'imt_kode' => null,
                'risiko_komorbid' => null,
                'imt_badge_tone' => null,
                'bbi_kg' => null,
                'bb_adjusted_kg' => null,
                'akg_ref_bb_kg' => $akg?->berat_badan_kg ? (float) $akg->berat_badan_kg : null,
                'bb_dasar_koreksi_kg' => null,
                'correction_factor' => 1.0,
            ];
        }

        $gender = $user->jenis_kelamin === 'P' ? 'P' : 'L';
        $umur = $user->umur_tahun ? (int) $user->umur_tahun : null;
        $bb = (float) $user->berat_badan_kg;
        $tb = (float) $user->tinggi_badan_cm;
        $lp = $user->lingkar_pinggang_cm !== null ? (float) $user->lingkar_pinggang_cm : null;

        $tbMeter = $tb / 100.0;
        $imt = $tbMeter > 0 ? round($bb / ($tbMeter * $tbMeter), 2) : 0.0;

        [$kategori, $kode, $risiko, $tone] = $this->classifyImt($imt);

        $akgRefBb = ($akg && $akg->berat_badan_kg && (float) $akg->berat_badan_kg > 0)
            ? (float) $akg->berat_badan_kg
            : null;

        $bbi = $this->calculateBbi($gender, $tb, $akgRefBb ?? $bb);
        $bbAdjusted = round($bbi + 0.25 * ($bb - $bbi), 2);

        // Normal BMI uses actual weight; obesity II uses adjusted weight; other non-normal tiers use ideal weight.
        if ($imt >= 18.5 && $imt < 23.0) {
            $bbDasar = $bb;
        } elseif ($imt >= 30.0) {
            $bbDasar = $bbAdjusted;
        } else {
            $bbDasar = $bbi;
        }

        $factor = $akgRefBb ? round($bbDasar / $akgRefBb, 4) : 1.0;

        $obesitasSentral = null;
        $obesitasSentralKode = null;
        if ($lp !== null && $lp > 0) {
            $limit = $gender === 'L' ? 90.0 : 80.0;
            $obesitasSentral = $lp > $limit;
            $obesitasSentralKode = $obesitasSentral ? 1 : 0;
        }

        return [
            'has_profile' => true,
            'jenis_kelamin' => $gender,
            'jenis_kelamin_kode' => $gender === 'L' ? 1 : 2,
            'umur_tahun' => $umur,
            'berat_badan_kg' => round($bb, 2),
            'tinggi_badan_cm' => round($tb, 2),
            'lingkar_pinggang_cm' => $lp !== null ? round($lp, 2) : null,
            'obesitas_sentral' => $obesitasSentral,
            'obesitas_sentral_kode' => $obesitasSentralKode,
            'imt' => $imt,
            'imt_kategori' => $kategori,
            'imt_kode' => $kode,
            'risiko_komorbid' => $risiko,
            'imt_badge_tone' => $tone,
            'bbi_kg' => $bbi,
            'bb_adjusted_kg' => $bbAdjusted,
            'akg_ref_bb_kg' => $akgRefBb,
            'bb_dasar_koreksi_kg' => round($bbDasar, 2),
            'correction_factor' => $factor,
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

    public function calculateBbi(string $gender, float $tinggiCm, float $fallbackKg): float
    {
        if ($tinggiCm <= 100.0) {
            return round($fallbackKg, 2);
        }

        $applyReduction = ($gender === 'L' && $tinggiCm >= 160.0) || ($gender === 'P' && $tinggiCm >= 150.0);
        $bbi = $applyReduction ? ($tinggiCm - 100.0) * 0.9 : ($tinggiCm - 100.0);

        return round(max(10.0, $bbi), 2);
    }

    public function resolveAkgForDemographics(string $jenisKelamin, int $umurTahun): ?AkgStandard
    {
        if ($umurTahun <= 9) {
            $group = match (true) {
                $umurTahun <= 3 => '1 - 3 tahun',
                $umurTahun <= 6 => '4 - 6 tahun',
                default => '7 - 9 tahun',
            };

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

    public function evaluateMacroDistribution(array $macroEnergyPercent): array
    {
        $specs = [
            'karbohidrat' => ['pct' => (float) ($macroEnergyPercent['karbohidrat_pct'] ?? 0), 'min' => 55.0, 'max' => 65.0, 'range' => '55-65%'],
            'protein' => ['pct' => (float) ($macroEnergyPercent['protein_pct'] ?? 0), 'min' => 10.0, 'max' => 15.0, 'range' => '10-15%'],
            'lemak' => ['pct' => (float) ($macroEnergyPercent['lemak_pct'] ?? 0), 'min' => 20.0, 'max' => 30.0, 'range' => '20-30%'],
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
            } elseif ($pct > $s['max']) {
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
}
