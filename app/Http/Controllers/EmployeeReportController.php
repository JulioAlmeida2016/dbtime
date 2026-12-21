<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeReportController extends Controller
{
    public function index(Request $request): View
    {
        $employee = $this->employee($request);
        $filters = $this->filters($request);

        return view('employee-reports.index', [
            'employee' => $employee,
            'filters' => array_merge(['from' => '', 'to' => ''], $filters),
            'sessions' => $this->sessions($employee, $filters)->paginate(20, ['*'], 'sessions_page')->withQueryString(),
            'leaves' => $employee->compensationRequests()
                ->where('status', 'completed')
                ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('requested_for', '>=', $date))
                ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('requested_for', '<=', $date))
                ->orderByDesc('requested_for')->orderByDesc('id')
                ->paginate(20, ['*'], 'leaves_page')->withQueryString(),
        ]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $employee = $this->employee($request);
        $filters = $this->filters($request);

        return response()->streamDownload(function () use ($employee, $filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Relatório pessoal de banco de horas']);
            fputcsv($out, ['Colaborador', $employee->name]);
            fputcsv($out, []);
            fputcsv($out, ['Jornadas lançadas']);
            fputcsv($out, ['Início', 'Fim', 'Horas trabalhadas (minutos)', 'Crédito (minutos)', 'Atividade realizada']);

            foreach ($this->sessions($employee, $filters)->cursor() as $session) {
                fputcsv($out, [
                    $session->started_at->format('d/m/Y H:i'),
                    $session->ended_at->format('d/m/Y H:i'),
                    $session->started_at->diffInMinutes($session->ended_at),
                    (int) ($session->transactions_sum_signed_minutes ?? 0),
                    $session->notes,
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Folgas realizadas']);
            fputcsv($out, ['Data da folga', 'Tipo', 'Duração (minutos)', 'Realizada em', 'Motivo']);
            $kindLabels = [
                'full_day' => 'Folga integral',
                'partial_day' => 'Folga parcial',
                'early_departure' => 'Saída antecipada',
                'late_arrival' => 'Entrada posterior',
            ];
            foreach ($employee->compensationRequests()
                ->where('status', 'completed')
                ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('requested_for', '>=', $date))
                ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('requested_for', '<=', $date))
                ->orderByDesc('requested_for')->orderByDesc('id')->cursor() as $leave) {
                fputcsv($out, [
                    $leave->requested_for->format('d/m/Y'),
                    $kindLabels[$leave->kind] ?? $leave->kind,
                    $leave->requested_minutes,
                    $leave->completed_at?->format('d/m/Y H:i'),
                    $leave->reason,
                ]);
            }
            fclose($out);
        }, 'meu_relatorio_banco_de_horas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function employee(Request $request): Employee
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Sua conta ainda não foi vinculada a um cadastro de colaborador.');

        return $employee;
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        if (!empty($filters['from']) && !empty($filters['to']) && $filters['to'] < $filters['from']) {
            throw ValidationException::withMessages([
                'to' => 'A data final deve ser igual ou posterior à data inicial.',
            ]);
        }

        return $filters;
    }

    private function sessions(Employee $employee, array $filters)
    {
        return $employee->workSessions()
            ->withSum('transactions', 'signed_minutes')
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('started_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('started_at', '<=', $date))
            ->orderByDesc('started_at')->orderByDesc('id');
    }
}
