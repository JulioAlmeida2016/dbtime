<?php

namespace App\Http\Controllers;

use App\Models\CompensationRequest;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private function balances(Request $request)
    {
        return Employee::where('active', true)->accessibleTo($request->user())->withSum('transactions as balance_minutes', 'signed_minutes')
            ->withSum(['compensationRequests as reserved_minutes' => fn ($query) => $query->where('status', 'approved')], 'requested_minutes')
            ->orderBy('name')->get();
    }

    public function index(Request $request): View
    {
        $employeeId = $request->query('employee_id');
        $employees = $this->balances($request);
        if ($employeeId) $employees = $employees->where('id', (int) $employeeId)->values();
        $employeeIds = $employees->pluck('id');
        $plans = CompensationRequest::with('employee')->whereIn('employee_id', $employeeIds)->whereIn('status', ['pending', 'approved', 'completed'])
            ->when($employeeId, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($request->query('from'), fn ($query, $date) => $query->whereDate('requested_for', '>=', $date))
            ->when($request->query('to'), fn ($query, $date) => $query->whereDate('requested_for', '<=', $date))
            ->orderBy('requested_for')->get();
        return view('reports.index', ['employees' => $employees, 'allEmployees' => Employee::where('active', true)->accessibleTo($request->user())->orderBy('name')->get(), 'plans' => $plans, 'filters' => $request->only('employee_id', 'from', 'to')]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $employeeId = $request->query('employee_id');
        $employees = $this->balances($request);
        if ($employeeId) $employees = $employees->where('id', (int) $employeeId)->values();
        $employeeIds = $employees->pluck('id');
        $plans = CompensationRequest::with('employee')->whereIn('employee_id', $employeeIds)->whereIn('status', ['pending', 'approved', 'completed'])
            ->when($employeeId, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($request->query('from'), fn ($query, $date) => $query->whereDate('requested_for', '>=', $date))
            ->when($request->query('to'), fn ($query, $date) => $query->whereDate('requested_for', '<=', $date))
            ->orderBy('requested_for')->get();

        return response()->streamDownload(function () use ($employees, $plans) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Saldos por colaborador']);
            fputcsv($out, ['Colaborador', 'Saldo bruto (min)', 'Folgas aprovadas (min)', 'Saldo livre (min)', 'Saldo livre (horas)', 'Dias livres de 8h']);
            foreach ($employees as $employee) {
                $minutes = (int) ($employee->balance_minutes ?? 0);
                $reserved = (int) ($employee->reserved_minutes ?? 0);
                $available = $minutes - $reserved;
                fputcsv($out, [$employee->name, $minutes, $reserved, $available, number_format($available / 60, 2, ',', ''), number_format($available / 480, 2, ',', '')]);
            }
            fputcsv($out, []); fputcsv($out, ['Programação de folgas']);
            fputcsv($out, ['Colaborador', 'Data planejada', 'Duração (minutos)', 'Status', 'Motivo']);
            foreach ($plans as $plan) fputcsv($out, [$plan->employee->name, $plan->requested_for->format('d/m/Y'), $plan->requested_minutes, $plan->status, $plan->reason]);
            fclose($out);
        }, 'relatorio_banco_de_horas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
