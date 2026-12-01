<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsolePasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_account_can_login_after_console_reset(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $this->artisan('account:reset-password', ['email' => $user->email])
            ->expectsQuestion('Password baru (minimal 6 karakter)', 'password-baru')
            ->expectsQuestion('Ulangi password baru', 'password-baru')
            ->assertSuccessful();

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password-baru',
        ])->assertRedirect(route('kesehatan.index'));

        $this->assertAuthenticatedAs($user);
    }
}
