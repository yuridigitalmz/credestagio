<?php
require_once __DIR__ . '/../inc/bootstrap.php';
require_once __DIR__ . '/../inc/layout.php';
require_once __DIR__ . '/../inc/nav_admin.php';
require_once __DIR__ . '/../inc/verificacao_view.php';
$u = exigir('admin'); $dep = escopo($u); $id = (int) ($_GET['dep'] ?? 0);
if ($dep !== null && $dep !== $id) { http_response_code(403); exit('Sem permissão para este departamento.'); }
$d = consulta('SELECT * FROM departamentos WHERE id = ?', [$id])[0] ?? null;
if (!$d) { http_response_code(404); exit('Departamento não encontrado.'); }
$c = consulta('SELECT * FROM cursos WHERE departamento_id = ? ORDER BY nome LIMIT 1', [$id])[0] ?? ['nome' => 'Curso de Teste', 'faculdade' => 'Faculdade de Ciências e Tecnologia', 'chefe_nome' => null, 'chefe_telefone' => null, 'chefe_email' => null];
$estado = in_array($_GET['estado'] ?? '', ['valida', 'expirada', 'anulada'], true) ? $_GET['estado'] : 'valida';
$r = ['id' => 0, 'local_estagio' => 'Empresa de Teste', 'sector' => 'Sector de Teste', 'meses' => 3, 'data_inicio' => date('Y-m-d', strtotime('+15 days')),
    'estado' => 'Aprovado', 'decidido_em' => date('Y-m-d H:i:s'), 'revogado_em' => date('Y-m-d H:i:s'), 'criado_em' => date('Y-m-d H:i:s'),
    'nome' => 'Estudante de Teste', 'numero' => '00.0000.0000', 'ano' => 4, 'regime' => 'Laboral', 'curso' => $c['nome'], 'faculdade' => $c['faculdade'],
    'cc_nome' => $c['chefe_nome'], 'cc_tel' => $c['chefe_telefone'], 'cc_mail' => $c['chefe_email'],
    'departamento' => $d['nome'], 'cd_nome' => $d['chefe_nome'], 'cd_tel' => $d['chefe_telefone'], 'cd_mail' => $d['chefe_email']];
if ($estado === 'expirada') $r['decidido_em'] = date('Y-m-d H:i:s', strtotime('-' . (VALIDADE_DIAS + 10) . ' days'));
topo('Pré-visualização da página de verificação');
?>
<div class="v-wrap">
  <div class="noprint">
    <div class="aviso info">Pré-visualização com dados de teste: é isto que a empresa vê ao ler o código QR de uma credencial do departamento «<?= e($d['nome']) ?>». Se faltar algum telefone, volte a «Assinaturas e contactos».</div>
    <p><a class="btn sec peq" href="<?= url('/admin/assinaturas.php') ?>">← Voltar</a>
      <?php foreach (['valida' => 'Válida', 'expirada' => 'Expirada', 'anulada' => 'Anulada'] as $k => $rot): ?><a class="btn <?= $estado === $k ? '' : 'sec' ?> peq" href="?dep=<?= $id ?>&amp;estado=<?= $k ?>"><?= $rot ?></a> <?php endforeach; ?></p>
  </div>
  <?php verificacao_html($r, $estado, ['codigo' => '0000000000000000', 'consultas' => 0, 'ultima' => null, 'previa' => true]); ?>
</div>
<?php rodape();
