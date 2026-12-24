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

    public function exportSingleStudent(User $student): string
    {
        $student->loadMissing(['akgStandard', 'mealLogs.items']);

        return $this->buildStudentsWorkbook(collect([$student]));
    }

    /**
     * @param iterable<int, User> $students
     */
    private function buildStudentsWorkbook(iterable $students): string
    {
        $defaultAkg = AkgStandard::where('kategori', 'Laki-laki')
            ->where('kelompok_umur', '19 - 29 tahun')
            ->first();

        $respondentHeaders = [
            'NIM', 'Nama', 'Email', 'Jenis_Kelamin_Kode', 'Jenis_Kelamin', 'Umur_Thn',
            'BB_kg', 'TB_cm', 'Lingkar_Pinggang_cm', 'Obesitas_Sentral_Kode',
            'IMT', 'Kategori_IMT_Kode', 'Kategori_IMT', 'BBI_kg', 'BB_Adjusted_kg', 'Faktor_Koreksi_BB',
            'Profil_AKG', 'Jumlah_Log', 'Jumlah_Hari_Log',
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
            $akg = $student->akgStandard ?: $defaultAkg;
            $logs = $student->mealLogs->sortBy([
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

            $respondentRows[] = [
                $student->username ?: '',
                $student->name,
                $student->email,
                $antro['jenis_kelamin_kode'],
                $antro['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($antro['jenis_kelamin'] === 'P' ? 'Perempuan' : ''),
                $antro['umur_tahun'],
                $antro['berat_badan_kg'],
                $antro['tinggi_badan_cm'],
                $antro['lingkar_pinggang_cm'],
                $antro['obesitas_sentral_kode'],
                $antro['imt'],
                $antro['imt_kode'],
                $antro['imt_kategori'] ?? '',
                $antro['bbi_kg'],
                $antro['bb_adjusted_kg'],
                $antro['correction_factor'],
                $summary['akg_evaluation']['label'] ?? '',
                $logs->count(),
                $uniqueDays,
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
            ['Obesitas_Sentral_Kode', 'Status Obesitas Sentral', 'Nominal', '0 = Normal; 1 = Obesitas Sentral (L > 90 cm, P > 80 cm)'],
            ['IMT', 'Indeks Massa Tubuh (kg/m2)', 'Scale', 'BB (kg) / (TB (m))^2'],
            ['Kategori_IMT_Kode', 'Kategori IMT', 'Ordinal', '1 = BB Kurang (<18.5); 2 = Normal (18.5-22.9); 3 = BB Lebih (23.0-24.9); 4 = Obesitas I (25.0-29.9); 5 = Obesitas II (>=30.0)'],
            ['BBI_kg', 'Berat Badan Ideal (kg)', 'Scale', 'Rumus Broca modifikasi'],
            ['BB_Adjusted_kg', 'Berat Badan Penyesuaian (kg)', 'Scale', 'BBI + 0.25 * (BB Aktual - BBI)'],
            ['Faktor_Koreksi_BB', 'Faktor Koreksi Target AKG', 'Scale', 'BB Dasar Koreksi / BB Referensi Tabel AKG'],
            ['Status_Energi_Kode', 'Tingkat Kecukupan Energi', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Status_Protein_Kode', 'Tingkat Kecukupan Protein', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Status_Lemak_Kode', 'Tingkat Kecukupan Lemak', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Status_Karbo_Kode', 'Tingkat Kecukupan Karbohidrat', 'Ordinal', '1 = Kurang (<80%); 2 = Cukup (80-110%); 3 = Lebih (>110%)'],
            ['Persen_Energi_Karbo', 'Proporsi Energi Karbohidrat (%)', 'Scale', 'Anjuran Pedoman Gizi Seimbang: 55-65%'],
            ['Persen_Energi_Protein', 'Proporsi Energi Protein (%)', 'Scale', 'Anjuran Pedoman Gizi Seimbang: 10-15%'],
            ['Persen_Energi_Lemak', 'Proporsi Energi Lemak (%)', 'Scale', 'Anjuran Pedoman Gizi Seimbang: 20-30%'],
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
