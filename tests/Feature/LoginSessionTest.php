<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class LoginSessionTest extends TestCase
{
    public function test_expired_login_session_redirects_back_to_login_with_a_notice(): void
    {
        $request = Request::create('/login', 'POST');
        $response = $this->app->make(ExceptionHandler::class)->render(
            $request,
            new TokenMismatchException(),
        );

        $this->assertSame(route('login'), $response->headers->get('Location'));
        $this->assertSame(
            'Sua sessão expirou. Preencha seus dados novamente para entrar.',
            session('login_expired'),
        );
    }

    public function test_login_page_displays_the_expired_session_notice(): void
    {
        $this->withSession([
            'login_expired' => 'Sua sessão expirou. Preencha seus dados novamente para entrar.',
        ])->get(route('login'))
            ->assertOk()
            ->assertSee('Sua sessão expirou. Preencha seus dados novamente para entrar.');
    }
}
