<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
$u = exigir('admin'); $pdo = db(); $dep = escopo($u);
$pasta = __DIR__ . '/../uploads/assinaturas/';
const IMAGENS = ['assinatura' => ['ass', 'assinatura'], 'carimbo' => ['car', 'carimbo']];

/** Valida e guarda uma imagem PNG/JPG. Devolve [nomeNovo|null, erro|null]; null sem erro = nada enviado */
function guardar_imagem(array $f, int $id, string $pref, string $pasta): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Falha no envio da imagem.'];
    if ($f['size'] > 1048576) return [null, 'Cada imagem pode ter no máximo 1 MB.'];
    $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg'][(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'])] ?? null;
    if (!$ext || !@getimagesize($f['tmp_name'])) return [null, 'Envie uma imagem PNG ou JPG válida.'];
    if (!is_dir($pasta)) @mkdir($pasta, 0775, true);
    $nome = $pref . '_' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($f['tmp_name'], $pasta . $nome) ? [$nome, null] : [null, 'Não foi possível guardar a imagem (verifique as permissões de uploads/).'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $id = (int) ($_POST['id'] ?? 0);
    $d = consulta('SELECT * FROM departamentos WHERE id = ?', [$id])[0] ?? null;
    if (!$d || ($dep !== null && $dep !== $id)) { http_response_code(403); exit('Sem permissão para este departamento.'); }
    $acao = $_POST['acao'] ?? 'guardar';

    if ($acao === 'cursos_chefes') {
        $permit = array_map('intval', array_column(consulta('SELECT id FROM cursos WHERE departamento_id = ?', [$id]), 'id'));
        $linhas = []; $erro = null;
        foreach (($_POST['curso'] ?? []) as $cid => $v) {
            $cid = (int) $cid; if (!in_array($cid, $permit, true) || !is_array($v)) continue;
            $nm = mb_substr(trim((string) ($v['nome'] ?? '')), 0, 120); $tl = mb_substr(trim((string) ($v['telefone'] ?? '')), 0, 30); $ml = mb_substr(trim((string) ($v['email'] ?? '')), 0, 120);
            if (!telefone_valido($tl)) $erro ??= 'Telefone inválido (use algarismos, espaços, + e -).';
            if ($ml !== '' && !filter_var($ml, FILTER_VALIDATE_EMAIL)) $erro ??= 'E-mail inválido.';
            $linhas[$cid] = [$nm ?: null, $tl ?: null, $ml ?: null];
        }
        if ($erro) flash($erro, 'erro');
        else {
            foreach ($linhas as $cid => $l) $pdo->prepare('UPDATE cursos SET chefe_nome = ?, chefe_telefone = ?, chefe_email = ? WHERE id = ?')->execute([...$l, $cid]);
            registar('Contactos dos chefes de curso actualizados', $d['nome']);
            flash('Contactos dos chefes de curso guardados.');
        }
    } elseif (preg_match('/^remover_(assinatura|carimbo)$/', $acao, $m)) {
        $col = $m[1];
        if ($d[$col]) @unlink($pasta . basename($d[$col]));
        $pdo->prepare("UPDATE departamentos SET $col = NULL WHERE id = ?")->execute([$id]);
        registar(ucfirst($col) . ' removido', $d['nome']);
        flash(ucfirst($col) . ' removido.');
    } else {
        $novos = []; $erro = null;
        foreach (IMAGENS as $col => [$pref]) {
            [$n, $e] = guardar_imagem($_FILES[$col] ?? [], $id, $pref, $pasta);
            if ($e) { $erro = $e; break; }
            if ($n) $novos[$col] = $n;
        }
        $tel = mb_substr(trim((string) ($_POST['chefe_telefone'] ?? '')), 0, 30); $mail = mb_substr(trim((string) ($_POST['chefe_email'] ?? '')), 0, 120);
        if (!telefone_valido($tel)) $erro ??= 'Telefone inválido (use algarismos, espaços, + e -).';
        if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) $erro ??= 'E-mail inválido.';
        if ($erro) {
            foreach ($novos as $n) @unlink($pasta . $n);
            flash($erro, 'erro');
        } else {
            $pdo->prepare('UPDATE departamentos SET chefe_nome = ?, chefe_telefone = ?, chefe_email = ? WHERE id = ?')->execute([mb_substr(trim($_POST['chefe_nome'] ?? ''), 0, 120) ?: null, $tel ?: null, $mail ?: null, $id]);
            foreach ($novos as $col => $n) {
                $pdo->prepare("UPDATE departamentos SET $col = ? WHERE id = ?")->execute([$n, $id]);
                if ($d[$col]) @unlink($pasta . basename($d[$col]));
            }
            registar('Assinatura/carimbo/chefe actualizados', $d['nome']);
            flash('Dados guardados. Use as pré-visualizações para ver o resultado na credencial e na página de verificação.');
        }
    }
    redirect('/admin/assinaturas.php');
}
$deps = consulta('SELECT * FROM departamentos' . ($dep ? ' WHERE id = ?' : '') . ' ORDER BY nome', $dep ? [$dep] : []);

topo('Assinaturas e contactos', $u, nav_admin($u), 'a');
?>
<h1>Assinaturas, carimbos e contactos</h1>
<p class="sub">As imagens aparecem em todas as credenciais do departamento (PNG com fundo transparente é o ideal; até 1 MB cada). Os <strong>telefones</strong> dos chefes aparecem na página aberta pelo código QR, para a empresa confirmar o estágio.</p>
<?php foreach ($deps as $d): $i = (int) $d['id']; $cursosD = consulta('SELECT * FROM cursos WHERE departamento_id = ? ORDER BY nome', [$i]); ?>
<section class="card"><h2><?= e($d['nome']) ?></h2>
  <div class="duas">
  <?php foreach (['assinatura' => 'Assinatura', 'carimbo' => 'Carimbo'] as $col => $rot): ?>
    <div>
      <h3><?= $rot ?></h3>
      <?php if ($d[$col]): ?>
        <div class="ass-prev"><img src="<?= url('/assinatura.php?id=' . $i . ($col === 'carimbo' ? '&amp;t=c' : '')) ?>" alt="<?= $rot ?> actual"></div>
        <form method="post" data-confirm="Remover este ficheiro?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i ?>"><input type="hidden" name="acao" value="remover_<?= $col ?>"><button class="btn sec peq">Remover <?= strtolower($rot) ?></button></form>
      <?php else: ?><p class="aviso info">Ainda sem <?= strtolower($rot) ?>.</p><?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <form method="post" enctype="multipart/form-data" class="mt"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i ?>">
    <div class="campos">
      <div class="full"><label for="cn<?= $i ?>">Nome do chefe de departamento</label><input id="cn<?= $i ?>" name="chefe_nome" maxlength="120" value="<?= e($d['chefe_nome']) ?>"></div>
      <div><label for="ct<?= $i ?>">Telefone do chefe de departamento</label><input id="ct<?= $i ?>" name="chefe_telefone" type="tel" maxlength="30" placeholder="+258 84 000 0000" value="<?= e($d['chefe_telefone']) ?>"></div>
      <div><label for="ce<?= $i ?>">E-mail do chefe de departamento (opcional)</label><input id="ce<?= $i ?>" name="chefe_email" type="email" maxlength="120" value="<?= e($d['chefe_email']) ?>"></div>
      <div><label for="as<?= $i ?>">Nova assinatura (PNG ou JPG)</label><input id="as<?= $i ?>" type="file" name="assinatura" accept="image/png,image/jpeg"></div>
      <div><label for="ca<?= $i ?>">Novo carimbo (PNG ou JPG)</label><input id="ca<?= $i ?>" type="file" name="carimbo" accept="image/png,image/jpeg"></div>
    </div>
    <button class="btn" type="submit">Guardar</button>
    <a class="btn sec" href="<?= url('/admin/previa.php?dep=' . $i) ?>">Pré-visualizar credencial</a>
    <a class="btn sec" href="<?= url('/admin/previa_verificacao.php?dep=' . $i) ?>">Pré-visualizar página de verificação</a>
  </form>
  <h3 class="mt">Chefes de curso</h3>
  <p class="sub">Contactos mostrados à empresa, na página de verificação, para cada curso deste departamento.</p>
  <?php if (!$cursosD): ?><p class="aviso info">Este departamento ainda não tem cursos.</p><?php else: ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $i ?>"><input type="hidden" name="acao" value="cursos_chefes">
    <div class="tabela"><table><tr><th>Curso</th><th>Nome do chefe</th><th>Telefone</th><th>E-mail (opcional)</th></tr>
    <?php foreach ($cursosD as $c): $ci = (int) $c['id']; ?>
      <tr><td><?= e($c['nome']) ?></td>
        <td><label class="sr-only" for="cc<?= $ci ?>n">Nome do chefe do curso <?= e($c['nome']) ?></label><input id="cc<?= $ci ?>n" name="curso[<?= $ci ?>][nome]" maxlength="120" value="<?= e($c['chefe_nome']) ?>"></td>
        <td><label class="sr-only" for="cc<?= $ci ?>t">Telefone do chefe do curso <?= e($c['nome']) ?></label><input id="cc<?= $ci ?>t" name="curso[<?= $ci ?>][telefone]" type="tel" maxlength="30" placeholder="+258 84 000 0000" value="<?= e($c['chefe_telefone']) ?>"></td>
        <td><label class="sr-only" for="cc<?= $ci ?>e">E-mail do chefe do curso <?= e($c['nome']) ?></label><input id="cc<?= $ci ?>e" name="curso[<?= $ci ?>][email]" type="email" maxlength="120" value="<?= e($c['chefe_email']) ?>"></td></tr>
    <?php endforeach; ?></table></div>
    <button class="btn mt" type="submit">Guardar contactos dos chefes de curso</button>
  </form><?php endif; ?>
</section>
<?php endforeach; rodape();
