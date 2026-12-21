<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
        ]);
        $search = trim($filters['search'] ?? '');
        $departments = Department::with('company')
            ->when($user->role === 'manager', function ($query) use ($user) {
                if (! $user->company_id) {
                    $query->whereRaw('1 = 0');
                    return;
                }

                $query->where('company_id', $user->company_id);
            })
            ->orderBy('name')
            ->get();
        return view('employees.index', [
            'employees' => Employee::with('transactions', 'user', 'departmentRelation.company')
                ->accessibleTo($user)
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.$search.'%';
                    $query->where(function ($query) use ($like) {
                        $query->where('name', 'like', $like)
                            ->orWhere('registration', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhere('department', 'like', $like)
                            ->orWhere('job_title', 'like', $like)
                            ->orWhereHas('departmentRelation', fn ($departmentQuery) => $departmentQuery->where('name', 'like', $like));
                    });
                })
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'departments' => $departments,
            'employeeDepartments' => $departments->filter(fn (Department $department) => $department->company_id !== null)->values(),
            'companies' => Company::where('active', true)
                ->when($user->role === 'manager', fn ($query) => $query->whereKey($user->company_id ?? 0))
                ->orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'registration' => ['required', 'string', 'max:40', 'unique:employees,registration'],
            'email' => ['nullable', 'email', 'max:160'], 'department' => ['nullable', 'string', 'max:100'],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->whereNotNull('company_id')],
            'job_title' => ['nullable', 'string', 'max:100'], 'admission_date' => ['nullable', 'date'],
        ], [
            'department_id.required' => 'Selecione um setor associado à empresa do colaborador.',
            'department_id.exists' => 'Associe este setor a uma empresa antes de cadastrar o colaborador.',
        ]);
        if (! $this->departmentAllowed($request, $data['department_id'] ?? null)) {
            abort(403, 'Setor fora da empresa do gestor.');
        }
        $data['department'] = Department::findOrFail($data['department_id'])->name;
        $employee = Employee::create($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'employee.created', 'subject_type' => Employee::class, 'subject_id' => $employee->id]);
        return back()->with('status', 'Colaborador cadastrado.');
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'registration' => ['required', 'string', 'max:40', Rule::unique('employees', 'registration')->ignore($employee->id)],
            'email' => ['nullable', 'email', 'max:160'],
            'department' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'admission_date' => ['nullable', 'date'],
            'active' => ['required', 'boolean'],
        ]);
        abort_unless($employee->isAccessibleTo($request->user()), 404);
        if (! $this->departmentAllowed($request, $data['department_id'] ?? null)) {
            abort(403, 'Setor fora da empresa do gestor.');
        }
        $before = $employee->only(['name', 'registration', 'email', 'department', 'department_id', 'job_title', 'admission_date', 'active']);
        if ($data['department_id']) {
            $data['department'] = Department::findOrFail($data['department_id'])->name;
        }
        $employee->update($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'employee.updated', 'subject_type' => Employee::class, 'subject_id' => $employee->id, 'details' => ['before' => $before, 'after' => $employee->only(['name', 'registration', 'email', 'department', 'department_id', 'job_title', 'admission_date', 'active'])]]);

        return back()->with('status', 'Dados do colaborador atualizados.');
    }

    public function destroy(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($employee->isAccessibleTo($request->user()), 404);
        $hasHistory = $employee->workSessions()->exists() || $employee->transactions()->exists() || $employee->compensationRequests()->exists() || $employee->user()->exists();
        if ($hasHistory) {
            $employee->update(['active' => false]);
            AuditLog::create(['user_id' => $request->user()->id, 'action' => 'employee.deactivated', 'subject_type' => Employee::class, 'subject_id' => $employee->id]);
            return back()->with('status', 'O colaborador foi desativado, pois possui histórico ou acesso vinculado.');
        }
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'employee.deleted', 'subject_type' => Employee::class, 'subject_id' => $employee->id]);
        $employee->delete();
        return back()->with('status', 'Colaborador removido.');
    }

    private function departmentAllowed(Request $request, ?int $departmentId): bool
    {
        $user = $request->user();
        if ($user->role === 'admin') return true;
        if ($user->role !== 'manager' || ! $user->company_id || ! $departmentId) return false;

        return Department::whereKey($departmentId)->where('company_id', $user->company_id)->exists();
    }
}
