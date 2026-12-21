<?php

namespace Tests\Feature;

use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\CompensationRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sees_only_employees_from_their_company(): void
    {
        [$semef, $indra] = $this->createCompanies();
        $semefDepartment = Department::create(['company_id' => $semef->id, 'name' => 'Contabilidade']);
        $indraDepartment = Department::create(['company_id' => $indra->id, 'name' => 'Infraestrutura']);
        $semefEmployee = Employee::create(['name' => 'Ana SEMEF', 'registration' => 'S-1', 'department_id' => $semefDepartment->id, 'department' => 'Contabilidade', 'active' => true]);
        Employee::create(['name' => 'Carlos Indra', 'registration' => 'I-1', 'department_id' => $indraDepartment->id, 'department' => 'Infraestrutura', 'active' => true]);
        $manager = User::create(['name' => 'Gestor SEMEF', 'email' => 'gestor-semef@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);

        $this->actingAs($manager)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Ana SEMEF')
            ->assertDontSee('Carlos Indra');

        $this->assertTrue($semefEmployee->isAccessibleTo($manager));
    }

    public function test_manager_cannot_update_employee_from_another_company(): void
    {
        [$semef, $indra] = $this->createCompanies();
        $semefDepartment = Department::create(['company_id' => $semef->id, 'name' => 'Contabilidade']);
        $indraDepartment = Department::create(['company_id' => $indra->id, 'name' => 'Infraestrutura']);
        $indraEmployee = Employee::create(['name' => 'Carlos Indra', 'registration' => 'I-1', 'department_id' => $indraDepartment->id, 'department' => 'Infraestrutura', 'active' => true]);
        Employee::create(['name' => 'Ana SEMEF', 'registration' => 'S-1', 'department_id' => $semefDepartment->id, 'department' => 'Contabilidade', 'active' => true]);
        $manager = User::create(['name' => 'Gestor SEMEF', 'email' => 'gestor-semef@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);

        $this->actingAs($manager)
            ->put(route('employees.update', $indraEmployee), [
                'name' => 'Carlos Alterado',
                'registration' => 'I-1',
                'department_id' => $indraDepartment->id,
                'active' => true,
            ])
            ->assertNotFound();
    }

    public function test_admin_keeps_global_access_and_employee_without_department_is_not_manager_visible(): void
    {
        [$semef, $indra] = $this->createCompanies();
        $department = Department::create(['company_id' => $semef->id, 'name' => 'Contabilidade']);
        Employee::create(['name' => 'Ana SEMEF', 'registration' => 'S-1', 'department_id' => $department->id, 'department' => 'Contabilidade', 'active' => true]);
        Employee::create(['name' => 'Sem setor', 'registration' => 'N-1', 'department_id' => null, 'department' => null, 'active' => true]);
        $admin = User::create(['name' => 'Administrador', 'email' => 'admin@example.test', 'password' => 'senha-segura-123', 'role' => 'admin', 'company_id' => null, 'active' => true]);
        $manager = User::create(['name' => 'Gestor SEMEF', 'email' => 'gestor-semef@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);

        $this->actingAs($admin)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Ana SEMEF')
            ->assertSee('Sem setor');

        $this->actingAs($manager)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertDontSee('Sem setor');
    }

    public function test_manager_without_an_assigned_organization_sees_no_employee_or_department_data(): void
    {
        [$semef] = $this->createCompanies();
        $department = Department::create(['company_id' => $semef->id, 'name' => 'Setor Restrito']);
        Employee::create(['name' => 'Pessoa Restrita', 'registration' => 'S-5', 'department_id' => $department->id, 'department' => $department->name, 'active' => true]);
        $manager = User::create(['name' => 'Gestor sem vínculo', 'email' => 'gestor-sem-vinculo@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'active' => true]);

        $this->actingAs($manager)->get(route('employees.index'))
            ->assertOk()->assertDontSee('Pessoa Restrita')->assertDontSee('Setor Restrito');
        $this->get(route('dashboard'))
            ->assertOk()->assertViewHas('activeEmployees', 0)->assertViewHas('credits', 0);
    }

    public function test_manager_lists_dashboards_reports_and_exports_are_scoped_to_their_organization(): void
    {
        [$semef, $indra] = $this->createCompanies();
        $semefDepartment = Department::create(['company_id' => $semef->id, 'name' => 'Setor SEMEF']);
        $indraDepartment = Department::create(['company_id' => $indra->id, 'name' => 'Setor Indra']);
        $semefEmployee = Employee::create(['name' => 'Ana SEMEF', 'registration' => 'S-2', 'department_id' => $semefDepartment->id, 'department' => $semefDepartment->name, 'active' => true]);
        $indraEmployee = Employee::create(['name' => 'Carlos Indra', 'registration' => 'I-2', 'department_id' => $indraDepartment->id, 'department' => $indraDepartment->name, 'active' => true]);
        WorkSession::create(['employee_id' => $semefEmployee->id, 'started_at' => '2026-11-23 17:00', 'ended_at' => '2026-11-23 18:00', 'notes' => 'Atividade visível à SEMEF']);
        WorkSession::create(['employee_id' => $indraEmployee->id, 'started_at' => '2026-11-24 17:00', 'ended_at' => '2026-11-24 18:00', 'notes' => 'Atividade restrita à Indra']);
        CompensationRequest::create(['employee_id' => $semefEmployee->id, 'requested_for' => '2026-12-10', 'requested_minutes' => 60, 'kind' => 'partial_day', 'status' => 'pending']);
        CompensationRequest::create(['employee_id' => $indraEmployee->id, 'requested_for' => '2026-12-11', 'requested_minutes' => 60, 'kind' => 'partial_day', 'status' => 'pending']);
        BankTransaction::create(['employee_id' => $semefEmployee->id, 'type' => 'test_credit', 'minutes' => 120, 'signed_minutes' => 120, 'description' => 'Crédito SEMEF']);
        BankTransaction::create(['employee_id' => $indraEmployee->id, 'type' => 'test_credit', 'minutes' => 900, 'signed_minutes' => 900, 'description' => 'Crédito Indra']);
        $manager = User::create(['name' => 'Gestor SEMEF', 'email' => 'gestor-scope@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);

        $this->actingAs($manager)->get(route('employees.index'))
            ->assertOk()->assertSee('Ana SEMEF')->assertDontSee('Carlos Indra')->assertDontSee('Setor Indra');
        $this->get(route('sessions.index'))
            ->assertOk()->assertSee('Ana SEMEF')->assertDontSee('Carlos Indra')
            ->assertSee('Atividade visível à SEMEF')->assertDontSee('Atividade restrita à Indra');
        $this->get(route('sessions.index', ['employee_id' => $indraEmployee->id]))
            ->assertOk()->assertDontSee('Carlos Indra')->assertSee('Nenhuma jornada encontrada');
        $this->get(route('compensations.index'))
            ->assertOk()->assertSee('Ana SEMEF')->assertDontSee('Carlos Indra');
        $this->get(route('compensations.index', ['employee_id' => $indraEmployee->id]))
            ->assertOk()->assertDontSee('Carlos Indra')->assertSee('Nenhuma solicitação encontrada');
        $this->get(route('dashboard'))
            ->assertOk()->assertViewHas('activeEmployees', 1)->assertViewHas('credits', 120)
            ->assertViewHas('pendingRequests', 1);
        $this->get(route('reports.index'))
            ->assertOk()->assertSee('Ana SEMEF')->assertDontSee('Carlos Indra');
        $this->get(route('reports.index', ['employee_id' => $indraEmployee->id]))
            ->assertOk()->assertDontSee('Carlos Indra');

        $csv = $this->get(route('reports.csv'))->assertOk()->streamedContent();
        self::assertStringContainsString('Ana SEMEF', $csv);
        self::assertStringNotContainsString('Carlos Indra', $csv);
    }

    public function test_manager_cannot_submit_or_access_other_organizations_employee_ids(): void
    {
        [$semef, $indra] = $this->createCompanies();
        $semefDepartment = Department::create(['company_id' => $semef->id, 'name' => 'Setor SEMEF']);
        $indraDepartment = Department::create(['company_id' => $indra->id, 'name' => 'Setor Indra']);
        $indraEmployee = Employee::create(['name' => 'Carlos Indra', 'registration' => 'I-3', 'department_id' => $indraDepartment->id, 'department' => $indraDepartment->name, 'active' => true]);
        $semefEmployee = Employee::create(['name' => 'Ana SEMEF', 'registration' => 'S-3', 'department_id' => $semefDepartment->id, 'department' => $semefDepartment->name, 'active' => true]);
        $foreignSession = WorkSession::create(['employee_id' => $indraEmployee->id, 'started_at' => '2026-11-25 17:00', 'ended_at' => '2026-11-25 18:00']);
        $foreignRequest = CompensationRequest::create(['employee_id' => $indraEmployee->id, 'requested_for' => '2026-12-12', 'requested_minutes' => 60, 'kind' => 'partial_day', 'status' => 'pending']);
        $manager = User::create(['name' => 'Gestor SEMEF', 'email' => 'gestor-ids@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);
        $this->actingAs($manager);

        $this->post(route('sessions.store'), [
            'employee_id' => $indraEmployee->id,
            'started_at' => '2026-11-26 17:00',
            'ended_at' => '2026-11-26 18:00',
        ])->assertNotFound();
        $this->post(route('compensations.store'), [
            'employee_id' => $indraEmployee->id,
            'requested_for' => '2026-12-13',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
        ])->assertNotFound();
        $this->post(route('employees.store'), [
            'name' => 'Tentativa indevida',
            'registration' => 'BLOCKED-1',
            'department_id' => $indraDepartment->id,
        ])->assertForbidden();
        $this->put(route('employees.update', $semefEmployee), [
            'name' => $semefEmployee->name,
            'registration' => $semefEmployee->registration,
            'department_id' => $indraDepartment->id,
            'active' => true,
        ])->assertForbidden();
        $this->put(route('sessions.update', $foreignSession), [
            'started_at' => '2026-11-25 17:00',
            'ended_at' => '2026-11-25 19:00',
        ])->assertNotFound();
        $this->delete(route('employees.destroy', $indraEmployee))->assertNotFound();
        $this->delete(route('sessions.destroy', $foreignSession))->assertNotFound();
        $this->post(route('compensations.decide', $foreignRequest), ['decision' => 'approve'])->assertNotFound();
        $this->post(route('compensations.complete', $foreignRequest))->assertNotFound();
        $this->post(route('compensations.cancel', $foreignRequest))->assertNotFound();

        $this->assertSame(1, WorkSession::where('employee_id', $indraEmployee->id)->count());
        $this->assertSame(1, CompensationRequest::where('employee_id', $indraEmployee->id)->count());
        $this->assertDatabaseMissing('employees', ['registration' => 'BLOCKED-1']);
    }

    public function test_admin_can_reassign_manager_and_manager_access_changes_immediately(): void
    {
        [$semef, $indra] = $this->createCompanies();
        $semefDepartment = Department::create(['company_id' => $semef->id, 'name' => 'Setor SEMEF']);
        $indraDepartment = Department::create(['company_id' => $indra->id, 'name' => 'Setor Indra']);
        Employee::create(['name' => 'Ana SEMEF', 'registration' => 'S-4', 'department_id' => $semefDepartment->id, 'department' => $semefDepartment->name, 'active' => true]);
        Employee::create(['name' => 'Carlos Indra', 'registration' => 'I-4', 'department_id' => $indraDepartment->id, 'department' => $indraDepartment->name, 'active' => true]);
        $manager = User::create(['name' => 'Gestor', 'email' => 'gestor-reassign@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);
        $admin = User::create(['name' => 'Administrador', 'email' => 'admin-reassign@example.test', 'password' => 'senha-segura-123', 'role' => 'admin', 'active' => true]);

        $this->actingAs($admin)->get(route('users.index'))->assertOk()->assertSee('Setor responsável do gestor');
        $this->put(route('users.update', $manager), [
            'name' => $manager->name,
            'email' => $manager->email,
            'role' => 'manager',
            'employee_id' => '',
            'company_id' => $indra->id,
            'password' => '',
            'password_confirmation' => '',
        ])->assertSessionHasNoErrors();

        $manager->refresh();
        self::assertSame((int) $indra->id, (int) $manager->company_id);
        $this->actingAs($manager)->get(route('employees.index'))
            ->assertOk()->assertSee('Carlos Indra')->assertDontSee('Ana SEMEF');
        $this->actingAs($admin)->get(route('employees.index'))
            ->assertOk()->assertSee('Carlos Indra')->assertSee('Ana SEMEF');
    }

    public function test_employee_creation_requires_a_department_linked_to_a_company(): void
    {
        $this->createCompanies();
        $pendingDepartment = Department::create(['company_id' => null, 'name' => 'Setor pendente']);
        $admin = User::create(['name' => 'Administrador', 'email' => 'admin-department@example.test', 'password' => 'senha-segura-123', 'role' => 'admin', 'active' => true]);
        $payload = [
            'name' => 'Novo colaborador',
            'registration' => 'NEW-DEPT-1',
            'department_id' => '',
        ];

        $this->actingAs($admin)
            ->post(route('employees.store'), $payload)
            ->assertSessionHasErrors('department_id');

        $payload['department_id'] = $pendingDepartment->id;
        $this->post(route('employees.store'), $payload)
            ->assertSessionHasErrors('department_id');

        $this->assertDatabaseMissing('employees', ['registration' => 'NEW-DEPT-1']);
    }

    public function test_new_employee_in_company_linked_department_is_visible_to_its_manager(): void
    {
        [$semef] = $this->createCompanies();
        $department = Department::create(['company_id' => $semef->id, 'name' => 'Setor SEMEF']);
        $admin = User::create(['name' => 'Administrador', 'email' => 'admin-new-employee@example.test', 'password' => 'senha-segura-123', 'role' => 'admin', 'active' => true]);
        $manager = User::create(['name' => 'Gestor SEMEF', 'email' => 'manager-new-employee@example.test', 'password' => 'senha-segura-123', 'role' => 'manager', 'company_id' => $semef->id, 'active' => true]);

        $this->actingAs($admin)
            ->post(route('employees.store'), [
                'name' => 'Novo colaborador SEMEF',
                'registration' => 'NEW-SEMEF-1',
                'department_id' => $department->id,
            ])
            ->assertSessionHasNoErrors();

        $employee = Employee::where('registration', 'NEW-SEMEF-1')->firstOrFail();
        $this->assertSame((int) $department->id, (int) $employee->department_id);
        $this->assertSame('Setor SEMEF', $employee->department);

        $this->actingAs($manager)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Novo colaborador SEMEF');
    }

    private function createCompanies(): array
    {
        return [
            Company::firstOrCreate(['slug' => 'semef'], ['name' => 'SEMEF', 'active' => true]),
            Company::firstOrCreate(['slug' => 'indra-minsait'], ['name' => 'Indra Minsait', 'active' => true]),
        ];
    }
}
