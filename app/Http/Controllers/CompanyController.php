<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\AuditLog;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompanyController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160', 'unique:companies,name'],
            'slug' => ['required', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/', 'unique:companies,slug'],
        ]);
        $company = Company::create($data + ['active' => true]);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'company.created', 'subject_type' => Company::class, 'subject_id' => $company->id, 'details' => $data]);
        return back()->with('status', 'Empresa cadastrada.');
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:100'],
        ]);
        $exists = Department::where('name', $data['name'])
            ->when($data['company_id'] ?? null, fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->exists();
        if ($exists) {
            return back()->withErrors(['name' => 'Este setor já está cadastrado para a empresa selecionada.']);
        }
        $department = Department::create($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'department.created', 'subject_type' => Department::class, 'subject_id' => $department->id, 'details' => $data]);
        return back()->with('status', 'Setor cadastrado. Agora ele pode ser associado aos colaboradores e gestores.');
    }

    public function updateDepartment(Request $request, Department $department): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('departments', 'name')->where(fn ($query) => $query->where('company_id', $request->input('company_id')))->ignore($department->id)],
        ]);
        $department->update($data);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'department.assigned', 'subject_type' => Department::class, 'subject_id' => $department->id, 'details' => $data]);
        foreach ($department->employees as $employee) {
            $employee->update(['department' => $department->name]);
        }
        return back()->with('status', 'Associação do setor atualizada.');
    }
}
