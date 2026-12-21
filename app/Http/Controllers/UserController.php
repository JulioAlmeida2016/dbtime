<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:160'],
        ]);
        $search = trim($filters['search'] ?? '');

        return view('users.index', [
            'users' => User::with(['employee', 'company'])
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.$search.'%';
                    $query->where(function ($query) use ($like) {
                        $query->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like)
                            ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery->where('name', 'like', $like))
                            ->orWhereHas('company', fn ($companyQuery) => $companyQuery->where('name', 'like', $like));
                    });
                })
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'employees' => Employee::where('active', true)->whereDoesntHave('user')->orderBy('name')->get(),
            'allEmployees' => Employee::where('active', true)->orderBy('name')->get(),
            'companies' => Company::where('active', true)->orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'], 'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', 'in:manager,employee'], 'password' => ['required', 'string', 'min:12', 'confirmed'],
            'employee_id' => ['nullable', 'required_if:role,employee', 'exists:employees,id', 'unique:users,employee_id'],
            'company_id' => ['nullable', 'required_if:role,manager', Rule::exists('companies', 'id')->where('active', true)],
        ]);
        if ($data['role'] === 'manager') $data['employee_id'] = null;
        if ($data['role'] === 'employee') $data['company_id'] = null;
        $created = User::create($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.created', 'subject_type' => User::class, 'subject_id' => $created->id, 'details' => ['role' => $created->role, 'employee_id' => $created->employee_id, 'company_id' => $created->company_id]]);
        return back()->with('status', 'Usuário criado. Informe a senha inicial ao titular por canal seguro.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,manager,employee'],
            'employee_id' => ['nullable', 'required_if:role,employee', 'exists:employees,id', Rule::unique('users', 'employee_id')->ignore($user->id)],
            'company_id' => ['nullable', 'required_if:role,manager', Rule::exists('companies', 'id')->where('active', true)],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        if ($data['role'] === 'admin' || $data['role'] === 'manager') $data['employee_id'] = null;
        if ($data['role'] !== 'manager') $data['company_id'] = null;
        if ($user->role === 'admin' && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'A conta administrativa deve permanecer com perfil de administrador.'])->withInput();
        }
        if (blank($data['password'] ?? null)) unset($data['password']);

        $before = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'employee_id' => $user->employee_id, 'company_id' => $user->company_id];
        $user->update($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.updated', 'subject_type' => User::class, 'subject_id' => $user->id, 'details' => ['before' => $before, 'after' => ['name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'employee_id' => $user->employee_id, 'company_id' => $user->company_id], 'password_changed' => isset($data['password'])]]);

        return back()->with('status', 'Dados do usuário atualizados.');
    }

    public function toggleAccess(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'admin' || $user->is($request->user()), 403, 'Não é possível bloquear esta conta.');
        $user->update(['active' => ! $user->active]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $user->active ? 'user.activated' : 'user.deactivated', 'subject_type' => User::class, 'subject_id' => $user->id]);

        return back()->with('status', $user->active ? 'Acesso reativado.' : 'Acesso desativado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'admin' || $user->is($request->user()), 403, 'Não é possível remover esta conta.');
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.deleted', 'subject_type' => User::class, 'subject_id' => $user->id, 'details' => ['email' => $user->email, 'role' => $user->role]]);
        $user->delete();

        return back()->with('status', 'Usuário removido. O colaborador vinculado permanece cadastrado.');
    }
}
