<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\Company;
use App\Models\CompensationRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\User;
use App\Models\WorkSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::connection()->getDatabaseName() !== 'gtecht10_dbtime_demo') {
            throw new RuntimeException('Demo data may only be seeded into gtecht10_dbtime_demo.');
        }

        $admin = User::query()->where('role', 'admin')->orderBy('id')->first();
        if (! $admin) {
            throw new RuntimeException('Run the standard database seeder first to create the local admin.');
        }

        DB::transaction(function () use ($admin): void {
            $company = Company::updateOrCreate(
                ['slug' => 'empresa-demonstracao'],
                ['name' => 'Empresa Demonstração', 'active' => true],
            );

            $departments = collect(['Operações (Demo)', 'Financeiro (Demo)'])
                ->map(fn (string $name) => Department::updateOrCreate(
                    ['company_id' => $company->id, 'name' => $name],
                    [],
                ));

            $employees = collect();
            for ($number = 1; $number <= 6; $number++) {
                $department = $departments[($number - 1) % $departments->count()];
                $registration = sprintf('DEMO-%04d', $number);

                $employee = Employee::updateOrCreate(
                    ['registration' => $registration],
                    [
                        'name' => sprintf('Colaborador Demo %02d', $number),
                        'email' => sprintf('colaborador%02d@example.test', $number),
                        'department' => $department->name,
                        'department_id' => $department->id,
                        'job_title' => $number % 2 === 0 ? 'Assistente (Demo)' : 'Analista (Demo)',
                        'admission_date' => now()->startOfYear()->toDateString(),
                        'active' => true,
                    ],
                );
                $employees->push($employee);

                AuditLog::firstOrCreate(
                    [
                        'action' => 'demo.employee.seeded',
                        'subject_type' => Employee::class,
                        'subject_id' => $employee->id,
                    ],
                    [
                        'user_id' => $admin->id,
                        'details' => ['source' => 'demo'],
                    ],
                );

                for ($sessionNumber = 0; $sessionNumber < 3; $sessionNumber++) {
                    $startedAt = now()->startOfMonth()->subMonth()
                        ->addDays(4 + ($sessionNumber * 7))
                        ->setTime(8, 0);

                    $session = WorkSession::updateOrCreate(
                        ['employee_id' => $employee->id, 'started_at' => $startedAt],
                        [
                            'ended_at' => $startedAt->copy()->addHour(),
                            'notes' => 'Registro fictício para demonstração.',
                            'created_by' => $admin->id,
                        ],
                    );

                    BankTransaction::updateOrCreate(
                        [
                            'work_session_id' => $session->id,
                            'type' => 'overtime_credit',
                            'description' => 'Crédito fictício de banco de horas.',
                        ],
                        [
                            'employee_id' => $employee->id,
                            'minutes' => 120,
                            'signed_minutes' => 120,
                            'created_by' => $admin->id,
                        ],
                    );

                    AuditLog::firstOrCreate(
                        [
                            'action' => 'demo.work_session.seeded',
                            'subject_type' => WorkSession::class,
                            'subject_id' => $session->id,
                        ],
                        [
                            'user_id' => $admin->id,
                            'details' => ['source' => 'demo'],
                        ],
                    );
                }
            }

            foreach ([0, 1] as $index) {
                $employee = $employees[$index];
                $requestedFor = now()->startOfMonth()->addMonth()->addDays(9 + $index)->toDateString();
                $request = CompensationRequest::updateOrCreate(
                    ['employee_id' => $employee->id, 'requested_for' => $requestedFor],
                    [
                        'requested_minutes' => 120,
                        'kind' => 'partial_day',
                        'status' => 'pending',
                        'reason' => 'Solicitação fictícia para testar o fluxo de aprovação.',
                        'created_by' => $admin->id,
                        'decided_by' => null,
                        'completed_by' => null,
                        'completed_at' => null,
                    ],
                );

                AuditLog::firstOrCreate(
                    [
                        'action' => 'demo.compensation_request.seeded',
                        'subject_type' => CompensationRequest::class,
                        'subject_id' => $request->id,
                    ],
                    [
                        'user_id' => $admin->id,
                        'details' => ['source' => 'demo'],
                    ],
                );
            }

            $nextMonth = now()->startOfMonth()->addMonth();
            foreach ([
                ['name' => 'Feriado municipal (Demo)', 'day' => 10],
                ['name' => 'Ponto facultativo municipal (Demo)', 'day' => 20],
            ] as $holiday) {
                Holiday::updateOrCreate(
                    [
                        'date' => $nextMonth->copy()->addDays($holiday['day'] - 1)->toDateString(),
                        'name' => $holiday['name'],
                    ],
                    [
                        'scope' => 'municipal',
                        'municipality' => 'Cidade Demo',
                        'state' => 'TS',
                    ],
                );
            }
        });
    }
}
