@extends('layout')
@section('title', 'Lançamento de horas — Banco de Horas')
@section('content')
<div class="page-heading">
    <div>
        <h1>Lançamento de horas</h1>
        <p>Registre o período trabalhado. O sistema calcula o crédito automaticamente conforme as regras cadastradas.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="#session-create"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar</a>
        <a class="btn btn-crud-read" href="#session-list"><span class="crud-icon" aria-hidden="true">☰</span>Consultar</a>
    </div>
</div>

<section class="card entry-card mb-4 page-anchor" id="session-create">
    <div class="entry-card-head">
        <h2>Novo lançamento</h2>
        <p><span class="status-dot"></span>Preencha o período completo para calcular o banco de horas.</p>
    </div>
    <div class="entry-card-body">
        <form method="post" action="{{ route('sessions.store') }}" class="row g-4">@csrf
            <div class="col-12">
                <label class="form-label" for="employee_id">Colaborador</label>
                <select name="employee_id" id="employee_id" class="form-select form-select-lg" required>
                    <option value="">Selecione o colaborador para este lançamento</option>
                    @foreach($employees as $employee)<option value="{{ $employee->id }}" @selected(old('employee_id') == $employee->id)>{{ $employee->name }} — {{ $employee->registration }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6">
                <div class="field-label"><label class="form-label" for="started_at">Início do período</label><span>Data e horário</span></div>
                <input type="datetime-local" id="started_at" name="started_at" value="{{ old('started_at') }}" class="form-control form-control-lg" required>
            </div>
            <div class="col-md-6">
                <div class="field-label"><label class="form-label" for="ended_at">Fim do período</label><span>Data e horário</span></div>
                <input type="datetime-local" id="ended_at" name="ended_at" value="{{ old('ended_at') }}" class="form-control form-control-lg" required>
            </div>
            <div class="col-12">
                <div class="field-label"><label class="form-label" for="notes">Observação</label><span>Opcional</span></div>
                <textarea name="notes" id="notes" class="form-control" rows="3" maxlength="2000" placeholder="Ex.: atendimento em plantão, atividade realizada ou outra informação útil.">{{ old('notes') }}</textarea>
            </div>
            <div class="col-12 entry-actions">
                <button class="btn btn-primary"><span class="crud-icon" aria-hidden="true">+</span>Registrar e calcular</button>
                <span class="small text-secondary">O lançamento será incluído no histórico do colaborador.</span>
            </div>
        </form>
    </div>
</section>

<section class="card entry-card mb-4 page-anchor" id="session-list">
    <div class="entry-card-head">
        <h2>Pesquisar lançamentos</h2>
        <p>Filtre por colaborador e pela data de início da jornada.</p>
    </div>
    <div class="entry-card-body">
        <form method="get" action="{{ route('sessions.index') }}" class="row g-3 align-items-end">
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
                <a class="btn btn-outline-secondary" href="{{ route('sessions.index') }}">Limpar</a>
            </div>
        </form>
    </div>
</section>

<section class="card data-card page-anchor">
    <div class="data-card-head"><div><span class="section-kicker">Histórico</span><h2>Registros de jornadas</h2><p>{{ $sessions->total() }} lançamentos encontrados; exibindo até 20 por página.</p></div><span class="data-count">{{ $sessions->count() }} nesta página</span></div>
    <div class="table-responsive">
        <table class="table data-table">
            <thead><tr><th>Colaborador</th><th>Início</th><th>Fim</th><th>Horas trabalhadas</th><th>Crédito lançado</th><th>Atividade realizada</th><th class="text-end">Ações</th></tr></thead>
            <tbody>
                @forelse($sessions as $session)
                    @php($credit = $session->employee->transactions()->where('work_session_id', $session->id)->sum('signed_minutes'))
                    <tr>
                        <td><div class="fw-semibold">{{ $session->employee->name }}</div><div class="small text-secondary">{{ $session->employee->registration }}</div></td>
                        <td>{{ $session->started_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $session->ended_at->format('d/m/Y H:i') }}</td>
                        <td>{{ intdiv($session->started_at->diffInMinutes($session->ended_at),60) }}h {{ $session->started_at->diffInMinutes($session->ended_at)%60 }}min</td>
                        <td class="fw-semibold text-primary">{{ intdiv($credit,60) }}h {{ $credit%60 }}min <span class="fw-normal text-secondary">({{ number_format($credit/480,2,',','.') }} dias)</span></td>
                        <td class="text-break">{{ $session->notes ?: 'Sem descrição informada.' }}</td>
                        <td>
                            <div class="table-actions">
                                <button type="button" class="btn btn-sm action-edit edit-session" data-bs-toggle="modal" data-bs-target="#editSessionModal" data-id="{{ $session->id }}" data-employee="{{ $session->employee->name }}" data-started-at="{{ $session->started_at->format('Y-m-d\TH:i') }}" data-ended-at="{{ $session->ended_at->format('Y-m-d\TH:i') }}" data-notes="{{ $session->notes }}"><span class="crud-icon" aria-hidden="true">✎</span>Editar</button>
                                <form method="post" action="{{ route('sessions.destroy', $session) }}" onsubmit="return confirm('Excluir este lançamento? O crédito relacionado será removido do saldo.')">@csrf @method('delete')<button class="btn btn-sm action-remove"><span class="crud-icon" aria-hidden="true">×</span>Excluir</button></form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-4">Nenhuma jornada encontrada para os filtros informados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $sessions->links('pagination::bootstrap-5') }}</div>
</section>

<div class="modal fade" id="editSessionModal" tabindex="-1" aria-labelledby="editSessionTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0" style="border-radius:18px"><form method="post" id="edit-session-form">@csrf @method('put')
    <div class="modal-header border-0 pb-0"><div><span class="section-kicker">Editar lançamento</span><h2 class="modal-title h5 mb-1" id="editSessionTitle">Corrigir período trabalhado</h2><p class="small text-secondary mb-0" id="edit-session-employee"></p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body"><div class="row g-3"><div class="col-sm-6"><label class="form-label">Início</label><input type="datetime-local" name="started_at" id="edit-started-at" class="form-control" required></div><div class="col-sm-6"><label class="form-label">Fim</label><input type="datetime-local" name="ended_at" id="edit-ended-at" class="form-control" required></div><div class="col-12"><div class="field-label"><label class="form-label">Observação</label><span>Opcional</span></div><textarea name="notes" id="edit-notes" class="form-control" rows="3" maxlength="2000"></textarea></div></div></div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar e recalcular</button></div>
</form></div></div></div>
@push('scripts')
<script>
document.querySelectorAll('.edit-session').forEach(button => button.addEventListener('click', () => {
    document.getElementById('edit-session-form').action = @json(url('/jornadas')) + '/' + button.dataset.id;
    document.getElementById('edit-session-employee').textContent = button.dataset.employee;
    document.getElementById('edit-started-at').value = button.dataset.startedAt;
    document.getElementById('edit-ended-at').value = button.dataset.endedAt;
    document.getElementById('edit-notes').value = button.dataset.notes;
}));
</script>
@endpush
@endsection
