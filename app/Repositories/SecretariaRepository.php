<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Secretaria;

class SecretariaRepository extends AbstractRepository
{
    protected string $table = 'secretarias';
    protected string $entityClass = Secretaria::class;

    protected array $fillable = ['numero', 'nome', 'ativo'];

    /** Lista na ordem da numeração própria (1, 2, 3...). */
    public function all(): array
    {
        $rows = $this->db->query("SELECT * FROM {$this->table} ORDER BY numero ASC")->fetchAll();
        return array_map(fn($r) => (new Secretaria())->fromArray($r), $rows);
    }

    public function findByNumero(int $numero): ?Secretaria
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE numero = :n LIMIT 1");
        $stmt->execute(['n' => $numero]);
        $row = $stmt->fetch();
        return $row ? (new Secretaria())->fromArray($row) : null;
    }

    /** Cria já com o próximo número da sequência (MAX + 1), de forma atômica. */
    public function criarComProximoNumero(string $nome): int
    {
        return (int) \App\Core\Database::transaction(function (\PDO $pdo) use ($nome) {
            // Trava a tabela de leitura da sequência: dois cadastros simultâneos não repetem número.
            $max = (int) $pdo->query("SELECT COALESCE(MAX(numero), 0) FROM {$this->table} FOR UPDATE")->fetchColumn();
            $this->create(['numero' => $max + 1, 'nome' => $nome, 'ativo' => 1]);
            return (int) $pdo->lastInsertId();
        });
    }

    /** Exclui e fecha o "buraco" na numeração (quem vinha depois sobe uma posição). */
    public function excluirERenumerar(int $id): void
    {
        \App\Core\Database::transaction(function (\PDO $pdo) use ($id) {
            $pdo->prepare("DELETE FROM {$this->table} WHERE id = ?")->execute([$id]);
            $this->renumerar($pdo);
        });
    }

    /** Reatribui 1..N seguindo a ordem atual. Só desce números, então nunca colide com a UNIQUE. */
    private function renumerar(\PDO $pdo): void
    {
        $ids = $pdo->query("SELECT id FROM {$this->table} ORDER BY numero ASC")->fetchAll(\PDO::FETCH_COLUMN);
        $upd = $pdo->prepare("UPDATE {$this->table} SET numero = ? WHERE id = ? AND numero <> ?");
        foreach ($ids as $i => $sid) {
            $upd->execute([$i + 1, $sid, $i + 1]);
        }
    }

    public function findAtivas(): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE ativo = 1 ORDER BY numero ASC";
        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        $secretarias = [];
        foreach ($rows as $row) {
            $secretarias[] = (new Secretaria())->fromArray($row);
        }
        return $secretarias;
    }

    public function findByNome(string $nome): ?Secretaria
    {
        $sql = "SELECT * FROM {$this->table} WHERE nome = :nome LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['nome' => $nome]);
        $row = $stmt->fetch();
        return $row ? (new Secretaria())->fromArray($row) : null;
    }
}
