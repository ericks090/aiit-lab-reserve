<?php

namespace Tests\Feature\Auth;

use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_removed_separate_face_registration_routes_do_not_exist(): void
    {
        $this->assertFalse(Route::has('profile.face-registration'));
        $this->assertFalse(Route::has('profile.face'));
        $this->assertFalse(Route::has('profile.face-register'));
        $this->assertFalse(Route::has('profile.face-registration.store'));
        $this->assertFalse(Route::has('login.enroll-face'));
        $this->assertFalse(Route::has('login.face-setup'));
        $this->assertFalse(Route::has('login.face-setup.store'));

        $user = User::factory()->withFace()->create();

        $this->actingAs($user)->get('/profile/face-registration')->assertNotFound();
        $this->actingAs($user)->get('/profile/face')->assertNotFound();
        $this->actingAs($user)->post('/profile/face-register')->assertNotFound();
        $this->get('/login/face-setup')->assertNotFound();
        $this->post('/login/enroll-face')->assertNotFound();
    }

    public function test_users_can_complete_two_step_login_with_verified_face(): void
    {
        $program = StudyProgram::create([
            'name' => 'Teknik Informatika',
            'email' => 'ti.auth@gmail.com',
            'password' => 'Prodi@123',
            'is_active' => true,
        ]);

        $vector = array_fill(0, 128, 0.3);
        $user = User::factory()->withFace(0.3)->create([
            'study_program_id' => $program->id,
        ]);

        // Step 1: verify study program credentials
        $step1 = $this->post('/login', [
            'email' => $program->email,
            'password' => 'Prodi@123',
        ]);
        $step1->assertRedirect(route('login.select'));

        // Select page loads cleanly
        $this->get('/login/select')->assertStatus(200);

        // Step 2: verify face & authenticate
        $step2 = $this->post('/login/authenticate', [
            'user_id' => $user->id,
            'face_embedding' => json_encode($vector),
            'liveness_passed' => true,
        ]);

        $this->assertAuthenticatedAs($user);
        $step2->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_rejects_user_without_registered_face(): void
    {
        $program = StudyProgram::create([
            'name' => 'Teknik Informatika',
            'email' => 'ti.noface@gmail.com',
            'password' => 'Prodi@123',
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'study_program_id' => $program->id,
        ]);

        $response = $this->withSession([
            'login.study_program_id' => $program->id,
        ])->post('/login/authenticate', [
            'user_id' => $user->id,
            'face_embedding' => json_encode(array_fill(0, 128, 0.3)),
            'liveness_passed' => true,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('face_verification');
    }

    public function test_users_can_not_authenticate_step1_with_invalid_password(): void
    {
        $program = StudyProgram::create([
            'name' => 'Teknik Informatika',
            'email' => 'ti.badpass@gmail.com',
            'password' => 'Prodi@123',
            'is_active' => true,
        ]);

        User::factory()->withFace()->create([
            'study_program_id' => $program->id,
        ]);

        $response = $this->post('/login', [
            'email' => $program->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('password');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->withFace()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
