<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

use App\Core\Mailer;
use App\Repositories\UsuarioRepository;

$mailer = Mailer::daConfiguracao();
if ($mailer === null) {
    echo "MAIL_HOST ou MAIL_FROM/MAIL_USERNAME estão vazios no .env.\n";
    exit(1);
}

$destino = $argv[1] ?? trim((string) ($_ENV['MAIL_NOTIFY'] ?? ''));
if ($destino === '') {
    $admins = (new UsuarioRepository())->emailsAdministradores();
    $destino = implode(',', array_column($admins, 'email'));
}
$lista = array_filter(array_map('trim', explode(',', $destino)));

echo "Servidor: {$_ENV['MAIL_HOST']}:" . ($_ENV['MAIL_PORT'] ?? '587') . " (" . ($_ENV['MAIL_ENCRYPTION'] ?? 'tls') . ")\n";
echo "Destinatários: " . ($lista ? implode(', ', $lista) : '(nenhum)') . "\n";

if (!$lista) {
    echo "Nenhum destinatário. Preencha MAIL_NOTIFY ou use: php bin/testar-email.php seu@email.com\n";
    exit(1);
}

$ok = $mailer->enviar(
    $lista,
    'Teste de e-mail do SISATI',
    '<p>Se você recebeu esta mensagem, o envio de e-mails do SISATI está funcionando.</p>',
    "Se você recebeu esta mensagem, o envio de e-mails do SISATI está funcionando.\n"
);

echo $ok ? "ENVIADO. Confira a caixa de entrada e o spam.\n" : "FALHOU: " . $mailer->ultimoErro() . "\n";
exit($ok ? 0 : 1);
