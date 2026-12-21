@extends('layout')
@section('title', 'Usuários — Banco de Horas')
@section('content')
<div class="page-heading">
    <div><h1>Usuários e acessos</h1><p>Crie contas, associe cada gestor à sua organização e controle quem pode entrar no sistema.</p></div>
    <div class="page-actions">
        <a class="btn btn-primary" href="#user-create"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar</a>
        <a class="btn btn-crud-read" href="#user-list"><span class="crud-icon" aria-hidden="true">☰</span>Consultar</a>
    </div>
</div>
<div class="card entry-card mb-4 page-anchor" id="user-create">
    <div class="entry-card-head"><h2>Novo usuário</h2><p>O vínculo do gestor determina quais colaboradores e informações ele pode acessar.</p></div><div class="entry-card-body">
    <form method="post" action="{{ route('users.store') }}" class="row g-3">@csrf
        <div class="col-md-6 col-xl-3"><label class="form-label">Nome</label><input name="name" class="form-control" value="{{ old('name') }}" autocomplete="name" required></div>
        <div class="col-md-6 col-xl-3"><label class="form-label">E-mail de acesso</label><input name="email" type="email" class="form-control" value="{{ old('email') }}" autocomplete="email" required></div>
        <div class="col-md-4 col-xl-2"><label class="form-label">Perfil</label><select name="role" id="new-role" class="form-select" required><option value="manager">Gestor</option><option value="employee">Colaborador</option></select></div>
        <div class="col-md-8 col-xl-4" id="new-employee-field" hidden><label class="form-label">Colaborador vinculado</label><select name="employee_id" id="new-employee" class="form-select"><option value="">Selecione...</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }} — {{ $employee->registration }}</option>@endforeach</select></div>
        <div class="col-md-4" id="new-company-field" hidden><label class="form-label">Setor responsável do gestor</label><select name="company_id" id="new-company" class="form-select"><option value="">Selecione...</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Senha inicial <span class="text-secondary fw-normal">(mínimo 12 caracteres)</span></label><input type="password" name="password" class="form-control" autocomplete="new-password" required></div>
        <div class="col-md-6"><label class="form-label">Confirmar senha</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
        <div class="col-12 entry-actions"><button class="btn btn-primary"><span class="crud-icon" aria-hidden="true">+</span>Cadastrar usuário</button></div>
    </form></div>
</div>
<div class="card data-card page-anchor" id="user-list">
    <div class="data-card-head"><div><span class="section-kicker">Gerenciamento</span><h2>Contas cadastradas</h2><p>Edite dados, associe gestores ao setor responsável e controle os acessos.</p></div><span class="data-count">{{ $users->total() }} contas</span></div>
    <form method="get" action="{{ route('users.index') }}" class="row g-2 align-items-end px-3 px-md-4 pb-3">
        <div class="col-md-8 col-lg-9"><label class="form-label" for="user-search">Pesquisar usuário</label><input id="user-search" name="search" value="{{ $search }}" class="form-control" type="search" placeholder="Nome, e-mail, colaborador ou empresa"></div>
        <div class="col-md-4 col-lg-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit">Pesquisar</button><a class="btn btn-outline-secondary" href="{{ route('users.index') }}">Limpar</a></div>
    </form>
    <div class="table-responsive"><table class="table data-table"><thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Setor responsável</th><th>Colaborador</th><th>Acesso</th><th class="text-end">Ações</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr>
                <td class="fw-semibold">{{ $user->name }}</td><td>{{ $user->email }}</td>
                <td><span class="role-label">{{ ['admin' => 'Administrador', 'manager' => 'Gestor', 'employee' => 'Colaborador'][$user->role] ?? $user->role }}</span></td>
                <td>{{ $user->role === 'manager' ? ($user->company?->name ?? 'Sem setor') : '—' }}</td>
                <td>{{ $user->employee?->name ?? '—' }}</td>
                <td><span class="badge rounded-pill {{ $user->active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->active ? 'Ativo' : 'Desativado' }}</span></td>
                <td>
                    <div class="table-actions">
                    <button type="button" class="btn btn-sm action-edit edit-user" data-bs-toggle="modal" data-bs-target="#editUserModal" data-id="{{ $user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}" data-role="{{ $user->role }}" data-employee="{{ $user->employee_id }}" data-company="{{ $user->company_id }}"><span class="crud-icon" aria-hidden="true">✎</span>Editar</button>
                    @if($user->role !== 'admin')
                        <form method="post" action="{{ route('users.toggle-access', $user) }}">@csrf @method('patch')<button class="btn btn-sm {{ $user->active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $user->active ? 'Desativar' : 'Reativar' }}</button></form>
                        <form method="post" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Excluir este usuário? O colaborador vinculado continuará cadastrado.')">@csrf @method('delete')<button class="btn btn-sm action-remove"><span class="crud-icon" aria-hidden="true">×</span>Excluir</button></form>
                    @else<span class="small text-secondary ms-1">Protegida</span>@endif
                    </div>
                </td>
            </tr>
        @empty<tr><td colspan="7" class="text-center text-secondary py-4">{{ $search ? 'Nenhum usuário encontrado para esta pesquisa.' : 'Nenhum usuário cadastrado.' }}</td></tr>@endforelse
    </tbody></table></div>
    <div class="p-3">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0" style="border-radius:16px"><form method="post" id="edit-user-form">@csrf @method('put')
    <div class="modal-header border-0 pb-0"><div><h2 class="modal-title h5" id="editUserTitle">Editar usuário</h2><p class="small text-secondary mb-0">Deixe a senha em branco para mantê-la.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body"><div class="mb-3"><label class="form-label">Nome</label><input name="name" id="edit-name" class="form-control" required></div><div class="mb-3"><label class="form-label">E-mail</label><input name="email" id="edit-email" type="email" class="form-control" required></div><div class="mb-3"><label class="form-label">Perfil</label><select name="role" id="edit-role" class="form-select"><option value="admin">Administrador</option><option value="manager">Gestor</option><option value="employee">Colaborador</option></select></div><div class="mb-3" id="edit-company-field" hidden><label class="form-label">Setor responsável do gestor</label><select name="company_id" id="edit-company" class="form-select"><option value="">Selecione...</option>@foreach($companies as $company)<option value="{{ $company->id }}">{{ $company->name }}</option>@endforeach</select></div><div class="mb-3" id="edit-employee-field" hidden><label class="form-label">Colaborador vinculado</label><select name="employee_id" id="edit-employee" class="form-select"><option value="">Selecione...</option>@foreach($allEmployees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }} — {{ $employee->registration }}</option>@endforeach</select></div><div class="mb-3"><label class="form-label">Nova senha <span class="text-secondary fw-normal">(opcional, mínimo 12 caracteres)</span></label><input type="password" name="password" class="form-control" autocomplete="new-password"></div><div><label class="form-label">Confirmar nova senha</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password"></div></div>
    <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Salvar alterações</button></div>
</form></div></div></div>
<script>
(() => {
    const role = document.getElementById('new-role');
    const newField = document.getElementById('new-employee-field');
    const newEmployee = document.getElementById('new-employee');
    const newCompanyField = document.getElementById('new-company-field');
    const newCompany = document.getElementById('new-company');
    const syncNew = () => {
        const isEmployee = role.value === 'employee';
        const isManager = role.value === 'manager';
        newField.hidden = !isEmployee;
        newEmployee.required = isEmployee;
        newCompanyField.hidden = !isManager;
        newCompany.required = isManager;
    };
    role.addEventListener('change', syncNew); syncNew();
    const editRole = document.getElementById('edit-role');
    const editField = document.getElementById('edit-employee-field');
    const editEmployee = document.getElementById('edit-employee');
    const editCompanyField = document.getElementById('edit-company-field');
    const editCompany = document.getElementById('edit-company');
    const syncEdit = () => {
        const isEmployee = editRole.value === 'employee';
        const isManager = editRole.value === 'manager';
        editField.hidden = !isEmployee;
        editEmployee.required = isEmployee;
        editCompanyField.hidden = !isManager;
        editCompany.required = isManager;
    };
    editRole.addEventListener('change', syncEdit);
    document.querySelectorAll('.edit-user').forEach(button => button.addEventListener('click', () => {
        document.getElementById('edit-user-form').action = `${@json(url('/usuarios'))}/${button.dataset.id}`;
        document.getElementById('edit-name').value = button.dataset.name;
        document.getElementById('edit-email').value = button.dataset.email;
        editRole.value = button.dataset.role;
        editEmployee.value = button.dataset.employee || '';
        editCompany.value = button.dataset.company || '';
        syncEdit();
    }));
})();
</script>
@endsection
