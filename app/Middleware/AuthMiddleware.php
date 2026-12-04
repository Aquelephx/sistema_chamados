<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Url;

class AuthMiddleware
{
    
    public function handle(bool $permitePendente = false): void
    {
        if (!Auth::check()) {
            Url::redirect('/login');
        }

        
        if (!$permitePendente && !Auth::user()->estaAprovado()) {
            Url::redirect('/aguardando-aprovacao');
        }
    }
}
