<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Usuario;

class UsuarioRepository extends AbstractRepository
{
    protected string $table = 'usuarios';
    protected string $entityClass = Usuario::class;

    protected array $fillable = [
        'nome',
        'email',
        'secretaria_id',
        'localizacao_id',
        'senha_hash',
        'perfil',
        'trocar_senha',
        'ativo',
        'status_aprovacao',
        'aprovado_em',
        'aprovado_por',
        'pediu_senha_em',
        'foto',
        'bio'
    ];

    public function findByEmail(string $email): ?Usuario
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);

        $row = $stmt->fetch();
        if (!$row) return null;
        return (new Usuario())->fromArray($row);
    }

    public function emailsAdministradores(): array
    {
        return $this->db->query("SELECT email FROM {$this->table} WHERE perfil = 'admin' AND ativo = 1 AND status_aprovacao = 'aprovado'")->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function countPendentes(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM {$this->table} WHERE status_aprovacao = 'pendente'")->fetchColumn();
    }


    private function filtroWhere(string $busca, string $situacao): array
    {
        $where = [];
        $params = [];

        if ($busca !== '') {

            $like = '%' . addcslashes($busca, '\\%_') . '%';
            $where[] = "(nome LIKE :b1 OR email LIKE :b2)";
            $params['b1'] = $like;
            $params['b2'] = $like;
        }

        switch ($situacao) {
            case 'pendente':  $where[] = "status_aprovacao = 'pendente'"; break;
            case 'aprovado':  $where[] = "status_aprovacao = 'aprovado' AND ativo = 1"; break;
            case 'rejeitado': $where[] = "status_aprovacao = 'rejeitado'"; break;
            case 'inativo':   $where[] = "ativo = 0"; break;
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public function countAll(string $busca = '', string $situacao = ''): int
    {
        [$where, $params] = $this->filtroWhere($busca, $situacao);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getAllPaginated(int $limit, int $offset, string $busca = '', string $situacao = ''): array
    {
        [$where, $params] = $this->filtroWhere($busca, $situacao);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} {$where} ORDER BY (status_aprovacao = 'pendente') DESC, ativo DESC, nome ASC LIMIT {$limit} OFFSET {$offset}");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $usuarios = [];
        foreach ($rows as $row) {
            $usuarios[] = (new Usuario())->fromArray($row);
        }
        return $usuarios;
    }
}
