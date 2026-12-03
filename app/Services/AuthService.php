<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Core\SenhaPolitica;
use App\Repositories\LocalizacaoRepository;
use App\Repositories\SecretariaRepository;
use App\Repositories\UsuarioRepository;
use App\Repositories\TentativaLoginRepository;

class AuthService
{
    private TentativaLoginRepository $tentativas;

    public function __construct(
        private UsuarioRepository $usuarios
    ) {
        $this->tentativas = new TentativaLoginRepository();
    }

    public function registrar(string $nome, string $email, string $senha, string $codigoInstituicao, ?int $secretariaId = null, ?int $localizacaoId = null, string $ip = '0.0.0.0'): Result
    {
        // Sem código configurado no .env, o cadastro fica desligado (antes havia um código padrão previsível).
        $codigoCorreto = (string) ($_ENV["APP_CODIGO_INSTITUICAO"] ?? $_ENV["APP_EMPRESA_CODIGO"] ?? "");
        if ($codigoCorreto === '') {
            return Result::error('Cadastro indisponível no momento. Procure o administrador do sistema.');
        }

        // Limite de tentativas de código por IP (impede adivinhar o código por força bruta).
        if ($this->tentativas->contarPorIp('__cadastro__', $ip, 15) >= 5) {
            return Result::error('Muitas tentativas. Aguarde 15 minutos e tente novamente.');
        }

        // hash_equals compara em tempo constante (não vaza, pelo tempo, quantas letras acertou).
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

        // Secretaria e local precisam existir de verdade (o formulário pode ser forjado).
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
            // Todo cadastro novo espera a decisão de um administrador antes de poder entrar.
            'status_aprovacao' => 'pendente'
        ]);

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

        // Conta pendente PODE entrar (vê só a tela de espera). Rejeitada não.
        // Só revela o estado a quem provou saber a senha (não vaza quais e-mails existem).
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
        if ($email !== '') {
            $usuario = $this->usuarios->findByEmail($email);
            if ($usuario && $usuario->perfil !== 'painel' && $usuario->podeAcessar()) {
                $this->usuarios->update($usuario->id, ['pediu_senha_em' => date('Y-m-d H:i:s')]);
            }
        }

        return Result::ok('Pedido registrado. Procure o administrador do sistema para receber uma senha temporária.');
    }

    private function limparTentativas(string $email, string $ip): void
    {
        $pdo = \App\Core\Database::connection();
        $pdo->prepare("DELETE FROM tentativas_login WHERE email = :email AND ip = :ip")->execute(['email' => $email, 'ip' => $ip]);
    }
}
