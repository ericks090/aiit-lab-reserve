<?php

namespace Tests\Feature\Auth;

use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_requires_face_scan_and_liveness(): void
    {
        $program = StudyProgram::create([
            'name' => 'Teknik Informatika',
            'email' => 'ti.test@gmail.com',
            'password' => 'Test@123',
            'is_active' => true,
        ]);

        $response = $this->post('/register', [
            'name' => 'Dosen Uji',
            'email' => 'dosen.uji@ukrida.ac.id',
            'study_program_id' => $program->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'face_embedding' => json_encode(array_fill(0, 128, 0.2)),
            'liveness_passed' => false,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('face_embedding');
    }

    public function test_new_users_can_register_with_mandatory_face_and_liveness(): void
    {
        $program = StudyProgram::create([
            'name' => 'Teknik Informatika',
            'email' => 'ti.test@gmail.com',
            'password' => 'Test@123',
            'is_active' => true,
        ]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'study_program_id' => $program->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'face_embedding' => json_encode(array_fill(0, 128, 0.2)),
            'liveness_passed' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasFaceRegistered());
        $this->assertNotNull($user->face_registered_at);
    }
}
