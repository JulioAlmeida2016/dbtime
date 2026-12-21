@extends('layout')
@section('title', 'Esqueci minha senha — Banco de Horas')
@section('body_class', 'login-page')
@section('content')
<div class="auth-shell">
    <div class="w-100">
        <section class="card auth-card">
            <div class="auth-intro">
                <div class="auth-eyebrow">Recuperação de acesso</div>
                <h1 class="mb-2">Esqueceu sua senha?</h1>
                <p class="text-secondary mb-4">Informe seu e-mail de acesso. Se houver uma conta ativa, enviaremos um link para redefinir a senha.</p>
            </div>
            <form method="post" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-4">
                    <label class="form-label" for="email">E-mail</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                </div>
                <button class="btn btn-primary w-100" type="submit">Enviar link de redefinição</button>
            </form>
            <a class="d-block text-center mt-3" href="{{ route('login') }}">Voltar ao login</a>
        </section>
    </div>
</div>
@endsection
