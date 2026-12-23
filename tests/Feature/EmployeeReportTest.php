<?php

namespace Tests\Feature;

use App\Models\BankTransaction;
use App\Models\CompensationRequest;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_report_shows_only_own_sessions_and_completed_leaves_in_date_range(): void
    {
        [$user, $employee] = $this->createEmployeeUser('report-owner@example.test', 'REPORT-1');
        [, $otherEmployee] = $this->createEmployeeUser('report-other@example.test', 'REPORT-2');
        $session = WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-01-10 08:00',
            'ended_at' => '2026-01-10 10:00',
            'notes' => 'Plantão de suporte',
        ]);
        WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-02-10 08:00',
            'ended_at' => '2026-02-10 09:00',
            'notes' => 'Fora do período',
        ]);
        WorkSession::create([
            'employee_id' => $otherEmployee->id,
            'started_at' => '2026-01-15 08:00',
            'ended_at' => '2026-01-15 09:00',
            'notes' => 'Registro de outra pessoa',
        ]);
        BankTransaction::create([
            'employee_id' => $employee->id,
            'work_session_id' => $session->id,
            'type' => 'overtime_credit',
            'minutes' => 240,
            'signed_minutes' => 240,
            'description' => 'Crédito de teste',
            'created_by' => $user->id,
        ]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-01-20',
            'requested_minutes' => 480,
            'kind' => 'full_day',
            'status' => 'completed',
            'reason' => 'Folga realizada',
            'completed_at' => '2026-01-20 17:00',
        ]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-01-21',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'pending',
        ]);
        CompensationRequest::create([
            'employee_id' => $otherEmployee->id,
            'requested_for' => '2026-01-22',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'completed',
            'reason' => 'Folga de outra pessoa',
        ]);

        $this->actingAs($user)
            ->get(route('employee.reports.index', [
                'from' => '2026-01-01',
                'to' => '2026-01-31',
                'employee_id' => $otherEmployee->id,
            ]))
            ->assertOk()
            ->assertSee('Plantão de suporte')
            ->assertSee('20/01/2026')
            ->assertSee('row g-3 align-items-end', false)
            ->assertSee('col-12 col-lg-4', false)
            ->assertDontSee('Fora do período')
            ->assertDontSee('Registro de outra pessoa')
            ->assertDontSee('Folga de outra pessoa')
            ->assertDontSee('21/01/2026');
    }

    public function test_employee_report_paginates_sessions_and_leaves_independently_and_keeps_date_filters(): void
    {
        [$user, $employee] = $this->createEmployeeUser('report-pages@example.test', 'REPORT-PAGE');

        for ($day = 1; $day <= 21; $day++) {
            $date = \sprintf('2026-03-%02d', $day);
            WorkSession::create([
                'employee_id' => $employee->id,
                'started_at' => $date.' 08:00',
                'ended_at' => $date.' 09:00',
            ]);
            CompensationRequest::create([
                'employee_id' => $employee->id,
                'requested_for' => $date,
                'requested_minutes' => 60,
                'kind' => 'partial_day',
                'status' => 'completed',
            ]);
        }

        $filters = ['from' => '2026-03-01', 'to' => '2026-03-31'];
        $this->actingAs($user)
            ->get(route('employee.reports.index', $filters))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions) => $sessions->count() === 20 && $sessions->total() === 21)
            ->assertViewHas('leaves', fn ($leaves) => $leaves->count() === 20 && $leaves->total() === 21)
            ->assertSee('from=2026-03-01', false);

        $this->get(route('employee.reports.index', $filters + ['sessions_page' => 2, 'leaves_page' => 2]))
            ->assertOk()
            ->assertViewHas('sessions', fn ($sessions) => $sessions->count() === 1 && $sessions->total() === 21)
            ->assertViewHas('leaves', fn ($leaves) => $leaves->count() === 1 && $leaves->total() === 21)
            ->assertSee('01/03/2026');
    }

    public function test_employee_csv_export_contains_only_own_report_data(): void
    {
        [$user, $employee] = $this->createEmployeeUser('report-csv@example.test', 'REPORT-CSV-1');
        [, $otherEmployee] = $this->createEmployeeUser('report-csv-other@example.test', 'REPORT-CSV-2');
        WorkSession::create([
            'employee_id' => $employee->id,
            'started_at' => '2026-04-10 08:00',
            'ended_at' => '2026-04-10 09:00',
            'notes' => 'Meu lançamento',
        ]);
        WorkSession::create([
            'employee_id' => $otherEmployee->id,
            'started_at' => '2026-04-10 08:00',
            'ended_at' => '2026-04-10 09:00',
            'notes' => 'Lançamento alheio',
        ]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-04-15',
            'requested_minutes' => 480,
            'kind' => 'full_day',
            'status' => 'completed',
            'reason' => 'Minha folga CSV',
        ]);
        CompensationRequest::create([
            'employee_id' => $employee->id,
            'requested_for' => '2026-04-16',
            'requested_minutes' => 60,
            'kind' => 'partial_day',
            'status' => 'pending',
            'reason' => 'Folga pendente CSV',
        ]);
        CompensationRequest::create([
            'employee_id' => $otherEmployee->id,
            'requested_for' => '2026-04-17',
            'requested_minutes' => 480,
            'kind' => 'full_day',
            'status' => 'completed',
            'reason' => 'Folga alheia CSV',
        ]);

        $csv = $this->actingAs($user)
            ->get(route('employee.reports.csv', ['from' => '2026-04-01', 'to' => '2026-04-30']))
            ->assertOk()
            ->streamedContent();

        self::assertStringContainsString('Meu lançamento', $csv);
        self::assertStringNotContainsString('Lançamento alheio', $csv);
        self::assertStringContainsString('Minha folga CSV', $csv);
        self::assertStringNotContainsString('Folga pendente CSV', $csv);
        self::assertStringNotContainsString('Folga alheia CSV', $csv);
    }

    public function test_employee_report_rejects_an_inverted_date_range(): void
    {
        [$user] = $this->createEmployeeUser('report-date-range@example.test', 'REPORT-RANGE');

        $this->actingAs($user)
            ->get(route('employee.reports.index', ['from' => '2026-04-30', 'to' => '2026-04-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_non_employee_cannot_access_employee_report(): void
    {
        $manager = User::create([
            'name' => 'Gestor',
            'email' => 'report-manager@example.test',
            'password' => 'secure-password-123',
            'role' => 'manager',
            'active' => true,
        ]);

        $this->actingAs($manager)->get(route('employee.reports.index'))->assertForbidden();
    }

    private function createEmployeeUser(string $email, string $registration): array
    {
        $employee = Employee::create([
            'name' => 'Colaborador',
            'registration' => $registration,
            'active' => true,
        ]);
        $user = User::create([
            'name' => $employee->name,
            'email' => $email,
            'password' => 'secure-password-123',
            'role' => 'employee',
            'employee_id' => $employee->id,
            'active' => true,
        ]);

        return [$user, $employee];
    }
}
