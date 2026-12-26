<?php

namespace Tests\Feature;

use App\Models\FeedbackSuggestion;
use App\Models\User;
use Tests\TestCase;

class FeedbackSuggestionTest extends TestCase
{
    public function test_mahasiswa_can_submit_and_view_own_feedback_while_dosen_sees_all_and_updates_status(): void
    {
        $mhsA = User::create([
            'username' => 'fb_mhs_a',
            'name' => 'Mahasiswa Saran A',
            'email' => 'fb.mhs.a@uym.ac.id',
            'password' => 'secret123',
            'role' => 'mahasiswa',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'local',
        ]);

        $mhsB = User::create([
            'username' => 'fb_mhs_b',
            'name' => 'Mahasiswa Saran B',
            'email' => 'fb.mhs.b@uym.ac.id',
            'password' => 'secret123',
            'role' => 'mahasiswa',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'local',
        ]);

        $dosen = User::create([
            'username' => 'fb_dosen',
            'name' => 'Dosen Reviewer',
            'email' => 'fb.dosen@uym.ac.id',
            'password' => 'secret123',
            'role' => 'dosen',
            'prodi' => 'Ilmu Gizi',
            'auth_provider' => 'local',
        ]);

        try {
            // Mahasiswa A kirim saran kategori "tambah"
            $resA = $this->actingAs($mhsA)->postJson('/api/feedback', [
                'category' => 'tambah',
                'feature_area' => 'Menu Composer',
                'title' => 'Tambah pilihan URT piring dan sendok',
                'message' => 'Agar lebih cepat saat input porsi makan mahasiswa.',
            ]);
            $resA->assertCreated()->assertJsonPath('created', true);
            $idA = (int) $resA->json('id');

            // Mahasiswa B kirim saran kategori "hilangkan"
            $resB = $this->actingAs($mhsB)->postJson('/api/feedback', [
                'category' => 'hilangkan',
                'feature_area' => 'Tampilan / Umum',
                'title' => 'Kurangi teks terlalu panjang di header',
                'message' => 'Supaya tampilan mobile lebih lega.',
            ]);
            $resB->assertCreated();
            $idB = (int) $resB->json('id');

            // Mahasiswa A hanya melihat miliknya sendiri & tidak boleh ubah status / hapus milik B
            $this->actingAs($mhsA)->getJson('/api/feedback')
                ->assertOk()
                ->assertJsonPath('can_manage', false)
                ->assertJsonCount(1, 'items')
                ->assertJsonPath('items.0.id', $idA);

            $this->actingAs($mhsA)->patchJson("/api/feedback/{$idA}", [
                'status' => 'selesai',
            ])->assertForbidden();

            $this->actingAs($mhsA)->deleteJson("/api/feedback/{$idB}")
                ->assertForbidden();

            // Dosen melihat semua saran dan bisa update status + catatan tindak lanjut
            $dosenList = $this->actingAs($dosen)->getJson('/api/feedback');
            $dosenList->assertOk()->assertJsonPath('can_manage', true);
            $listedIds = collect($dosenList->json('items'))->pluck('id')->all();
            $this->assertContains($idA, $listedIds);
            $this->assertContains($idB, $listedIds);

            $this->actingAs($dosen)->patchJson("/api/feedback/{$idA}", [
                'status' => 'ditinjau',
                'admin_note' => 'Masuk backlog sprint berikutnya.',
            ])->assertOk()->assertJsonPath('updated', true);

            $updated = FeedbackSuggestion::findOrFail($idA);
            $this->assertSame('ditinjau', $updated->status);
            $this->assertSame('Masuk backlog sprint berikutnya.', $updated->admin_note);
            $this->assertSame($dosen->id, $updated->reviewed_by);

            // Halaman /saran dapat diakses oleh mahasiswa maupun dosen
            $this->actingAs($mhsA)->get('/saran')->assertOk();
            $this->actingAs($dosen)->get('/saran')->assertOk();

            // Mahasiswa A boleh hapus sarannya sendiri
            $this->actingAs($mhsA)->deleteJson("/api/feedback/{$idA}")->assertOk();
            $this->assertNull(FeedbackSuggestion::find($idA));
        } finally {
            FeedbackSuggestion::whereIn('user_id', [$mhsA->id, $mhsB->id, $dosen->id])->delete();
            User::whereIn('id', [$mhsA->id, $mhsB->id, $dosen->id])->delete();
        }
    }
}
