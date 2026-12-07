<?php
/** Cópia de segurança e restauro em SQL (sem precisar do mysqldump) */

/** Tabelas incluídas nas cópias e as únicas que o restauro aceita tocar */
function tabelas_permitidas(): array {
    return ['departamentos', 'cursos', 'administradores', 'estudantes', 'pedidos', 'ligacoes', 'disciplinas', 'notas', 'notificacoes', 'reset_tokens', 'emails_log', 'registo', 'verificacoes'];
}

function dump_sql(PDO $pdo, callable $out): void {
    $out('-- CredEstágio esquema ' . ESQUEMA_VERSAO . ' — cópia de segurança de ' . date('d/m/Y H:i') . "\n-- Importe numa base de dados vazia (phpMyAdmin > Importar) ou use «Restaurar» no painel.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    foreach (tabelas_permitidas() as $t) {
        $out("DROP TABLE IF EXISTS `$t`;\n" . $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1] . ";\n\n");
        foreach ($pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM) as $r) {
            $out("INSERT INTO `$t` VALUES (" . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r)) . ");\n");
        }
        $out("\n");
    }
    $out("SET FOREIGN_KEY_CHECKS=1;\n");
}

function exportar_sql(PDO $pdo): never {
    header('Content-Type: application/sql; charset=UTF-8');
    header('Content-Disposition: attachment; filename="credestagio_backup_' . date('Ymd_His') . '.sql"');
    dump_sql($pdo, function (string $s) { echo $s; });
    exit;
}

/** Guarda uma cópia no servidor (pasta backups/, inacessível pela web) antes de um restauro; mantém as 5 mais recentes */
function copia_automatica(PDO $pdo): string {
    $dir = __DIR__ . '/../backups/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $nome = 'pre_restauro_' . date('Ymd_His') . '.sql';
    $h = fopen($dir . $nome, 'w');
    dump_sql($pdo, function (string $s) use ($h) { fwrite($h, $s); });
    fclose($h);
    $fs = glob($dir . 'pre_restauro_*.sql') ?: []; sort($fs);
    while (count($fs) > 5) @unlink(array_shift($fs));
    return $nome;
}
function copias_automaticas(): array {
    $fs = glob(__DIR__ . '/../backups/pre_restauro_*.sql') ?: []; rsort($fs);
    return array_map('basename', $fs);
}

/**
 * Lê um ficheiro de cópia e valida TODAS as instruções contra uma lista fechada (nada é executado aqui).
 * Devolve [instruções, erro|null].
 */
function analisar_sql(string $sql): array {
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    if (!preg_match('/^-- CredEstágio esquema (\d+)/u', $sql, $m)) return [[], 'Este ficheiro não é uma cópia de segurança do CredEstágio.'];
    if ((int) $m[1] !== ESQUEMA_VERSAO) return [[], 'Esta cópia é de outra versão do sistema (esquema ' . (int) $m[1] . '; o actual é o ' . ESQUEMA_VERSAO . ').'];

    $stmts = []; $buf = ''; $n = strlen($sql); $i = 0; $str = false;
    while ($i < $n) {
        $c = $sql[$i];
        if ($str) {
            $buf .= $c;
            if ($c === '\\') { $buf .= $sql[$i + 1] ?? ''; $i += 2; continue; }
            if ($c === "'") { if (($sql[$i + 1] ?? '') === "'") { $buf .= "'"; $i += 2; continue; } $str = false; }
            $i++; continue;
        }
        if (trim($buf) === '' && $c === '-' && ($sql[$i + 1] ?? '') === '-') { $e = strpos($sql, "\n", $i); $i = $e === false ? $n : $e + 1; $buf = ''; continue; }
        if ($c === "'") { $str = true; $buf .= $c; $i++; continue; }
        if ($c === ';') { if (trim($buf) !== '') $stmts[] = trim($buf); $buf = ''; $i++; continue; }
        $buf .= $c; $i++;
    }
    if (trim($buf) !== '' || $str) return [[], 'O ficheiro está incompleto ou danificado.'];

    $perm = tabelas_permitidas(); $criadas = [];
    foreach ($stmts as $k => $s) {
        $ok = false;
        if (preg_match('/^SET NAMES utf8mb4$/i', $s) || preg_match('/^SET FOREIGN_KEY_CHECKS=[01]$/i', $s)) $ok = true;
        elseif (preg_match('/^DROP TABLE IF EXISTS `(\w+)`$/', $s, $m)) $ok = in_array($m[1], $perm, true);
        elseif (preg_match('/^CREATE TABLE `(\w+)` \(/', $s, $m) && preg_match('/\) ENGINE=\w+[^;]*$/s', $s)) { $ok = in_array($m[1], $perm, true); $criadas[] = $m[1]; }
        elseif (preg_match('/^INSERT INTO `(\w+)` VALUES /', $s, $m) && in_array($m[1], $perm, true)) {
            $resto = preg_replace("/'(?:[^'\\\\]|\\\\.|'')*'/s", 'S', $s);
            $ok = (bool) preg_match('/^INSERT INTO `\w+` VALUES \((?:\s*(?:S|NULL|-?\d+(?:\.\d+)?)\s*,?)*\)$/', $resto);
        }
        if (!$ok) return [[], 'Instrução não permitida na cópia (n.º ' . ($k + 1) . '): ' . mb_substr(preg_replace('/\s+/', ' ', $s), 0, 60) . '…'];
    }
    if (array_diff($perm, $criadas)) return [[], 'Cópia incompleta: faltam as tabelas ' . implode(', ', array_diff($perm, $criadas)) . '.'];
    return [$stmts, null];
}

function restaurar_sql(PDO $pdo, array $stmts): void {
    try { foreach ($stmts as $s) $pdo->exec($s); }
    finally { try { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); } catch (Throwable) {} }
}

/** Repõe assinaturas e carimbos a partir do .zip da cópia; só aceita nomes e imagens válidos */
function restaurar_uploads(string $zipTmp): array {
    $z = new ZipArchive();
    if ($z->open($zipTmp) !== true) return [0, 0];
    $pdo = db(); $ok = 0; $ign = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $nome = $z->getNameIndex($i); $dados = $z->getFromIndex($i);
        if (preg_match('/^(ass|car)_(\d+)_[a-f0-9]{16}\.(png|jpg)$/', $nome, $m) && $dados !== false && strlen($dados) <= 1048576 && @getimagesizefromstring($dados)) {
            imagens_guardar($pdo, (int) $m[2], $m[1] === 'car' ? 'carimbo' : 'assinatura', $m[3] === 'png' ? 'image/png' : 'image/jpeg', $dados);
            $pdo->prepare('UPDATE departamentos SET ' . ($m[1] === 'car' ? 'carimbo' : 'assinatura') . " = 'db' WHERE id = ?")->execute([(int) $m[2]]);
            $ok++;
        } elseif (substr($nome, -1) !== '/') $ign++;
    }
    $z->close();
    return [$ok, $ign];
}

function exportar_uploads(): never {
    $pdo = db(); imagens_tabela($pdo);
    $tmp = tempnam(sys_get_temp_dir(), 'ce'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    foreach ($pdo->query('SELECT departamento_id, tipo, mime, dados FROM imagens') as $r) {
        $pref = $r['tipo'] === 'carimbo' ? 'car' : 'ass';
        $z->addFromString($pref . '_' . (int) $r['departamento_id'] . '_' . substr(md5($r['departamento_id'] . $r['tipo']), 0, 16) . ($r['mime'] === 'image/png' ? '.png' : '.jpg'), $r['dados']);
    }
    if (!$z->count()) $z->addFromString('LEIAME.txt', 'Sem assinaturas nem carimbos carregados.');
    $z->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="credestagio_assinaturas_' . date('Ymd_His') . '.zip"');
    readfile($tmp); @unlink($tmp); exit;
}
