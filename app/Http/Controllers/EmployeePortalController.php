<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    public function index(Request $request): View
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Sua conta ainda não foi vinculada a um cadastro de colaborador.');
        return view('employee-portal.index', [
            'employee' => $employee,
            'balance' => (int) $employee->transactions()->sum('signed_minutes'),
            'transactions' => $employee->transactions()->latest()->limit(100)->get(),
            'sessions' => $employee->workSessions()->latest('started_at')->limit(50)->get(),
            'requests' => $employee->compensationRequests()->latest()->limit(50)->get(),
        ]);
    }
}
