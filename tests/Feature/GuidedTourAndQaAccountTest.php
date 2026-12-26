<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\QaTestUserSeeder;
use Tests\TestCase;

class GuidedTourAndQaAccountTest extends TestCase
{
    public function test_qa_seeder_sets_skip_guided_tour_for_qa_accounts_and_enables_tour_for_tour_account(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\EnsureSingleSession::class);

        $this->seed(QaTestUserSeeder::class);
        // Jalankan 2x untuk memastikan idempoten.
        $this->seed(QaTestUserSeeder::class);

        foreach (['qa.mahasiswa@uym.ac.id', 'qa.dosen@uym.ac.id', 'qa.admin@uym.ac.id'] as $email) {
            $qa = User::where('email', $email)->firstOrFail();
            $this->assertTrue((bool) $qa->skip_guided_tour, "Expected skip_guided_tour=true for {$email}");
            $this->assertFalse($qa->shouldAutoStartIntroTour());
            $this->assertFalse($qa->shouldAutoStartComposeTour());

            $this->actingAs($qa)->get('/menu')
                ->assertOk()
                ->assertViewHas('showOnboarding', false)
                ->assertViewHas('tourConfig', function (array $cfg) {
                    return $cfg['skipGuidedTour'] === true
                        && $cfg['autoStartIntro'] === false
                        && $cfg['autoStartCompose'] === false;
                })
                ->assertSee('vendor/driverjs/driver.js.iife.js', false)
                ->assertSee('data-testid="btn-start-tour"', false);
        }

        $tourUser = User::where('email', 'qa.tour@uym.ac.id')->firstOrFail();
        $this->assertFalse((bool) $tourUser->skip_guided_tour);
        $this->assertTrue($tourUser->shouldAutoStartIntroTour());
        $this->assertTrue($tourUser->shouldAutoStartComposeTour());
    }

    public function test_tour_status_endpoint_persists_intro_and_compose_scopes(): void
    {
        $user = User::create([
            'username' => 'tour_scope_user',
            'name' => 'Mahasiswa Scope Tour',
            'email' => 'tour.scope@uym.ac.id',
            'role' => 'mahasiswa',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'local',
            'password' => 'secret123',
            'skip_guided_tour' => false,
        ]);

        try {
            $this->assertTrue($user->shouldAutoStartIntroTour());
            $this->assertTrue($user->shouldAutoStartComposeTour());

            $this->actingAs($user)->postJson('/api/profile/tour-status', ['scope' => 'intro'])
                ->assertOk()
                ->assertJsonPath('updated', true)
                ->assertJsonPath('scope', 'intro');

            $user->refresh();
            $this->assertFalse($user->shouldAutoStartIntroTour());
            $this->assertTrue($user->shouldAutoStartComposeTour());

            $this->actingAs($user)->postJson('/api/profile/tour-status', ['scope' => 'compose'])
                ->assertOk()
                ->assertJsonPath('updated', true)
                ->assertJsonPath('scope', 'compose');

            $user->refresh();
            $this->assertFalse($user->shouldAutoStartIntroTour());
            $this->assertFalse($user->shouldAutoStartComposeTour());
        } finally {
            $user->delete();
        }
    }
}
