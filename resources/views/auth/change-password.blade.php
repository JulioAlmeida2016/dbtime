@extends('layout')
@section('title', 'Alterar senha — Banco de Horas')
@section('content')
<div class="page-heading">
    <div>
        <h1>Alterar senha</h1>
        <p>Confirme sua senha atual e escolha uma nova senha para sua conta.</p>
    </div>
</div>

<section class="card entry-card password-change-card">
    <div class="entry-card-head">
        <h2>Atualização de senha</h2>
        <p>A nova senha deve ter pelo menos 12 caracteres e ser diferente da atual.</p>
    </div>
    <div class="entry-card-body">
        <form method="post" action="{{ route('password.update') }}" class="row g-3">
            @csrf
            @method('put')
            <div class="col-12">
                <label class="form-label" for="current_password">Senha atual</label>
                <div class="password-field">
                    <input class="form-control pe-5 @error('current_password') is-invalid @enderror" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                    <button class="password-toggle" type="button" data-password-toggle data-password-target="current_password" aria-controls="current_password" aria-label="Mostrar senha atual">Mostrar</button>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="password">Nova senha</label>
                <div class="password-field">
                    <input class="form-control pe-5 @error('password') is-invalid @enderror" id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                    <button class="password-toggle" type="button" data-password-toggle data-password-target="password" aria-controls="password" aria-label="Mostrar nova senha">Mostrar</button>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="password_confirmation">Confirmar nova senha</label>
                <div class="password-field">
                    <input class="form-control pe-5" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                    <button class="password-toggle" type="button" data-password-toggle data-password-target="password_confirmation" aria-controls="password_confirmation" aria-label="Mostrar confirmação da senha">Mostrar</button>
                </div>
            </div>
            <div class="col-12 entry-actions">
                <button class="btn btn-primary" type="submit">Salvar nova senha</button>
            </div>
        </form>
    </div>
</section>
@endsection
