<?php
declare(strict_types=1);
/* ---------- Utilidades de API ---------- */
function out($d, int $c = 200): never { http_response_code($c); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function body(): array { return json_decode(file_get_contents('php://input') ?: '[]', true) ?: []; }
function me(): ?array { return $_SESSION['user'] ?? null; }
function need(array $roles): array {
    $u = me(); if (!$u) out(['erro' => 'Sessão expirada. Entre novamente.'], 401);
    if (!in_array($u['role'], $roles, true)) out(['erro' => 'Acesso não autorizado.'], 403);
    $s = db()->prepare('SELECT 1 FROM users WHERE id=?'); $s->execute([$u['id']]);
    if (!$s->fetchColumn()) { unset($_SESSION['user']); out(['erro' => 'Sessão encerrada.'], 401); }   // usuário removido
    return $u;
}
function hashPw(string $p): string { return password_hash($p, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT); }
/** Avisos de segurança da conta: senha inicial não trocada e arquivo de primeiro acesso ainda presente. */
function accountAlerts(array $u): array {
    $s = db()->prepare('SELECT initial, pw_changed_at FROM users WHERE id=?'); $s->execute([$u['id']]); $r = $s->fetch(); $a = [];
    if ($r && $r['initial'] && !$r['pw_changed_at']) $a[] = 'troque_senha';
    if ($u['role'] === 'admin' && is_file(DIR . '/primeiro_acesso.txt')) $a[] = 'apague_arquivo';
    return $a;
}
function clip(mixed $s, int $n): string { return mb_substr(trim((string)$s), 0, $n); }
/** Limite por origem: guarda só um hash (HMAC) do IP, por no máximo 1 hora, sem ligação com denúncias. */
function rateLimit(string $k, int $max, int $win = 600): void {
    $id = $k . ':' . substr(hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', masterKey()), 0, 32); $now = time(); $pdo = db();
    $pdo->prepare('DELETE FROM rate WHERE ts < ?')->execute([$now - 3600]);
    $c = $pdo->prepare('SELECT COUNT(*) FROM rate WHERE k=? AND ts>?'); $c->execute([$id, $now - $win]);
    if ((int)$c->fetchColumn() >= $max) out(['erro' => 'Muitas tentativas. Aguarde alguns minutos.'], 429);
    $pdo->prepare('INSERT INTO rate(k,ts) VALUES(?,?)')->execute([$id, $now]);
}
function findReport(string $proto, string $key): ?array {
    $s = db()->prepare('SELECT * FROM reports WHERE protocol=?'); $s->execute([strtoupper(trim($proto))]); $r = $s->fetch();
    return ($r && hash_equals($r['key_hash'], hash('sha256', trim($key)))) ? $r : null;
}
const STATUS = ['Recebida', 'Em análise', 'Em apuração', 'Concluída', 'Arquivada'];

