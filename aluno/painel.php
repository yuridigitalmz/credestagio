<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
require_once __DIR__ . '/../inc/elegibilidade.php';
require_once __DIR__ . '/../inc/notificar.php';
$u = exigir('estudante'); $pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'lidas') {
    csrf_exigir();
    $pdo->prepare('UPDATE notificacoes SET lida = 1 WHERE estudante_id = ?')->execute([$u['id']]);
    redirect('/aluno/painel.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar') {
    csrf_exigir();
    $st = $pdo->prepare("DELETE FROM pedidos WHERE id = ? AND estudante_id = ? AND estado = 'Pendente'");
    $st->execute([(int) ($_POST['id'] ?? 0), $u['id']]);
    if ($st->rowCount()) { registar('Pedido cancelado pelo estudante', '#' . (int) $_POST['id']); flash(__('Pedido cancelado. Pode fazer um novo quando quiser.')); }
    redirect('/aluno/painel.php');
}

$el = elegibilidade($u); $elegivel = $el['elegivel']; $motivos = $el['motivos'];
$temPendente = (int) consulta("SELECT COUNT(*) n FROM pedidos WHERE estudante_id = ? AND estado = 'Pendente'", [$u['id']])[0]['n'] > 0;

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'enviar') {
    csrf_exigir();
    $local = trim($_POST['local'] ?? ''); $sector = trim($_POST['sector'] ?? '');
    $periodo = (int) ($_POST['periodo'] ?? 0); $inicio = (string) ($_POST['inicio'] ?? '');
    $d = DateTime::createFromFormat('Y-m-d', $inicio);

    if ($local === '' || mb_strlen($local) > 180) $erros[] = __('Indique o local de estágio (máximo 180 caracteres).');
    if (mb_strlen($sector) > 180) $erros[] = __('O sector tem no máximo 180 caracteres.');
    if ($periodo < 3 || $periodo > 6) $erros[] = __('Escolha um período entre 3 e 6 meses.');
    if (!$d || $d->format('Y-m-d') !== $inicio || $inicio < date('Y-m-d')) $erros[] = __('Indique uma data de início válida, a partir de hoje.');
    if ($temPendente) $erros[] = __('Já tem um pedido a aguardar análise.');

    if (!$erros) {
        // o motivo guardado na base de dados fica sempre em português (a secretaria trabalha em português)
        $motivoPt = mb_substr(implode(' ', elegibilidade($u, 'pt')['motivos']), 0, 250);
        $pdo->prepare('INSERT INTO pedidos (estudante_id, local_estagio, sector, meses, data_inicio, estado, motivo) VALUES (?,?,?,?,?,?,?)')
            ->execute([$u['id'], $local, $sector ?: null, $periodo, $inicio, $elegivel ? 'Pendente' : 'Rejeitado', $elegivel ? null : $motivoPt]);
        if ($elegivel) avisar_novo_pedido($u, $local);
        registar($elegivel ? 'Pedido de credencial enviado' : 'Pedido de credencial rejeitado automaticamente', $local);
        $elegivel ? flash(__('Pedido enviado. A secretaria vai analisá-lo e a resposta aparece nesta página.'))
                  : flash(__('O pedido foi registado, mas não cumpre os requisitos. Veja o motivo no histórico.'), 'erro');
        redirect('/aluno/painel.php');
    }
}

$historico = consulta('SELECT * FROM pedidos WHERE estudante_id = ? ORDER BY criado_em DESC', [$u['id']]);
$notifs = consulta('SELECT * FROM notificacoes WHERE estudante_id = ? AND lida = 0 ORDER BY criado_em DESC', [$u['id']]);
$falta = array_keys(array_filter([__('pai') => $u['nome_pai'], __('mãe') => $u['nome_mae'], __('BI') => $u['bi'], __('emissão do BI') => $u['bi_emissao'], __('contacto') => $u['contacto']], fn($v) => !$v));

topo(__('O meu painel'), $u, nav_aluno(), 'p');
?>
<h1><?= e(__('Olá, %s', explode(' ', $u['nome'])[0])) ?></h1>
<p class="sub"><?= e($u['curso']) ?> · <?= e(__('%d.º ano', $u['ano'])) ?> · <?= e(__('Regime')) ?> <?= e(__($u['regime'])) ?> · <?= e(__('Nº')) ?> <?= e($u['numero']) ?></p>

<?php if ($notifs): ?>
<section class="card" aria-labelledby="tn"><h2 id="tn"><?= e(__('Novidades')) ?></h2>
  <?php foreach ($notifs as $n): ?><div class="notif"><?= e($n['mensagem']) ?><br><small><?= date('d/m/Y H:i', strtotime($n['criado_em'])) ?></small></div><?php endforeach; ?>
  <form method="post" class="mt"><?= csrf_field() ?><input type="hidden" name="acao" value="lidas"><button class="btn sec peq"><?= e(__('Marcar como lidas')) ?></button></form>
</section>
<?php endif; ?>
<?php if ($falta): ?><div class="aviso info"><?= e(__('Faltam dados pessoais no seu registo (%s). A credencial sairia com campos em branco: peça à secretaria para os completar.', implode(', ', $falta))) ?></div><?php endif; ?>

<div class="grid">
  <div class="stat"><b><?= e(__('%d.º', $u['ano'])) ?></b><span><?= e(__('Ano de frequência')) ?></span></div>
  <div class="stat"><b><span class="tag <?= $u['financeiro'] === 'Regularizada' ? 'Regularizada' : 'Divida' ?>"><?= e(__($u['financeiro'])) ?></span></b><span><?= e(__('Situação financeira')) ?></span></div>
  <div class="stat"><b><?= count($historico) ?></b><span><?= e(__('Pedidos feitos')) ?></span></div>
</div>

<section class="card" aria-labelledby="t1">
  <h2 id="t1"><?= e(__('Pedir credencial de estágio')) ?></h2>
  <?php if (!$elegivel): ?>
    <div class="aviso erro"><strong><?= e(__('Ainda não cumpre os requisitos:')) ?></strong><ul><?php foreach ($motivos as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
    <?php if ($el['pendentes']): ?><details><summary><?= e(__('Ver cadeiras por aprovar')) ?></summary><ul><?php foreach ($el['pendentes'] as $c): ?><li><?= e(__('%d.º ano — %s', $c['ano'], $c['nome'])) ?> (<?= $c['nota'] === null ? e(__('sem nota')) : e(__('nota %s', $c['nota'])) ?>)</li><?php endforeach; ?></ul></details><?php endif; ?></div>
  <?php elseif ($temPendente): ?>
    <div class="aviso info"><?= e(__('Tem um pedido a aguardar análise. Só pode fazer outro depois da resposta.')) ?></div>
  <?php endif; ?>
  <?php if ($erros): ?><div class="aviso erro" role="alert"><ul><?php foreach ($erros as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="acao" value="enviar">
    <div class="campos">
      <div class="full"><label for="local"><?= e(__('Local de estágio')) ?></label><input id="local" name="local" maxlength="180" required value="<?= e($_POST['local'] ?? '') ?>" placeholder="<?= e(__('Ex.: Instituto Nacional de Estatística, Delegação da Beira')) ?>"></div>
      <div class="full"><label for="sector"><?= e(__('Sector ou núcleo (opcional)')) ?></label><input id="sector" name="sector" maxlength="180" value="<?= e($_POST['sector'] ?? '') ?>"></div>
      <div><label for="periodo"><?= e(__('Duração')) ?></label>
        <select id="periodo" name="periodo"><?php for ($i = 3; $i <= 6; $i++): ?><option value="<?= $i ?>" <?= (int) ($_POST['periodo'] ?? 3) === $i ? 'selected' : '' ?>><?= e(__('%d meses', $i)) ?></option><?php endfor; ?></select></div>
      <div><label for="inicio"><?= e(__('Data de início prevista')) ?></label><input id="inicio" name="inicio" type="date" min="<?= date('Y-m-d') ?>" required value="<?= e($_POST['inicio'] ?? '') ?>"></div>
    </div>
    <button class="btn" type="submit"><?= e(__('Enviar pedido')) ?></button>
  </form>
</section>

<section class="card" aria-labelledby="t2">
  <h2 id="t2"><?= e(__('Os meus pedidos')) ?></h2>
  <?php if (!$historico): ?><p class="sub"><?= e(__('Ainda não fez nenhum pedido.')) ?></p><?php else: ?>
  <div class="tabela"><table>
    <tr><th><?= e(__('Data')) ?></th><th><?= e(__('Local')) ?></th><th><?= e(__('Duração')) ?></th><th><?= e(__('Estado')) ?></th><th><?= e(__('Detalhe')) ?></th></tr>
    <?php foreach ($historico as $p): ?>
      <tr>
        <td><?= data_pt($p['criado_em']) ?></td>
        <td><?= e($p['local_estagio']) ?><?= $p['sector'] ? '<br><small>' . e($p['sector']) . '</small>' : '' ?></td>
        <td><?= e(__('%d meses', $p['meses'])) ?></td>
        <td><span class="tag <?= e($p['estado']) ?>"><?= e(__($p['estado'])) ?></span></td>
        <td><?php if ($p['estado'] === 'Aprovado'): ?><?php if (expirada($p)): ?><span class="tag Pendente"><?= e(__('Expirada')) ?></span> <?= e(__('Faça um novo pedido.')) ?><?php else: ?><a class="btn peq" href="<?= url('/aluno/credencial.php?id=' . (int) $p['id']) ?>"><?= e(__('Ver e imprimir')) ?></a><?php if (validade_ate($p)): ?><br><small><?= e(__('Válida até %s', validade_ate($p))) ?></small><?php endif; ?><?php endif; ?>
            <?php elseif ($p['estado'] === 'Pendente'): ?><?= e(__('A aguardar análise')) ?>
            <form method="post" class="mt" data-confirm="<?= e(__('Cancelar este pedido?')) ?>"><?= csrf_field() ?><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn sec peq"><?= e(__('Cancelar pedido')) ?></button></form>
            <?php elseif ($p['estado'] === 'Revogado'): ?><?= e(__('Anulada: %s', $p['revogado_motivo'])) ?>
            <?php else: ?><?= e($p['motivo']) ?><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</section>
<?php rodape();
