@extends('layout')
@section('title', 'Relatórios — Banco de Horas')
@section('content')
<div class="page-heading"><div><h1 class="h3">Relatório de banco de horas</h1><p>Consulte saldos e folgas programadas. Um dia equivale a 8 horas de crédito.</p></div><div class="d-flex gap-2 no-print"><button type="button" class="btn btn-outline-secondary" onclick="window.print()">Salvar em PDF</button><a class="btn btn-outline-primary" href="{{ route('reports.csv', request()->query()) }}">Exportar CSV</a></div></div>
<form method="get" class="card p-3 p-md-4 mb-4 no-print">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-4">
            <label class="form-label" for="report-employee">Colaborador</label>
            <select id="report-employee" name="employee_id" class="form-select">
                <option value="">Todos</option>
                @foreach($allEmployees as $employee)
                    <option value="{{ $employee->id }}" @selected(($filters['employee_id'] ?? '') == $employee->id)>{{ $employee->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-lg-3">
            <label class="form-label" for="report-from">Folgas a partir de</label>
            <input id="report-from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
        </div>
        <div class="col-12 col-lg-3">
            <label class="form-label" for="report-to">Folgas até</label>
            <input id="report-to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Filtrar</button>
            <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Limpar</a>
        </div>
    </div>
</form>
<div class="card p-3 mb-4"><h2 class="h5 p-2">Saldo por colaborador</h2><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Colaborador</th><th>Saldo total</th><th>Folgas aprovadas</th><th>Saldo livre</th><th>Dias livres de 8h</th></tr></thead><tbody>@forelse($employees as $employee)@php($minutes=(int)($employee->balance_minutes ?? 0))@php($reserved=(int)($employee->reserved_minutes ?? 0))@php($available=$minutes-$reserved)<tr><td>{{ $employee->name }}</td><td>{{ sprintf('%s%02d:%02d', $minutes<0?'-':'', intdiv(abs($minutes),60), abs($minutes)%60) }}</td><td>{{ intdiv($reserved,60) }}h {{ $reserved%60 }}min</td><td>{{ sprintf('%s%02d:%02d', $available<0?'-':'', intdiv(abs($available),60), abs($available)%60) }}</td><td>{{ number_format($available/480,2,',','.') }}</td></tr>@empty<tr><td colspan="5">Nenhum colaborador encontrado.</td></tr>@endforelse</tbody></table></div></div>
<div class="card p-3"><h2 class="h5 p-2">Programação de folgas</h2><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Data</th><th>Colaborador</th><th>Duração</th><th>Status</th><th>Motivo</th></tr></thead><tbody>@forelse($plans as $plan)<tr><td>{{ $plan->requested_for->format('d/m/Y') }}</td><td>{{ $plan->employee->name }}</td><td>{{ intdiv($plan->requested_minutes,60) }}h {{ $plan->requested_minutes%60 }}min</td><td>{{ ucfirst($plan->status) }}</td><td>{{ $plan->reason ?: '—' }}</td></tr>@empty<tr><td colspan="5">Nenhuma folga no período selecionado.</td></tr>@endforelse</tbody></table></div></div>
@endsection
