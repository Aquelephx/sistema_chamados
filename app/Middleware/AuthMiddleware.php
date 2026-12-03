<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Url;

class AuthMiddleware
{
    /**
     * Executa a verificação. Se falhar, redireciona e para a execução.
     */
    public function handle(bool $permitePendente = false): void
    {
        if (!Auth::check()) {
            Url::redirect('/login');
        }

        // Conta pendente só enxerga a tela de espera; o resto do sistema fica bloqueado aqui, num ponto só.
        if (!$permitePendente && !Auth::user()->estaAprovado()) {
            Url::redirect('/aguardando-aprovacao');
        }
    }
}
