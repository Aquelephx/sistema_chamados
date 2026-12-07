<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Mailer;
use App\Core\Url;
use App\Repositories\UsuarioRepository;

class NotificacaoService
{
    public function novoCadastro(string $nome, string $email, ?string $secretaria, string $ip): bool
    {
        return $this->avisarEquipe(
            'Novo pedido de acesso ao SISATI',
            'Pedido de acesso ao sistema',
            [
                'Nome' => $nome,
                'E-mail' => $email,
                'Secretaria' => $secretaria ?? 'Não informada',
                'IP' => $ip,
            ],
            'Aprovar ou rejeitar o cadastro',
            '/usuarios?situacao=pendente'
        );
    }

    public function pedidoNovaSenha(string $nome, string $email, ?string $secretaria, string $ip, bool $linkEnviado = true): bool
    {
        return $this->avisarEquipe(
            'Redefinição de senha solicitada no SISATI',
            'Pedido de redefinição de senha',
            [
                'Nome' => $nome,
                'E-mail' => $email,
                'Secretaria' => $secretaria ?? 'Não informada',
                'IP' => $ip,
                'Situação' => $linkEnviado ? 'Link enviado ao e-mail do usuário' : 'Não foi possível enviar o link ao usuário',
            ],
            'Abrir a lista de usuários',
            '/usuarios'
        );
    }

    public function linkRedefinicao(string $nome, string $email, string $token, int $validadeMinutos): bool
    {
        $mailer = Mailer::daConfiguracao();
        if ($mailer === null) {
            error_log('SISATI e-mail ignorado: MAIL_HOST ou remetente não configurado no .env');
            return false;
        }

        $link = rtrim((string) ($_ENV['APP_URL'] ?? ''), '/') . Url::to('/redefinir-senha') . '?token=' . $token;
        $primeiroNome = htmlspecialchars(explode(' ', trim($nome))[0]);

        $html = '<div style="font-family:Arial,sans-serif;color:#0f172a;max-width:520px">'
            . '<h2 style="margin:0 0 14px">Redefinir sua senha</h2>'
            . "<p>Olá, {$primeiroNome}. Recebemos um pedido para criar uma nova senha no SISATI.</p>"
            . '<p style="margin:20px 0"><a href="' . htmlspecialchars($link) . '" style="background:#1e40af;color:#fff;'
            . 'padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block">Criar nova senha</a></p>'
            . "<p style=\"font-size:13px;color:#64748b\">O link vale por {$validadeMinutos} minutos e só pode ser usado uma vez. "
            . 'Se não foi você, ignore este e-mail: sua senha atual continua a mesma.</p></div>';

        $texto = "Olá, {$nome}.\n\nRecebemos um pedido para criar uma nova senha no SISATI.\n"
            . "Acesse o link para criar a nova senha (vale por {$validadeMinutos} minutos, uso único):\n{$link}\n\n"
            . "Se não foi você, ignore este e-mail: sua senha atual continua a mesma.\n";

        if (!$mailer->enviar([$email], 'Redefinição de senha do SISATI', $html, $texto)) {
            error_log('SISATI e-mail não enviado: ' . $mailer->ultimoErro());
            return false;
        }
        return true;
    }

    private function avisarEquipe(string $assunto, string $titulo, array $dados, string $textoLink, string $caminho): bool
    {
        $mailer = Mailer::daConfiguracao();
        if ($mailer === null) {
            error_log('SISATI e-mail ignorado: MAIL_HOST ou remetente não configurado no .env');
            return false;
        }

        $destinatarios = $this->destinatarios();
        if ($destinatarios === []) {
            error_log('SISATI e-mail ignorado: sem destinatários (preencha MAIL_NOTIFY ou cadastre um administrador ativo)');
            return false;
        }

        $dados['Data'] = date('d/m/Y H:i');
        $link = rtrim((string) ($_ENV['APP_URL'] ?? ''), '/') . Url::to($caminho);

        $linhasHtml = '';
        $linhasTexto = '';
        foreach ($dados as $rotulo => $valor) {
            $v = $this->limpar((string) $valor);
            $linhasHtml .= '<tr><td style="padding:6px 14px 6px 0;color:#64748b">' . htmlspecialchars($rotulo)
                . '</td><td style="padding:6px 0;font-weight:600">' . htmlspecialchars($v) . '</td></tr>';
            $linhasTexto .= "{$rotulo}: {$v}\n";
        }

        $html = '<div style="font-family:Arial,sans-serif;color:#0f172a;max-width:520px">'
            . '<h2 style="margin:0 0 14px">' . htmlspecialchars($titulo) . '</h2>'
            . '<table style="border-collapse:collapse;font-size:14px">' . $linhasHtml . '</table>'
            . '<p style="margin:20px 0"><a href="' . htmlspecialchars($link) . '" style="background:#1e40af;color:#fff;'
            . 'padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block">'
            . htmlspecialchars($textoLink) . '</a></p></div>';

        $texto = $titulo . "\n\n" . $linhasTexto . "\n{$textoLink}: {$link}\n";

        if (!$mailer->enviar($destinatarios, $assunto, $html, $texto)) {
            error_log('SISATI e-mail não enviado: ' . $mailer->ultimoErro());
            return false;
        }
        return true;
    }

    private function destinatarios(): array
    {
        $configurados = array_filter(array_map('trim', explode(',', (string) ($_ENV['MAIL_NOTIFY'] ?? ''))));
        if ($configurados !== []) {
            return array_values($configurados);
        }

        return array_map(
            fn($u) => $u['email'],
            (new UsuarioRepository())->emailsAdministradores()
        );
    }

    private function limpar(string $valor): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', $valor));
    }
}
