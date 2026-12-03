<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
require_once __DIR__ . '/../inc/backup.php';
require_once __DIR__ . '/../inc/totp.php';
$u = exigir('admin'); so_secretaria($u); $pdo = db();
$a = consulta('SELECT * FROM administradores WHERE id = ?', [$u['id']])[0];
$erro = null; $info = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'baixar_auto') {
        $nome = basename((string) ($_POST['ficheiro'] ?? ''));
        $f = __DIR__ . '/../backups/' . $nome;
        if (preg_match('/^pre_restauro_\d{8}_\d{6}\.sql$/', $nome) && is_file($f)) {
            registar('Cópia automática descarregada', $nome);
            header('Content-Type: application/sql; charset=UTF-8'); header('Content-Disposition: attachment; filename="' . $nome . '"'); readfile($f); exit;
        }
        http_response_code(404); exit('Ficheiro não encontrado.');
    }
    if ($acao === 'restaurar_sql' || $acao === 'restaurar_zip') {
        $f = $_FILES['ficheiro'] ?? ['error' => UPLOAD_ERR_NO_FILE];
        if (!password_verify((string) ($_POST['senha'] ?? ''), $a['senha_hash'])) $erro = 'A senha está incorrecta.';
        elseif (strtoupper(trim((string) ($_POST['confirmacao'] ?? ''))) !== 'RESTAURAR') $erro = 'Escreva a palavra RESTAURAR para confirmar.';
        elseif ($a['totp_ativo'] && !totp_verificar($a['totp_segredo'], (string) ($_POST['codigo'] ?? ''), (int) $a['totp_ultimo'])) $erro = 'O código dos dois passos está incorrecto.';
        elseif ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) $erro = 'O ficheiro excede o limite de envio do servidor (upload_max_filesize no php.ini).';
        elseif ($f['error'] !== UPLOAD_ERR_OK) $erro = 'Escolha o ficheiro da cópia de segurança.';
        elseif ($f['size'] > 20 * 1024 * 1024) $erro = 'O ficheiro excede 20 MB.';
        elseif ($acao === 'restaurar_zip') {
            if (!class_exists('ZipArchive')) $erro = 'Este servidor não tem a extensão zip do PHP.';
            else { [$ok, $ign] = restaurar_uploads($f['tmp_name']); registar('Assinaturas e carimbos restaurados', "$ok repostos, $ign ignorados"); $info = "$ok imagem(ns) reposta(s); $ign ficheiro(s) ignorado(s) por não serem imagens válidas do sistema."; }
        } else {
            [$stmts, $err] = analisar_sql((string) file_get_contents($f['tmp_name']));
            if ($err) $erro = $err;
            else {
                $copia = copia_automatica($pdo);
                try {
                    restaurar_sql($pdo, $stmts);
                    registar('Cópia de segurança restaurada', "Ficheiro {$f['name']}; cópia automática: $copia", 'admin', null, $u['nome']);
                    session_unset(); session_destroy();
                    redirect('/index.php?restaurado=1');
                } catch (PDOException $e) {
                    $erro = 'O restauro falhou a meio (' . $e->getMessage() . '). Os dados anteriores estão guardados em backups/' . $copia . ' — descarregue-os abaixo e importe no phpMyAdmin.';
                }
            }
        }
    }
}
$copias = copias_automaticas();
topo('Restaurar cópia de segurança', $u, nav_admin($u), 'g');
?>
<h1>Restaurar cópia de segurança</h1>
<div class="aviso erro"><strong>Atenção:</strong> restaurar <u>substitui todos os dados actuais</u> (estudantes, pedidos, contas, notas…) pelos do ficheiro. Antes disso o sistema guarda automaticamente uma cópia dos dados actuais. Depois do restauro terá de entrar de novo.</div>
<?php if ($erro): ?><div class="aviso erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
<?php if ($info): ?><div class="aviso ok" role="status"><?= e($info) ?></div><?php endif; ?>

<section class="card limite"><h2>Restaurar a base de dados</h2>
<form method="post" enctype="multipart/form-data" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="acao" value="restaurar_sql">
  <div class="campos">
    <div class="full"><label for="f">Ficheiro .sql descarregado em «Registo»</label><input id="f" type="file" name="ficheiro" accept=".sql" required></div>
    <div class="full"><label for="s">A sua senha</label><input id="s" name="senha" type="password" required autocomplete="current-password"></div>
    <?php if ($a['totp_ativo']): ?><div class="full"><label for="c">Código dos dois passos</label><input id="c" name="codigo" required inputmode="numeric" autocomplete="one-time-code"></div><?php endif; ?>
    <div class="full"><label for="k">Escreva RESTAURAR para confirmar</label><input id="k" name="confirmacao" required></div>
  </div>
  <button class="btn perigo">Restaurar e substituir os dados</button>
</form></section>

<?php if (class_exists('ZipArchive')): ?>
<section class="card limite"><h2>Restaurar assinaturas e carimbos</h2><p class="sub">Use o .zip descarregado em «Registo». Só repõe imagens válidas do sistema; não apaga nada.</p>
<form method="post" enctype="multipart/form-data" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="acao" value="restaurar_zip">
  <div class="campos">
    <div class="full"><label for="fz">Ficheiro .zip</label><input id="fz" type="file" name="ficheiro" accept=".zip" required></div>
    <div class="full"><label for="sz">A sua senha</label><input id="sz" name="senha" type="password" required autocomplete="current-password"></div>
    <?php if ($a['totp_ativo']): ?><div class="full"><label for="cz">Código dos dois passos</label><input id="cz" name="codigo" required inputmode="numeric" autocomplete="one-time-code"></div><?php endif; ?>
    <div class="full"><label for="kz">Escreva RESTAURAR para confirmar</label><input id="kz" name="confirmacao" required></div>
  </div>
  <button class="btn sec">Restaurar imagens</button>
</form></section>
<?php endif; ?>

<section class="card"><h2>Cópias automáticas (feitas antes de cada restauro)</h2>
<?php if (!$copias): ?><p class="sub">Ainda não existem.</p><?php else: ?>
<div class="tabela"><table><tr><th>Ficheiro</th><th></th></tr>
<?php foreach ($copias as $c): ?><tr><td><?= e($c) ?></td><td><form method="post"><?= csrf_field() ?><input type="hidden" name="acao" value="baixar_auto"><input type="hidden" name="ficheiro" value="<?= e($c) ?>"><button class="btn sec peq">Descarregar</button></form></td></tr><?php endforeach; ?>
</table></div><?php endif; ?></section>
<?php rodape();
