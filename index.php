<?php
require_once __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/layout.php';

if (isset($_SESSION['papel']) && utilizador()) {
    redirect($_SESSION['papel'] === 'admin' ? '/admin/painel.php' : '/aluno/painel.php');
}

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    $ip  = $_SERVER['REMOTE_ADDR'] ?? '';
    $id  = trim($_POST['utilizador'] ?? '');
    $pw  = (string) ($_POST['senha'] ?? '');
    $pdo = db();

    $n = $pdo->prepare("SELECT COUNT(*) FROM tentativas_login WHERE ip = ? AND tipo = 'login' AND criado_em > NOW() - INTERVAL 10 MINUTE");
    $n->execute([$ip]);
    if ((int) $n->fetchColumn() >= 8) {
        $erro = __('Demasiadas tentativas falhadas. Aguarde 10 minutos e tente novamente.');
    } else {
        $papel = null; $reg = null;
        $st = $pdo->prepare('SELECT * FROM administradores WHERE usuario = ?'); $st->execute([$id]);
        if (($reg = $st->fetch()) && password_verify($pw, $reg['senha_hash'])) $papel = 'admin';
        if (!$papel) {
            $st = $pdo->prepare('SELECT * FROM estudantes WHERE numero = ?'); $st->execute([$id]);
            if (($reg = $st->fetch()) && password_verify($pw, $reg['senha_hash'])) $papel = 'estudante';
        }
        if ($papel === 'admin' && !empty($reg['totp_ativo'])) {
            session_regenerate_id(true);
            $_SESSION = ['p2fa' => (int) $reg['id'], 'p2fa_t' => time()];
            redirect('/dois_passos.php');
        }
        if ($papel) {
            session_regenerate_id(true);
            $_SESSION = ['papel' => $papel, 'uid' => (int) $reg['id'], 'ult' => time()];
            registar('Início de sessão', '', $papel, (int) $reg['id'], $reg['nome']);
            $pdo->prepare("DELETE FROM tentativas_login WHERE ip = ? AND tipo = 'login'")->execute([$ip]);
            redirect($papel === 'admin' ? '/admin/painel.php' : '/aluno/painel.php');
        }
        $pdo->prepare('INSERT INTO tentativas_login (ip) VALUES (?)')->execute([$ip]);
        $erro = __('Número de utilizador ou senha incorrectos.');
    }
}
topo(__('Entrar'));
?>
<div class="login-pag">
  <div class="login-bg" aria-hidden="true"><span class="folha" style="--l:5%;--s:30px;--d:16s;--a:0s;--c:#0d8fd1;--o:0.5;--dx:40px;--r:20deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:14%;--s:22px;--d:19s;--a:-6s;--c:#f6c105;--o:0.85;--dx:-30px;--r:-30deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:25%;--s:34px;--d:22s;--a:-12s;--c:#0a7ab8;--o:0.4;--dx:50px;--r:45deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:37%;--s:20px;--d:15s;--a:-3s;--c:#f6c105;--o:0.8;--dx:-40px;--r:10deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:49%;--s:28px;--d:20s;--a:-9s;--c:#0d8fd1;--o:0.45;--dx:30px;--r:-20deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:61%;--s:36px;--d:24s;--a:-15s;--c:#f6c105;--o:0.7;--dx:-50px;--r:35deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:72%;--s:24px;--d:17s;--a:-5s;--c:#0a7ab8;--o:0.4;--dx:40px;--r:-45deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:83%;--s:30px;--d:21s;--a:-11s;--c:#0d8fd1;--o:0.5;--dx:-30px;--r:25deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:92%;--s:26px;--d:18s;--a:-8s;--c:#f6c105;--o:0.8;--dx:35px;--r:0deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span><span class="folha" style="--l:44%;--s:18px;--d:26s;--a:-18s;--c:#7fd0f5;--o:0.7;--dx:-35px;--r:50deg"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 1.5C20.5 6 22.5 16 12 22.5 1.5 16 3.5 6 12 1.5Z"/><path d="M12 5v17" stroke="#fff" stroke-opacity=".6" stroke-width=".9" fill="none"/></svg></span></div>
  <div class="login-card">
    <div class="logo-wrap"><img class="logo-login" src="<?= url('/assets/logo.png') ?>" alt="<?= e(INSTITUICAO) ?>"></div>
    <h1><?= e(__('Sistema de Credenciais de Estágio')) ?></h1>
    <p class="info"><?= e(__('Peça a sua credencial de estágio e acompanhe a resposta da secretaria, sem filas.')) ?></p>
    <form method="post">
        <?php if (isset($_GET['expirada'])): ?><div class="aviso info" role="alert"><?= e(__('A sessão expirou por inactividade. Entre de novo.')) ?></div><?php endif; ?>
        <?php if (isset($_GET['restaurado'])): ?><div class="aviso ok" role="status"><?= e(__('Cópia de segurança restaurada. Entre de novo.')) ?></div><?php endif; ?>
        <?php if ($erro): ?><div class="aviso erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
        <?= csrf_field() ?>
        <div class="campos">
          <div><label for="u"><?= e(__('Número de estudante ou utilizador')) ?></label><input id="u" name="utilizador" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false"></div>
          <div class="campo-senha"><label for="s"><?= e(__('Senha')) ?></label><input id="s" name="senha" type="password" required autocomplete="current-password">
            <button type="button" class="ver-senha" data-ver-senha="s" aria-pressed="false" aria-label="<?= e(__('Mostrar senha')) ?>" data-mostrar="<?= e(__('Mostrar senha')) ?>" data-ocultar="<?= e(__('Ocultar senha')) ?>">
              <svg class="on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1.5 12S5.5 5 12 5s10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10.5 7 10.5 7a17 17 0 0 1-3.2 3.9M6.6 6.7A17 17 0 0 0 1.5 12S5.5 19 12 19a9.7 9.7 0 0 0 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button></div>
        </div>
        <div class="login-ac"><button class="btn" type="submit"><?= e(__('Entrar')) ?></button><a href="<?= url('/esqueci.php') ?>"><?= e(__('Esqueceu a senha?')) ?></a></div>
      </form>
    <p class="login-fim"><strong><?= date('Y') ?> | <?= e(INSTITUICAO) ?></strong><small>© <?= APP_NOME ?></small></p>
  </div>
</div>
<?php rodape();
