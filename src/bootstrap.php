<?php
declare(strict_types=1);
/**
 * CuiDados · Projeto Integrador VI-B · CESMAC · Autor: Vinícius Stanley
 * Inicialização: diretório de dados (fora da raiz pública) e carga dos módulos.
 */
const ROOT = __DIR__ . '/..';
const DIR = ROOT . '/data';
if (!is_dir(DIR)) mkdir(DIR, 0700, true);
if (!is_file(DIR . '/.htaccess')) file_put_contents(DIR . '/.htaccess', "Require all denied\nDeny from all\n");
$faltam = array_filter(['pdo_sqlite', 'sqlite3', 'openssl', 'mbstring'], fn($e) => !extension_loaded($e));
if ($faltam) {
    http_response_code(500);
    if (isset($_GET['r'])) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['erro' => 'Extensões PHP ausentes: ' . implode(', ', $faltam) . '. Veja o README.']); exit; }
    exit('<meta charset="utf-8"><h1>CuiDados: configuração incompleta</h1><p>Extensões PHP ausentes: <b>' . implode(', ', $faltam) . '</b>.</p><p>Instale/ative e reinicie o servidor. Veja o README.</p>');
}
foreach (['security', 'crypto', 'database', 'audit', 'helpers'] as $m) require __DIR__ . "/$m.php";
