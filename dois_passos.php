<?php
require_once __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/totp.php';
$id = (int) ($_SESSION['p2fa'] ?? 0);
if (!$id || time() - (int) ($_SESSION['p2fa_t'] ?? 0) > 300) { unset($_SESSION['p2fa'], $_SESSION['p2fa_t']); redirect('/index.php?expirada=1'); }
$a = consulta('SELECT * FROM administradores WHERE id = ?', [$id])[0] ?? null;
if (!$a || !$a['totp_ativo']) redirect('/index.php');
$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $pdo = db();
    if ((int) consulta("SELECT COUNT(*) n FROM tentativas_login WHERE ip = ? AND tipo = '2fa' AND criado_em > NOW() - INTERVAL 10 MINUTE", [$ip])[0]['n'] >= 8) {
        $erro = 'Demasiadas tentativas. Aguarde 10 minutos.';
    } else {
        $cod = (string) ($_POST['codigo'] ?? ''); $ok = false;
        if ($passo = totp_verificar($a['totp_segredo'], $cod, (int) $a['totp_ultimo'])) {
            $pdo->prepare('UPDATE administradores SET totp_ultimo = ? WHERE id = ?')->execute([$passo, $id]); $ok = true;
        } elseif (($novo = totp_recuperacao_usar($a['totp_recuperacao'], $cod)) !== null) {
            $pdo->prepare('UPDATE administradores SET totp_recuperacao = ? WHERE id = ?')->execute([$novo, $id]); $ok = true;
            registar('Entrou com código de recuperação', '', 'admin', $id, $a['nome']);
        }
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION = ['papel' => 'admin', 'uid' => $id, 'ult' => time()];
            registar('Início de sessão (dois passos)', '', 'admin', $id, $a['nome']);
            $pdo->prepare("DELETE FROM tentativas_login WHERE ip = ? AND tipo IN ('login','2fa')")->execute([$ip]);
            redirect('/admin/painel.php');
        }
        $pdo->prepare("INSERT INTO tentativas_login (ip, tipo) VALUES (?, '2fa')")->execute([$ip]);
        $erro = 'Código incorrecto ou já usado.';
    }
}
topo('Verificação em dois passos');
?>
<div class="centro"><section class="card">
  <h1>Verificação em dois passos</h1>
  <p class="sub">Escreva o código de 6 dígitos da aplicação de autenticação, ou um código de recuperação.</p>
  <?php if ($erro): ?><div class="aviso erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <form method="post" autocomplete="off"><?= csrf_field() ?>
    <div class="campos"><div class="full"><label for="c">Código</label><input id="c" name="codigo" required autofocus inputmode="numeric" autocomplete="one-time-code"></div></div>
    <button class="btn" type="submit">Verificar</button>
  </form>
  <p class="mt"><a href="<?= url('/logout.php') ?>">Cancelar</a></p>
</section></div>
<?php rodape();
