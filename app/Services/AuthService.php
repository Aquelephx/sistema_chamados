<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Core\SenhaPolitica;
use App\Repositories\LocalizacaoRepository;
use App\Models\Usuario;
use App\Repositories\RedefinicaoSenhaRepository;
use App\Repositories\SecretariaRepository;
use App\Repositories\SessaoLembradaRepository;
use App\Repositories\UsuarioRepository;
use App\Repositories\TentativaLoginRepository;

class AuthService
{
    private const VALIDADE_LINK_MINUTOS = 30;
    private const MAX_LINKS_POR_HORA = 3;

    private TentativaLoginRepository $tentativas;

    public function __construct(
        private UsuarioRepository $usuarios
    ) {
        $this->tentativas = new TentativaLoginRepository();
    }

    public function registrar(string $nome, string $email, string $senha, string $codigoInstituicao, ?int $secretariaId = null, ?int $localizacaoId = null, string $ip = '0.0.0.0'): Result
    {

        $codigoCorreto = (string) ($_ENV["APP_CODIGO_INSTITUICAO"] ?? $_ENV["APP_EMPRESA_CODIGO"] ?? "");
        if ($codigoCorreto === '') {
            return Result::error('Cadastro indisponível no momento. Procure o administrador do sistema.');
        }


        if ($this->tentativas->contarPorIp('__cadastro__', $ip, 15) >= 5) {
            return Result::error('Muitas tentativas. Aguarde 15 minutos e tente novamente.');
        }


        if (!hash_equals($codigoCorreto, $codigoInstituicao)) {
            $this->tentativas->registrar('__cadastro__', $ip);
            return Result::error('Código da instituição inválido.');
        }

        $nome = trim($nome);
        $email = strtolower(trim($email));

        if (mb_strlen($nome) < 3 || mb_strlen($nome) > 150) {
            return Result::error('Informe seu nome completo (de 3 a 150 caracteres).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            return Result::error('Informe um e-mail válido.');
        }

        if ($this->usuarios->findByEmail($email) !== null) {
            return Result::error('Este e-mail já está cadastrado.');
        }

        if ($erroSenha = SenhaPolitica::validar($senha)) {
            return Result::error($erroSenha);
        }


        if ($secretariaId !== null && (new SecretariaRepository())->find($secretariaId) === null) {
            return Result::error('Secretaria inválida.');
        }
        if ($localizacaoId !== null && (new LocalizacaoRepository())->find($localizacaoId) === null) {
            return Result::error('Local inválido.');
        }

        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $this->usuarios->create([
            'nome' => $nome,
            'email' => $email,
            'senha_hash' => $senhaHash,
            'secretaria_id' => $secretariaId,
            'localizacao_id' => $localizacaoId,
            'perfil' => 'solicitante',
            'ativo' => 1,

            'status_aprovacao' => 'pendente'
        ]);

        $nomeSecretaria = $secretariaId !== null ? (new SecretariaRepository())->find($secretariaId)?->nome : null;
        (new NotificacaoService())->novoCadastro($nome, $email, $nomeSecretaria, $ip);

        return Result::ok('Cadastro recebido! Sua conta está aguardando aprovação de um administrador. Você já pode entrar, mas só terá acesso completo ao sistema depois da aprovação.');
    }

    public function login(string $email, string $senha, string $ip): Result
    {
        $email = strtolower(trim($email));

        if ($this->tentativas->contarPorIp($email, $ip, 15) >= 5) {
            return Result::error('Muitas tentativas incorretas. Aguarde 15 minutos e tente novamente.');
        }

        $usuario = $this->usuarios->findByEmail($email);

        if ($usuario === null || $usuario->ativo !== 1 || !password_verify($senha, $usuario->senha_hash)) {
            $this->tentativas->registrar($email, $ip);
            return Result::error('E-mail ou senha incorretos.');
        }


        if ($usuario->status_aprovacao === 'rejeitado') {
            return Result::error('Seu cadastro não foi aprovado. Procure o administrador do sistema.');
        }

        $this->limparTentativas($email, $ip);
        return Result::ok($usuario);
    }

    public function pedirNovaSenha(string $email, string $ip): Result
    {
        if ($this->tentativas->contarPorIp('__esqueci__', $ip, 15) >= 5) {
            return Result::error('Muitos pedidos. Aguarde 15 minutos.');
        }

        $this->tentativas->registrar('__esqueci__', $ip);

        $email = strtolower(trim($email));
        $usuario = $email !== '' ? $this->usuarios->findByEmail($email) : null;

        if ($usuario && $usuario->perfil !== 'painel' && $usuario->podeAcessar()) {
            $this->usuarios->update($usuario->id, ['pediu_senha_em' => date('Y-m-d H:i:s')]);
            $this->enviarLinkDeRedefinicao($usuario, $ip);
        }

        return Result::ok('Se o e-mail estiver cadastrado, enviamos um link para criar uma nova senha. Ele vale por ' . self::VALIDADE_LINK_MINUTOS . ' minutos. Confira também a caixa de spam.');
    }

    public function tokenValido(string $token): bool
    {
        return $this->tokenBemFormado($token) && (new RedefinicaoSenhaRepository())->buscarValido(hash('sha256', $token)) !== null;
    }

    public function redefinirSenha(string $token, string $senha, string $confirmacao): Result
    {
        $repo = new RedefinicaoSenhaRepository();
        $registro = $this->tokenBemFormado($token) ? $repo->buscarValido(hash('sha256', $token)) : null;
        if ($registro === null) {
            return Result::error('Este link é inválido ou expirou. Peça um novo.');
        }

        if ($senha !== $confirmacao) {
            return Result::error('As senhas não coincidem.');
        }
        if ($erro = SenhaPolitica::validar($senha)) {
            return Result::error($erro);
        }

        $usuarioId = (int) $registro['usuario_id'];
        $pdo = \App\Core\Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE usuarios SET senha_hash = ?, trocar_senha = 0, pediu_senha_em = NULL WHERE id = ?")
                ->execute([password_hash($senha, PASSWORD_DEFAULT), $usuarioId]);
            $repo->invalidarDoUsuario($usuarioId);
            (new SessaoLembradaRepository())->deletarPorUsuario($usuarioId);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return Result::ok('Senha alterada com sucesso. Entre com a nova senha.');
    }

    private function enviarLinkDeRedefinicao(Usuario $usuario, string $ip): void
    {
        $repo = new RedefinicaoSenhaRepository();
        $limite = $repo->contarDesde($usuario->id, date('Y-m-d H:i:s', time() - 3600));
        if ($limite >= self::MAX_LINKS_POR_HORA) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $repo->invalidarDoUsuario($usuario->id);
        $repo->criar($usuario->id, hash('sha256', $token), date('Y-m-d H:i:s', time() + self::VALIDADE_LINK_MINUTOS * 60), $ip);

        $notificacao = new NotificacaoService();
        $enviado = $notificacao->linkRedefinicao($usuario->nome, $usuario->email, $token, self::VALIDADE_LINK_MINUTOS);

        $nomeSecretaria = $usuario->secretaria_id !== null ? (new SecretariaRepository())->find($usuario->secretaria_id)?->nome : null;
        $notificacao->pedidoNovaSenha($usuario->nome, $usuario->email, $nomeSecretaria, $ip, $enviado);
    }

    private function tokenBemFormado(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $token);
    }

    private function limparTentativas(string $email, string $ip): void
    {
        $pdo = \App\Core\Database::connection();
        $pdo->prepare("DELETE FROM tentativas_login WHERE email = :email AND ip = :ip")->execute(['email' => $email, 'ip' => $ip]);
    }
}
