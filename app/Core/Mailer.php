<?php

declare(strict_types=1);

namespace App\Core;

class Mailer
{
    private $socket;
    private string $erro = '';

    public function __construct(
        private string $host,
        private int $porta,
        private string $criptografia,
        private string $usuario,
        private string $senha,
        private string $remetente,
        private string $nomeRemetente,
        private bool $verificarCertificado = true,
        private int $timeout = 8
    ) {
    }

    public static function daConfiguracao(): ?self
    {
        $host = trim((string) ($_ENV['MAIL_HOST'] ?? ''));
        if ($host === '') {
            return null;
        }

        $usuario = (string) ($_ENV['MAIL_USERNAME'] ?? '');
        $remetente = trim((string) ($_ENV['MAIL_FROM'] ?? $usuario));
        if ($remetente === '') {
            return null;
        }

        $criptografia = strtolower((string) ($_ENV['MAIL_ENCRYPTION'] ?? 'tls'));

        return new self(
            $host,
            (int) ($_ENV['MAIL_PORT'] ?? ($criptografia === 'ssl' ? 465 : 587)),
            $criptografia,
            $usuario,
            (string) ($_ENV['MAIL_PASSWORD'] ?? ''),
            $remetente,
            (string) ($_ENV['MAIL_FROM_NAME'] ?? 'SISATI'),
            filter_var($_ENV['MAIL_VERIFY_CERT'] ?? 'true', FILTER_VALIDATE_BOOLEAN)
        );
    }

    public function ultimoErro(): string
    {
        return $this->erro;
    }

    public function enviar(array $destinatarios, string $assunto, string $html, string $texto): bool
    {
        $destinatarios = array_values(array_filter(
            array_map('trim', $destinatarios),
            fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false
        ));
        if ($destinatarios === []) {
            $this->erro = 'Nenhum destinatário válido.';
            return false;
        }

        try {
            $this->conectar();
            foreach ($destinatarios as $d) {
                $this->comando("RCPT TO:<{$d}>", [250, 251]);
            }
            $this->comando('DATA', [354]);
            $mensagem = preg_replace('/^\./m', '..', $this->montarMensagem($destinatarios, $assunto, $html, $texto));
            $this->escrever($mensagem . "\r\n.");
            $this->esperar([250]);
            $this->comando('QUIT', [221]);
            return true;
        } catch (\Throwable $e) {
            $this->erro = $e->getMessage();
            return false;
        } finally {
            if (is_resource($this->socket)) {
                fclose($this->socket);
            }
            $this->socket = null;
        }
    }

    private function conectar(): void
    {
        $contexto = stream_context_create(['ssl' => [
            'verify_peer' => $this->verificarCertificado,
            'verify_peer_name' => $this->verificarCertificado,
            'allow_self_signed' => !$this->verificarCertificado,
        ]]);

        $prefixo = $this->criptografia === 'ssl' ? 'ssl://' : 'tcp://';
        $this->socket = @stream_socket_client(
            $prefixo . $this->host . ':' . $this->porta,
            $codigo,
            $mensagem,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $contexto
        );
        if (!$this->socket) {
            throw new \RuntimeException("Falha ao conectar em {$this->host}:{$this->porta} ({$mensagem})");
        }
        stream_set_timeout($this->socket, $this->timeout);

        $this->esperar([220]);
        $this->comando('EHLO ' . $this->nomeLocal(), [250]);

        if ($this->criptografia === 'tls') {
            $this->comando('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('Falha ao iniciar a conexão segura (STARTTLS).');
            }
            $this->comando('EHLO ' . $this->nomeLocal(), [250]);
        }

        if ($this->usuario !== '') {
            $this->comando('AUTH LOGIN', [334]);
            $this->comando(base64_encode($this->usuario), [334]);
            $this->comando(base64_encode($this->senha), [235]);
        }

        $this->comando("MAIL FROM:<{$this->remetente}>", [250]);
    }

    private function montarMensagem(array $para, string $assunto, string $html, string $texto): string
    {
        $limite = 'b' . bin2hex(random_bytes(12));
        $dominio = substr(strrchr($this->remetente, '@') ?: '@localhost', 1);

        $cabecalhos = [
            'Date: ' . date('r'),
            'From: ' . $this->codificarNome($this->nomeRemetente) . " <{$this->remetente}>",
            'To: ' . implode(', ', $para),
            'Subject: ' . $this->codificarCabecalho($assunto),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $dominio . '>',
            'MIME-Version: 1.0',
            "Content-Type: multipart/alternative; boundary=\"{$limite}\"",
        ];

        $corpo = "--{$limite}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($texto)) . "\r\n"
            . "--{$limite}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html)) . "\r\n"
            . "--{$limite}--";

        return implode("\r\n", $cabecalhos) . "\r\n\r\n" . $corpo;
    }

    private function codificarCabecalho(string $valor): string
    {
        $valor = str_replace(["\r", "\n"], ' ', $valor);
        return '=?UTF-8?B?' . base64_encode($valor) . '?=';
    }

    private function codificarNome(string $nome): string
    {
        return $this->codificarCabecalho($nome);
    }

    private function nomeLocal(): string
    {
        $nome = gethostname() ?: 'localhost';
        return preg_replace('/[^A-Za-z0-9.\-]/', '', $nome) ?: 'localhost';
    }

    private function comando(string $linha, array $esperados): string
    {
        $this->escrever($linha);
        return $this->esperar($esperados);
    }

    private function escrever(string $dados): void
    {
        if (@fwrite($this->socket, $dados . "\r\n") === false) {
            throw new \RuntimeException('Conexão com o servidor de e-mail perdida.');
        }
    }

    private function esperar(array $esperados): string
    {
        $resposta = '';
        while (($linha = fgets($this->socket, 1024)) !== false) {
            $resposta .= $linha;
            if (strlen($linha) < 4 || $linha[3] === ' ') {
                break;
            }
        }

        $codigo = (int) substr($resposta, 0, 3);
        if (!in_array($codigo, $esperados, true)) {
            throw new \RuntimeException('Servidor de e-mail respondeu: ' . trim($resposta ?: 'sem resposta'));
        }
        return $resposta;
    }
}
