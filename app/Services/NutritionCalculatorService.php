<?php

namespace App\Services;

use App\Models\AkgStandard;
use App\Models\DbmpExchange;
use App\Models\FoodTkpi;

class NutritionCalculatorService
{
    private const NUTRIENT_FIELDS = [
        'energi_kkal', 'air_g', 'protein_total_g', 'protein_hewani_g', 'protein_nabati_g',
        'lemak_g', 'karbohidrat_g', 'serat_g', 'kalsium_mg', 'fosfor_mg', 'besi_mg',
        'magnesium_mg', 'natrium_mg', 'kalium_mg', 'tembaga_mg', 'seng_mg', 'selenium_mcg',
        'vit_a_mcg', 'karoten_total_mcg', 'thiamin_b1_mg', 'riboflavin_b2_mg', 'niasin_b3_mg',
        'vit_c_mg', 'folat_mcg', 'vit_b12_mcg', 'vit_d_mcg', 'vit_e_mg', 'vit_k_mcg',
    ];

    /**
     * Deterministic calculation: Zero LLM Math.
     * Formula: (berat_g / 100) * (bdd_persen / 100) * value_per_100g_bdd
     *
     * @param array<int, array{kode_pangan: string, berat_g: float, use_bdd?: bool, urt_label?: ?string}> $items
     */
    public function calculateMenu(array $items, ?int $akgStandardId = null): array
    {
        $codes = array_values(array_unique(array_column($items, 'kode_pangan')));
        $foods = FoodTkpi::whereIn('kode_pangan', $codes)->get()->keyBy('kode_pangan');

        $totals = array_fill_keys(self::NUTRIENT_FIELDS, 0.0);
        $breakdown = [];
        $clinicalFlags = [];

        foreach ($items as $item) {
            $kode = $item['kode_pangan'] ?? '';
            $berat = max(0.0, (float) ($item['berat_g'] ?? 0));
            $useBdd = (bool) ($item['use_bdd'] ?? true);

            /** @var FoodTkpi|null $food */
            $food = $foods->get($kode);
            if (!$food || $berat <= 0) {
                continue;
            }

            $bdd = $useBdd ? ((float) ($food->bdd_persen ?? 100.0)) : 100.0;
            $factor = ($berat / 100.0) * ($bdd / 100.0);

            $rowNutrients = [];
            foreach (self::NUTRIENT_FIELDS as $field) {
                $val = $food->{$field} !== null ? round((float) $food->{$field} * $factor, 2) : 0.0;
                $rowNutrients[$field] = $val;
                $totals[$field] = round($totals[$field] + $val, 2);
            }

            // Check DBMP clinical flags by matching ingredient name
            $dbmpMatch = $this->findDbmpMatch($food->nama_pangan);
            $itemFlags = [];
            if ($dbmpMatch) {
                if ($dbmpMatch->tinggi_natrium) {
                    $itemFlags[] = 'Tinggi Natrium (Na+)';
                }
                if ($dbmpMatch->tinggi_kalium) {
                    $itemFlags[] = 'Tinggi Kalium (K+)';
                }
                if ($dbmpMatch->tinggi_purin) {
                    $itemFlags[] = 'Tinggi Purin';
                }
                if ($dbmpMatch->tinggi_kolesterol) {
                    $itemFlags[] = 'Tinggi Kolesterol';
                }
                foreach ($itemFlags as $fl) {
                    $clinicalFlags[$fl][] = $food->nama_pangan;
                }
            }

            $breakdown[] = [
                'kode_pangan' => $food->kode_pangan,
                'nama_pangan' => $food->nama_pangan,
                'kelompok' => $food->kelompok,
                'berat_g' => $berat,
                'bdd_persen' => $bdd,
                'urt_label' => $item['urt_label'] ?? ($dbmpMatch?->urt),
                'nutrients' => $rowNutrients,
                'flags' => $itemFlags,
                'swaps' => $dbmpMatch ? $this->suggestSwaps($dbmpMatch) : [],
            ];
        }

        // Compute Na:K ratio (important clinical indicator for hypertension)
        $naKRatio = ($totals['kalium_mg'] > 0)
            ? round($totals['natrium_mg'] / $totals['kalium_mg'], 2)
            : null;

        // Evaluate against AKG Permenkes 2019
        $akgEval = null;
        $warnings = [];
        $akg = $akgStandardId
            ? AkgStandard::find($akgStandardId)
            : AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->first();

        if ($akg) {
            $akgMap = [
                'energi_kkal' => (float) $akg->energi_kkal,
                'protein_total_g' => (float) $akg->protein_g,
                'lemak_g' => (float) $akg->lemak_total_g,
                'karbohidrat_g' => (float) $akg->karbohidrat_g,
                'serat_g' => (float) $akg->serat_g,
                'natrium_mg' => (float) $akg->natrium_mg,
                'kalium_mg' => (float) $akg->kalium_mg,
                'kalsium_mg' => (float) $akg->kalsium_mg,
                'besi_mg' => (float) $akg->besi_mg,
                'vit_c_mg' => (float) $akg->vit_c_mg,
            ];

            $percentages = [];
            foreach ($akgMap as $key => $target) {
                $percentages[$key] = $target > 0 ? round(($totals[$key] / $target) * 100, 1) : null;
            }

            $akgEval = [
                'id' => $akg->id,
                'label' => "{$akg->kategori} ({$akg->kelompok_umur})",
                'targets' => $akgMap,
                'percentages' => $percentages,
            ];

            if (($percentages['natrium_mg'] ?? 0) >= 80) {
                $warnings[] = "Asupan Natrium sudah mencapai {$percentages['natrium_mg']}% dari batas AKG harian ({$akg->natrium_mg} mg). Perhatikan risiko hipertensi.";
            }
            if ($naKRatio !== null && $naKRatio > 1.0) {
                $warnings[] = "Rasio Natrium:Kalium tinggi ({$naKRatio}). Disarankan menambah sumber kalium (sayur/buah).";
            }
        }

        foreach ($clinicalFlags as $flag => $names) {
            $uniqueNames = implode(', ', array_unique($names));
            $warnings[] = "Peringatan DBMP ({$flag}): ditemukan pada {$uniqueNames}.";
        }

        $macroKcal = ($totals['protein_total_g'] * 4.0) + ($totals['lemak_g'] * 9.0) + ($totals['karbohidrat_g'] * 4.0);
        $macroEnergyPercent = $macroKcal > 0 ? [
            'protein_pct' => round((($totals['protein_total_g'] * 4.0) / $macroKcal) * 100, 1),
            'lemak_pct' => round((($totals['lemak_g'] * 9.0) / $macroKcal) * 100, 1),
            'karbohidrat_pct' => round((($totals['karbohidrat_g'] * 4.0) / $macroKcal) * 100, 1),
        ] : [
            'protein_pct' => 0.0,
            'lemak_pct' => 0.0,
            'karbohidrat_pct' => 0.0,
        ];

        return [
            'totals' => $totals,
            'macro_energy_percent' => $macroEnergyPercent,
            'na_k_ratio' => $naKRatio,
            'akg_evaluation' => $akgEval,
            'warnings' => $warnings,
            'items' => $breakdown,
        ];
    }

    /**
     * Aggregate already-logged MealLogItem rows into the same 28-nutrient + AKG structure
     * used by Menu Composer (Zero LLM Math).
     *
     * @param iterable<int, \App\Models\MealLogItem> $items
     */
    public function summarizeLoggedItems(iterable $items, ?AkgStandard $akg = null): array
    {
        $totals = array_fill_keys(self::NUTRIENT_FIELDS, 0.0);

        foreach ($items as $item) {
            $micro = is_array($item->micronutrients_json) ? $item->micronutrients_json : [];
            $fallbacks = [
                'energi_kkal' => (float) ($item->energi_kkal ?? 0),
                'protein_total_g' => (float) ($item->protein_g ?? 0),
                'lemak_g' => (float) ($item->lemak_g ?? 0),
                'karbohidrat_g' => (float) ($item->karbohidrat_g ?? 0),
                'serat_g' => (float) ($item->serat_g ?? 0),
                'natrium_mg' => (float) ($item->natrium_mg ?? 0),
                'kalium_mg' => (float) ($item->kalium_mg ?? 0),
            ];

            foreach (self::NUTRIENT_FIELDS as $field) {
                $val = array_key_exists($field, $micro) && $micro[$field] !== null
                    ? (float) $micro[$field]
                    : ($fallbacks[$field] ?? 0.0);
                $totals[$field] = round($totals[$field] + $val, 2);
            }
        }

        $naKRatio = ($totals['kalium_mg'] > 0)
            ? round($totals['natrium_mg'] / $totals['kalium_mg'], 2)
            : null;

        $akg ??= AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->first();
        $akgEval = null;
        if ($akg) {
            $akgMap = [
                'energi_kkal' => (float) $akg->energi_kkal,
                'protein_total_g' => (float) $akg->protein_g,
                'lemak_g' => (float) $akg->lemak_total_g,
                'karbohidrat_g' => (float) $akg->karbohidrat_g,
                'serat_g' => (float) $akg->serat_g,
                'natrium_mg' => (float) $akg->natrium_mg,
                'kalium_mg' => (float) $akg->kalium_mg,
                'kalsium_mg' => (float) $akg->kalsium_mg,
                'besi_mg' => (float) $akg->besi_mg,
                'vit_c_mg' => (float) $akg->vit_c_mg,
            ];

            $percentages = [];
            foreach ($akgMap as $key => $target) {
                $percentages[$key] = $target > 0 ? round(($totals[$key] / $target) * 100, 1) : null;
            }

            $akgEval = [
                'id' => $akg->id,
                'label' => "{$akg->kategori} ({$akg->kelompok_umur})",
                'targets' => $akgMap,
                'percentages' => $percentages,
            ];
        }

        $macroKcal = ($totals['protein_total_g'] * 4.0) + ($totals['lemak_g'] * 9.0) + ($totals['karbohidrat_g'] * 4.0);
        $macroEnergyPercent = $macroKcal > 0 ? [
            'protein_pct' => round((($totals['protein_total_g'] * 4.0) / $macroKcal) * 100, 1),
            'lemak_pct' => round((($totals['lemak_g'] * 9.0) / $macroKcal) * 100, 1),
            'karbohidrat_pct' => round((($totals['karbohidrat_g'] * 4.0) / $macroKcal) * 100, 1),
        ] : [
            'protein_pct' => 0.0,
            'lemak_pct' => 0.0,
            'karbohidrat_pct' => 0.0,
        ];

        return [
            'totals' => $totals,
            'macro_energy_percent' => $macroEnergyPercent,
            'na_k_ratio' => $naKRatio,
            'akg_evaluation' => $akgEval,
        ];
    }

    private function findDbmpMatch(string $foodName): ?DbmpExchange
    {
        $firstWord = explode(',', trim($foodName))[0];
        return DbmpExchange::where('bahan_makanan', 'LIKE', "%{$firstWord}%")->first();
    }

    /**
     * Suggest equivalent food swaps from the same DBMP golongan (preferring lower sodium).
     */
    public function suggestSwaps(DbmpExchange $source, int $limit = 3): array
    {
        return DbmpExchange::where('golongan', $source->golongan)
            ->where('id', '!=', $source->id)
            ->where('tinggi_natrium', false)
            ->limit($limit)
            ->get(['bahan_makanan', 'berat_g', 'urt', 'standar_kalori_kkal'])
            ->toArray();
    }
}
