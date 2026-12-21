@extends('layout')
@section('title', 'Compensações — Banco de Horas')
@section('content')
<div class="page-heading">
    <div>
        <h1>Compensações</h1>
        <p>Consulte solicitações, acompanhe aprovações e registre folgas realizadas.</p>
    </div>
    <div class="page-actions">
        @if(auth()->user()->role === 'admin')
            <a class="btn btn-primary" href="#compensation-create">Nova solicitação</a>
        @endif
        <a class="btn btn-crud-read" href="#compensation-list"><span class="crud-icon" aria-hidden="true">☰</span>Consultar</a>
    </div>
</div>

@if(auth()->user()->role === 'admin')
    <section class="card entry-card mb-4 page-anchor" id="compensation-create">
        <div class="entry-card-head">
            <h2>Nova solicitação administrativa</h2>
            <p>Selecione o colaborador e informe a data e a duração da compensação.</p>
        </div>
        <div class="entry-card-body">
            <form method="post" action="{{ route('compensations.store') }}" class="row g-3">
                @csrf
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="employee_id">Colaborador</label>
                    <select class="form-select" id="employee_id" name="employee_id" required>
                        <option value="">Selecione...</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3 col-xl-2">
                    <label class="form-label" for="requested_for">Data</label>
                    <input type="date" id="requested_for" name="requested_for" value="{{ old('requested_for') }}" class="form-control" required>
                </div>
                <div class="col-sm-6 col-md-3 col-xl-2">
                    <label class="form-label" for="requested_minutes">Duração (minutos)</label>
                    <input type="number" id="requested_minutes" name="requested_minutes" min="1" max="1440" value="{{ old('requested_minutes', 480) }}" class="form-control" required>
                </div>
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="kind">Tipo</label>
                    <select class="form-select" id="kind" name="kind" required>
                        <option value="full_day" @selected(old('kind', 'full_day') === 'full_day')>Folga integral</option>
                        <option value="partial_day" @selected(old('kind') === 'partial_day')>Folga parcial</option>
                        <option value="early_departure" @selected(old('kind') === 'early_departure')>Saída antecipada</option>
                        <option value="late_arrival" @selected(old('kind') === 'late_arrival')>Entrada posterior</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="reason">Motivo <span class="text-secondary fw-normal">(opcional)</span></label>
                    <input class="form-control" id="reason" name="reason" value="{{ old('reason') }}" maxlength="1000" placeholder="Adicione uma observação, se necessário.">
                </div>
                <div class="col-12 entry-actions">
                    <button class="btn btn-primary">Criar solicitação</button>
                </div>
            </form>
        </div>
    </section>
@endif

<section class="card entry-card mb-4 page-anchor" id="compensation-list">
    <div class="entry-card-head">
        <h2>Pesquisar compensações</h2>
        <p>Filtre pelo colaborador e pelo período da data planejada.</p>
    </div>
    <div class="entry-card-body">
        <form method="get" action="{{ route('compensations.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="filter-employee">Colaborador</label>
                <select class="form-select" id="filter-employee" name="employee_id">
                    <option value="">Todos os colaboradores</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string)$filters['employee_id'] === (string)$employee->id)>{{ $employee->name }} — {{ $employee->registration }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="date-from">Data inicial</label>
                <input class="form-control" id="date-from" name="date_from" type="date" value="{{ $filters['date_from'] }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="date-to">Data final</label>
                <input class="form-control" id="date-to" name="date_to" type="date" value="{{ $filters['date_to'] }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">Pesquisar</button>
                <a class="btn btn-outline-secondary" href="{{ route('compensations.index') }}">Limpar</a>
            </div>
        </form>
    </div>
</section>

<section class="card data-card page-anchor">
    <div class="data-card-head">
        <div>
            <span class="section-kicker">Acompanhamento</span>
            <h2>Solicitações e folgas programadas</h2>
            <p>Use as ações para analisar solicitações ou registrar uma folga aprovada.</p>
        </div>
        <span class="data-count">{{ $requests->count() }} nesta página</span>
    </div>
    <div class="px-4 pt-3 small text-secondary">{{ $requests->total() }} solicitações encontradas; exibindo até 20 por página.</div>
    <div class="table-responsive">
        <table class="table data-table">
            <thead>
                <tr><th>Colaborador</th><th>Data planejada</th><th>Tipo</th><th>Duração</th><th>Status</th><th class="text-end">Ações</th></tr>
            </thead>
            <tbody>
                @forelse($requests as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->employee->name }}</td>
                        <td>{{ $item->requested_for->format('d/m/Y') }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($item->kind)) }}</td>
                        <td>{{ intdiv($item->requested_minutes, 60) }}h {{ $item->requested_minutes % 60 }}min</td>
                        <td>
                            <span class="badge rounded-pill {{ ['pending' => 'text-bg-warning', 'approved' => 'text-bg-primary', 'rejected' => 'text-bg-secondary', 'completed' => 'text-bg-success', 'cancelled' => 'text-bg-secondary'][$item->status] ?? 'text-bg-light' }}">
                                {{ ['pending' => 'Pendente', 'approved' => 'Aprovada', 'rejected' => 'Reprovada', 'completed' => 'Realizada', 'cancelled' => 'Cancelada'][$item->status] ?? ucfirst($item->status) }}
                            </span>
                        </td>
                        <td>
                            <div class="table-actions">
                                @if($item->status === 'pending')
                                    <form method="post" action="{{ route('compensations.decide', $item) }}">@csrf<input type="hidden" name="decision" value="approve"><button class="btn btn-sm btn-outline-success">Aprovar</button></form>
                                    <form method="post" action="{{ route('compensations.decide', $item) }}">@csrf<input type="hidden" name="decision" value="reject"><button class="btn btn-sm btn-outline-danger">Reprovar</button></form>
                                @elseif($item->status === 'approved')
                                    <form method="post" action="{{ route('compensations.complete', $item) }}">@csrf<button class="btn btn-sm btn-primary">Registrar realizada</button></form>
                                    <form method="post" action="{{ route('compensations.cancel', $item) }}" onsubmit="return confirm('Cancelar esta folga aprovada? O saldo reservado será liberado sem lançar débito.')">@csrf<button class="btn btn-sm btn-outline-danger">Cancelar folga</button></form>
                                @else
                                    <span class="small text-secondary">Sem ações disponíveis</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Nenhuma solicitação encontrada para os filtros informados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $requests->links('pagination::bootstrap-5') }}</div>
</section>
@endsection
