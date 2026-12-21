<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $employee = $user->role === 'employee' ? $user->employee : null;

        return view('profile.edit', compact('user', 'employee'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $employee = $user->role === 'employee' ? $user->employee : null;

        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
        ];

        if ($employee) {
            $rules += [
                'registration' => ['required', 'string', 'max:40', Rule::unique('employees', 'registration')->ignore($employee->id)],
                'job_title' => ['nullable', 'string', 'max:100'],
                'admission_date' => ['nullable', 'date'],
            ];
        }

        $data = $request->validate($rules);
        $before = [
            'name' => $user->name,
            'email' => $user->email,
            'employee' => $employee?->only(['name', 'email', 'registration', 'job_title', 'admission_date']),
        ];

        DB::transaction(function () use ($user, $employee, $data, $request, $before) {
            $user->update(['name' => $data['name'], 'email' => $data['email']]);

            if ($employee) {
                $employee->update([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'registration' => $data['registration'],
                    'job_title' => $data['job_title'] ?? null,
                    'admission_date' => $data['admission_date'] ?? null,
                ]);
            }

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'user.profile_updated',
                'subject_type' => $user::class,
                'subject_id' => $user->id,
                'details' => [
                    'before' => $before,
                    'after' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'employee' => $employee?->only(['name', 'email', 'registration', 'job_title', 'admission_date']),
                    ],
                ],
            ]);
        });

        return redirect()->route('profile.edit')->with('status', 'Perfil atualizado com sucesso.');
    }
}
