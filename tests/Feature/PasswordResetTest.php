<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Notifications\PasswordResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_request_uses_a_generic_response_and_only_notifies_active_accounts(): void
    {
        Notification::fake();
        $activeUser = $this->createUser('active@example.test');
        $inactiveUser = $this->createUser('inactive@example.test', false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Esqueceu sua senha?');
        $this->get(route('login'))->assertSee('Esqueci minha senha');

        $message = 'Se houver uma conta ativa para esse e-mail, enviaremos um link para redefinir a senha.';
        $this->post(route('password.email'), ['email' => $activeUser->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);
        $this->post(route('password.email'), ['email' => 'unknown@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);
        $this->post(route('password.email'), ['email' => $inactiveUser->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $message);

        Notification::assertSentTo($activeUser, PasswordResetNotification::class);
        Notification::assertCount(1);
    }

    public function test_valid_reset_token_changes_password_and_cannot_be_reused(): void
    {
        $user = $this->createUser('reset@example.test');
        $token = Password::broker()->createToken($user);

        $this->post(route('password.reset.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'Replacement-password-456',
            'password_confirmation' => 'Replacement-password-456',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Senha redefinida com sucesso. Entre com sua nova senha.');

        $this->assertTrue(Hash::check('Replacement-password-456', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->from(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->post(route('password.reset.store'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'Another-password-789',
                'password_confirmation' => 'Another-password-789',
            ])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Replacement-password-456', $user->fresh()->password));
    }

    public function test_reset_rejects_expired_or_invalid_tokens_and_short_passwords(): void
    {
        $user = $this->createUser('invalid-token@example.test');

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.reset.store'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.reset.store'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'Replacement-password-456',
                'password_confirmation' => 'Replacement-password-456',
            ])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Existing-password-123', $user->fresh()->password));
    }

    public function test_administrator_can_reset_another_users_password(): void
    {
        $employee = Employee::create([
            'name' => 'Colaborador',
            'registration' => 'PW-1',
            'active' => true,
        ]);
        $admin = $this->createUser('admin@example.test');
        $target = User::create([
            'name' => $employee->name,
            'email' => 'target@example.test',
            'password' => 'Existing-password-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'role' => 'employee',
                'employee_id' => $employee->id,
                'company_id' => '',
                'password' => 'Admin-replacement-456',
                'password_confirmation' => 'Admin-replacement-456',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Admin-replacement-456', $target->fresh()->password));
    }

    private function createUser(string $email, bool $active = true): User
    {
        return User::create([
            'name' => 'Reset User',
            'email' => $email,
            'password' => 'Existing-password-123',
            'role' => 'admin',
            'active' => $active,
        ]);
    }
}
