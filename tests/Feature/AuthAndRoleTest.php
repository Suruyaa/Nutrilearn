<?php

namespace Tests\Feature;

use App\Models\LearningQueue;
use App\Models\MealLog;
use App\Models\User;
use App\Services\UymAuthService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    public function test_guest_is_redirected_to_login_and_blocked_from_api(): void
    {
        $this->get('/')->assertOk()->assertSee('NUTRILEARN');
        $this->get('/menu')->assertRedirect('/login');
        $this->getJson('/api/foods/search?q=nasi')->assertStatus(401);
        $this->get('/register')->assertStatus(404);
    }

    public function test_campus_email_domain_validation(): void
    {
        $svc = app(UymAuthService::class);
        $this->assertTrue($svc->isAllowedCampusEmail('budi@uym.ac.id'));
        $this->assertTrue($svc->isAllowedCampusEmail('siti@student.uym.ac.id'));
        $this->assertFalse($svc->isAllowedCampusEmail('orangluar@gmail.com'));
        $this->assertFalse($svc->isAllowedCampusEmail('fake@uym.ac.id.evil.com'));
    }

    public function test_google_oauth_callback_rejects_invalid_csrf_state(): void
    {
        $this->withSession(['google_oauth_state' => 'expected-state'])
            ->get('/auth/google/callback?state=wrong-state&code=abc')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');
    }

    public function test_google_oauth_rejects_personal_gmail(): void
    {
        config()->set('nutrilearn.auth.google.client_id', 'test-client-id');
        config()->set('nutrilearn.auth.google.client_secret', 'test-secret');

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-gmail'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'g-999',
                'name' => 'Orang Luar',
                'email' => 'orangluar@gmail.com',
                'email_verified' => true,
            ], 200),
        ]);

        $this->withSession(['google_oauth_state' => 'state-1'])
            ->get('/auth/google/callback?state=state-1&code=code-1')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('google');
        $this->assertDatabaseMissing('users', ['email' => 'orangluar@gmail.com']);
    }

    public function test_google_oauth_accepts_campus_email_and_creates_mahasiswa(): void
    {
        config()->set('nutrilearn.auth.google.client_id', 'test-client-id');
        config()->set('nutrilearn.auth.google.client_secret', 'test-secret');

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-uym'], 200),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'g-uym-123',
                'name' => 'Siti Gizi UYM',
                'email' => 'siti.test@uym.ac.id',
                'email_verified' => true,
            ], 200),
        ]);

        $this->withSession(['google_oauth_state' => 'state-2'])
            ->get('/auth/google/callback?state=state-2&code=code-2')
            ->assertRedirect('/menu');

        $this->assertAuthenticated();
        $created = User::where('email', 'siti.test@uym.ac.id')->first();
        $this->assertNotNull($created);
        $this->assertEquals('mahasiswa', $created->role);
        $this->assertEquals('google', $created->auth_provider);

        $created->delete();
    }

    public function test_rbac_access_for_mahasiswa_dosen_and_admin(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $dosen = User::where('email', 'dosen@uym.ac.id')->firstOrFail();
        $admin = User::where('email', 'admin@uym.ac.id')->firstOrFail();

        $this->actingAs($mhs)->getJson('/api/foods/search?q=nasi')->assertStatus(200);
        $this->actingAs($mhs)->getJson('/api/memory')->assertStatus(403);
        $this->actingAs($mhs)->getJson('/api/dosen/recap')->assertStatus(403);
        $this->actingAs($mhs)->getJson('/api/admin/users')->assertStatus(403);

        $this->actingAs($dosen)->getJson('/api/memory')->assertStatus(200);
        $this->actingAs($dosen)->getJson('/api/dosen/recap')->assertStatus(200);
        $this->actingAs($dosen)->getJson('/api/admin/users')->assertStatus(403);

        $this->actingAs($admin)->getJson('/api/memory')->assertStatus(200);
        $this->actingAs($admin)->getJson('/api/dosen/recap')->assertStatus(200);
        $this->actingAs($admin)->getJson('/api/admin/users')->assertStatus(200);
    }

    public function test_confirm_scan_blocks_path_traversal_image_path(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $res = $this->actingAs($mhs)->postJson('/api/scan/confirm', [
            'dish_name' => 'Test Traversal',
            'image_path' => 'scans/temp/../../.env',
            'items' => [
                ['kode_pangan' => 'AP0001', 'berat_g' => 100],
            ],
        ]);
        $res->assertStatus(422);
        $res->assertJsonValidationErrors('image_path');
    }

    public function test_admin_can_preregister_dosen_campus_email_only(): void
    {
        $admin = User::where('email', 'admin@uym.ac.id')->firstOrFail();

        // Non-campus email rejected
        $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Dosen Luar',
            'email' => 'dosenluar@gmail.com',
            'role' => 'dosen',
        ])->assertStatus(422);

        // Campus email accepted
        $this->actingAs($admin)->postJson('/api/admin/users', [
            'name' => 'Ibu Dosen Gizi',
            'email' => 'ibu.dosen@uym.ac.id',
            'role' => 'dosen',
        ])->assertStatus(201);

        $created = User::where('email', 'ibu.dosen@uym.ac.id')->first();
        $this->assertNotNull($created);
        $this->assertEquals('dosen', $created->role);
        $created->delete();
    }

    public function test_admin_can_delete_other_user_but_not_self(): void
    {
        $admin = User::where('email', 'admin@uym.ac.id')->firstOrFail();
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();

        $temp = User::create([
            'username' => 'hapus.test',
            'name' => 'Akun Sementara',
            'email' => 'hapus.test@uym.ac.id',
            'role' => 'mahasiswa',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'google',
            'password' => 'secret123',
        ]);

        // Mahasiswa cannot delete users
        $this->actingAs($mhs)->deleteJson("/api/admin/users/{$temp->id}")->assertStatus(403);

        // Admin cannot delete themselves
        $this->actingAs($admin)->deleteJson("/api/admin/users/{$admin->id}")->assertStatus(422);

        // Admin can delete other user
        $this->actingAs($admin)->deleteJson("/api/admin/users/{$temp->id}")
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertDatabaseMissing('users', ['id' => $temp->id]);
    }

    public function test_single_device_session_kicks_previous_device(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();

        // Simulate Device 2 logging in with a different active_session_id
        $mhs->forceFill(['active_session_id' => 'device-2-active-session-id'])->save();

        // Device 1 (holding a different session id) hits protected page -> immediately logged out & redirected
        $this->actingAs($mhs)
            ->get('/menu')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('session');

        // Device 1 hits protected API -> 401 session_expired
        $this->actingAs($mhs)
            ->getJson('/api/akg')
            ->assertStatus(401)
            ->assertJson(['session_expired' => true]);

        // Cleanup
        $mhs->forceFill(['active_session_id' => null])->save();
    }

    public function test_dosen_can_delete_queue_logs_and_view_student_recap_detail(): void
    {
        $mhs = User::where('email', 'mahasiswa@uym.ac.id')->firstOrFail();
        $dosen = User::where('email', 'dosen@uym.ac.id')->firstOrFail();

        $q1 = LearningQueue::create([
            'type' => 'gap',
            'dish_name' => 'Bakso Test Queue 1',
            'status' => 'pending',
        ]);
        $q2 = LearningQueue::create([
            'type' => 'gap',
            'dish_name' => 'Bakso Test Queue 2',
            'status' => 'pending',
        ]);

        // Mahasiswa blocked
        $this->actingAs($mhs)->deleteJson("/api/memory/queue/{$q1->id}")->assertStatus(403);
        $this->actingAs($mhs)->deleteJson('/api/memory/queue')->assertStatus(403);
        $this->actingAs($mhs)->getJson("/api/dosen/recap/{$mhs->id}")->assertStatus(403);

        // Dosen can delete single queue item
        $this->actingAs($dosen)->deleteJson("/api/memory/queue/{$q1->id}")
            ->assertOk()
            ->assertJson(['deleted' => true]);
        $this->assertDatabaseMissing('learning_queue', ['id' => $q1->id]);

        // Dosen can clear remaining queue
        $this->actingAs($dosen)->deleteJson('/api/memory/queue')
            ->assertOk()
            ->assertJson(['deleted' => true]);
        $this->assertDatabaseMissing('learning_queue', ['id' => $q2->id]);

        // Create a temporary meal log for mahasiswa and verify detailed 28-nutrient breakdown
        $log = MealLog::create([
            'user_id' => $mhs->id,
            'session_key' => 'user_' . $mhs->id,
            'log_date' => now()->toDateString(),
            'meal_type' => 'siang',
            'dish_name' => 'Test Menu Detail',
            'source' => 'manual',
        ]);
        $log->items()->create([
            'kode_pangan' => 'TEST01',
            'nama_pangan' => 'Nasi Putih Test',
            'berat_g' => 150,
            'energi_kkal' => 270,
            'protein_g' => 4.5,
            'lemak_g' => 0.4,
            'karbohidrat_g' => 60,
            'serat_g' => 0.6,
            'natrium_mg' => 10,
            'kalium_mg' => 80,
            'micronutrients_json' => [
                'energi_kkal' => 270,
                'protein_total_g' => 4.5,
                'lemak_g' => 0.4,
                'karbohidrat_g' => 60,
                'serat_g' => 0.6,
                'kalsium_mg' => 37.5,
                'besi_mg' => 0.6,
                'natrium_mg' => 10,
                'kalium_mg' => 80,
                'vit_c_mg' => 0,
            ],
        ]);

        $res = $this->actingAs($dosen)->getJson("/api/dosen/recap/{$mhs->id}")
            ->assertOk()
            ->assertJsonStructure([
                'student' => ['id', 'name', 'username', 'email'],
                'overall' => ['totals' => ['energi_kkal', 'kalsium_mg', 'besi_mg', 'vit_c_mg'], 'macro_energy_percent', 'na_k_ratio', 'akg_evaluation'],
                'logs' => [['id', 'log_date', 'meal_type', 'dish_name', 'items', 'summary']],
            ]);

        $this->assertGreaterThanOrEqual(37.5, $res->json('overall.totals.kalsium_mg'));

        $log->delete();
    }
}
