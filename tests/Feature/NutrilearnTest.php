<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NutritionCalculatorService;
use App\Services\VisualRagService;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class NutrilearnTest extends TestCase
{
    private function getDemoAdmin(): User
    {
        return User::where('email', 'admin@uym.ac.id')->firstOrFail();
    }

    public function test_homepage_renders_successfully_when_authenticated(): void
    {
        $response = $this->actingAs($this->getDemoAdmin())->get('/');
        $response->assertStatus(200);
        $response->assertSee('Nutrilearn');
    }

    public function test_food_search_finds_sate_sapi_with_sodium(): void
    {
        $response = $this->actingAs($this->getDemoAdmin())->getJson('/api/foods/search?q=sate+sapi');
        $response->assertStatus(200);
        $data = $response->json('tkpi');
        $this->assertNotEmpty($data);

        $sateSapi = collect($data)->firstWhere('kode_pangan', 'FP0463');
        $this->assertNotNull($sateSapi);
        $this->assertEquals(306.0, $sateSapi['energi_kkal']);
        $this->assertEquals(972.0, $sateSapi['natrium_mg']);
        $this->assertEquals(18.0, $sateSapi['protein_total_g']);
    }

    public function test_deterministic_nutrition_calculator_bdd_and_akg(): void
    {
        $calc = app(NutritionCalculatorService::class);
        $result = $calc->calculateMenu([
            ['kode_pangan' => 'AP0001', 'berat_g' => 150],
            ['kode_pangan' => 'FP0463', 'berat_g' => 100],
        ]);

        $this->assertEquals(576.0, $result['totals']['energi_kkal']);
        $this->assertEquals(973.5, $result['totals']['natrium_mg']);
        $this->assertNotNull($result['akg_evaluation']);
        $this->assertGreaterThan(0, $result['akg_evaluation']['percentages']['natrium_mg']);
    }

    public function test_visual_rag_cosine_similarity(): void
    {
        $rag = app(VisualRagService::class);
        $this->assertEqualsWithDelta(1.0, $rag->cosineSimilarity([1.0, 0.0, 1.0], [2.0, 0.0, 2.0]), 0.0001);
        $this->assertEqualsWithDelta(0.0, $rag->cosineSimilarity([1.0, 0.0], [0.0, 1.0]), 0.0001);
    }

    public function test_full_auto_quality_gate_learning_loop(): void
    {
        $admin = $this->getDemoAdmin();
        $confirm = $this->actingAs($admin)->postJson('/api/scan/confirm', [
            'dish_name' => 'Sate Sapi + Nasi Test',
            'visual_description' => 'Sate sapi bumbu kacang dengan nasi putih',
            'save_to_learning' => true,
            'items' => [
                ['kode_pangan' => 'FP0463', 'berat_g' => 100],
                ['kode_pangan' => 'AP0001', 'berat_g' => 150],
            ],
        ]);
        $confirm->assertStatus(200);
        $this->assertTrue($confirm->json('learning_queued'));

        Artisan::call('nutrilearn:learn');

        $mem = $this->actingAs($admin)->getJson('/api/memory');
        $mem->assertStatus(200);
        $found = collect($mem->json('verified_dishes'))->firstWhere('dish_name', 'Sate Sapi + Nasi Test');
        $this->assertNotNull($found);
        $this->assertEquals('auto_verified', $found['status']);

        \App\Models\VerifiedDishMemory::where('dish_name', 'Sate Sapi + Nasi Test')->delete();
        \App\Models\LearningQueue::where('dish_name', 'Sate Sapi + Nasi Test')->delete();
    }
}
