@extends('layout')
@section('title', 'Entrar — Banco de Horas')
@section('body_class', 'login-page')
@section('content')
<div class="auth-shell">
    <div class="w-100">
        <section class="card auth-card">
            <div class="auth-intro">
                <div class="auth-eyebrow">Acesso seguro</div>
                <h1 class="mb-2">Bem-vindo de volta</h1>
                <p class="text-secondary mb-4">Entre com seus dados para acessar o banco de horas.</p>
            </div>
            @if(session('login_expired'))
                <div class="alert alert-warning mb-4" role="alert">{{ session('login_expired') }}</div>
            @endif
            <form method="post" action="{{ route('login.store') }}">@csrf
                <div class="mb-4">
                    <label class="form-label" for="email">E-mail</label>
                    <div class="auth-input-wrap">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"></rect><path d="m4 7 8 6 8-6"></path></svg>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="voce@empresa.com" autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <div class="field-label"><label class="form-label" for="password">Senha</label></div>
                    <div class="password-field">
                        <svg class="auth-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path><path d="M12 14v3"></path></svg>
                        <input class="form-control pe-5" id="password" name="password" type="password" autocomplete="current-password" required>
                        <button class="password-toggle" type="button" data-password-toggle data-password-target="password" aria-controls="password" aria-label="Mostrar senha">Mostrar</button>
                    </div>
                </div>
                <label class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" value="1">
                    <span class="form-check-label text-secondary">Manter conectado neste dispositivo</span>
                </label>
                <button class="btn btn-primary w-100">Entrar no sistema</button>
            </form>
            <a class="d-block text-center mt-3" href="{{ route('password.request') }}">Esqueci minha senha</a>
        </section>
        <p class="text-center small text-secondary mt-3 mb-0">Acesso restrito a usuários autorizados.</p>
    </div>
</div>
@endsection
