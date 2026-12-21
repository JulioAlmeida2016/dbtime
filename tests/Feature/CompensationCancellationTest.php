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

class CompensationCancellationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_cancel_approved_compensation_and_release_reserved_balance(): void
    {
        $employee = Employee::create([
            'name' => 'Ana Colaboradora',
            'registration' => 'C-1',
            'active' => true,
        ]);
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin-cancel@example.test',
            'password' => 'senha-segura-123',
            'role' => 'admin',
            'active' => true,
        ]);
        $employeeUser = User::create([
            'name' => $employee->name,
            'email' => 'employee-cancel@example.test',
            'password' => 'senha-segura-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);
        $session = WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-12-01 17:00',
            'ended_at' => '2026-12-01 18:00',
            'created_by' => $employeeUser->id,
        ]);
        BankTransaction::create([
            'employee_id' => $employee->id,
            'work_session_id' => $session->id,
            'type' => 'overtime_credit',
            'minutes' => 120,
            'signed_minutes' => 120,
            'description' => 'Crédito de teste',
            'created_by' => $employeeUser->id,
        ]);
        $compensation = CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-12-05',
            'requested_minutes' => 120,
            'kind' => 'partial_day',
            'status' => 'approved',
            'created_by' => $employeeUser->id,
            'decided_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('compensations.index'))
            ->assertOk()
            ->assertSee('Cancelar folga');

        $this->actingAs($admin)
            ->from(route('compensations.index'))
            ->post(route('compensations.cancel', $compensation))
            ->assertRedirect(route('compensations.index'))
            ->assertSessionHas('status', 'Compensação cancelada; o saldo reservado foi liberado.');

        $this->assertDatabaseHas('compensation_requests', [
            'id' => $compensation->id,
            'status' => 'cancelled',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'compensation.cancelled',
            'subject_id' => $compensation->id,
        ]);
        $this->assertSame(120, (int) $employee->transactions()->sum('signed_minutes'));
        $this->actingAs($admin)
            ->get(route('compensations.index'))
            ->assertOk()
            ->assertSee('Cancelada');

        $this->actingAs($admin)
            ->post(route('compensations.store'), [
                'employee_id' => $employee->id,
                'requested_for' => '2026-12-05',
                'requested_minutes' => 60,
                'kind' => 'partial_day',
            ])
            ->assertSessionHas('status', 'Solicitação registrada e aguardando aprovação.');

        $this->actingAs($employeeUser)
            ->delete(route('employee.sessions.destroy', $session))
            ->assertSessionHas('status', 'Lançamento removido e saldo recalculado.');

        $this->assertDatabaseMissing('work_sessions', ['id' => $session->id]);
    }

    public function test_pending_compensation_cannot_be_cancelled_as_an_approved_request(): void
    {
        $employee = Employee::create([
            'name' => 'Ana Colaboradora',
            'registration' => 'C-2',
            'active' => true,
        ]);
        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin-pending-cancel@example.test',
            'password' => 'senha-segura-123',
            'role' => 'admin',
            'active' => true,
        ]);
        $compensation = CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-12-06',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->from(route('compensations.index'))
            ->post(route('compensations.cancel', $compensation))
            ->assertRedirect(route('compensations.index'))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('compensation_requests', [
            'id' => $compensation->id,
            'status' => 'pending',
        ]);
    }
}
