<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
$u = exigir('estudante');
$st = db()->prepare("SELECT * FROM pedidos WHERE id = ? AND estudante_id = ? AND estado = 'Aprovado'");
$st->execute([(int) ($_GET['id'] ?? 0), $u['id']]);
$p = $st->fetch();
if (!$p) { http_response_code(404); exit('Credencial não encontrada.'); }
if (empty($p['codigo'])) { $p['codigo'] = bin2hex(random_bytes(8)); db()->prepare('UPDATE pedidos SET codigo = ? WHERE id = ?')->execute([$p['codigo'], $p['id']]); }
$vurl = site_url('/verificar.php?c=' . $p['codigo']);
require_once __DIR__ . '/../inc/credencial_view.php';
if (expirada($p)) {
    topo(__('Credencial expirada'));
    echo '<div class="centro"><section class="card"><h1>' . e(__('Credencial expirada')) . '</h1><p>' . e(__('Esta credencial era válida até %s. Faça um novo pedido no seu painel.', validade_ate($p))) . '</p><a class="btn" href="' . url('/aluno/painel.php') . '">' . e(__('Voltar ao painel')) . '</a></section></div>';
    rodape(); exit;
}

topo(__('Credencial de estágio'));
?>
<div class="acoes">
  <button class="btn" type="button" data-print><?= e(__('Imprimir ou guardar em PDF')) ?></button>
  <a class="btn sec" href="<?= url('/aluno/painel.php') ?>"><?= e(__('Voltar')) ?></a>
</div>
<?php credencial_html($u, $p, $vurl); rodape(['/assets/qrcode.js', '/assets/qr.js']);
