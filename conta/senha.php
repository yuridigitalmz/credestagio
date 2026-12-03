<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
$admin = ($_SESSION['papel'] ?? '') === 'admin';
$u = exigir($admin ? 'admin' : 'estudante');
$tabela = $admin ? 'administradores' : 'estudantes';
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_exigir();
    if ($admin && ($_POST['acao'] ?? '') === 'email') {
        $em = mb_substr(trim($_POST['email'] ?? ''), 0, 120);
        if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) flash('E-mail inválido.', 'erro');
        else { db()->prepare('UPDATE administradores SET email = ? WHERE id = ?')->execute([$em ?: null, $u['id']]); registar('E-mail de avisos actualizado'); flash('E-mail guardado.'); }
        redirect('/conta/senha.php');
    }
    $atual = (string) ($_POST['atual'] ?? ''); $nova = (string) ($_POST['nova'] ?? ''); $conf = (string) ($_POST['conf'] ?? '');
    $hash = consulta("SELECT senha_hash FROM $tabela WHERE id = ?", [$u['id']])[0]['senha_hash'] ?? '';
    if (!password_verify($atual, $hash)) $erro = __('A senha actual está incorrecta.');
    elseif (mb_strlen($nova) < 8) $erro = __('A nova senha deve ter pelo menos 8 caracteres.');
    elseif ($nova === $atual) $erro = __('A nova senha deve ser diferente da actual.');
    elseif ($nova !== $conf) $erro = __('A confirmação não coincide com a nova senha.');
    else {
        db()->prepare("UPDATE $tabela SET senha_hash = ?, trocar_senha = 0 WHERE id = ?")->execute([password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
        registar('Senha alterada');
        session_regenerate_id(true);
        flash(__('Senha alterada com sucesso.'));
        redirect('/conta/senha.php');
    }
}
topo($admin ? 'A minha conta' : __('Alterar senha'), $u, $admin ? nav_admin($u) : nav_aluno(), 's');
?>
<h1><?= $admin ? 'A minha conta' : e(__('Alterar senha')) ?></h1>
<section class="card limite"><h2><?= e(__('Alterar senha')) ?></h2><p class="sub"><?= e(__('Escolha uma senha com pelo menos 8 caracteres que só você conheça.')) ?></p>
<form method="post" autocomplete="off"><?= csrf_field() ?>
  <?php if ($erro): ?><div class="aviso erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
  <div class="campos">
    <div class="full"><label for="a"><?= e(__('Senha actual')) ?></label><input id="a" name="atual" type="password" required autocomplete="current-password"></div>
    <div class="full"><label for="n"><?= e(__('Nova senha')) ?></label><input id="n" name="nova" type="password" required minlength="8" autocomplete="new-password"></div>
    <div class="full"><label for="c"><?= e(__('Confirmar nova senha')) ?></label><input id="c" name="conf" type="password" required minlength="8" autocomplete="new-password"></div>
  </div>
  <button class="btn" type="submit"><?= e(__('Guardar nova senha')) ?></button>
</form></section>
<?php if ($admin): ?>
<section class="card limite"><h2>E-mail para avisos</h2><p class="sub">Recebe aqui um aviso quando chega um pedido de credencial<?= $u['departamento_id'] ? ' do seu departamento' : '' ?>.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="acao" value="email">
  <div class="campos"><div class="full"><label for="em">E-mail</label><input id="em" name="email" type="email" maxlength="120" value="<?= e($u['email'] ?? '') ?>"></div></div>
  <button class="btn" type="submit">Guardar e-mail</button></form></section>
<section class="card limite"><h2>Autenticação em dois passos</h2>
  <p class="sub"><?= $u['totp_ativo'] ? 'Activa: além da senha, o início de sessão pede um código da aplicação do telemóvel.' : 'Desactivada. Recomendamos activar: protege a conta mesmo que a senha seja descoberta.' ?></p>
  <a class="btn <?= $u['totp_ativo'] ? 'sec' : '' ?>" href="<?= url('/conta/dois_passos.php') ?>"><?= $u['totp_ativo'] ? 'Gerir dois passos' : 'Activar dois passos' ?></a></section>
<?php endif; rodape();
