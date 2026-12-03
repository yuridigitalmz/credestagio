<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
require_once __DIR__ . '/../inc/totp.php';
$u = exigir('admin'); $pdo = db();
$a = consulta('SELECT * FROM administradores WHERE id = ?', [$u['id']])[0];
$codigos = null; $erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'ativar' && !$a['totp_ativo']) {
        $seg = $_SESSION['totp_novo'] ?? '';
        $passo = $seg ? totp_verificar($seg, (string) ($_POST['codigo'] ?? '')) : 0;
        if ($passo) {
            [$claros, $json] = totp_recuperacao_gerar();
            $pdo->prepare('UPDATE administradores SET totp_segredo = ?, totp_ativo = 1, totp_ultimo = ?, totp_recuperacao = ? WHERE id = ?')->execute([$seg, $passo, $json, $u['id']]);
            unset($_SESSION['totp_novo']); $a['totp_ativo'] = 1; $codigos = $claros;
            registar('Dois passos activados');
        } else $erro = 'Código incorrecto. Confirme que a hora do telemóvel está certa e tente de novo.';
    } elseif ($acao === 'desativar' && $a['totp_ativo']) {
        $cod = (string) ($_POST['codigo'] ?? '');
        if (!password_verify((string) ($_POST['senha'] ?? ''), $a['senha_hash'])) $erro = 'Senha incorrecta.';
        elseif (!totp_verificar($a['totp_segredo'], $cod, (int) $a['totp_ultimo']) && totp_recuperacao_usar($a['totp_recuperacao'], $cod) === null) $erro = 'Código incorrecto.';
        else {
            $pdo->prepare('UPDATE administradores SET totp_segredo = NULL, totp_ativo = 0, totp_ultimo = 0, totp_recuperacao = NULL WHERE id = ?')->execute([$u['id']]);
            registar('Dois passos desactivados'); flash('Autenticação em dois passos desactivada.'); redirect('/conta/dois_passos.php');
        }
    }
}
if (!$a['totp_ativo'] && empty($_SESSION['totp_novo'])) $_SESSION['totp_novo'] = totp_novo_segredo();
$seg = $_SESSION['totp_novo'] ?? '';
topo('Dois passos', $u, nav_admin($u), 's');
?>
<h1>Autenticação em dois passos</h1>
<?php if ($erro): ?><div class="aviso erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
<?php if ($codigos): ?>
  <section class="card limite"><h2>Activada</h2>
    <div class="aviso info"><strong>Guarde estes códigos de recuperação num sítio seguro.</strong> Cada um serve uma só vez, se perder o telemóvel. Não voltam a ser mostrados.</div>
    <p><?php foreach ($codigos as $c): ?><code><?= e(substr($c, 0, 5) . '-' . substr($c, 5)) ?></code> <?php endforeach; ?></p>
    <a class="btn" href="<?= url('/conta/senha.php') ?>">Concluir</a></section>
<?php elseif ($a['totp_ativo']): ?>
  <section class="card limite"><h2>Activa</h2><p class="sub">Para desactivar, confirme a senha e um código da aplicação (ou um código de recuperação).</p>
    <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="acao" value="desativar">
      <div class="campos"><div class="full"><label for="s">Senha</label><input id="s" name="senha" type="password" required autocomplete="current-password"></div>
      <div class="full"><label for="c">Código</label><input id="c" name="codigo" required inputmode="numeric" autocomplete="one-time-code"></div></div>
      <button class="btn perigo">Desactivar dois passos</button></form></section>
<?php else: ?>
  <section class="card limite"><h2>Activar</h2>
    <ol><li>Instale no telemóvel uma aplicação de autenticação (Google Authenticator, Microsoft Authenticator, Authy…).</li>
      <li>Leia este código QR na aplicação, ou escreva a chave à mão:</li></ol>
    <div class="verif"><div class="qr" data-qr="<?= e(totp_uri($seg, $u['usuario'] ?? 'conta')) ?>" role="img" aria-label="Código QR para a aplicação de autenticação"></div><p>Chave manual:<br><code><?= e(chunk_split($seg, 4, ' ')) ?></code></p></div>
    <form method="post" autocomplete="off" class="mt"><?= csrf_field() ?><input type="hidden" name="acao" value="ativar">
      <div class="campos"><div class="full"><label for="c">3. Escreva o código de 6 dígitos que a aplicação mostra</label><input id="c" name="codigo" required inputmode="numeric" autocomplete="one-time-code" maxlength="7"></div></div>
      <button class="btn">Confirmar e activar</button></form></section>
<?php endif; rodape(['/assets/qrcode.js', '/assets/qr.js']);
