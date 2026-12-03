<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
require_once __DIR__ . '/../inc/credencial_view.php';
$u = exigir('admin'); $dep = escopo($u); $id = (int) ($_GET['dep'] ?? 0);
if ($dep !== null && $dep !== $id) { http_response_code(403); exit('Sem permissão para este departamento.'); }
$d = consulta('SELECT * FROM departamentos WHERE id = ?', [$id])[0] ?? null;
if (!$d) { http_response_code(404); exit('Departamento não encontrado.'); }
$c = consulta('SELECT nome, faculdade FROM cursos WHERE departamento_id = ? ORDER BY nome LIMIT 1', [$id])[0] ?? ['nome' => 'Curso de Teste', 'faculdade' => 'Faculdade de Ciências e Tecnologia'];
$aluno = ['faculdade' => $c['faculdade'], 'departamento' => $d['nome'], 'curso' => $c['nome'], 'nome' => 'Estudante de Teste', 'nome_pai' => 'Pai de Teste', 'nome_mae' => 'Mãe de Teste',
    'bi' => '000000000000A', 'bi_emissao' => date('d/m/Y') . ' — ' . LOCAL_EMISSAO, 'contacto' => '84 000 0000', 'ano' => 4, 'regime' => 'Laboral',
    'dep_id' => $id, 'assinatura' => $d['assinatura'], 'carimbo' => $d['carimbo'], 'chefe_nome' => $d['chefe_nome']];
$p = ['id' => 0, 'local_estagio' => 'Empresa de Teste', 'sector' => 'Sector de Teste', 'meses' => 3, 'data_inicio' => date('Y-m-d', strtotime('+30 days')), 'decidido_em' => date('Y-m-d H:i:s'), 'criado_em' => date('Y-m-d H:i:s')];
topo('Pré-visualização da credencial');
?>
<div class="acoes">
  <button class="btn" type="button" data-print>Imprimir teste</button>
  <a class="btn sec" href="<?= url('/admin/assinaturas.php') ?>">Voltar às assinaturas</a>
</div>
<div class="acoes"><div class="aviso info">Pré-visualização com dados de teste: assim ficarão a assinatura e o carimbo de <?= e($d['nome']) ?> nas credenciais.</div></div>
<?php credencial_html($aluno, $p, site_url('/verificar.php?c=0000000000000000')); rodape(['/assets/qrcode.js', '/assets/qr.js']);
