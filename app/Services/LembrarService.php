<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\SessaoLembradaRepository;
use App\Repositories\UsuarioRepository;

class LembrarService
{
    public const COOKIE = 'lembrar_me';
    public const DIAS = 30;

    private SessaoLembradaRepository $repo;

    public function __construct()
    {
        $this->repo = new SessaoLembradaRepository();
    }

    
    public function lembrar(int $usuarioId): void
    {
        $agora = time();
        $this->repo->limparExpiradas(date('Y-m-d H:i:s', $agora));

        $seletor   = bin2hex(random_bytes(16)); 
        $validador = bin2hex(random_bytes(32)); 
        $expira    = $agora + self::DIAS * 86400;

        $this->repo->criar($usuarioId, $seletor, hash('sha256', $validador), date('Y-m-d H:i:s', $expira));
        $this->enviarCookie($seletor . ':' . $validador, $expira);
    }

    
    public function restaurarSessao(): bool
    {
        $partes = $this->lerCookie();
        if ($partes === null) {
            return false;
        }
        [$seletor, $validador] = $partes;

        $registro = $this->repo->buscarPorSeletor($seletor);
        if ($registro === null) {
            $this->apagarCookie();
            return false;
        }

        
        $vencido = strtotime((string) $registro['expira_em']) < time();
        $confere = hash_equals((string) $registro['validador_hash'], hash('sha256', $validador));
        if ($vencido || !$confere) {
            $this->repo->deletarPorSeletor($seletor);
            $this->apagarCookie();
            return false;
        }

        
        $usuario = (new UsuarioRepository())->find((int) $registro['usuario_id']);
        if ($usuario === null || !$usuario->podeAcessar()) {
            $this->repo->deletarPorSeletor($seletor);
            $this->apagarCookie();
            return false;
        }

        Session::login($usuario->id); 
        return true;
    }

    
    public function esquecer(): void
    {
        $partes = $this->lerCookie();
        if ($partes !== null) {
            $this->repo->deletarPorSeletor($partes[0]);
        }
        $this->apagarCookie();
    }

    
    public function esquecerTodos(int $usuarioId): void
    {
        $this->repo->deletarPorUsuario($usuarioId);
    }

    
    private function lerCookie(): ?array
    {
        $valor = $_COOKIE[self::COOKIE] ?? '';
        
        if (!is_string($valor) || !preg_match('/^([a-f0-9]{32}):([a-f0-9]{64})$/', $valor, $m)) {
            return null;
        }
        return [$m[1], $m[2]];
    }

    private function enviarCookie(string $valor, int $expira): void
    {
        if (headers_sent()) {
            return;
        }
        setcookie(self::COOKIE, $valor, [
            'expires'  => $expira,
            'path'     => '/',
            'secure'   => $this->https(),
            'httponly' => true,   
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $valor;
    }

    private function apagarCookie(): void
    {
        if (!headers_sent()) {
            setcookie(self::COOKIE, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => $this->https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        unset($_COOKIE[self::COOKIE]);
    }

    private function https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }
}
