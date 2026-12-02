<?php

/**
 * Roteador SÓ para o servidor embutido do PHP (php -S).
 * Em Apache/Nginx este arquivo não é usado.
 *
 * Sem ele, o `php -S ... public/index.php` manda TODAS as requisições
 * para o index.php, inclusive CSS e JS, que voltam como página 404 (HTML).
 *
 * Regra: se o arquivo pedido existe em public/ (css, js, imagens), o PHP
 * entrega ele direto (return false). Senão, quem responde é o index.php.
 */

$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$arquivo = __DIR__ . $caminho;

if ($caminho !== '/' && is_file($arquivo) && basename($arquivo) !== 'router.php') {
    return false;
}

require __DIR__ . '/index.php';
