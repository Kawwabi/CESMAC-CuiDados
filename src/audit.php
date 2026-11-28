<?php
declare(strict_types=1);
/* ---------- Auditoria com encadeamento de hash (inviolabilidade) ---------- */
function audit(string $actor, string $action, string $target = '', bool $staff = false): void {
    $prev = db()->query('SELECT hash FROM audit ORDER BY id DESC LIMIT 1')->fetchColumn() ?: '';
    $ts = gmdate('c'); $ip = $staff ? ($_SERVER['REMOTE_ADDR'] ?? '') : '';   // minimização: IP só de equipe
    db()->prepare('INSERT INTO audit(ts,actor,action,target,ip,prev,hash) VALUES(?,?,?,?,?,?,?)')
        ->execute([$ts, $actor, $action, $target, $ip, $prev, hash('sha256', $prev . $ts . $actor . $action . $target . $ip)]);
}

