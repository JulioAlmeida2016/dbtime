@extends('layout')
@section('title', 'Colaboradores — Banco de Horas')
@section('content')
<div class="page-heading">
    <div><h1>Colaboradores</h1><p>Cadastre e mantenha atualizados os dados de quem utiliza o banco de horas.</p></div>
    <div class="page-actions">
        <a class="btn btn-primary" href="#employee-create"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar</a>
        <a class="btn btn-crud-read" href="#employee-list"><span class="crud-icon" aria-hidden="true">☰</span>Consultar</a>
    </div>
</div>

<section class="card entry-card mb-4 page-anchor" id="employee-create">
    <div class="entry-card-head"><h2>Novo colaborador</h2><p>Os campos marcados são usados nos lançamentos e relatórios.</p></div>
    <div class="entry-card-body">
        <form method="post" action="{{ route('employees.store') }}" class="row g-3">@csrf
            <div class="col-md-7"><label class="form-label" for="name">Nome completo</label><input id="name" name="name" value="{{ old('name') }}" class="form-control" required></div>
            <div class="col-md-5"><label class="form-label" for="registration">Matrícula</label><input id="registration" name="registration" value="{{ old('registration') }}" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label" for="email">E-mail</label><input id="email" name="email" value="{{ old('email') }}" type="email" class="form-control"></div>
            <div class="col-md-3"><label class="form-label" for="department_id">Setor responsável</label><select id="department_id" name="department_id" class="form-select" required><option value="">Selecione setor e empresa</option>@foreach($employeeDepartments as $department)<option value="{{ $department->id }}" @selected(old('department_id') == $department->id)>{{ $department->name }} — {{ $department->company->name }}</option>@endforeach</select><div class="form-text">O setor deve estar vinculado à SEMEF ou Indra Minsait para que os gestores corretos vejam o colaborador.</div></div>
            <div class="col-md-3"><label class="form-label" for="job_title">Cargo</label><input id="job_title" name="job_title" value="{{ old('job_title') }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label" for="admission_date">Data de admissão</label><input id="admission_date" name="admission_date" value="{{ old('admission_date') }}" type="date" class="form-control"></div>
            <div class="col-12 entry-actions"><button class="btn btn-primary"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar colaborador</button></div>
        </form>
    </div>
</section>

@if(auth()->user()->role === 'admin')
<section class="card entry-card mb-4">
    <div class="entry-card-head"><h2>Empresas e setores</h2><p>Cadastre as empresas e associe posteriormente cada setor à organização correta.</p></div>
    <div class="entry-card-body">
        <div class="row g-4">
            <div class="col-lg-5">
                <form method="post" action="{{ route('companies.store') }}" class="row g-3">@csrf
                    <div class="col-12"><label class="form-label">Nome da empresa</label><input name="name" class="form-control" placeholder="Ex.: SEMEF" required></div>
                    <div class="col-12"><label class="form-label">Identificador</label><input name="slug" class="form-control" placeholder="Ex.: semef" required></div>
                    <div class="col-12"><button class="btn btn-outline-primary">Cadastrar empresa</button></div>
                </form>
            </div>
            <div class="col-lg-7">
                <form method="post" action="{{ route('departments.store') }}" class="row g-3">@csrf
                    <div class="col-md-5"><label class="form-label">Nome do setor</label><input name="name" class="form-control" required></div>
                    <div class="col-md-5"><label class="form-label">Empresa</label><select name="company_id" class="form-select"><option value="">Pendente de associação</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Salvar</button></div>
                </form>
                <div class="table-responsive mt-3"><table class="table table-sm"><thead><tr><th>Setor</th><th>Empresa</th><th></th></tr></thead><tbody>
                    @foreach($departments as $department)
                        <tr>
                            <td>{{ $department->name }}</td>
                            <td>
                                <form method="post" action="{{ route('departments.update', $department) }}" class="d-flex gap-2">@csrf @method('put')
                                    <input type="hidden" name="name" value="{{ $department->name }}">
                                    <select name="company_id" class="form-select form-select-sm"><option value="">Pendente</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected($department->company_id == $company->id)>{{ $company->name }}</option>@endforeach</select>
                                    <button class="btn btn-sm btn-outline-primary">Salvar</button>
                                </form>
                            </td>
                            <td></td>
                        </tr>
                    @endforeach
                </tbody></table></div>
            </div>
        </div>
    </div>
</section>
@endif

<section class="card p-3 p-md-4 page-anchor" id="employee-list">
    <div class="section-title"><div><h2>Colaboradores cadastrados</h2><div class="small text-secondary mt-1">Edite dados, altere a situação ou remova cadastros sem histórico.</div></div><span class="badge text-bg-light">{{ $employees->total() }} no total</span></div>
    <form method="get" action="{{ route('employees.index') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-8 col-lg-9"><label class="form-label" for="employee-search">Pesquisar colaborador</label><input id="employee-search" name="search" value="{{ $search }}" class="form-control" type="search" placeholder="Nome, matrícula, e-mail, setor ou cargo"></div>
        <div class="col-md-4 col-lg-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Pesquisar</button><a class="btn btn-outline-secondary" href="{{ route('employees.index') }}">Limpar</a></div>
    </form>
    <div class="table-responsive"><table class="table"><thead><tr><th>Nome</th><th>Matrícula</th><th>Setor</th><th>Saldo</th><th>Situação</th><th class="text-end">Ações</th></tr></thead><tbody>
        @forelse($employees as $employee)
            <tr>
                <td><div class="fw-semibold">{{ $employee->name }}</div><div class="small text-secondary">{{ $employee->email ?: 'Sem e-mail informado' }}</div></td>
                <td>{{ $employee->registration }}</td><td>{{ $employee->department ?: '—' }}</td>
                <td>{{ sprintf('%s%02d:%02d', $employee->balance_minutes < 0 ? '-' : '', intdiv(abs($employee->balance_minutes), 60), abs($employee->balance_minutes) % 60) }}</td>
                <td><span class="badge rounded-pill {{ $employee->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $employee->active ? 'Ativo' : 'Inativo' }}</span></td>
                <td>
                    <div class="table-actions">
                        <button type="button" class="btn btn-sm action-edit edit-employee" data-bs-toggle="modal" data-bs-target="#editEmployeeModal" data-id="{{ $employee->id }}" data-name="{{ $employee->name }}" data-registration="{{ $employee->registration }}" data-email="{{ $employee->email }}" data-department-id="{{ $employee->department_id }}" data-job-title="{{ $employee->job_title }}" data-admission-date="{{ $employee->admission_date?->format('Y-m-d') }}" data-active="{{ $employee->active ? '1' : '0' }}"><span class="crud-icon" aria-hidden="true">✎</span>Editar</button>
                        <form method="post" action="{{ route('employees.destroy', $employee) }}" onsubmit="return confirm('Excluir este colaborador? Cadastros com histórico serão apenas desativados.')">@csrf @method('delete')<button class="btn btn-sm action-remove"><span class="crud-icon" aria-hidden="true">×</span>Excluir</button></form>
                    </div>
                </td>
            </tr>
        @empty<tr><td colspan="6" class="text-center text-secondary py-4">{{ $search ? 'Nenhum colaborador encontrado para esta pesquisa.' : 'Nenhum colaborador cadastrado.' }}</td></tr>@endforelse
    </tbody></table></div>
    <div class="pt-3">{{ $employees->links('pagination::bootstrap-5') }}</div>
</section>

<div class="modal fade" id="editEmployeeModal" tabindex="-1" aria-labelledby="editEmployeeTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content border-0" style="border-radius:18px"><form method="post" id="edit-employee-form">@csrf @method('put')
    <div class="modal-header border-0 pb-0"><div><h2 class="modal-title h5" id="editEmployeeTitle">Editar colaborador</h2><p class="small text-secondary mb-0">Atualize os dados cadastrais e a situação do colaborador.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body"><div class="row g-3">
        <div class="col-md-7"><label class="form-label">Nome completo</label><input name="name" id="edit-name" class="form-control" required></div><div class="col-md-5"><label class="form-label">Matrícula</label><input name="registration" id="edit-registration" class="form-control" required></div>
        <div class="col-md-6"><label class="form-label">E-mail</label><input name="email" id="edit-email" type="email" class="form-control"></div><div class="col-md-3"><label class="form-label">Setor</label><select name="department_id" id="edit-department-id" class="form-select"><option value="">Sem vínculo</option>@foreach($departments as $department)<option value="{{ $department->id }}">{{ $department->name }}{{ $department->company ? ' — '.$department->company->name : ' — Pendente' }}</option>@endforeach</select></div><div class="col-md-3"><label class="form-label">Cargo</label><input name="job_title" id="edit-job-title" class="form-control"></div>
        <div class="col-md-6"><label class="form-label">Data de admissão</label><input name="admission_date" id="edit-admission-date" type="date" class="form-control"></div><div class="col-md-6"><label class="form-label">Situação</label><select name="active" id="edit-active" class="form-select"><option value="1">Ativo</option><option value="0">Inativo</option></select></div>
    </div></div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar alterações</button></div>
</form></div></div></div>
@push('scripts')
<script>
document.querySelectorAll('.edit-employee').forEach(button => button.addEventListener('click', () => {
    document.getElementById('edit-employee-form').action = @json(url('/colaboradores')) + '/' + button.dataset.id;
    document.getElementById('edit-name').value = button.dataset.name;
    document.getElementById('edit-registration').value = button.dataset.registration;
    document.getElementById('edit-email').value = button.dataset.email;
    document.getElementById('edit-department-id').value = button.dataset.departmentId || '';
    document.getElementById('edit-job-title').value = button.dataset.jobTitle;
    document.getElementById('edit-admission-date').value = button.dataset.admissionDate;
    document.getElementById('edit-active').value = button.dataset.active;
}));
</script>
@endpush
@endsection
