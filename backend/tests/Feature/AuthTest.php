<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Notification};
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;
    public function test_registration_hashes_password_and_ignores_role(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'Тест','email' => 'USER@example.test','password' => 'ExamplePass123!','password_confirmation' => 'ExamplePass123!','role' => 'ADMIN'])->assertCreated()->assertJsonPath('data.role', 'USER')->assertJsonMissingPath('data.password');
        $u = User::first();
        $this->assertTrue(Hash::check('ExamplePass123!', $u->password));
        $this->assertSame('user@example.test', $u->email);
        $this->getJson('/api/auth/me')->assertOk();
        $this->postJson('/api/auth/logout')->assertNoContent();
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }
    public function test_login_and_wrong_password(): void
    {
        $u = $this->user();
        $this->postJson('/api/auth/login', ['email' => $u->email,'password' => 'bad'])->assertUnprocessable();
        $this->postJson('/api/auth/login', ['email' => $u->email,'password' => 'TestingPass123!'])->assertOk()->assertJsonPath('data.id', $u->id);
    }
    public function test_password_reset_flow_and_token_reuse(): void
    {
        Notification::fake();
        $u = $this->user();
        $this->postJson('/api/auth/forgot-password', ['email' => $u->email])->assertOk();
        $token = null;
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use (&$token) {
            $token = $n->token;
            return true;
        });
        $p = ['email' => $u->email,'token' => $token,'password' => 'NewPassword123!','password_confirmation' => 'NewPassword123!'];
        $this->postJson('/api/auth/reset-password', $p)->assertOk();
        $this->assertTrue(Hash::check('NewPassword123!', $u->fresh()->password));
        $this->postJson('/api/auth/reset-password', $p)->assertUnprocessable();
    }
    public function test_unknown_email_has_same_forgot_response(): void
    {
        Notification::fake();
        $u = $this->user();
        $a = $this->postJson('/api/auth/forgot-password', ['email' => $u->email])->json();
        $b = $this->postJson('/api/auth/forgot-password', ['email' => 'absent@example.test'])->assertOk()->json();
        $this->assertSame($a,$b);
    }
}
