@extends('layout')
@section('title', 'Meu perfil — Banco de Horas')
@section('content')
<div class="page-heading">
    <div>
        <h1>Meu perfil</h1>
        <p>Atualize seus dados pessoais. Perfil de acesso, empresa e setor são gerenciados pelo administrador.</p>
    </div>
</div>

<section class="card entry-card password-change-card">
    <div class="entry-card-head">
        <h2>Dados pessoais</h2>
        <p>O e-mail informado também será usado para entrar no sistema.</p>
    </div>
    <div class="entry-card-body">
        <form method="post" action="{{ route('profile.update') }}" class="row g-3">
            @csrf
            @method('put')
            <div class="col-md-6">
                <label class="form-label" for="name">Nome</label>
                <input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="160" autocomplete="name" required>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="email">E-mail de acesso</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="160" autocomplete="email" required>
            </div>
            @if($employee)
                <div class="col-md-4">
                    <label class="form-label" for="registration">Matrícula</label>
                    <input class="form-control" id="registration" name="registration" value="{{ old('registration', $employee->registration) }}" maxlength="40" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="job_title">Cargo</label>
                    <input class="form-control" id="job_title" name="job_title" value="{{ old('job_title', $employee->job_title) }}" maxlength="100">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="admission_date">Data de admissão</label>
                    <input class="form-control" id="admission_date" name="admission_date" type="date" value="{{ old('admission_date', $employee->admission_date?->format('Y-m-d')) }}">
                </div>
            @endif
            <div class="col-12 entry-actions">
                <button class="btn btn-primary" type="submit">Salvar perfil</button>
                <a class="btn btn-outline-secondary" href="{{ route('password.edit') }}">Alterar senha</a>
            </div>
        </form>
    </div>
</section>
@endsection
