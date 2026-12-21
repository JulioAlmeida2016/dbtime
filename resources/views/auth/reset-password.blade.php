@extends('layout')
@section('title', 'Redefinir senha — Banco de Horas')
@section('body_class', 'login-page')
@section('content')
<div class="auth-shell">
    <div class="w-100">
        <section class="card auth-card">
            <div class="auth-intro">
                <div class="auth-eyebrow">Recuperação de acesso</div>
                <h1 class="mb-2">Defina uma nova senha</h1>
                <p class="text-secondary mb-4">Escolha uma senha com pelo menos 12 caracteres.</p>
            </div>
            <form method="post" action="{{ route('password.reset.store') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="mb-3">
                    <label class="form-label" for="email">E-mail</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Nova senha</label>
                    <div class="password-field">
                        <input class="form-control pe-5" id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
                        <button class="password-toggle" type="button" data-password-toggle data-password-target="password" aria-controls="password" aria-label="Mostrar nova senha">Mostrar</button>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password_confirmation">Confirmar nova senha</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Salvar nova senha</button>
            </form>
        </section>
    </div>
</div>
@endsection
