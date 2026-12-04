<?php

declare(strict_types=1);

namespace App\Core;

final class SenhaPolitica
{
    
    public static function validar(string $senha): ?string
    {
        if (strlen($senha) < 8) {
            return 'A senha deve ter pelo menos 8 caracteres.';
        }
        
        if (strlen($senha) > 72) {
            return 'A senha pode ter no máximo 72 caracteres.';
        }
        if (!preg_match('/[A-Z]/', $senha) || !preg_match('/[a-z]/', $senha) || !preg_match('/[0-9]/', $senha)) {
            return 'A senha deve conter pelo menos uma letra maiúscula, uma minúscula e um número.';
        }
        return null;
    }
}
