@extends('layout')
@section('title', 'Meu banco de horas')
@section('content')
<div class="page-heading">
    <div><h1>Olá, {{ $employee->name }}</h1><p>Veja seu saldo, registre horas e acompanhe suas solicitações.</p></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card metric-card"><div class="metric-label">Saldo atual</div><div class="metric-value">{{ sprintf('%s%02d:%02d', $balance < 0 ? '-' : '', intdiv(abs($balance),60), abs($balance)%60) }}</div><div class="small text-secondary mt-2">Horas e minutos disponíveis</div></div></div>
    <div class="col-md-4"><div class="card metric-card"><div class="metric-label">Equivalente em dias</div><div class="metric-value">{{ number_format($balance/480,2,',','.') }}</div><div class="small text-secondary mt-2">Considerando jornadas de 8 horas</div></div></div>
    <div class="col-md-4"><div class="card metric-card"><div class="metric-label">Saldo em horas</div><div class="metric-value">{{ number_format($balance/60,2,',','.') }} h</div><div class="small text-secondary mt-2">Total acumulado no banco</div></div></div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-7">
        <section class="card entry-card h-100">
            <div class="entry-card-head"><h2>Registrar minhas horas</h2><p><span class="status-dot"></span>Informe o período trabalhado para registrar no seu banco.</p></div>
            <div class="entry-card-body">
                <form method="post" action="{{ route('employee.sessions.store') }}" class="row g-4">@csrf
                    <div class="col-md-6"><div class="field-label"><label class="form-label" for="started_at">Início do período</label><span>Data e horário</span></div><input type="datetime-local" id="started_at" name="started_at" value="{{ old('started_at') }}" class="form-control form-control-lg" required></div>
                    <div class="col-md-6"><div class="field-label"><label class="form-label" for="ended_at">Fim do período</label><span>Data e horário</span></div><input type="datetime-local" id="ended_at" name="ended_at" value="{{ old('ended_at') }}" class="form-control form-control-lg" required></div>
                    <div class="col-12"><div class="field-label"><label class="form-label" for="notes">Observação</label><span>Opcional</span></div><textarea name="notes" id="notes" class="form-control" rows="3" maxlength="2000" placeholder="Descreva brevemente a atividade ou motivo do lançamento.">{{ old('notes') }}</textarea></div>
                    <div class="col-12 entry-actions"><button class="btn btn-primary">Registrar período</button><span class="small text-secondary">O crédito será calculado automaticamente.</span></div>
                </form>
            </div>
        </section>
    </div>
    <div class="col-xl-5">
        <section class="card entry-card h-100">
            <div class="entry-card-head"><h2>Solicitar folga</h2><p>Use seu saldo para programar uma compensação.</p></div>
            <div class="entry-card-body">
                <form method="post" action="{{ route('employee.compensations.store') }}" class="row g-3">@csrf
                    <div class="col-sm-6"><label class="form-label" for="requested_for">Data</label><input type="date" id="requested_for" name="requested_for" class="form-control" required></div>
                    <div class="col-sm-6"><label class="form-label" for="requested_minutes">Duração em minutos</label><input type="number" id="requested_minutes" name="requested_minutes" min="1" max="1440" value="480" class="form-control" required></div>
                    <div class="col-12"><label class="form-label" for="kind">Tipo de solicitação</label><select name="kind" id="kind" class="form-select"><option value="full_day">Folga integral</option><option value="partial_day">Folga parcial</option><option value="early_departure">Saída antecipada</option><option value="late_arrival">Entrada posterior</option></select></div>
                    <div class="col-12"><div class="field-label"><label class="form-label" for="reason">Motivo</label><span>Opcional</span></div><textarea name="reason" id="reason" class="form-control" rows="2" maxlength="1000" placeholder="Inclua uma observação, se necessário."></textarea></div>
                    <div class="col-12 entry-actions"><button class="btn btn-outline-primary">Enviar solicitação</button></div>
                </form>
            </div>
        </section>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-6">
        <section class="card p-3 p-md-4">
            <div class="section-title"><div><h2>Meus períodos lançados</h2><div class="small text-secondary mt-1">Abra um registro para corrigi-lo.</div></div></div>
            <div class="accordion" id="session-list">
                @forelse($sessions as $session)
                    <details class="border-bottom py-3">
                        <summary class="fw-semibold">{{ $session->started_at->format('d/m/Y H:i') }} – {{ $session->ended_at->format('d/m/Y H:i') }}</summary>
                        <p class="small text-secondary mt-2 mb-0"><strong>Atividade realizada:</strong> {{ $session->notes ?: 'Sem descrição informada.' }}</p>
                        <form method="post" action="{{ route('employee.sessions.update',$session) }}" class="row g-3 mt-2">@csrf @method('put')
                            <div class="col-sm-6"><label class="form-label">Início</label><input type="datetime-local" name="started_at" value="{{ $session->started_at->format('Y-m-d\TH:i') }}" class="form-control" required></div>
                            <div class="col-sm-6"><label class="form-label">Fim</label><input type="datetime-local" name="ended_at" value="{{ $session->ended_at->format('Y-m-d\TH:i') }}" class="form-control" required></div>
                            <div class="col-12"><label class="form-label">Observação</label><textarea name="notes" class="form-control" rows="2">{{ $session->notes }}</textarea></div>
                            <div class="col-12"><button class="btn btn-sm btn-outline-primary">Salvar correção</button><small class="text-secondary ms-2">A correção fica registrada no histórico.</small></div>
                        </form>
                        <form method="post" action="{{ route('employee.sessions.destroy', $session) }}" class="mt-2" onsubmit="return confirm('Excluir este lançamento? O crédito será removido do saldo, desde que não comprometa folgas já aprovadas.')">@csrf @method('delete')
                            <button class="btn btn-sm action-remove">Excluir lançamento</button>
                        </form>
                    </details>
                @empty
                    <p class="text-secondary mb-0">Nenhum período lançado.</p>
                @endforelse
            </div>
        </section>
    </div>
    <div class="col-xl-6">
        <section class="card p-3 p-md-4 mb-4">
            <div class="section-title"><h2>Minhas movimentações</h2></div>
            <div class="table-responsive"><table class="table"><thead><tr><th>Data</th><th>Motivo</th><th>Horas</th></tr></thead><tbody>
                @forelse($transactions as $transaction)<tr><td>{{ $transaction->created_at->format('d/m/Y') }}</td><td>{{ $transaction->description }}</td><td class="fw-semibold {{ $transaction->signed_minutes < 0 ? 'text-danger' : 'text-success' }}">{{ $transaction->signed_minutes < 0 ? '-' : '+' }}{{ intdiv(abs($transaction->signed_minutes),60) }}h {{ abs($transaction->signed_minutes)%60 }}min</td></tr>
                @empty<tr><td colspan="3" class="text-secondary">Nenhum movimento registrado.</td></tr>@endforelse
            </tbody></table></div>
        </section>
        <section class="card p-3 p-md-4">
            <div class="section-title"><h2>Folgas programadas</h2></div>
            <div class="table-responsive"><table class="table"><thead><tr><th>Data</th><th>Duração</th><th>Status</th></tr></thead><tbody>
                @forelse($requests as $item)<tr><td>{{ $item->requested_for->format('d/m/Y') }}</td><td>{{ intdiv($item->requested_minutes,60) }}h {{ $item->requested_minutes%60 }}min</td><td>{{ ['pending' => 'Pendente', 'approved' => 'Aprovada', 'rejected' => 'Reprovada', 'completed' => 'Realizada', 'cancelled' => 'Cancelada'][$item->status] ?? ucfirst($item->status) }}</td></tr>
                @empty<tr><td colspan="3" class="text-secondary">Nenhuma solicitação.</td></tr>@endforelse
            </tbody></table></div>
        </section>
    </div>
</div>
@endsection
