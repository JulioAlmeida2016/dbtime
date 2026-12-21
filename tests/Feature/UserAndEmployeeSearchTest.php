<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAndEmployeeSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_users_by_account_and_linked_employee(): void
    {
        $admin = $this->createAdmin('user-search-admin@example.test');
        $employee = Employee::create([
            'name' => 'Colaborador Alvo',
            'registration' => 'USER-SEARCH-1',
            'active' => true,
        ]);
        User::create([
            'name' => 'Conta de acesso',
            'email' => 'account-search@example.test',
            'password' => 'secure-password-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        User::create([
            'name' => 'Outra conta',
            'email' => 'unrelated-search@example.test',
            'password' => 'secure-password-123',
            'role' => 'manager',
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => 'Colaborador Alvo']))
            ->assertOk()
            ->assertSee('Conta de acesso')
            ->assertDontSee('Outra conta')
            ->assertViewHas('users', fn ($users) => $users->total() === 1);
    }

    public function test_user_list_is_paginated_and_search_is_kept_in_pagination_links(): void
    {
        $admin = $this->createAdmin('user-pagination-admin@example.test');
        for ($number = 1; $number <= 21; $number++) {
            User::create([
                'name' => \sprintf('Conta Pesquisa %02d', $number),
                'email' => \sprintf('account-page-%02d@example.test', $number),
                'password' => 'secure-password-123',
                'role' => 'manager',
                'active' => true,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => 'Conta Pesquisa']))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 20 && $users->total() === 21)
            ->assertSee('search=Conta%20Pesquisa', false);

        $this->get(route('users.index', ['search' => 'Conta Pesquisa', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() === 1 && $users->total() === 21);
    }

    public function test_employee_search_respects_manager_company_scope(): void
    {
        $company = Company::create(['name' => 'Empresa Alvo', 'slug' => 'empresa-alvo', 'active' => true]);
        $otherCompany = Company::create(['name' => 'Outra Empresa', 'slug' => 'outra-empresa', 'active' => true]);
        $department = Department::create(['company_id' => $company->id, 'name' => 'Equipe Pesquisa']);
        $otherDepartment = Department::create(['company_id' => $otherCompany->id, 'name' => 'Equipe Pesquisa Externa']);
        Employee::create([
            'name' => 'Pessoa Pesquisa Interna',
            'registration' => 'TARGET-1',
            'department_id' => $department->id,
            'department' => $department->name,
            'active' => true,
        ]);
        Employee::create([
            'name' => 'Pessoa Pesquisa Externa',
            'registration' => 'TARGET-2',
            'department_id' => $otherDepartment->id,
            'department' => $otherDepartment->name,
            'active' => true,
        ]);
        $manager = User::create([
            'name' => 'Gestor da empresa',
            'email' => 'employee-search-manager@example.test',
            'password' => 'secure-password-123',
            'role' => 'manager',
            'company_id' => $company->id,
            'active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('employees.index', ['search' => 'Pessoa Pesquisa']))
            ->assertOk()
            ->assertSee('Pessoa Pesquisa Interna')
            ->assertDontSee('Pessoa Pesquisa Externa')
            ->assertViewHas('employees', fn ($employees) => $employees->total() === 1);
    }

    public function test_employee_list_is_paginated_and_search_is_kept_in_pagination_links(): void
    {
        $admin = $this->createAdmin('employee-pagination-admin@example.test');
        for ($number = 1; $number <= 21; $number++) {
            Employee::create([
                'name' => \sprintf('Colaborador Paginacao %02d', $number),
                'registration' => \sprintf('EMP-PAGE-%02d', $number),
                'active' => true,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('employees.index', ['search' => 'Colaborador Paginacao']))
            ->assertOk()
            ->assertViewHas('employees', fn ($employees) => $employees->count() === 20 && $employees->total() === 21)
            ->assertSee('search=Colaborador%20Paginacao', false);

        $this->get(route('employees.index', ['search' => 'Colaborador Paginacao', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('employees', fn ($employees) => $employees->count() === 1 && $employees->total() === 21)
            ->assertSee('Colaborador Paginacao 21')
            ->assertDontSee('Colaborador Paginacao 01');
    }

    private function createAdmin(string $email): User
    {
        return User::create([
            'name' => 'Administrador',
            'email' => $email,
            'password' => 'secure-password-123',
            'role' => 'admin',
            'active' => true,
        ]);
    }
}
