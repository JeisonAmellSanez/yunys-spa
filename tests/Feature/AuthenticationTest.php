<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_setup_creates_and_authenticates_the_first_administrator(): void
    {
        $this->get(route('setup'))->assertOk()->assertSee('Crear administrador');

        $this->post(route('setup.store'), [
            'name' => 'Administradora',
            'email' => 'admin@example.test',
            'password' => 'clave-segura-123',
            'password_confirmation' => 'clave-segura-123',
        ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.test',
            'role' => 'admin',
            'active' => true,
        ]);
        $this->assertAuthenticated();
    }

    public function test_login_authenticates_a_user_with_the_legacy_password_hash_column(): void
    {
        $user = User::factory()->create([
            'email' => 'worker@example.test',
            'password_hash' => Hash::make('clave-segura-123'),
        ]);

        $this->get(route('login'))->assertOk()->assertSee('Iniciar sesión');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'clave-segura-123',
        ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_initial_setup_is_unavailable_after_an_account_exists(): void
    {
        User::factory()->create();

        $this->get(route('setup'))->assertRedirect(route('login'));
    }
}
