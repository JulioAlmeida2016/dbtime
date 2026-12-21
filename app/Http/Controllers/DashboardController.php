<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BankTransaction;
use App\Models\CompensationRequest;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        if ($request->user()->role === 'employee') return redirect()->route('employee.portal');
        $employeeScope = Employee::query()->accessibleTo($request->user());
        $employeeIds = (clone $employeeScope)->pluck('id');
        $transactionScope = BankTransaction::whereIn('employee_id', $employeeIds);
        $requestScope = CompensationRequest::whereIn('employee_id', $employeeIds);
        $monthStart = now()->startOfMonth();
        $totals = (clone $transactionScope)->selectRaw('COALESCE(SUM(CASE WHEN signed_minutes > 0 THEN signed_minutes ELSE 0 END), 0) as credits')
            ->selectRaw('COALESCE(SUM(CASE WHEN signed_minutes < 0 THEN -signed_minutes ELSE 0 END), 0) as debits')->first();
        $monthlyCredits = (clone $transactionScope)->where('signed_minutes', '>', 0)->where('created_at', '>=', $monthStart)->sum('signed_minutes');
        $allBalances = DB::table('employees')->whereIn('employees.id', $employeeIds)->where('active', true)->leftJoin('bank_transactions', 'employees.id', '=', 'bank_transactions.employee_id')
            ->select('employees.id', 'employees.name')->selectRaw('COALESCE(SUM(bank_transactions.signed_minutes), 0) as balance')->groupBy('employees.id', 'employees.name');
        $positive = (clone $allBalances)->whereRaw('(SELECT COALESCE(SUM(t.signed_minutes),0) FROM bank_transactions t WHERE t.employee_id = employees.id) > 0')->orderByDesc('balance')->limit(5)->get();
        $negative = (clone $allBalances)->whereRaw('(SELECT COALESCE(SUM(t.signed_minutes),0) FROM bank_transactions t WHERE t.employee_id = employees.id) < 0')->orderBy('balance')->limit(5)->get();
        $months = collect(range(5, 0))->map(function (int $ago) use ($transactionScope) {
            $start = now()->startOfMonth()->subMonths($ago);
            return ['label' => $start->format('m/Y'), 'minutes' => (int) (clone $transactionScope)->where('signed_minutes', '>', 0)->whereBetween('created_at', [$start, $start->copy()->endOfMonth()])->sum('signed_minutes')];
        });
        return view('dashboard', [
            'activeEmployees' => (clone $employeeScope)->where('active', true)->count(), 'credits' => (int) $totals->credits,
            'debits' => (int) $totals->debits, 'monthlyCredits' => (int) $monthlyCredits,
            'pendingRequests' => (clone $requestScope)->where('status', 'pending')->count(),
            'positive' => $positive, 'negative' => $negative, 'months' => $months,
        ]);
    }
}
