<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\Employee;
use App\Models\WorkSession;
use App\Services\TimeBankCalculator;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TimeSessionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if (!empty($filters['date_from']) && !empty($filters['date_to']) && $filters['date_to'] < $filters['date_from']) {
            throw ValidationException::withMessages([
                'date_to' => 'A data final deve ser igual ou posterior à data inicial.',
            ]);
        }

        $employees = Employee::where('active', true)->accessibleTo($request->user())->with('departmentRelation')->orderBy('name')->get();
        $employeeIds = $employees->pluck('id');
        $sessionsQuery = WorkSession::with('employee')->whereIn('employee_id', $employeeIds)->latest('started_at');
        if (!empty($filters['employee_id'])) {
            $sessionsQuery->where('employee_id', $filters['employee_id']);
        }
        if (!empty($filters['date_from'])) {
            $sessionsQuery->whereDate('started_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $sessionsQuery->whereDate('started_at', '<=', $filters['date_to']);
        }

        return view('time-sessions.index', [
            'employees' => $employees,
            'filters' => array_merge(['employee_id' => '', 'date_from' => '', 'date_to' => ''], $filters),
            'sessions' => $sessionsQuery->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request, TimeBankCalculator $calculator): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'employee_id' => [$user->role === 'employee' ? 'nullable' : 'required', 'exists:employees,id'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if ($user->role === 'employee') {
            abort_unless($user->employee_id, 403, 'Conta sem colaborador vinculado.');
            $data['employee_id'] = $user->employee_id;
        }
        if (! Employee::whereKey($data['employee_id'])->where('active', true)->exists()) {
            return back()->withErrors(['employee_id' => 'O colaborador precisa estar ativo.'])->withInput();
        }
        $employee = Employee::with('departmentRelation')->findOrFail($data['employee_id']);
        abort_unless($employee->isAccessibleTo($user), 404);

        $start = new DateTimeImmutable($data['started_at']);
        $end = new DateTimeImmutable($data['ended_at']);
        $overlap = WorkSession::where('employee_id', $data['employee_id'])->where('started_at', '<', $end)->where('ended_at', '>', $start)->exists();
        if ($overlap) {
            return back()->withErrors(['started_at' => 'Este período se sobrepõe a outro lançamento do colaborador.'])->withInput();
        }
        $result = $this->calculateCredit($start, $end, $calculator);

        DB::transaction(function () use ($data, $result, $request) {
            $session = WorkSession::create($data + ['created_by' => $request->user()->id]);
            if ($result['credit_minutes'] > 0) {
                BankTransaction::create([
                    'employee_id' => $session->employee_id,
                    'work_session_id' => $session->id,
                    'type' => 'overtime_credit',
                    'minutes' => $result['credit_minutes'],
                    'signed_minutes' => $result['credit_minutes'],
                    'description' => 'Crédito calculado automaticamente pelo lançamento de jornada.',
                    'created_by' => $request->user()->id,
                ]);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'work_session.created', 'subject_type' => WorkSession::class, 'subject_id' => $session->id, 'details' => $result]);
        });

        return back()->with('status', 'Jornada registrada e crédito calculado.');
    }

    public function update(Request $request, WorkSession $workSession, TimeBankCalculator $calculator): RedirectResponse
    {
        $employee = Employee::with('departmentRelation')->findOrFail($workSession->employee_id);
        abort_unless($employee->isAccessibleTo($request->user()), 404);
        return $this->updateSession($request, $workSession, $calculator);
    }

    public function updateOwn(Request $request, WorkSession $workSession, TimeBankCalculator $calculator): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'employee' && (int) $user->employee_id === (int) $workSession->employee_id, 404);

        return $this->updateSession($request, $workSession, $calculator);
    }

    public function destroy(Request $request, WorkSession $workSession): RedirectResponse
    {
        $employee = Employee::with('departmentRelation')->findOrFail($workSession->employee_id);
        abort_unless($employee->isAccessibleTo($request->user()), 404);
        DB::transaction(function () use ($request, $workSession) {
            $locked = WorkSession::whereKey($workSession->id)->lockForUpdate()->firstOrFail();
            $oldCredit = (int) BankTransaction::where('work_session_id', $locked->id)->sum('signed_minutes');
            $employee = Employee::whereKey($locked->employee_id)->lockForUpdate()->firstOrFail();
            $balance = (int) $employee->transactions()->sum('signed_minutes');
            $reserved = (int) $employee->compensationRequests()->where('status', 'approved')->sum('requested_minutes');

            if ($balance - $oldCredit < $reserved) {
                throw ValidationException::withMessages(['started_at' => 'A exclusão deixaria o saldo menor que as folgas já aprovadas. Ajuste a programação antes de excluir este lançamento.']);
            }

            $details = [
                'employee_id' => $locked->employee_id,
                'started_at' => $locked->started_at->toDateTimeString(),
                'ended_at' => $locked->ended_at->toDateTimeString(),
                'notes' => $locked->notes,
                'credit_removed' => $oldCredit,
            ];
            BankTransaction::where('work_session_id', $locked->id)->delete();
            $locked->delete();
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'work_session.deleted', 'subject_type' => WorkSession::class, 'subject_id' => $workSession->id, 'details' => $details]);
        });

        return back()->with('status', 'Lançamento removido e saldo recalculado.');
    }

    private function updateSession(Request $request, WorkSession $workSession, TimeBankCalculator $calculator): RedirectResponse
    {
        $data = $request->validate([
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after:started_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $start = new DateTimeImmutable($data['started_at']);
        $end = new DateTimeImmutable($data['ended_at']);
        $overlap = WorkSession::where('employee_id', $workSession->employee_id)->where('id', '<>', $workSession->id)
            ->where('started_at', '<', $end)->where('ended_at', '>', $start)->exists();
        if ($overlap) {
            return back()->withErrors(['started_at' => 'Este período se sobrepõe a outro lançamento.'])->withInput();
        }
        $result = $this->calculateCredit($start, $end, $calculator);

        DB::transaction(function () use ($request, $data, $result, $workSession) {
            $locked = WorkSession::whereKey($workSession->id)->lockForUpdate()->firstOrFail();
            $old = ['started_at' => $locked->started_at->toDateTimeString(), 'ended_at' => $locked->ended_at->toDateTimeString(), 'notes' => $locked->notes];
            $oldCredit = (int) BankTransaction::where('work_session_id', $locked->id)->sum('signed_minutes');
            $employee = Employee::whereKey($locked->employee_id)->lockForUpdate()->firstOrFail();
            $balance = (int) $employee->transactions()->sum('signed_minutes');
            $reserved = (int) $employee->compensationRequests()->where('status', 'approved')->sum('requested_minutes');
            if ($balance - $oldCredit + $result['credit_minutes'] < $reserved) {
                throw ValidationException::withMessages(['started_at' => 'A correção deixaria o saldo menor que as folgas já aprovadas. Ajuste a programação com o gestor primeiro.']);
            }

            if ($oldCredit !== 0) {
                BankTransaction::create([
                    'employee_id' => $locked->employee_id,
                    'work_session_id' => $locked->id,
                    'type' => 'session_correction_reversal',
                    'minutes' => abs($oldCredit),
                    'signed_minutes' => -$oldCredit,
                    'description' => 'Estorno rastreável do crédito anterior após correção.',
                    'created_by' => $request->user()->id,
                ]);
            }
            $locked->update($data);
            if ($result['credit_minutes'] > 0) {
                BankTransaction::create([
                    'employee_id' => $locked->employee_id,
                    'work_session_id' => $locked->id,
                    'type' => 'session_correction_credit',
                    'minutes' => $result['credit_minutes'],
                    'signed_minutes' => $result['credit_minutes'],
                    'description' => 'Crédito recalculado após correção.',
                    'created_by' => $request->user()->id,
                ]);
            }
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'work_session.corrected', 'subject_type' => WorkSession::class, 'subject_id' => $locked->id, 'details' => ['before' => $old, 'after' => $data, 'calculation' => $result]]);
        });

        return back()->with('status', 'Registro corrigido; o crédito foi recalculado com histórico.');
    }

    private function calculateCredit(DateTimeImmutable $start, DateTimeImmutable $end, TimeBankCalculator $calculator): array
    {
        $policy = config('timebank');

        return $calculator->calculate($start, $end, [], [
            'credit_numerator' => $policy['credit_numerator'],
            'credit_denominator' => $policy['credit_denominator'],
            'minutes_per_day' => $policy['minutes_per_day'],
        ]);
    }
}
