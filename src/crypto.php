<?php
declare(strict_types=1);
/* ---------- Criptografia em repouso (AES-256-GCM) ---------- */
function masterKey(): string {
    static $k = null; if ($k) return $k;
    $env = getenv('CANAL_SEGURO_KEY');               // recomendado em produção
    if ($env) return $k = hash('sha256', $env, true);
    $f = DIR . '/app.key';
    if (!is_file($f)) { file_put_contents($f, base64_encode(random_bytes(32))); chmod($f, 0600); }
    return $k = base64_decode(trim(file_get_contents($f)));
}
function enc(string $s): string {
    $iv = random_bytes(12);
    $c = openssl_encrypt($s, 'aes-256-gcm', masterKey(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}
function dec(?string $s): string {
    if (!$s) return '';
    $r = base64_decode($s);
    $p = openssl_decrypt(substr($r, 28), 'aes-256-gcm', masterKey(), OPENSSL_RAW_DATA, substr($r, 0, 12), substr($r, 12, 16));
    return $p === false ? '[falha de integridade]' : $p;
}

