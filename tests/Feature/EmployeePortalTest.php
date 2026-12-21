<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\CompensationRequest;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_register_a_journey_only_for_their_own_account(): void
    {
        $employee = Employee::create([
            'name' => 'Ana Colaboradora',
            'registration' => 'E-1',
            'active' => true,
        ]);
        $otherEmployee = Employee::create([
            'name' => 'Outro Colaborador',
            'registration' => 'E-2',
            'active' => true,
        ]);
        $user = User::create([
            'name' => $employee->name,
            'email' => 'ana@example.test',
            'password' => 'senha-segura-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $otherSession = WorkSession::create([
            'employee_id' => $otherEmployee->id,
            'started_at' => '2026-11-23 17:00',
            'ended_at' => '2026-11-23 18:00',
            'notes' => 'Descrição de outro colaborador',
        ]);

        $this->assertTrue($employee->isAccessibleTo($user));
        $this->assertFalse($otherEmployee->isAccessibleTo($user));

        $this->from(route('employee.portal'))
            ->actingAs($user)
            ->post(route('employee.sessions.store'), [
                'started_at' => '2026-11-24 17:00',
                'ended_at' => '2026-11-24 18:00',
                'notes' => 'Atividade extra',
            ])
            ->assertRedirect(route('employee.portal'))
            ->assertSessionHas('status', 'Jornada registrada e crédito calculado.');

        $this->assertDatabaseHas('work_sessions', [
            'employee_id' => $employee->id,
            'created_by' => $user->id,
            'notes' => 'Atividade extra',
        ]);
        $this->get(route('employee.portal'))
            ->assertOk()
            ->assertSee('Atividade extra')
            ->assertDontSee('Descrição de outro colaborador');

        $this->put(route('employee.sessions.update', $otherSession), [
            'started_at' => '2026-11-23 17:00',
            'ended_at' => '2026-11-23 19:00',
        ])->assertNotFound();

        $this->delete(route('employee.sessions.destroy', $otherSession))->assertNotFound();
    }

    public function test_employee_can_delete_own_period_and_remove_its_credit(): void
    {
        $employee = Employee::create([
            'name' => 'Ana Colaboradora',
            'registration' => 'E-3',
            'active' => true,
        ]);
        $user = User::create([
            'name' => $employee->name,
            'email' => 'ana-delete@example.test',
            'password' => 'senha-segura-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $session = WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-11-24 17:00',
            'ended_at' => '2026-11-24 18:00',
            'created_by' => $user->id,
        ]);
        $transaction = BankTransaction::create([
            'employee_id' => $employee->id,
            'work_session_id' => $session->id,
            'type' => 'overtime_credit',
            'minutes' => 120,
            'signed_minutes' => 120,
            'description' => 'Crédito de teste',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('employee.portal'))
            ->assertOk()
            ->assertSee('Excluir lançamento');

        $this->actingAs($user)
            ->delete(route('employee.sessions.destroy', $session))
            ->assertRedirect(route('employee.portal'))
            ->assertSessionHas('status', 'Lançamento removido e saldo recalculado.');

        $this->assertDatabaseMissing('work_sessions', ['id' => $session->id]);
        $this->assertDatabaseMissing('bank_transactions', ['id' => $transaction->id]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'work_session.deleted',
            'subject_id' => $session->id,
        ]);
        $this->assertSame(0, (int) $employee->transactions()->sum('signed_minutes'));
    }

    public function test_employee_cannot_delete_a_period_if_approved_time_off_would_exceed_the_balance(): void
    {
        $employee = Employee::create([
            'name' => 'Ana Colaboradora',
            'registration' => 'E-4',
            'active' => true,
        ]);
        $user = User::create([
            'name' => $employee->name,
            'email' => 'ana-reserved@example.test',
            'password' => 'senha-segura-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $session = WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-11-24 17:00',
            'ended_at' => '2026-11-24 18:00',
            'created_by' => $user->id,
        ]);
        BankTransaction::create([
            'employee_id' => $employee->id,
            'work_session_id' => $session->id,
            'type' => 'overtime_credit',
            'minutes' => 120,
            'signed_minutes' => 120,
            'description' => 'Crédito de teste',
            'created_by' => $user->id,
        ]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-11-25',
            'requested_minutes' => 480,
            'kind' => 'full_day',
            'status' => 'approved',
            'created_by' => $user->id,
            'decided_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->from(route('employee.portal'))
            ->delete(route('employee.sessions.destroy', $session))
            ->assertRedirect(route('employee.portal'))
            ->assertSessionHasErrors('started_at');

        $this->assertDatabaseHas('work_sessions', ['id' => $session->id]);
    }
}
