@extends('layout')
@section('title', 'Feriados — Banco de Horas')
@section('content')
<div class="page-heading">
    <div><h1>Feriados</h1><p>Feriados cadastrados são considerados automaticamente no cálculo do banco de horas.</p></div>
    <div class="page-actions">
        <a class="btn btn-primary" href="#holiday-create"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar</a>
        <a class="btn btn-crud-read" href="#holiday-list"><span class="crud-icon" aria-hidden="true">☰</span>Consultar</a>
    </div>
</div>

<section class="card entry-card mb-4 page-anchor" id="holiday-create">
    <div class="entry-card-head"><h2>Novo feriado</h2><p>Informe a abrangência e a localidade quando aplicável.</p></div>
    <div class="entry-card-body">
        <form method="post" action="{{ route('holidays.store') }}" class="row g-3">@csrf
            <div class="col-md-3"><label class="form-label" for="date">Data</label><input type="date" id="date" name="date" value="{{ old('date') }}" class="form-control" required></div>
            <div class="col-md-5"><label class="form-label" for="holiday-name">Descrição</label><input id="holiday-name" name="name" value="{{ old('name') }}" class="form-control" placeholder="Ex.: Dia da Independência" required></div>
            <div class="col-md-4"><label class="form-label" for="scope">Abrangência</label><select name="scope" id="scope" class="form-select"><option value="municipal">Municipal</option><option value="state">Estadual</option><option value="national">Nacional</option></select></div>
            <div class="col-md-8"><label class="form-label" for="municipality">Município</label><input id="municipality" name="municipality" value="{{ old('municipality') }}" class="form-control" placeholder="Preencha para feriados municipais"></div>
            <div class="col-md-4"><label class="form-label" for="state">UF</label><input id="state" name="state" value="{{ old('state') }}" maxlength="2" class="form-control text-uppercase" placeholder="AM"></div>
            <div class="col-12 entry-actions"><button class="btn btn-primary"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar feriado</button></div>
        </form>
    </div>
</section>

<section class="card p-3 p-md-4 page-anchor" id="holiday-list">
    <div class="section-title"><div><h2>Feriados cadastrados</h2><div class="small text-secondary mt-1">Você pode editar ou remover qualquer item da lista.</div></div><span class="badge text-bg-light">{{ $holidays->count() }} no total</span></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Data</th><th>Feriado</th><th>Abrangência</th><th>Localidade</th><th class="text-end">Ações</th></tr></thead><tbody>
        @forelse($holidays as $holiday)
            <tr>
                <td class="fw-semibold">{{ $holiday->date->format('d/m/Y') }}</td><td>{{ $holiday->name }}</td><td>{{ ['national' => 'Nacional', 'state' => 'Estadual', 'municipal' => 'Municipal'][$holiday->scope] }}</td><td>{{ $holiday->municipality ?: '—' }}{{ $holiday->state ? ' / '.$holiday->state : '' }}</td>
                <td><div class="table-actions">
                    <button type="button" class="btn btn-sm action-edit edit-holiday" data-bs-toggle="modal" data-bs-target="#editHolidayModal" data-id="{{ $holiday->id }}" data-date="{{ $holiday->date->format('Y-m-d') }}" data-name="{{ $holiday->name }}" data-scope="{{ $holiday->scope }}" data-municipality="{{ $holiday->municipality }}" data-state="{{ $holiday->state }}"><span class="crud-icon" aria-hidden="true">✎</span>Editar</button>
                    <form method="post" action="{{ route('holidays.destroy', $holiday) }}" onsubmit="return confirm('Excluir este feriado?')">@csrf @method('delete')<button class="btn btn-sm action-remove"><span class="crud-icon" aria-hidden="true">×</span>Excluir</button></form>
                </div></td>
            </tr>
        @empty<tr><td colspan="5" class="text-center text-secondary py-4">Nenhum feriado cadastrado.</td></tr>@endforelse
    </tbody></table></div>
</section>

<div class="modal fade" id="editHolidayModal" tabindex="-1" aria-labelledby="editHolidayTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0" style="border-radius:18px"><form method="post" id="edit-holiday-form">@csrf @method('put')
    <div class="modal-header border-0 pb-0"><div><h2 class="modal-title h5" id="editHolidayTitle">Editar feriado</h2><p class="small text-secondary mb-0">Altere os dados e salve para atualizar o cálculo futuro.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body"><div class="row g-3"><div class="col-sm-5"><label class="form-label">Data</label><input type="date" name="date" id="edit-date" class="form-control" required></div><div class="col-sm-7"><label class="form-label">Abrangência</label><select name="scope" id="edit-scope" class="form-select"><option value="municipal">Municipal</option><option value="state">Estadual</option><option value="national">Nacional</option></select></div><div class="col-12"><label class="form-label">Descrição</label><input name="name" id="edit-holiday-name" class="form-control" required></div><div class="col-sm-8"><label class="form-label">Município</label><input name="municipality" id="edit-municipality" class="form-control"></div><div class="col-sm-4"><label class="form-label">UF</label><input name="state" id="edit-state" maxlength="2" class="form-control text-uppercase"></div></div></div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar alterações</button></div>
</form></div></div></div>
@push('scripts')
<script>
document.querySelectorAll('.edit-holiday').forEach(button => button.addEventListener('click', () => {
    document.getElementById('edit-holiday-form').action = @json(url('/feriados')) + '/' + button.dataset.id;
    document.getElementById('edit-date').value = button.dataset.date;
    document.getElementById('edit-holiday-name').value = button.dataset.name;
    document.getElementById('edit-scope').value = button.dataset.scope;
    document.getElementById('edit-municipality').value = button.dataset.municipality;
    document.getElementById('edit-state').value = button.dataset.state;
}));
</script>
@endpush
@endsection
