<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Core\Database;
use App\Models\Usuario;
use App\Repositories\UsuarioRepository;

class UsuarioService
{
    private UsuarioRepository $repo;

    public function __construct()
    {
        $this->repo = new UsuarioRepository();
    }

    public function alterarSenha(Usuario $usuario, string $senhaAtual, string $novaSenha, string $confirmacao): Result
    {
        if (!password_verify($senhaAtual, $usuario->senha_hash)) {
            return Result::error('A senha atual está incorreta.');
        }

        if ($novaSenha !== $confirmacao) {
            return Result::error('A nova senha e a confirmação não coincidem.');
        }

        
        if ($erroSenha = \App\Core\SenhaPolitica::validar($novaSenha)) {
            return Result::error($erroSenha);
        }

        
        if (password_verify($novaSenha, $usuario->senha_hash)) {
            return Result::error('A nova senha deve ser diferente da atual.');
        }

        $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
        
        $this->repo->update($usuario->id, [
            'senha_hash' => $novoHash,
            'trocar_senha' => 0
        ]);

        
        (new \App\Repositories\SessaoLembradaRepository())->deletarPorUsuario($usuario->id);

        return Result::ok('Senha alterada com sucesso.');
    }

    public function gerarSenhaTemporaria(int $usuarioId): Result
    {
        $usuario = $this->repo->find($usuarioId);
        if (!$usuario) {
            return Result::error('Usuário não encontrado.');
        }

        
        $alfabeto = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $novaSenha = '';
        
        for ($i = 0; $i < 10; $i++) {
            $novaSenha .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
        }

        $hash = password_hash($novaSenha, PASSWORD_DEFAULT);

        
        Database::transaction(function (\PDO $pdo) use ($usuarioId, $usuario, $hash) {
            
            $pdo->prepare("UPDATE usuarios SET senha_hash = ?, trocar_senha = 1, pediu_senha_em = NULL WHERE id = ?")
                ->execute([$hash, $usuarioId]);

            
            $pdo->prepare("DELETE FROM sessoes_lembradas WHERE usuario_id = ?")
                ->execute([$usuarioId]);

            
            $pdo->prepare("DELETE FROM tentativas_login WHERE email = ?")
                ->execute([$usuario->email]);
        });

        return Result::ok($novaSenha);
    }

    
    public function decidirAprovacao(int $usuarioId, string $decisao, int $adminId): Result
    {
        if (!in_array($decisao, ['aprovado', 'rejeitado'], true)) {
            return Result::error('Decisão inválida.');
        }
        $usuario = $this->repo->find($usuarioId);
        if (!$usuario) {
            return Result::error('Usuário não encontrado.');
        }
        if ($usuario->status_aprovacao === $decisao) {
            return Result::error($decisao === 'aprovado' ? 'Esta conta já está aprovada.' : 'Esta conta já está rejeitada.');
        }

        Database::transaction(function (\PDO $pdo) use ($usuarioId, $decisao, $adminId) {
            $pdo->prepare("UPDATE usuarios SET status_aprovacao = ?, aprovado_em = ?, aprovado_por = ? WHERE id = ?")
                ->execute([$decisao, date('Y-m-d H:i:s'), $adminId, $usuarioId]);
            if ($decisao === 'rejeitado') {
                $pdo->prepare("DELETE FROM sessoes_lembradas WHERE usuario_id = ?")->execute([$usuarioId]);
            }
        });

        return Result::ok($decisao === 'aprovado'
            ? 'Conta aprovada. A pessoa já pode entrar no sistema.'
            : 'Cadastro rejeitado. A pessoa não consegue entrar.');
    }

    public function alterarStatus(int $usuarioId, bool $ativar): Result
    {
        $usuario = $this->repo->find($usuarioId);
        if (!$usuario) {
            return Result::error('Usuário não encontrado.');
        }

        if ($ativar) {
            $this->repo->update($usuarioId, ['ativo' => 1]);
            return Result::ok('Conta reativada.');
        } else {
            
            Database::transaction(function (\PDO $pdo) use ($usuarioId) {
                $pdo->prepare("UPDATE usuarios SET ativo = 0, pediu_senha_em = NULL WHERE id = ?")
                    ->execute([$usuarioId]);

                $pdo->prepare("DELETE FROM sessoes_lembradas WHERE usuario_id = ?")
                    ->execute([$usuarioId]);
            });
            return Result::ok('Conta desativada. A pessoa perde o acesso na hora.');
        }
    }
}
