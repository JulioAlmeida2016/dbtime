@extends('layout')
@section('title', 'Meu relatório — Banco de Horas')
@section('content')
<div class="page-heading">
    <div>
        <h1 class="h3">Meu relatório de banco de horas</h1>
        <p>Consulte seus lançamentos e as folgas que já foram realizadas.</p>
    </div>
    <div class="d-flex gap-2 no-print">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">Salvar em PDF</button>
        <a class="btn btn-outline-primary" href="{{ route('employee.reports.csv', request()->query()) }}">Exportar CSV</a>
    </div>
</div>

<form method="get" action="{{ route('employee.reports.index') }}" class="card p-3 p-md-4 mb-4 no-print">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-4">
            <label class="form-label" for="report-from">Data inicial</label>
            <input class="form-control" id="report-from" name="from" type="date" value="{{ $filters['from'] }}">
        </div>
        <div class="col-12 col-lg-4">
            <label class="form-label" for="report-to">Data final</label>
            <input class="form-control" id="report-to" name="to" type="date" value="{{ $filters['to'] }}">
        </div>
        <div class="col-12 col-lg-4 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Pesquisar período</button>
            <a class="btn btn-outline-secondary" href="{{ route('employee.reports.index') }}">Limpar</a>
        </div>
    </div>
</form>

<section class="card data-card mb-4">
    <div class="data-card-head">
        <div>
            <span class="section-kicker">Horas extras</span>
            <h2>Meus lançamentos</h2>
            <p>{{ $sessions->total() }} lançamentos encontrados; até 20 por página.</p>
        </div>
        <span class="data-count">{{ $sessions->count() }} nesta página</span>
    </div>
    <div class="table-responsive">
        <table class="table data-table">
            <thead>
                <tr><th>Início</th><th>Fim</th><th>Horas trabalhadas</th><th>Crédito</th><th>Atividade realizada</th></tr>
            </thead>
            <tbody>
                @forelse($sessions as $session)
                    @php($workedMinutes = (int) $session->started_at->diffInMinutes($session->ended_at))
                    @php($creditMinutes = (int) ($session->transactions_sum_signed_minutes ?? 0))
                    <tr>
                        <td>{{ $session->started_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $session->ended_at->format('d/m/Y H:i') }}</td>
                        <td>{{ intdiv($workedMinutes, 60) }}h {{ $workedMinutes % 60 }}min</td>
                        <td class="fw-semibold">{{ $creditMinutes < 0 ? '-' : '+' }}{{ intdiv(abs($creditMinutes), 60) }}h {{ abs($creditMinutes) % 60 }}min</td>
                        <td class="text-break">{{ $session->notes ?: 'Sem descrição informada.' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">Nenhum lançamento encontrado no período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $sessions->links('pagination::bootstrap-5') }}</div>
</section>

<section class="card data-card">
    <div class="data-card-head">
        <div>
            <span class="section-kicker">Compensações</span>
            <h2>Minhas folgas realizadas</h2>
            <p>{{ $leaves->total() }} folgas realizadas encontradas; até 20 por página.</p>
        </div>
        <span class="data-count">{{ $leaves->count() }} nesta página</span>
    </div>
    <div class="table-responsive">
        <table class="table data-table">
            <thead>
                <tr><th>Data da folga</th><th>Tipo</th><th>Duração</th><th>Realizada em</th><th>Motivo</th></tr>
            </thead>
            <tbody>
                @forelse($leaves as $leave)
                    <tr>
                        <td>{{ $leave->requested_for->format('d/m/Y') }}</td>
                        <td>{{ ['full_day' => 'Folga integral', 'partial_day' => 'Folga parcial', 'early_departure' => 'Saída antecipada', 'late_arrival' => 'Entrada posterior'][$leave->kind] ?? ucfirst($leave->kind) }}</td>
                        <td>{{ intdiv($leave->requested_minutes, 60) }}h {{ $leave->requested_minutes % 60 }}min</td>
                        <td>{{ $leave->completed_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>{{ $leave->reason ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-4">Nenhuma folga realizada no período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $leaves->links('pagination::bootstrap-5') }}</div>
</section>
@endsection
