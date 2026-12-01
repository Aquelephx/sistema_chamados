<?php

declare(strict_types=1);

/**
 * Setup automático do SISATI.
 *
 * Uso:  composer setup
 *       (ou: php bin/setup.php)
 *
 * O que faz:
 *   1) cria o .env a partir do .env.example (se ainda não existir)
 *   2) pergunta os dados do banco e testa a conexão
 *   3) cria o banco e as tabelas (database/install.sql)
 *   4) cria o administrador com a senha que você escolher
 */

$raiz = dirname(__DIR__);

function perguntar(string $texto, string $padrao = ''): string
{
    $sufixo = $padrao !== '' ? " [$padrao]" : '';
    echo "$texto$sufixo: ";
    $resp = trim((string) fgets(STDIN));
    return $resp !== '' ? $resp : $padrao;
}

function falhar(string $msg): never
{
    fwrite(STDERR, "\n✘ $msg\n");
    exit(1);
}

// ---------------------------------------------------------------
// 1) .env
// ---------------------------------------------------------------
$envPath = $raiz . '/.env';
$exemplo = $raiz . '/.env.example';

if (!is_file($exemplo)) {
    falhar('.env.example não encontrado.');
}

if (is_file($envPath)) {
    $sobrescrever = strtolower(perguntar('.env já existe. Sobrescrever? (s/N)', 'n'));
    if ($sobrescrever !== 's') {
        echo "Mantendo o .env atual. Nada foi alterado.\n";
        exit(0);
    }
}

// ---------------------------------------------------------------
// 2) Dados do banco + teste de conexão
// ---------------------------------------------------------------
echo "\n== Banco de dados ==\n";
$host  = perguntar('Host', '127.0.0.1');
$porta = perguntar('Porta', '3306');
$banco = perguntar('Nome do banco', 'sistema_chamados');
$user  = perguntar('Usuário (precisa poder criar banco)', 'root');
$senha = perguntar('Senha do banco');

try {
    // Conecta SEM escolher banco, porque ele pode ainda não existir.
    $pdo = new PDO(
        "mysql:host=$host;port=$porta;charset=utf8mb4",
        $user,
        $senha,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    falhar('Não consegui conectar ao MySQL: ' . $e->getMessage());
}
echo "✔ Conexão OK\n";

// ---------------------------------------------------------------
// 3) Administrador
// ---------------------------------------------------------------
echo "\n== Administrador ==\n";
$email = perguntar('E-mail do admin', 'admin@sead.gov.br');
$senhaAdmin = perguntar('Senha do admin (mín. 8 caracteres)');
if (strlen($senhaAdmin) < 8) {
    falhar('Senha muito curta.');
}
$hash = password_hash($senhaAdmin, PASSWORD_DEFAULT);

// ---------------------------------------------------------------
// 4) Importa o SQL (trocando nome do banco, e-mail e hash do admin)
// ---------------------------------------------------------------
$sql = file_get_contents($raiz . '/database/install.sql');
if ($sql === false) {
    falhar('database/install.sql não encontrado.');
}

$sql = str_replace('sistema_chamados', $banco, $sql);
$sql = str_replace('SUBSTITUA_PELO_HASH_GERADO', $hash, $sql);
$sql = str_replace('admin@sead.gov.br', $email, $sql);

try {
    $pdo->exec($sql);
} catch (PDOException $e) {
    falhar('Erro ao importar o SQL: ' . $e->getMessage());
}
echo "✔ Banco e tabelas criados\n";

// ---------------------------------------------------------------
// 5) Escreve o .env
// ---------------------------------------------------------------
$env = file_get_contents($exemplo);
$substituicoes = [
    'APP_ENV'                => 'local',
    'APP_DEBUG'              => 'true',
    'APP_URL'                => 'http://localhost:8000',
    'APP_CODIGO_INSTITUICAO' => bin2hex(random_bytes(12)),
    'DB_HOST'                => $host,
    'DB_PORT'                => $porta,
    'DB_DATABASE'            => $banco,
    'DB_USERNAME'            => $user,
    'DB_PASSWORD'            => $senha,
];
foreach ($substituicoes as $chave => $valor) {
    $env = preg_replace(
        '/^' . $chave . '=.*$/m',
        $chave . '=' . str_replace(['\\', '$'], ['\\\\', '\\$'], $valor),
        $env
    );
}
file_put_contents($envPath, $env);
echo "✔ .env criado\n";

echo "\nPronto! Agora rode:  composer serve\n";
echo "e abra http://localhost:8000  (login: $email)\n";
