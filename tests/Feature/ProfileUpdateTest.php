<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_update_own_profile_and_synchronized_employee_data_only(): void
    {
        $employee = Employee::create([
            'name' => 'Nome Antigo',
            'registration' => 'EMP-1',
            'email' => 'old-contact@example.test',
            'department' => 'Operações',
            'job_title' => 'Analista',
            'admission_date' => '2024-01-15',
            'active' => true,
        ]);
        $user = User::create([
            'name' => 'Nome Antigo',
            'email' => 'old-login@example.test',
            'password' => 'Existing-password-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $otherEmployee = Employee::create([
            'name' => 'Outro Colaborador',
            'registration' => 'EMP-2',
            'active' => true,
        ]);
        $otherUser = User::create([
            'name' => 'Outro Usuário',
            'email' => 'other@example.test',
            'password' => 'Existing-password-123',
            'role' => 'admin',
            'active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Meu perfil')
            ->assertSee('Matrícula');

        $this->put(route('profile.update'), [
            'name' => 'Nome Atualizado',
            'email' => 'new-login@example.test',
            'registration' => 'EMP-3',
            'job_title' => 'Coordenador',
            'admission_date' => '2025-03-10',
            'role' => 'admin',
            'active' => false,
            'employee_id' => $otherEmployee->id,
            'department' => 'Outro setor',
            'department_id' => 999,
            'company_id' => 999,
            'user_id' => $otherUser->id,
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Perfil atualizado com sucesso.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nome Atualizado',
            'email' => 'new-login@example.test',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'name' => 'Nome Atualizado',
            'email' => 'new-login@example.test',
            'registration' => 'EMP-3',
            'department' => 'Operações',
            'job_title' => 'Coordenador',
            'admission_date' => '2025-03-10 00:00:00',
            'active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otherUser->id,
            'name' => 'Outro Usuário',
            'email' => 'other@example.test',
            'role' => 'admin',
        ]);
    }

    public function test_non_employee_can_update_only_their_own_name_and_email(): void
    {
        $user = User::create([
            'name' => 'Gestor',
            'email' => 'manager@example.test',
            'password' => 'Existing-password-123',
            'role' => 'manager',
            'active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Gestor Atualizado',
                'email' => 'manager-new@example.test',
                'registration' => 'TENTATIVA-1',
                'job_title' => 'Tentativa',
                'admission_date' => '2025-01-01',
                'role' => 'admin',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Gestor Atualizado',
            'email' => 'manager-new@example.test',
            'role' => 'manager',
        ]);
        $this->assertDatabaseMissing('employees', ['registration' => 'TENTATIVA-1']);
    }

    public function test_profile_email_and_registration_must_be_unique(): void
    {
        $employee = Employee::create([
            'name' => 'Colaborador',
            'registration' => 'EMP-10',
            'active' => true,
        ]);
        $user = User::create([
            'name' => 'Colaborador',
            'email' => 'employee@example.test',
            'password' => 'Existing-password-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $otherEmployee = Employee::create([
            'name' => 'Outro',
            'registration' => 'EMP-11',
            'active' => true,
        ]);
        User::create([
            'name' => 'Outro',
            'email' => 'other@example.test',
            'password' => 'Existing-password-123',
            'role' => 'employee',
            'employee_id' => $otherEmployee->id,
            'active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                'name' => 'Colaborador',
                'email' => 'other@example.test',
                'registration' => 'EMP-11',
                'job_title' => '',
                'admission_date' => '',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['email', 'registration']);
    }
}
