<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\CompensationRequest;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class CompensationController extends Controller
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

        $employees = Employee::where('active', true)->accessibleTo($request->user())->orderBy('name')->get();
        $employeeIds = $employees->pluck('id');
        $requestsQuery = CompensationRequest::with('employee')->whereIn('employee_id', $employeeIds)
            ->latest('requested_for')->latest('id');
        if (!empty($filters['employee_id'])) {
            $requestsQuery->where('employee_id', $filters['employee_id']);
        }
        if (!empty($filters['date_from'])) {
            $requestsQuery->whereDate('requested_for', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $requestsQuery->whereDate('requested_for', '<=', $filters['date_to']);
        }

        return view('compensations.index', [
            'employees' => $employees,
            'filters' => array_merge(['employee_id' => '', 'date_from' => '', 'date_to' => ''], $filters),
            'requests' => $requestsQuery->paginate(20)->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'employee_id' => [$user->role === 'employee' ? 'nullable' : 'required', 'exists:employees,id'], 'requested_for' => ['required', 'date'],
            'requested_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'kind' => ['required', 'in:full_day,partial_day,early_departure,late_arrival'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);
        if ($user->role === 'employee') {
            abort_unless($user->employee_id, 403, 'Conta sem colaborador vinculado.');
            $data['employee_id'] = $user->employee_id;
        }
        $employee = Employee::findOrFail($data['employee_id']);
        abort_unless($employee->isAccessibleTo($user), 404);
        if ($data['kind'] === 'full_day' && (int) $data['requested_minutes'] !== 480) {
            return back()->withErrors(['requested_minutes' => 'A folga integral corresponde a 480 minutos (8 horas).'])->withInput();
        }
        if (CompensationRequest::where('employee_id', $data['employee_id'])->whereDate('requested_for', $data['requested_for'])->whereNotIn('status', ['rejected', 'cancelled'])->exists()) {
            return back()->withErrors(['requested_for' => 'Já existe uma solicitação ou folga programada para este colaborador nessa data.'])->withInput();
        }
        $row = CompensationRequest::create($data + ['status' => 'pending', 'created_by' => $user->id]);
        AuditLog::create(['user_id' => $user->id, 'action' => 'compensation.requested', 'subject_type' => CompensationRequest::class, 'subject_id' => $row->id, 'details' => $data]);
        return back()->with('status', 'Solicitação registrada e aguardando aprovação.');
    }

    public function decide(Request $request, CompensationRequest $compensation): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        DB::transaction(function () use ($request, $compensation, $data) {
            $locked = CompensationRequest::whereKey($compensation->id)->lockForUpdate()->firstOrFail();
            $employee = Employee::with('departmentRelation')->findOrFail($locked->employee_id);
            abort_unless($employee->isAccessibleTo($request->user()), 404);
            if ($locked->status !== 'pending') throw ValidationException::withMessages(['decision' => 'A solicitação já foi analisada.']);
            if ($data['decision'] === 'approve') {
                $sameDate = CompensationRequest::where('employee_id', $locked->employee_id)->whereDate('requested_for', $locked->requested_for)
                    ->where('id', '<>', $locked->id)->where('status', 'approved')->exists();
                if ($sameDate) throw ValidationException::withMessages(['decision' => 'Já existe uma folga aprovada para este colaborador nessa data.']);
                $employee = Employee::whereKey($locked->employee_id)->lockForUpdate()->firstOrFail();
                $balance = (int) $employee->transactions()->sum('signed_minutes');
                $reserved = (int) CompensationRequest::where('employee_id', $employee->id)->where('status', 'approved')->sum('requested_minutes');
                if ($balance - $reserved < $locked->requested_minutes) {
                    throw ValidationException::withMessages(['decision' => 'Saldo insuficiente para aprovar esta folga depois das horas já programadas.']);
                }
            }
            $locked->update(['status' => $data['decision'] === 'approve' ? 'approved' : 'rejected', 'decided_by' => $request->user()->id]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'compensation.'.$data['decision'], 'subject_type' => CompensationRequest::class, 'subject_id' => $locked->id]);
        });
        return back()->with('status', $data['decision'] === 'approve' ? 'Compensação aprovada.' : 'Solicitação reprovada.');
    }

    public function complete(Request $request, CompensationRequest $compensation): RedirectResponse
    {
        DB::transaction(function () use ($request, $compensation) {
            $locked = CompensationRequest::whereKey($compensation->id)->lockForUpdate()->firstOrFail();
            $employee = Employee::with('departmentRelation')->findOrFail($locked->employee_id);
            abort_unless($employee->isAccessibleTo($request->user()), 404);
            if ($locked->status !== 'approved') throw ValidationException::withMessages(['status' => 'A solicitação precisa estar aprovada e ainda não realizada.']);
            $employee = Employee::whereKey($locked->employee_id)->lockForUpdate()->firstOrFail();
            $balance = (int) $employee->transactions()->sum('signed_minutes');
            if ($balance < $locked->requested_minutes) throw ValidationException::withMessages(['status' => 'Saldo insuficiente para realizar esta compensação.']);
            BankTransaction::create([
                'employee_id' => $locked->employee_id, 'compensation_request_id' => $locked->id,
                'type' => 'compensation_debit', 'minutes' => $locked->requested_minutes,
                'signed_minutes' => -$locked->requested_minutes, 'description' => 'Débito de compensação realizada.',
                'created_by' => $request->user()->id,
            ]);
            $locked->update(['status' => 'completed', 'completed_by' => $request->user()->id, 'completed_at' => now()]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'compensation.completed', 'subject_type' => CompensationRequest::class, 'subject_id' => $locked->id, 'details' => ['minutes' => $locked->requested_minutes]]);
        });
        return back()->with('status', 'Compensação realizada e débito lançado no banco.');
    }

    public function cancel(Request $request, CompensationRequest $compensation): RedirectResponse
    {
        DB::transaction(function () use ($request, $compensation) {
            $locked = CompensationRequest::whereKey($compensation->id)->lockForUpdate()->firstOrFail();
            $employee = Employee::with('departmentRelation')->findOrFail($locked->employee_id);
            abort_unless($employee->isAccessibleTo($request->user()), 404);
            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages(['status' => 'Somente uma compensação aprovada pode ser cancelada.']);
            }

            $locked->update(['status' => 'cancelled']);
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'compensation.cancelled',
                'subject_type' => CompensationRequest::class,
                'subject_id' => $locked->id,
                'details' => [
                    'employee_id' => $locked->employee_id,
                    'requested_for' => $locked->getRawOriginal('requested_for'),
                    'requested_minutes' => $locked->requested_minutes,
                    'from' => 'approved',
                    'to' => 'cancelled',
                ],
            ]);
        });

        return back()->with('status', 'Compensação cancelada; o saldo reservado foi liberado.');
    }
}
