<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_link_reset_dikirim_ke_email_terdaftar(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'reset@nongkrongin.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_bisa_direset_dengan_token_valid(): void
    {
        $user = User::factory()->create([
            'email' => 'reset2@nongkrongin.test',
            'password' => Hash::make('passwordlama'),
        ]);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('passwordbaru123', $user->fresh()->password));
        $this->assertFalse(Hash::check('passwordlama', $user->fresh()->password));
    }

    public function test_token_reset_palsu_ditolak(): void
    {
        $user = User::factory()->create(['email' => 'reset3@nongkrongin.test']);

        $this->post(route('password.store'), [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('passwordbaru123', $user->fresh()->password));
    }
}
