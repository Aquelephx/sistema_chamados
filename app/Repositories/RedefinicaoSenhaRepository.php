<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class RedefinicaoSenhaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function criar(int $usuarioId, string $tokenHash, string $expiraEm, string $ip): void
    {
        $this->db->prepare(
            "INSERT INTO redefinicoes_senha (usuario_id, token_hash, expira_em, ip, criado_em)
             VALUES (:usuario_id, :token_hash, :expira_em, :ip, :criado_em)"
        )->execute([
            'usuario_id' => $usuarioId,
            'token_hash' => $tokenHash,
            'expira_em'  => $expiraEm,
            'ip'         => $ip,
            'criado_em'  => date('Y-m-d H:i:s'),
        ]);
    }

    public function buscarValido(string $tokenHash): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM redefinicoes_senha
             WHERE token_hash = :token_hash AND usado_em IS NULL AND expira_em > :agora
             LIMIT 1"
        );
        $stmt->execute(['token_hash' => $tokenHash, 'agora' => date('Y-m-d H:i:s')]);
        return $stmt->fetch() ?: null;
    }

    public function contarDesde(int $usuarioId, string $desde): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM redefinicoes_senha WHERE usuario_id = :id AND criado_em >= :desde");
        $stmt->execute(['id' => $usuarioId, 'desde' => $desde]);
        return (int) $stmt->fetchColumn();
    }

    public function invalidarDoUsuario(int $usuarioId): void
    {
        $this->db->prepare("UPDATE redefinicoes_senha SET usado_em = :agora WHERE usuario_id = :id AND usado_em IS NULL")
                 ->execute(['agora' => date('Y-m-d H:i:s'), 'id' => $usuarioId]);
    }
}
