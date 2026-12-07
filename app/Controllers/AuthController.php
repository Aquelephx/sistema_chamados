<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\View;
use App\Core\Session;
use App\Core\Url;
use App\Core\Csrf;
use App\Core\Auth;
use App\Repositories\UsuarioRepository;
use App\Repositories\SecretariaRepository;
use App\Repositories\LocalizacaoRepository;
use App\Services\AuthService;
use App\Services\LembrarService;

class AuthController
{
    public function showLogin(Request $request): string
    {
        if (Auth::check()) {
            Url::redirect(Auth::homeUrl());
            exit;
        }
        return View::render('auth.login', [], 'layouts.auth');
    }

    public function login(Request $request): string
    {
        if (!Csrf::validate($request->input('_token'))) {
            return View::render('auth.login', ['erro' => 'Sessão expirada.'], 'layouts.auth');
        }

        $repo = new UsuarioRepository();
        $authService = new AuthService($repo);

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $resultado = $authService->login($request->input('email', ''), $request->input('senha', ''), $ip);

        if (!$resultado->success) {

            return View::render('auth.login', [
                'erro' => $resultado->error,
                'email' => $request->input('email', '')
            ], 'layouts.auth');
        }

        Session::login($resultado->data->id);


        $lembrar = new LembrarService();
        $lembrar->esquecer();
        if ($request->input('lembrar') === '1') {
            $lembrar->lembrar($resultado->data->id);
        }

        $u = $resultado->data;
        Url::redirect(!$u->estaAprovado() ? '/aguardando-aprovacao' : ($u->perfil === 'painel' ? '/painel' : '/chamados'));
        exit;
    }


    public function aguardandoAprovacao(Request $request): string
    {
        if (Auth::user()->estaAprovado()) {
            Url::redirect(Auth::homeUrl()); exit;
        }
        return View::render('auth.aguardando', ['usuario' => Auth::user()], 'layouts.main');
    }

    public function showCadastro(Request $request): string
    {
        if (Auth::check()) { Url::redirect(Auth::homeUrl()); exit; }

        $secRepo = new SecretariaRepository();
        $locRepo = new LocalizacaoRepository();

        return View::render('auth.cadastro', [
            'secretarias' => $secRepo->all(),
            'locais' => $locRepo->all()
        ], 'layouts.auth');
    }

    public function cadastrar(Request $request): string
{
    if (!Csrf::validate($request->input('_token'))) {
        $secRepo = new SecretariaRepository();
        $locRepo = new LocalizacaoRepository();
        return View::render('auth.cadastro', [
            'erro' => 'Sessão expirada.',
            'secretarias' => $secRepo->all(),
            'locais' => $locRepo->all()
        ], 'layouts.auth');
    }

    $repo = new UsuarioRepository();
    $authService = new AuthService($repo);

    $resultado = $authService->registrar(
        $request->input('nome', ''),
        $request->input('email', ''),
        $request->input('senha', ''),
        $request->input('codigo_instituicao', ''),
        $request->input('secretaria_id') ? (int)$request->input('secretaria_id') : null,
        $request->input('localizacao_id') ? (int)$request->input('localizacao_id') : null,
        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'
    );

    if (!$resultado->success) {
        $secRepo = new SecretariaRepository();
        $locRepo = new LocalizacaoRepository();

        return View::render('auth.cadastro', [
            'erro' => $resultado->error,
            'secretarias' => $secRepo->all(),
            'locais' => $locRepo->all(),
            'nome' => $request->input('nome', ''),
            'email' => $request->input('email', ''),
            'codigo_instituicao' => $request->input('codigo_instituicao', ''),
            'secretaria_id' => $request->input('secretaria_id'),
            'localizacao_id' => $request->input('localizacao_id')
        ], 'layouts.auth');
    }

    return View::render('auth.login', ['sucesso' => $resultado->data], 'layouts.auth');
}

    public function showEsqueci(Request $request): string
    {
        if (Auth::check()) { Url::redirect(Auth::homeUrl()); exit; }
        return View::render('auth.esqueci', [], 'layouts.auth');
    }

    public function esqueci(Request $request): string
    {
        if (!Csrf::validate($request->input('_token'))) {
            return View::render('auth.esqueci', ['erro' => 'Sessão expirada.'], 'layouts.auth');
        }

        $repo = new UsuarioRepository();
        $authService = new AuthService($repo);

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $resultado = $authService->pedirNovaSenha($request->input('email', ''), $ip);

        if (!$resultado->success) {
            return View::render('auth.esqueci', ['erro' => $resultado->error], 'layouts.auth');
        }

        return View::render('auth.esqueci', ['msg' => $resultado->data], 'layouts.auth');
    }

    public function showRedefinir(Request $request): string
    {
        if (Auth::check()) { Url::redirect(Auth::homeUrl()); exit; }

        $token = (string) $request->query('token', '');
        $valido = (new AuthService(new UsuarioRepository()))->tokenValido($token);

        return View::render('auth.redefinir', ['token' => $token, 'valido' => $valido], 'layouts.auth');
    }

    public function redefinir(Request $request): string
    {
        $token = (string) $request->input('token', '');

        if (!Csrf::validate($request->input('_token'))) {
            return View::render('auth.redefinir', ['token' => $token, 'valido' => true, 'erro' => 'Sessão expirada. Tente novamente.'], 'layouts.auth');
        }

        $resultado = (new AuthService(new UsuarioRepository()))->redefinirSenha(
            $token,
            (string) $request->input('senha', ''),
            (string) $request->input('confirmacao', '')
        );

        if (!$resultado->success) {
            $valido = (new AuthService(new UsuarioRepository()))->tokenValido($token);
            return View::render('auth.redefinir', ['token' => $token, 'valido' => $valido, 'erro' => $resultado->error], 'layouts.auth');
        }

        return View::render('auth.login', ['sucesso' => $resultado->data], 'layouts.auth');
    }

    public function logout(): void
    {
        (new LembrarService())->esquecer();
        Session::logout();
        Url::redirect('/login');
    }
}
