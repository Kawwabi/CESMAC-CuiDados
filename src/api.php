<?php
declare(strict_types=1);
/* ---------- API ---------- */
if (isset($_GET['r'])) {
    $r = $_GET['r']; $m = $_SERVER['REQUEST_METHOD'];
    if ($m === 'POST' && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) out(['erro' => 'Token inválido.'], 419);
    $b = $m === 'POST' ? body() : [];
    db();

    if ($r === 'session') out(['csrf' => $_SESSION['csrf'], 'user' => me(), 'alerts' => me() ? accountAlerts(me()) : []]);

    if ($r === 'report' && $m === 'POST') {            // criar denúncia (público)
        rateLimit('rep', 8);
        $desc = clip($b['body'] ?? '', 8000);
        if (mb_strlen($desc) < 20) out(['erro' => 'Descreva o fato com ao menos 20 caracteres.'], 422);
        $cats = ['Vazamento de dados', 'Prática inadequada de segurança', 'Atividade suspeita'];
        $types = ['colaborador', 'parceiro', 'terceiro'];
        $anon = !empty($b['anonymous']);
        $contact = $anon ? '' : clip($b['contact'] ?? '', 200);   // anônimo: nenhum dado de contato é guardado
        $proto = 'CS-' . strtoupper(bin2hex(random_bytes(4)));
        $key = strtoupper(implode('-', str_split(bin2hex(random_bytes(8)), 4)));
        $dt = array_values(array_intersect((array)($b['data_types'] ?? []), ['Identificação (nome, CPF, e-mail)', 'Financeiros', 'Saúde (sensível)', 'Biometria (sensível)', 'Origem racial/étnica (sensível)', 'Religião/opinião política (sensível)', 'Credenciais de acesso', 'Outros']));
        $now = gmdate('c');
        db()->prepare('INSERT INTO reports(protocol,key_hash,created,updated,status,category,rtype,anonymous,severity,data_types,occurred,body,company,contact) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
            $proto, hash('sha256', $key), $now, $now, 'Recebida',
            in_array($b['category'] ?? '', $cats, true) ? $b['category'] : $cats[2],
            in_array($b['rtype'] ?? '', $types, true) ? $b['rtype'] : 'terceiro', $anon ? 1 : 0,
            in_array($b['severity'] ?? '', ['Baixa', 'Média', 'Alta'], true) ? $b['severity'] : 'Média',
            json_encode($dt, JSON_UNESCAPED_UNICODE), clip($b['occurred'] ?? '', 10),
            enc($desc), enc(clip($b['company'] ?? '', 200)), $contact ? enc($contact) : null]);
        audit('denunciante', 'denuncia_criada', $proto);
        out(['protocol' => $proto, 'key' => $key], 201);
    }

    if ($r === 'track' && $m === 'POST') {             // acompanhar / livre acesso do titular
        rateLimit('trk', 15);
        $rep = findReport($b['protocol'] ?? '', $b['key'] ?? '');
        if (!$rep) out(['erro' => 'Protocolo ou chave incorretos.'], 404);
        audit('denunciante', 'consulta_titular', $rep['protocol']);
        $n = db()->prepare("SELECT author,text,created FROM notes WHERE report_id=? AND visibility='publica' ORDER BY id"); $n->execute([$rep['id']]);
        $msgs = array_map(fn($x) => ['author' => $x['author'] === 'denunciante' ? 'Você' : 'Equipe', 'text' => dec($x['text']), 'created' => $x['created']], $n->fetchAll());
        out(['protocol' => $rep['protocol'], 'status' => $rep['status'], 'created' => $rep['created'], 'updated' => $rep['updated'], 'category' => $rep['category'],
             'dados_armazenados' => ['tipo_denunciante' => $rep['rtype'], 'anonima' => (bool)$rep['anonymous'], 'gravidade' => $rep['severity'], 'tipos_de_dados' => json_decode($rep['data_types']), 'data_do_fato' => $rep['occurred'],
             'organizacao' => dec($rep['company']), 'descricao' => dec($rep['body']), 'contato' => dec($rep['contact']) ?: null], 'messages' => $msgs]);
    }

    if ($r === 'reply' && $m === 'POST') {
        rateLimit('rpl', 20);
        $rep = findReport($b['protocol'] ?? '', $b['key'] ?? ''); $t = clip($b['text'] ?? '', 4000);
        if (!$rep || !$t) out(['erro' => 'Dados inválidos.'], 422);
        db()->prepare('INSERT INTO notes(report_id,author,visibility,text,created) VALUES(?,?,?,?,?)')->execute([$rep['id'], 'denunciante', 'publica', enc($t), gmdate('c')]);
        audit('denunciante', 'mensagem_enviada', $rep['protocol']); out(['ok' => true]);
    }

    if ($r === 'login' && $m === 'POST') {
        rateLimit('log', 6);
        $s = db()->prepare('SELECT * FROM users WHERE email=?'); $s->execute([strtolower(clip($b['email'] ?? '', 120))]); $u = $s->fetch();
        $locked = $u && (int)$u['locked_until'] > time();
        if (!$u || $locked || !password_verify((string)($b['password'] ?? ''), $u['pass'])) {
            usleep(400000);
            if ($u && !$locked) {
                $f = (int)$u['fail_count'] + 1;
                if ($f >= 5) { db()->prepare('UPDATE users SET fail_count=0, locked_until=? WHERE id=?')->execute([time() + 900, $u['id']]); audit($u['email'], 'conta_bloqueada_15min', '', true); }
                else db()->prepare('UPDATE users SET fail_count=? WHERE id=?')->execute([$f, $u['id']]);
            }
            audit('desconhecido', 'login_falhou', clip($b['email'] ?? '', 60), true);
            out(['erro' => 'Credenciais inválidas ou conta temporariamente bloqueada.'], 401);
        }
        db()->prepare('UPDATE users SET fail_count=0, locked_until=0 WHERE id=?')->execute([$u['id']]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role'], 'email' => $u['email']];
        audit($u['email'], 'login', '', true); out(['user' => $_SESSION['user'], 'alerts' => accountAlerts($_SESSION['user'])]);
    }
    if ($r === 'logout' && $m === 'POST') { if ($u = me()) audit($u['email'], 'logout', '', true); unset($_SESSION['user']); out(['ok' => true]); }

    /* --- Área restrita: admin | analista | dpo --- */
    if ($r === 'reports') {
        $u = need(['admin', 'analista', 'dpo']); audit($u['email'], 'lista_denuncias', '', true);
        out(db()->query('SELECT id,protocol,created,status,category,rtype,anonymous,severity FROM reports ORDER BY id DESC')->fetchAll());
    }
    if ($r === 'report_get') {
        $u = need(['admin', 'analista', 'dpo']);
        $s = db()->prepare('SELECT * FROM reports WHERE id=?'); $s->execute([(int)($_GET['id'] ?? 0)]); $x = $s->fetch();
        if (!$x) out(['erro' => 'Não encontrada.'], 404);
        audit($u['email'], 'leu_denuncia', $x['protocol'], true);
        $n = db()->prepare('SELECT * FROM notes WHERE report_id=? ORDER BY id'); $n->execute([$x['id']]);
        $notes = array_map(fn($y) => ['author' => $y['author'], 'visibility' => $y['visibility'], 'text' => dec($y['text']), 'created' => $y['created']], $n->fetchAll());
        $contact = null;                                // sigilo: só o Encarregado (DPO) vê a identidade
        if ($u['role'] === 'dpo' && $x['contact']) { $contact = dec($x['contact']); audit($u['email'], 'leu_identidade_denunciante', $x['protocol'], true); }
        out(['id' => $x['id'], 'protocol' => $x['protocol'], 'created' => $x['created'], 'status' => $x['status'], 'category' => $x['category'], 'rtype' => $x['rtype'], 'anonymous' => (bool)$x['anonymous'],
             'severity' => $x['severity'], 'data_types' => json_decode($x['data_types']), 'occurred' => $x['occurred'], 'company' => dec($x['company']), 'body' => dec($x['body']),
             'contact' => $contact, 'has_contact' => (bool)$x['contact'], 'notes' => $notes]);
    }
    if ($r === 'status' && $m === 'POST') {
        $u = need(['admin', 'analista', 'dpo']);
        if (!in_array($b['status'] ?? '', STATUS, true)) out(['erro' => 'Status inválido.'], 422);
        $s = db()->prepare('UPDATE reports SET status=?, updated=? WHERE id=?'); $s->execute([$b['status'], gmdate('c'), (int)$b['id']]);
        audit($u['email'], 'alterou_status:' . $b['status'], (string)(int)$b['id'], true); out(['ok' => true]);
    }
    if ($r === 'note' && $m === 'POST') {
        $u = need(['admin', 'analista', 'dpo']); $t = clip($b['text'] ?? '', 4000); if (!$t) out(['erro' => 'Texto vazio.'], 422);
        db()->prepare('INSERT INTO notes(report_id,author,visibility,text,created) VALUES(?,?,?,?,?)')->execute([(int)$b['id'], $u['email'], ($b['visibility'] ?? '') === 'publica' ? 'publica' : 'interna', enc($t), gmdate('c')]);
        audit($u['email'], 'adicionou_nota', (string)(int)$b['id'], true); out(['ok' => true]);
    }
    if ($r === 'audit') {
        $u = need(['admin', 'dpo']); $rows = db()->query('SELECT * FROM audit ORDER BY id DESC LIMIT 300')->fetchAll();
        $all = db()->query('SELECT * FROM audit ORDER BY id')->fetchAll(); $ok = true; $prev = '';
        foreach ($all as $a) { if ($a['prev'] !== $prev || $a['hash'] !== hash('sha256', $a['prev'] . $a['ts'] . $a['actor'] . $a['action'] . $a['target'] . $a['ip'])) { $ok = false; break; } $prev = $a['hash']; }
        audit($u['email'], 'consultou_auditoria', '', true); out(['integra' => $ok, 'rows' => $rows]);
    }
    if ($r === 'user_add' && $m === 'POST') {
        $u = need(['admin']); $role = in_array($b['role'] ?? '', ['analista', 'dpo', 'admin'], true) ? $b['role'] : 'analista';
        if (!filter_var($b['email'] ?? '', FILTER_VALIDATE_EMAIL) || strlen((string)($b['password'] ?? '')) < 10) out(['erro' => 'E-mail válido e senha com 10+ caracteres.'], 422);
        try { db()->prepare('INSERT INTO users(email,name,pass,role) VALUES(?,?,?,?)')->execute([strtolower($b['email']), clip($b['name'] ?? '', 80), hashPw($b['password']), $role]); }
        catch (PDOException) { out(['erro' => 'E-mail já cadastrado.'], 409); }
        audit($u['email'], 'criou_usuario:' . $role, $b['email'], true); out(['ok' => true], 201);
    }
    if ($r === 'password' && $m === 'POST') {          // troca da própria senha (qualquer função)
        $u = need(['admin', 'analista', 'dpo']); rateLimit('pwd', 6);
        $s = db()->prepare('SELECT pass FROM users WHERE id=?'); $s->execute([$u['id']]); $hash = $s->fetchColumn();
        $cur = (string)($b['current'] ?? ''); $new = (string)($b['new'] ?? '');
        if (!$hash || !password_verify($cur, $hash)) { usleep(400000); audit($u['email'], 'troca_senha_falhou', '', true); out(['erro' => 'Senha atual incorreta.'], 403); }
        if (strlen($new) < 10) out(['erro' => 'A nova senha precisa ter 10 ou mais caracteres.'], 422);
        if ($new === $cur) out(['erro' => 'A nova senha deve ser diferente da atual.'], 422);
        db()->prepare('UPDATE users SET pass=?, pw_changed_at=? WHERE id=?')->execute([hashPw($new), gmdate('c'), $u['id']]);
        session_regenerate_id(true); audit($u['email'], 'trocou_senha', '', true);
        out(['ok' => true, 'alerts' => accountAlerts($u)]);
    }
    if ($r === 'users') {
        $u = need(['admin']); audit($u['email'], 'lista_usuarios', '', true);
        out(db()->query('SELECT id,email,name,role,pw_changed_at FROM users ORDER BY id')->fetchAll());
    }
    if ($r === 'user_reset' && $m === 'POST') {
        $u = need(['admin']); $id = (int)($b['id'] ?? 0); $pw = (string)($b['password'] ?? '');
        if ($id === $u['id']) out(['erro' => 'Para a sua própria senha, use “Minha conta”.'], 422);
        if (strlen($pw) < 10) out(['erro' => 'A senha precisa ter 10 ou mais caracteres.'], 422);
        $t = db()->prepare('SELECT email FROM users WHERE id=?'); $t->execute([$id]); $mail = $t->fetchColumn();
        if (!$mail) out(['erro' => 'Usuário não encontrado.'], 404);
        db()->prepare('UPDATE users SET pass=?, pw_changed_at=? WHERE id=?')->execute([hashPw($pw), gmdate('c'), $id]);
        audit($u['email'], 'redefiniu_senha', $mail, true); out(['ok' => true]);
    }
    if ($r === 'user_del' && $m === 'POST') {
        $u = need(['admin']); $id = (int)($b['id'] ?? 0);
        if ($id === $u['id']) out(['erro' => 'Você não pode remover a própria conta.'], 422);
        $t = db()->prepare('SELECT email,role FROM users WHERE id=?'); $t->execute([$id]); $x = $t->fetch();
        if (!$x) out(['erro' => 'Usuário não encontrado.'], 404);
        if ($x['role'] === 'admin' && (int)db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() < 2) out(['erro' => 'Mantenha ao menos um administrador.'], 422);
        db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        audit($u['email'], 'removeu_usuario', $x['email'], true); out(['ok' => true]);
    }
    if ($r === 'my_data') {                            // livre acesso do titular (equipe) · LGPD art. 18
        $u = need(['admin', 'analista', 'dpo']); rateLimit('myd', 20);
        $s = db()->prepare('SELECT email,name,role,pw_changed_at,initial FROM users WHERE id=?'); $s->execute([$u['id']]); $acc = $s->fetch();
        $a = db()->prepare('SELECT ts,actor,action,target,ip FROM audit WHERE actor=? OR target=? ORDER BY id DESC LIMIT 1000'); $a->execute([$u['email'], $u['email']]);
        $n = db()->prepare('SELECT n.created,n.visibility,n.text,r.protocol FROM notes n JOIN reports r ON r.id=n.report_id WHERE n.author=? ORDER BY n.id DESC'); $n->execute([$u['email']]);
        audit($u['email'], 'livre_acesso_titular', '', true);
        out(['gerado_em' => gmdate('c'),
             'finalidade' => 'Autenticação, controle de acesso e responsabilização (auditoria) no tratamento das denúncias, conforme a Lei nº 13.709/2018 (LGPD).',
             'dados_coletados' => ['nome', 'e-mail', 'função', 'hash da senha', 'data/hora, ação e IP de cada acesso e operação (auditoria)', 'notas que você escreveu nas denúncias'],
             'conta' => ['nome' => $acc['name'], 'email' => $acc['email'], 'funcao' => $acc['role'], 'senha' => 'guardada apenas como hash irreversível (não é possível exibi-la)',
                         'senha_alterada_em' => $acc['pw_changed_at'], 'conta_inicial_gerada_pelo_sistema' => (bool)$acc['initial']],
             'registros_de_auditoria' => $a->fetchAll(),
             'notas' => array_map(fn($x) => ['protocolo' => $x['protocol'], 'visibilidade' => $x['visibility'], 'data' => $x['created'], 'texto' => dec($x['text'])], $n->fetchAll())]);
    }
    if ($r === 'retention') {
        $u = need(['admin', 'dpo']); $d = max(30, min(3650, (int)($_GET['days'] ?? 365)));
        $c = db()->prepare("SELECT COUNT(*) FROM reports WHERE status IN ('Concluída','Arquivada') AND updated < ?"); $c->execute([gmdate('c', time() - $d * 86400)]);
        out(['days' => $d, 'eligible' => (int)$c->fetchColumn()]);
    }
    if ($r === 'purge' && $m === 'POST') {             // eliminação por prazo (LGPD: guarda só pelo tempo necessário)
        $u = need(['admin', 'dpo']); $d = max(30, min(3650, (int)($b['days'] ?? 365))); $cut = gmdate('c', time() - $d * 86400);
        $pdo = db(); $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM notes WHERE report_id IN (SELECT id FROM reports WHERE status IN ('Concluída','Arquivada') AND updated < ?)")->execute([$cut]);
        $del = $pdo->prepare("DELETE FROM reports WHERE status IN ('Concluída','Arquivada') AND updated < ?"); $del->execute([$cut]); $n = $del->rowCount();
        $pdo->commit(); audit($u['email'], 'eliminou_denuncias:' . $n, '>' . $d . 'd', true);
        out(['deleted' => $n]);
    }
    out(['erro' => 'Rota inexistente.'], 404);
}
