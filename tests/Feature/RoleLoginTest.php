<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_nutritionist_role_is_saved_and_login_opens_its_dashboard(): void
    {
        $user = User::create([
            'name' => 'Ahli Gizi',
            'email' => 'gizi@example.test',
            'password' => 'password123',
            'role' => 'ahli_gizi',
        ]);

        $this->assertSame('ahli_gizi', $user->fresh()->role);
        $this->withSession(['url.intended' => '/kesehatan/riwayat'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
                'role' => 'ahli_gizi',
            ])->assertRedirect(route('gizi.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_cannot_login_as_nutritionist(): void
    {
        $user = User::factory()->create(['role' => 'mahasiswa']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'role' => 'ahli_gizi',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
