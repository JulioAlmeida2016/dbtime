<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_change_their_password_and_log_in_with_it(): void
    {
        $user = $this->createUser('password-user@example.test');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'Existing-password-123',
                'password' => 'New-password-456',
                'password_confirmation' => 'New-password-456',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('status', 'Senha alterada com sucesso.');

        $this->assertAuthenticatedAs($user);
        $user->refresh();
        $this->assertTrue(Hash::check('New-password-456', $user->password));

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'New-password-456',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_incorrect_current_password_does_not_change_the_password(): void
    {
        $user = $this->createUser('incorrect-current@example.test');

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'Wrong-password-123',
                'password' => 'New-password-456',
                'password_confirmation' => 'New-password-456',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Existing-password-123', $user->fresh()->password));
    }

    public function test_password_confirmation_and_minimum_length_are_validated(): void
    {
        $user = $this->createUser('invalid-new-password@example.test');

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'Existing-password-123',
                'password' => 'New-password-456',
                'password_confirmation' => 'Different-password-789',
            ])
            ->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => 'Existing-password-123',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Existing-password-123', $user->fresh()->password));
    }

    public function test_user_cannot_reuse_the_current_password(): void
    {
        $user = $this->createUser('reused-password@example.test');

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'Existing-password-123',
                'password' => 'Existing-password-123',
                'password_confirmation' => 'Existing-password-123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Existing-password-123', $user->fresh()->password));
    }

    public function test_password_change_only_updates_the_authenticated_user(): void
    {
        $user = $this->createUser('own-password@example.test');
        $otherUser = $this->createUser('other-password@example.test');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'user_id' => $otherUser->id,
                'current_password' => 'Existing-password-123',
                'password' => 'New-password-456',
                'password_confirmation' => 'New-password-456',
            ])
            ->assertRedirect(route('password.edit'));

        $this->assertTrue(Hash::check('New-password-456', $user->fresh()->password));
        $this->assertTrue(Hash::check('Existing-password-123', $otherUser->fresh()->password));
    }

    private function createUser(string $email): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'Existing-password-123',
            'role' => 'admin',
            'active' => true,
        ]);
    }
}
