<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
require_once __DIR__ . '/../inc/credencial_view.php';
$u = exigir('estudante');

if (isset($_GET['previa'])) {
    $p = ['id' => 0, 'local_estagio' => '(local de estágio que indicar no pedido)', 'sector' => null, 'meses' => 3, 'data_inicio' => date('Y-m-d', strtotime('+30 days')), 'decidido_em' => date('Y-m-d H:i:s'), 'criado_em' => date('Y-m-d H:i:s')];
    topo(__('Como ficará a credencial'));
    ?>
    <div class="acoes"><a class="btn sec" href="<?= url('/aluno/dados.php') ?>"><?= e(__('Voltar')) ?></a></div>
    <div class="acoes"><div class="aviso info"><?= e(__('Pré-visualização com os seus dados. O local, a duração e a data dependem do pedido que fizer; a assinatura e o carimbo só aparecem na credencial aprovada. O documento é sempre emitido em português.')) ?></div></div>
    <?php credencial_html($u, $p, site_url('/verificar.php?c=0000000000000000')); rodape(['/assets/qrcode.js', '/assets/qr.js']); exit;
}
$linhas = [__('Nome completo') => $u['nome'], __('Filho de (pai)') => $u['nome_pai'], __('E de (mãe)') => $u['nome_mae'], __('Bilhete de Identidade') => $u['bi'], __('BI emitido') => $u['bi_emissao'],
    __('Contacto') => $u['contacto'], __('E-mail') => $u['email'], __('Número de estudante') => $u['numero'], __('Curso') => $u['curso'], __('Departamento') => $u['departamento'],
    __('Ano de frequência') => __('%d.º ano', $u['ano']), __('Regime') => __($u['regime'])];
topo(__('Os meus dados'), $u, nav_aluno(), 'd');
?>
<h1><?= e(__('Os meus dados')) ?></h1>
<p class="sub"><?= e(__('São estes os dados que aparecem na sua credencial. Se algum estiver errado ou em falta, peça à secretaria para o corrigir antes de fazer o pedido.')) ?></p>
<section class="card"><div class="tabela"><table>
  <?php foreach ($linhas as $k => $v): ?><tr><th scope="row"><?= e($k) ?></th><td><?= $v ? e($v) : '<span class="tag Rejeitado">' . e(__('em falta')) . '</span>' ?></td></tr><?php endforeach; ?>
</table></div>
  <p class="mt"><a class="btn" href="<?= url('/aluno/dados.php?previa=1') ?>"><?= e(__('Ver como ficará a credencial')) ?></a></p></section>
<?php rodape();
