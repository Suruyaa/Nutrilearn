<?php

namespace App\Http\Controllers;

use App\Models\AkgStandard;
use App\Models\DbmpExchange;
use App\Models\FeedbackSuggestion;
use App\Models\FoodTkpi;
use App\Models\LearningQueue;
use App\Models\MealLog;
use App\Models\User;
use App\Models\VerifiedDishMemory;
use App\Services\AnthropometryService;
use App\Services\DuckDuckGoService;
use App\Services\GeminiApiService;
use App\Services\NutritionCalculatorService;
use App\Services\RateLimitService;
use App\Services\SpssExcelExportService;
use App\Services\UymAuthService;
use App\Services\VisualRagService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NutrilearnController extends Controller
{
    public function index(Request $request, string $initialTab = 'menu')
    {
        $user = $request->user();
        $akg = $user->akg_standard_id
            ? AkgStandard::find($user->akg_standard_id)
            : AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->first();
        $initialAnthropometry = app(AnthropometryService::class)->evaluate($user, $akg);
        $showOnboarding = $user->shouldAutoStartIntroTour();
        $tourConfig = [
            'skipGuidedTour' => (bool) $user->skip_guided_tour,
            'autoStartIntro' => $user->shouldAutoStartIntroTour(),
            'autoStartCompose' => $user->shouldAutoStartComposeTour(),
            'role' => $user->role,
        ];

        return view('nutrilearn', compact('user', 'initialTab', 'initialAnthropometry', 'showOnboarding', 'tourConfig'));
    }

    public function completeOnboarding(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->onboarding_completed_at === null) {
            $user->forceFill(['onboarding_completed_at' => now()])->save();
        }

        return response()->json([
            'completed' => true,
            'onboarding_completed_at' => $user->onboarding_completed_at?->toIso8601String(),
        ]);
    }

    public function updateTourStatus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => 'required|in:intro,compose,all',
        ]);

        $user = $request->user();
        $now = now();
        $updates = [];

        if (in_array($validated['scope'], ['intro', 'all'], true) && $user->onboarding_completed_at === null) {
            $updates['onboarding_completed_at'] = $now;
        }
        if (in_array($validated['scope'], ['compose', 'all'], true) && $user->compose_tour_completed_at === null) {
            $updates['compose_tour_completed_at'] = $now;
        }

        if (!empty($updates)) {
            $user->forceFill($updates)->save();
        }

        return response()->json([
            'updated' => true,
            'scope' => $validated['scope'],
            'onboarding_completed_at' => $user->onboarding_completed_at?->toIso8601String(),
            'compose_tour_completed_at' => $user->compose_tour_completed_at?->toIso8601String(),
        ]);
    }

    public function searchFoods(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $limit = min(30, max(5, (int) $request->query('limit', 15)));

        if (mb_strlen($q) < 2) {
            return response()->json(['tkpi' => []]);
        }

        $cols = [
            'kode_pangan', 'nama_pangan', 'kelompok', 'bdd_persen',
            'energi_kkal', 'protein_total_g', 'lemak_g', 'karbohidrat_g',
            'natrium_mg', 'kalium_mg',
        ];

        $tkpi = FoodTkpi::search($q, $limit, $cols)->map(fn ($f) => [
            'source' => 'TKPI',
            'kode_pangan' => $f->kode_pangan,
            'nama_pangan' => $f->nama_pangan,
            'kelompok' => $f->kelompok,
            'bdd_persen' => (float) $f->bdd_persen,
            'energi_kkal' => (float) ($f->energi_kkal ?? 0),
            'protein_total_g' => (float) ($f->protein_total_g ?? 0),
            'lemak_g' => (float) ($f->lemak_g ?? 0),
            'karbohidrat_g' => (float) ($f->karbohidrat_g ?? 0),
            'natrium_mg' => (float) ($f->natrium_mg ?? 0),
            'kalium_mg' => (float) ($f->kalium_mg ?? 0),
        ]);

        return response()->json([
            'tkpi' => $tkpi,
        ]);
    }

    public function listAkg(): JsonResponse
    {
        $akg = AkgStandard::all([
            'id', 'kategori', 'kelompok_umur', 'berat_badan_kg', 'tinggi_badan_cm',
            'energi_kkal', 'protein_g', 'lemak_total_g', 'karbohidrat_g', 'serat_g',
            'natrium_mg', 'kalium_mg', 'kalsium_mg', 'besi_mg', 'vit_c_mg',
        ]);
        return response()->json($akg);
    }

    public function updateAkgProfile(Request $request, AnthropometryService $antro): JsonResponse
    {
        $validated = $request->validate([
            'akg_standard_id' => 'required|integer|exists:akg_standards,id',
        ]);

        $user = $request->user();
        $user->update([
            'akg_standard_id' => $validated['akg_standard_id'],
        ]);

        $akg = AkgStandard::find($validated['akg_standard_id']);

        return response()->json([
            'saved' => true,
            'akg_standard_id' => $validated['akg_standard_id'],
            'anthropometry' => $antro->evaluate($user->fresh(), $akg),
        ]);
    }

    public function getAnthropometryProfile(Request $request, AnthropometryService $antro): JsonResponse
    {
        $user = $request->user();
        $akg = $user->akg_standard_id
            ? AkgStandard::find($user->akg_standard_id)
            : AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->first();

        return response()->json([
            'akg_standard_id' => $akg?->id,
            'anthropometry' => $antro->evaluate($user, $akg),
        ]);
    }

    public function updateAnthropometryProfile(Request $request, AnthropometryService $antro): JsonResponse
    {
        $validated = $request->validate([
            'jenis_kelamin' => 'required|in:L,P',
            'umur_tahun' => 'required|integer|min:0|max:120',
            'umur_bulan' => 'nullable|integer|min:0|max:59',
            'berat_badan_kg' => 'required|numeric|min:2|max:250',
            'tinggi_badan_cm' => 'required|numeric|min:45|max:230',
            'lingkar_pinggang_cm' => 'nullable|numeric|min:30|max:220',
            'akg_standard_id' => 'nullable|integer|exists:akg_standards,id',
        ]);

        $umurTahun = (int) $validated['umur_tahun'];
        $umurBulan = isset($validated['umur_bulan']) ? (int) $validated['umur_bulan'] : null;
        if ($umurTahun < 5) {
            if ($umurBulan === null) {
                throw ValidationException::withMessages([
                    'umur_bulan' => 'Umur dalam bulan wajib diisi untuk anak di bawah 5 tahun.',
                ]);
            }
            $umurTahun = intdiv($umurBulan, 12);
        } else {
            $umurBulan = null;
        }

        $akg = !empty($validated['akg_standard_id'])
            ? AkgStandard::find((int) $validated['akg_standard_id'])
            : $antro->resolveAkgForDemographics($validated['jenis_kelamin'], $umurTahun, $umurBulan);

        $user = $request->user();
        $user->update([
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'umur_tahun' => $umurTahun,
            'umur_bulan' => $umurBulan,
            'berat_badan_kg' => round((float) $validated['berat_badan_kg'], 2),
            'tinggi_badan_cm' => round((float) $validated['tinggi_badan_cm'], 2),
            'lingkar_pinggang_cm' => isset($validated['lingkar_pinggang_cm']) && $validated['lingkar_pinggang_cm'] !== null
                ? round((float) $validated['lingkar_pinggang_cm'], 2)
                : null,
            'akg_standard_id' => $akg?->id ?? $user->akg_standard_id,
        ]);

        return response()->json([
            'saved' => true,
            'akg_standard_id' => $user->akg_standard_id,
            'anthropometry' => $antro->evaluate($user->fresh(), $akg),
        ]);
    }

    public function calculateMenu(Request $request, NutritionCalculatorService $calc): JsonResponse
    {
        $validated = $request->validate([
            'akg_standard_id' => 'nullable|integer|exists:akg_standards,id',
            'items' => 'required|array|min:1',
            'items.*.kode_pangan' => 'required|string',
            'items.*.berat_g' => 'required|numeric|min:0.1|max:5000',
            'items.*.use_bdd' => 'nullable|boolean',
            'items.*.urt_label' => 'nullable|string|max:100',
        ]);

        $akgId = $validated['akg_standard_id'] ?? $request->user()->akg_standard_id;
        $result = $calc->calculateMenu($validated['items'], $akgId, $request->user());
        return response()->json($result);
    }

    public function saveMealLog(Request $request, NutritionCalculatorService $calc): JsonResponse
    {
        $validated = $request->validate([
            'meal_type' => 'required|in:pagi,siang,malam,selingan',
            'dish_name' => 'nullable|string|max:200',
            'source' => 'nullable|in:manual,scan',
            'akg_standard_id' => 'nullable|integer|exists:akg_standards,id',
            'items' => 'required|array|min:1',
            'items.*.kode_pangan' => 'required|string',
            'items.*.berat_g' => 'required|numeric|min:0.1|max:5000',
            'items.*.urt_label' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        $akgId = $validated['akg_standard_id'] ?? $user->akg_standard_id;
        $result = $calc->calculateMenu($validated['items'], $akgId, $user);

        $log = MealLog::create([
            'user_id' => $user->id,
            'session_key' => 'user_' . $user->id,
            'akg_standard_id' => $akgId,
            'log_date' => now()->toDateString(),
            'meal_type' => $validated['meal_type'],
            'dish_name' => $validated['dish_name'] ?? 'Menu Harian',
            'source' => $validated['source'] ?? 'manual',
        ]);

        foreach ($result['items'] as $item) {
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

        return response()->json(['saved' => true, 'meal_log_id' => $log->id, 'calculation' => $result]);
    }

    public function listMealLogs(Request $request): JsonResponse
    {
        $logs = MealLog::with('items')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('log_date')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json($logs);
    }

    public function myLogsDetail(Request $request, NutritionCalculatorService $calc, AnthropometryService $antro): JsonResponse
    {
        return response()->json($this->buildUserRecapDetail($request->user(), $calc, $antro));
    }

    public function exportMyLogsExcel(Request $request, SpssExcelExportService $exporter): BinaryFileResponse
    {
        $user = $request->user();
        $requestedIds = $this->parseRequestedLogIds($request);
        $selectedIds = null;

        if ($requestedIds !== null) {
            $selectedIds = MealLog::where('user_id', $user->id)
                ->whereIn('id', $requestedIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($selectedIds)) {
                abort(422, 'Tidak ada log makan valid yang dipilih untuk diekspor.');
            }
        }

        $path = $exporter->exportSingleStudent($user, $selectedIds);
        $slug = Str::slug($user->username ?: $user->name, '_');
        $suffix = $selectedIds === null
            ? ''
            : (count($selectedIds) === 1 ? "_log{$selectedIds[0]}" : '_' . count($selectedIds) . 'log');
        $filename = "nutrilearn_riwayat_{$slug}{$suffix}_" . now()->format('Ymd') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function scanFood(
        Request $request,
        VisualRagService $rag,
        GeminiApiService $gemini,
        RateLimitService $rateLimit
    ): JsonResponse {
        $request->validate([
            'image' => 'required|image|max:10240',
        ]);

        $user = $request->user();
        $quota = $rateLimit->checkAndIncrement('user_' . $user->id, 'scan', $user->id);
        if (!$quota['allowed']) {
            return response()->json([
                'error' => "Batas harian scan ({$quota['limit']}x/hari) telah tercapai.",
            ], 429);
        }

        $relativePath = $rag->storeCompressedImage($request->file('image'), 'scans/temp');
        $absolutePath = Storage::disk('public')->path($relativePath);

        $recentMemories = VerifiedDishMemory::where('status', 'auto_verified')
            ->orderByDesc('verified_count')
            ->limit(5)
            ->get(['dish_name', 'visual_description', 'components_json'])
            ->toArray();

        $vision = $gemini->analyzeFoodImage($absolutePath, $recentMemories);
        if (isset($vision['error'])) {
            return response()->json([
                'error' => $vision['error'],
                'image_path' => $relativePath,
                'image_url' => Storage::disk('public')->url($relativePath),
                'quota' => $quota,
            ], 422);
        }

        $dishName = $vision['dish_name'] ?? 'Makanan Terdeteksi';
        $recipes = $rag->searchIndonesianRecipes($dishName, 3);
        $memoryMatches = $rag->findSimilarDishesByName($dishName, 2);

        $groundedIngredients = [];
        foreach ($vision['ingredients'] ?? [] as $ing) {
            $ingName = trim((string) ($ing['name'] ?? ''));
            if ($ingName === '') {
                continue;
            }
            $candidates = FoodTkpi::search($ingName, 5);
            $best = $candidates->first();

            $groundedIngredients[] = [
                'detected_name' => $ingName,
                'estimated_gram' => (float) ($ing['estimated_gram'] ?? 100),
                'urt' => $ing['urt'] ?? null,
                'matched_kode_pangan' => $best?->kode_pangan,
                'matched_nama_pangan' => $best?->nama_pangan,
                'candidates' => $candidates->map(fn ($c) => [
                    'kode_pangan' => $c->kode_pangan,
                    'nama_pangan' => $c->nama_pangan,
                    'energi_kkal' => (float) ($c->energi_kkal ?? 0),
                    'natrium_mg' => (float) ($c->natrium_mg ?? 0),
                ])->values(),
            ];
        }

        if (empty($memoryMatches)) {
            LearningQueue::create([
                'type' => 'gap',
                'dish_name' => $dishName,
                'image_path' => $relativePath,
                'payload_json' => [
                    'visual_description' => $vision['visual_description'] ?? '',
                    'recipes_found' => count($recipes),
                ],
                'status' => 'pending',
            ]);
        }

        return response()->json([
            'dish_name' => $dishName,
            'visual_description' => $vision['visual_description'] ?? '',
            'confidence' => $vision['confidence'] ?? null,
            'hidden_seasoning_notes' => $vision['hidden_seasoning_notes'] ?? '',
            'image_path' => $relativePath,
            'image_url' => Storage::disk('public')->url($relativePath),
            'ingredients' => $groundedIngredients,
            'recipe_references' => $recipes,
            'memory_matches' => $memoryMatches,
            'quota' => $quota,
        ]);
    }

    public function confirmScan(Request $request, NutritionCalculatorService $calc): JsonResponse
    {
        $validated = $request->validate([
            'dish_name' => 'required|string|max:200',
            'visual_description' => 'nullable|string',
            'image_path' => ['nullable', 'string', 'max:255', 'regex:/^scans\/temp\/dish_[a-zA-Z0-9._-]+\.jpg$/'],
            'akg_standard_id' => 'nullable|integer|exists:akg_standards,id',
            'save_to_learning' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.kode_pangan' => 'required|string',
            'items.*.berat_g' => 'required|numeric|min:0.1|max:5000',
            'items.*.urt_label' => 'nullable|string|max:100',
        ]);

        $akgId = $validated['akg_standard_id'] ?? $request->user()->akg_standard_id;
        $calculation = $calc->calculateMenu($validated['items'], $akgId, $request->user());

        $queued = false;
        if ($validated['save_to_learning'] ?? true) {
            LearningQueue::create([
                'type' => 'correction',
                'dish_name' => $validated['dish_name'],
                'image_path' => $validated['image_path'] ?? null,
                'payload_json' => [
                    'visual_description' => $validated['visual_description'] ?? $validated['dish_name'],
                    'components' => array_map(fn ($i) => [
                        'kode_pangan' => $i['kode_pangan'],
                        'berat_g' => (float) $i['berat_g'],
                        'urt' => $i['urt_label'] ?? null,
                    ], $validated['items']),
                ],
                'status' => 'pending',
            ]);
            $queued = true;
        }

        return response()->json([
            'calculation' => $calculation,
            'learning_queued' => $queued,
        ]);
    }

    public function chat(
        Request $request,
        VisualRagService $rag,
        GeminiApiService $gemini,
        DuckDuckGoService $ddg,
        RateLimitService $rateLimit
    ): JsonResponse {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'akg_standard_id' => 'nullable|integer|exists:akg_standards,id',
            'use_web_fallback' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $userKey = 'user_' . $user->id;
        $quota = $rateLimit->checkAndIncrement($userKey, 'chat', $user->id);
        if (!$quota['allowed']) {
            return response()->json([
                'error' => "Batas harian chat ({$quota['limit']}x/hari) telah tercapai.",
            ], 429);
        }

        $msg = trim($validated['message']);
        $foodQuery = $this->extractFoodKeywords($msg);
        $citations = [];

        $tkpiMatches = $foodQuery !== ''
            ? FoodTkpi::search($foodQuery, 5)->map(fn ($f) => [
                'kode' => $f->kode_pangan,
                'nama' => $f->nama_pangan,
                'bdd_persen' => $f->bdd_persen,
                'energi_kkal' => $f->energi_kkal,
                'protein_g' => $f->protein_total_g,
                'lemak_g' => $f->lemak_g,
                'karbohidrat_g' => $f->karbohidrat_g,
                'serat_g' => $f->serat_g,
                'natrium_mg' => $f->natrium_mg,
                'kalium_mg' => $f->kalium_mg,
                'kalsium_mg' => $f->kalsium_mg,
                'besi_mg' => $f->besi_mg,
            ])->toArray()
            : [];

        foreach ($tkpiMatches as $m) {
            $citations[] = "TKPI: {$m['nama']}";
        }

        $dbmpRows = $foodQuery !== ''
            ? DbmpExchange::whereRaw('MATCH(bahan_makanan, golongan) AGAINST(? IN NATURAL LANGUAGE MODE)', [$foodQuery])
                ->limit(5)
                ->get(['golongan', 'sub_golongan', 'standar_kalori_kkal', 'standar_protein_g', 'standar_lemak_g', 'standar_karbohidrat_g', 'bahan_makanan', 'berat_g', 'urt', 'tinggi_natrium', 'tinggi_kalium', 'tinggi_purin', 'tinggi_kolesterol', 'serat_level'])
            : collect();

        $dbmpMatches = $dbmpRows->toArray();
        $dbmpSwaps = [];
        if ($dbmpRows->isNotEmpty()) {
            $citations[] = 'DBMP PERSAGI';
            $golongan = $dbmpRows->first()->golongan;
            $dbmpSwaps = DbmpExchange::where('golongan', $golongan)
                ->where('tinggi_natrium', false)
                ->limit(8)
                ->get(['golongan', 'bahan_makanan', 'berat_g', 'urt', 'standar_kalori_kkal', 'standar_karbohidrat_g', 'serat_level'])
                ->toArray();
        }

        $verifiedMemories = $foodQuery !== '' ? $rag->findSimilarDishesByName($foodQuery, 3) : [];
        $recipes = $foodQuery !== '' ? $rag->searchIndonesianRecipes($foodQuery, 2) : [];

        $akgId = $validated['akg_standard_id'] ?? $user->akg_standard_id;
        $akg = $akgId
            ? AkgStandard::find($akgId)
            : AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->first();

        $effectiveAkg = app(AnthropometryService::class)->resolveEffectiveAkg($akg, $user);
        $baseAkg = $effectiveAkg['base_akg'] ?? $akg;
        $addAkg = $effectiveAkg['addition_akg'];
        $akgEffectiveLabel = $effectiveAkg['label'] ?? ($akg ? "{$akg->kategori} ({$akg->kelompok_umur})" : null);

        $mentionsAkg = (bool) preg_match('/\b(akg|batas|target|kebutuhan|harian|kalori|energi|natrium|garam|protein|serat|kalium)\b/i', $msg);
        if ($akg && ($mentionsAkg || !empty($tkpiMatches) || !empty($dbmpMatches))) {
            $citations[] = "AKG Permenkes 2019: {$akgEffectiveLabel}";
        }

        $webResults = [];
        if (($validated['use_web_fallback'] ?? true) && $foodQuery !== '' && empty($tkpiMatches) && empty($dbmpMatches) && empty($verifiedMemories)) {
            $webResults = $ddg->search($foodQuery . ' gizi makanan Indonesia', 3);
            foreach ($webResults as $wr) {
                $citations[] = 'Web: ' . ($wr['url'] ?? '');
            }
        }

        $groundedContext = [
            'tkpi_per_100g_bdd' => $tkpiMatches,
            'dbmp_persagi' => $dbmpMatches,
            'dbmp_penukar_rendah_natrium_segolongan' => $dbmpSwaps,
            'verified_dish_memory' => $verifiedMemories,
            'indonesian_recipes' => $recipes,
            'akg_target' => $baseAkg ? [
                'kelompok' => $akgEffectiveLabel,
                'energi_kkal' => round((float) $baseAkg->energi_kkal + (float) ($addAkg?->energi_kkal ?? 0), 1),
                'protein_g' => round((float) $baseAkg->protein_g + (float) ($addAkg?->protein_g ?? 0), 1),
                'natrium_mg' => round((float) $baseAkg->natrium_mg + (float) ($addAkg?->natrium_mg ?? 0), 1),
                'kalium_mg' => round((float) $baseAkg->kalium_mg + (float) ($addAkg?->kalium_mg ?? 0), 1),
            ] : null,
            'web_fallback_ddg' => $webResults,
            'citations' => array_values(array_unique($citations)),
        ];

        $history = DB::table('chat_messages')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(6)
            ->get(['role', 'content'])
            ->reverse()
            ->map(fn ($r) => ['role' => $r->role, 'content' => $r->content])
            ->values()
            ->toArray();

        $aiResult = $gemini->chatGrounded($msg, $groundedContext, $history);

        DB::table('chat_messages')->insert([
            [
                'user_id' => $user->id,
                'session_key' => $userKey,
                'role' => 'user',
                'content' => $msg,
                'citations_json' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $user->id,
                'session_key' => $userKey,
                'role' => 'assistant',
                'content' => $aiResult['reply'],
                'citations_json' => json_encode($aiResult['citations'] ?? []),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        return response()->json([
            'reply' => $aiResult['reply'],
            'citations' => $aiResult['citations'] ?? [],
            'db_matches_count' => count($tkpiMatches),
            'quota' => $quota,
        ]);
    }

    public function listMemory(): JsonResponse
    {
        return response()->json([
            'verified_dishes' => VerifiedDishMemory::orderByDesc('updated_at')->limit(30)->get([
                'id', 'dish_name', 'image_path', 'components_json', 'status', 'verified_count', 'source', 'audit_note', 'updated_at',
            ]),
            'learning_queue' => LearningQueue::orderByDesc('created_at')->limit(30)->get([
                'id', 'type', 'dish_name', 'status', 'audit_note', 'processed_at', 'created_at',
            ]),
        ]);
    }

    public function deleteMemory(int $id): JsonResponse
    {
        $dish = VerifiedDishMemory::findOrFail($id);
        $dish->delete();
        return response()->json(['deleted' => true]);
    }

    public function deleteQueueItem(int $id): JsonResponse
    {
        $item = LearningQueue::findOrFail($id);
        $item->delete();
        return response()->json(['deleted' => true]);
    }

    public function clearLearningQueue(): JsonResponse
    {
        $deleted = LearningQueue::query()->delete();
        return response()->json(['deleted' => true, 'count' => $deleted]);
    }

    public function runLearningNow(): JsonResponse
    {
        Artisan::call('nutrilearn:learn');
        return response()->json([
            'ran' => true,
            'output' => trim(Artisan::output()),
        ]);
    }

    public function dosenRecap(AnthropometryService $antro): JsonResponse
    {
        $defaultAkg = AkgStandard::where('kategori', 'Laki-laki')
            ->where('kelompok_umur', '19 - 29 tahun')
            ->first();

        $students = User::where('role', 'mahasiswa')
            ->with(['akgStandard', 'mealLogs.items'])
            ->orderBy('name')
            ->get()
            ->map(function ($student) use ($antro, $defaultAkg) {
                $logs = $student->mealLogs;
                $totalEnergi = 0;
                $totalProtein = 0;
                $totalNatrium = 0;
                foreach ($logs as $log) {
                    $totalEnergi += $log->items->sum('energi_kkal');
                    $totalProtein += $log->items->sum('protein_g');
                    $totalNatrium += $log->items->sum('natrium_mg');
                }
                $eval = $antro->evaluate($student, $student->akgStandard ?: $defaultAkg);

                return [
                    'id' => $student->id,
                    'username' => $student->username,
                    'name' => $student->name,
                    'email' => $student->email,
                    'prodi' => $student->prodi,
                    'imt' => $eval['imt'],
                    'imt_kategori' => $eval['imt_kategori'],
                    'imt_badge_tone' => $eval['imt_badge_tone'],
                    'metode_klasifikasi' => $eval['metode_klasifikasi'],
                    'status_balita' => $eval['status_balita'],
                    'obesitas_sentral' => $eval['obesitas_sentral'],
                    'total_logs' => $logs->count(),
                    'total_energi_kkal' => round($totalEnergi, 1),
                    'total_protein_g' => round($totalProtein, 1),
                    'total_natrium_mg' => round($totalNatrium, 1),
                    'last_log_date' => optional($logs->sortByDesc('created_at')->first())->log_date,
                ];
            });

        return response()->json(['students' => $students]);
    }

    public function exportDosenRecapExcel(SpssExcelExportService $exporter): BinaryFileResponse
    {
        $path = $exporter->exportAllStudentsRecap();
        $filename = 'nutrilearn_rekap_mahasiswa_' . now()->format('Ymd') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportStudentRecapExcel(Request $request, int $studentId, SpssExcelExportService $exporter): BinaryFileResponse
    {
        $student = User::where('role', 'mahasiswa')->findOrFail($studentId);
        $requestedIds = $this->parseRequestedLogIds($request);
        $selectedIds = null;

        if ($requestedIds !== null) {
            $selectedIds = MealLog::where('user_id', $student->id)
                ->whereIn('id', $requestedIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (empty($selectedIds)) {
                abort(422, 'Tidak ada log makan valid yang dipilih untuk diekspor.');
            }
        }

        $path = $exporter->exportSingleStudent($student, $selectedIds);
        $slug = Str::slug($student->username ?: $student->name, '_');
        $suffix = $selectedIds === null
            ? ''
            : (count($selectedIds) === 1 ? "_log{$selectedIds[0]}" : '_' . count($selectedIds) . 'log');
        $filename = "nutrilearn_rekap_{$slug}{$suffix}_" . now()->format('Ymd') . '.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function dosenRecapDetail(int $studentId, NutritionCalculatorService $calc, AnthropometryService $antro): JsonResponse
    {
        $student = User::where('role', 'mahasiswa')->findOrFail($studentId);

        return response()->json($this->buildUserRecapDetail($student, $calc, $antro));
    }

    /**
     * @return int[]|null
     */
    private function parseRequestedLogIds(Request $request): ?array
    {
        $raw = $request->query('log_ids');
        if ($raw === null || $raw === '' || $raw === []) {
            return null;
        }

        $parts = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $parts),
            fn (int $id) => $id > 0
        )));

        return empty($ids) ? null : $ids;
    }

    private function buildUserRecapDetail(User $student, NutritionCalculatorService $calc, AnthropometryService $antro): array
    {
        $akg = $student->akg_standard_id
            ? AkgStandard::find($student->akg_standard_id)
            : AkgStandard::where('kategori', 'Laki-laki')->where('kelompok_umur', '19 - 29 tahun')->first();

        $logs = MealLog::with('items')
            ->where('user_id', $student->id)
            ->orderByDesc('log_date')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $allItems = $logs->flatMap(fn ($log) => $log->items);
        $overall = $calc->summarizeLoggedItems($allItems, $akg, $student);

        $formattedLogs = $logs->map(function ($log) use ($calc, $akg, $student) {
            $logSummary = $calc->summarizeLoggedItems($log->items, $akg, $student);

            return [
                'id' => $log->id,
                'log_date' => $log->log_date,
                'meal_type' => $log->meal_type,
                'dish_name' => $log->dish_name,
                'source' => $log->source,
                'created_at' => optional($log->created_at)->format('Y-m-d H:i'),
                'items' => $log->items->map(fn ($item) => [
                    'id' => $item->id,
                    'kode_pangan' => $item->kode_pangan,
                    'nama_pangan' => $item->nama_pangan,
                    'berat_g' => (float) $item->berat_g,
                    'urt_label' => $item->urt_label,
                    'energi_kkal' => round((float) $item->energi_kkal, 1),
                    'protein_g' => round((float) $item->protein_g, 1),
                    'lemak_g' => round((float) $item->lemak_g, 1),
                    'karbohidrat_g' => round((float) $item->karbohidrat_g, 1),
                    'serat_g' => round((float) $item->serat_g, 1),
                    'natrium_mg' => round((float) $item->natrium_mg, 1),
                    'kalium_mg' => round((float) $item->kalium_mg, 1),
                ])->values(),
                'summary' => $logSummary,
            ];
        })->values();

        return [
            'student' => [
                'id' => $student->id,
                'username' => $student->username,
                'name' => $student->name,
                'email' => $student->email,
                'prodi' => $student->prodi,
            ],
            'anthropometry' => $antro->evaluate($student, $akg),
            'overall' => $overall,
            'logs' => $formattedLogs,
        ];
    }

    public function adminUsers(): JsonResponse
    {
        $today = now()->toDateString();
        $usageToday = DB::table('api_usage_logs')
            ->where('usage_date', $today)
            ->get()
            ->groupBy('user_id');

        $users = User::orderBy('role')->orderBy('name')->get()->map(function ($u) use ($usageToday) {
            $uLogs = $usageToday->get($u->id, collect());
            return [
                'id' => $u->id,
                'username' => $u->username,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->role,
                'prodi' => $u->prodi,
                'scan_today' => (int) optional($uLogs->firstWhere('feature', 'scan'))->count,
                'chat_today' => (int) optional($uLogs->firstWhere('feature', 'chat'))->count,
            ];
        });

        return response()->json(['users' => $users]);
    }

    public function createCampusUser(Request $request, UymAuthService $uymAuth): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150',
            'username' => 'nullable|string|max:40',
            'role' => 'required|in:admin,dosen,mahasiswa',
        ]);

        $email = strtolower(trim($validated['email']));
        if (!$uymAuth->isAllowedCampusEmail($email)) {
            $domains = implode(', @', config('nutrilearn.auth.allowed_email_domains', ['uym.ac.id']));
            return response()->json([
                'error' => "Email wajib menggunakan domain resmi kampus (@{$domains}).",
            ], 422);
        }

        $username = trim((string) ($validated['username'] ?? '')) ?: explode('@', $email)[0];
        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => trim($validated['name']),
                'username' => $username,
                'role' => $validated['role'],
                'prodi' => 'Ilmu Gizi',
                'auth_provider' => 'google',
                'password' => Str::random(32),
            ]
        );

        return response()->json(['created' => true, 'user' => $user->only(['id', 'name', 'email', 'role'])], 201);
    }

    public function updateUserRole(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|in:admin,dosen,mahasiswa',
        ]);

        $target = User::findOrFail($id);
        if ($target->id === $request->user()->id && $validated['role'] !== 'admin') {
            return response()->json(['error' => 'Admin tidak dapat menurunkan perannya sendiri.'], 422);
        }

        $target->update(['role' => $validated['role']]);
        return response()->json(['updated' => true, 'user' => $target->only(['id', 'name', 'role'])]);
    }

    public function deleteUser(Request $request, int $id): JsonResponse
    {
        $target = User::findOrFail($id);

        if ($target->id === $request->user()->id) {
            return response()->json(['error' => 'Admin tidak dapat menghapus akunnya sendiri.'], 422);
        }

        if ($target->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return response()->json(['error' => 'Tidak dapat menghapus satu-satunya akun Admin.'], 422);
        }

        DB::transaction(function () use ($target) {
            MealLog::where('user_id', $target->id)->delete();
            DB::table('chat_messages')->where('user_id', $target->id)->delete();
            DB::table('api_usage_logs')->where('user_id', $target->id)->delete();
            DB::table('sessions')->where('user_id', $target->id)->delete();
            $target->delete();
        });

        return response()->json(['deleted' => true, 'id' => $id]);
    }

    public function listFeedback(Request $request): JsonResponse
    {
        $user = $request->user();
        $canManage = $user->canAuditMemory();

        $query = FeedbackSuggestion::with(['author:id,name,username,role', 'reviewer:id,name'])
            ->orderByDesc('created_at');

        if (!$canManage) {
            $query->where('user_id', $user->id);
        }

        $items = $query->limit(100)->get()->map(fn (FeedbackSuggestion $fb) => [
            'id' => $fb->id,
            'user_id' => $fb->user_id,
            'author_name' => $fb->author?->name ?? 'Pengguna',
            'author_username' => $fb->author?->username,
            'author_role' => $fb->author?->role ?? 'mahasiswa',
            'category' => $fb->category,
            'feature_area' => $fb->feature_area,
            'title' => $fb->title,
            'message' => $fb->message,
            'status' => $fb->status,
            'admin_note' => $fb->admin_note,
            'reviewer_name' => $fb->reviewer?->name,
            'reviewed_at' => optional($fb->reviewed_at)->format('Y-m-d H:i'),
            'created_at' => optional($fb->created_at)->format('Y-m-d H:i'),
            'can_delete' => $canManage || $fb->user_id === $user->id,
        ])->values();

        $counts = [
            'total' => $items->count(),
            'tambah' => $items->where('category', 'tambah')->count(),
            'sesuaikan' => $items->where('category', 'sesuaikan')->count(),
            'hilangkan' => $items->where('category', 'hilangkan')->count(),
            'bug' => $items->where('category', 'bug')->count(),
            'baru' => $items->where('status', 'baru')->count(),
        ];

        return response()->json([
            'can_manage' => $canManage,
            'counts' => $counts,
            'items' => $items,
        ]);
    }

    public function storeFeedback(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => 'required|in:tambah,sesuaikan,hilangkan,bug',
            'feature_area' => 'nullable|string|max:60',
            'title' => 'required|string|min:3|max:150',
            'message' => 'required|string|min:5|max:2000',
        ]);

        $user = $request->user();
        $fb = FeedbackSuggestion::create([
            'user_id' => $user->id,
            'category' => $validated['category'],
            'feature_area' => trim((string) ($validated['feature_area'] ?? '')) ?: 'Umum',
            'title' => trim($validated['title']),
            'message' => trim($validated['message']),
            'status' => 'baru',
        ]);

        return response()->json([
            'created' => true,
            'id' => $fb->id,
        ], 201);
    }

    public function updateFeedback(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:baru,ditinjau,selesai,ditolak',
            'admin_note' => 'nullable|string|max:500',
        ]);

        $fb = FeedbackSuggestion::findOrFail($id);
        $fb->update([
            'status' => $validated['status'],
            'admin_note' => isset($validated['admin_note']) && trim((string) $validated['admin_note']) !== ''
                ? trim((string) $validated['admin_note'])
                : null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json(['updated' => true, 'id' => $fb->id]);
    }

    public function deleteFeedback(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $fb = FeedbackSuggestion::findOrFail($id);

        if (!$user->canAuditMemory() && $fb->user_id !== $user->id) {
            return response()->json(['error' => 'Anda tidak memiliki izin menghapus saran ini.'], 403);
        }

        $fb->delete();
        return response()->json(['deleted' => true, 'id' => $id]);
    }

    private function extractFoodKeywords(string $message): string
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', mb_strtolower($message));
        $stopwords = [
            'darimana', 'dari', 'mana', 'saja', 'apa', 'apakah', 'siapa', 'kenapa', 'mengapa',
            'bagaimana', 'kapan', 'berapa', 'data', 'kamu', 'anda', 'saya', 'aku', 'kita', 'kami',
            'berasal', 'asal', 'sumber', 'sumbernya', 'halo', 'hai', 'hi', 'hello', 'selamat',
            'pagi', 'siang', 'sore', 'malam', 'terima', 'kasih', 'makasih', 'tolong', 'bisa',
            'boleh', 'mau', 'ingin', 'tanya', 'jelaskan', 'sebutkan', 'berikan', 'buatkan',
            'rekomendasi', 'rekomendasikan', 'carikan', 'yang', 'dan', 'atau', 'di', 'ke',
            'untuk', 'pada', 'dengan', 'tentang', 'seputar', 'ini', 'itu', 'ya', 'dong', 'sih',
            'kok', 'ada', 'tidak', 'bukan', 'jangan', 'lebih', 'sangat', 'kalau', 'jika', 'agar',
            'supaya', 'dalam', 'oleh', 'sebagai', 'adalah', 'merupakan', 'punya', 'milik',
            'referensi', 'aplikasi', 'nutrilearn', 'database', 'asisten', 'cek', 'batas',
            'kandungan', 'nilai', 'jumlah', 'total', 'harian', 'profil', 'sesuai', 'bagi',
            'penderita', 'pasien', 'orang', 'tubuh', 'kesehatan', 'baik', 'sehat', 'aman',
            'bahan', 'makanan', 'minuman', 'menu', 'porsi', 'penukar', 'pengganti', 'alternatif',
        ];

        $tokens = preg_split('/\s+/', trim((string) $clean)) ?: [];
        $kept = array_values(array_filter($tokens, fn ($t) => mb_strlen($t) >= 3 && !in_array($t, $stopwords, true)));

        return implode(' ', array_slice($kept, 0, 6));
    }
}
