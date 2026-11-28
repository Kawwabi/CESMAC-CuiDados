<?php
declare(strict_types=1);
/* ---------- Banco de dados ---------- */
function db(): PDO {
    static $p = null; if ($p) return $p;
    $p = new PDO('sqlite:' . DIR . '/canal.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    @chmod(DIR . '/canal.sqlite', 0600);
    $p->exec("CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, email TEXT UNIQUE, name TEXT, pass TEXT, role TEXT);
      CREATE TABLE IF NOT EXISTS reports(id INTEGER PRIMARY KEY, protocol TEXT UNIQUE, key_hash TEXT, created TEXT, updated TEXT, status TEXT, category TEXT, rtype TEXT, anonymous INT, severity TEXT, data_types TEXT, occurred TEXT, body TEXT, company TEXT, contact TEXT);
      CREATE TABLE IF NOT EXISTS notes(id INTEGER PRIMARY KEY, report_id INT, author TEXT, visibility TEXT, text TEXT, created TEXT);
      CREATE TABLE IF NOT EXISTS rate(k TEXT, ts INTEGER);
      CREATE INDEX IF NOT EXISTS rate_k ON rate(k, ts);
      CREATE TABLE IF NOT EXISTS audit(id INTEGER PRIMARY KEY, ts TEXT, actor TEXT, action TEXT, target TEXT, ip TEXT, prev TEXT, hash TEXT);");
    $cols = array_column($p->query('PRAGMA table_info(users)')->fetchAll(), 'name');   // migração
    if (!in_array('pw_changed_at', $cols, true)) {
        $p->exec('ALTER TABLE users ADD COLUMN pw_changed_at TEXT');
        $p->exec('ALTER TABLE users ADD COLUMN initial INTEGER DEFAULT 0');
        $p->exec("UPDATE users SET initial=1 WHERE email='admin@canalseguro.local'");
    }
    if (!in_array('fail_count', $cols, true)) {
        $p->exec('ALTER TABLE users ADD COLUMN fail_count INTEGER DEFAULT 0');
        $p->exec('ALTER TABLE users ADD COLUMN locked_until INTEGER DEFAULT 0');
    }
    if ((int)$p->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $pw = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Ab'), '=');
        $p->prepare('INSERT INTO users(email,name,pass,role,initial) VALUES(?,?,?,?,1)')->execute(['admin@canalseguro.local', 'Administrador', password_hash($pw, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT), 'admin']);
        file_put_contents(DIR . '/primeiro_acesso.txt', "Login: admin@canalseguro.local\nSenha: $pw\nTroque e apague este arquivo.\n"); @chmod(DIR . '/primeiro_acesso.txt', 0600);
    }
    return $p;
}

