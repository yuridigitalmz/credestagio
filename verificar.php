<?php
require_once __DIR__ . '/inc/bootstrap.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/verificacao_view.php';

$raw = trim((string) ($_GET['c'] ?? ''));
$codigo = ''; $erroForm = null; $bloqueado = false; $r = null; $estado = ''; $m = [];
if ($raw !== '') {
    if (preg_match('/c=([a-f0-9]{16})/i', $raw, $mm)) $codigo = strtolower($mm[1]);
    else { $l = strtolower(preg_replace('/[^a-f0-9]/i', '', $raw)); $codigo = strlen($l) === 16 ? $l : ''; }
    if ($codigo === '') {
        $erroForm = __('Formato inválido. O código tem 16 caracteres (números e letras de a a f).');
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $falhas = (int) consulta("SELECT COUNT(*) n FROM tentativas_login WHERE ip = ? AND tipo = 'verif' AND criado_em > NOW() - INTERVAL 1 HOUR", [$ip])[0]['n'];
        if ($falhas >= 20) $bloqueado = true;
        else {
            $r = consulta("SELECT p.id, p.local_estagio, p.sector, p.meses, p.data_inicio, p.estado, p.decidido_em, p.revogado_em, p.criado_em,
                    e.nome, e.numero, e.ano, e.regime, cu.nome AS curso, cu.faculdade, cu.chefe_nome AS cc_nome, cu.chefe_telefone AS cc_tel, cu.chefe_email AS cc_mail,
                    d.nome AS departamento, d.chefe_nome AS cd_nome, d.chefe_telefone AS cd_tel, d.chefe_email AS cd_mail
                FROM pedidos p JOIN estudantes e ON e.id = p.estudante_id JOIN cursos cu ON cu.id = e.curso_id JOIN departamentos d ON d.id = cu.departamento_id
                WHERE p.codigo = ? AND p.estado IN ('Aprovado','Revogado')", [$codigo])[0] ?? null;
            if (!$r) db()->prepare("INSERT INTO tentativas_login (ip, tipo) VALUES (?, 'verif')")->execute([$ip]);
            else {
                $estado = $r['estado'] === 'Revogado' ? 'anulada' : (expirada($r) ? 'expirada' : 'valida');
                $h = consulta('SELECT COUNT(*) n, MAX(criado_em) ultima FROM verificacoes WHERE pedido_id = ?', [$r['id']])[0];
                $m = ['codigo' => $codigo, 'consultas' => (int) $h['n'], 'ultima' => $h['ultima']];
                if (!consulta('SELECT 1 FROM verificacoes WHERE pedido_id = ? AND criado_em > NOW() - INTERVAL 1 MINUTE', [$r['id']]))
                    db()->prepare('INSERT INTO verificacoes (pedido_id) VALUES (?)')->execute([$r['id']]);
            }
        }
    }
}
topo(__('Verificação de credencial de estágio'));
?>
<div class="v-wrap">
  <header class="v-top"><img src="<?= url('/assets/logo.png') ?>" alt=""><div><h1><?= e(INSTITUICAO) ?></h1><p><?= e(__('Verificação de credencial de estágio')) ?></p></div></header>
  <form class="v-search noprint" method="get" action="<?= url('/verificar.php') ?>" role="search">
    <label for="c"><?= e(__('Código de verificação (impresso na credencial)')) ?></label>
    <div class="linha"><input id="c" name="c" value="<?= e($codigo ? implode('-', str_split($codigo, 4)) : '') ?>" autocomplete="off" spellcheck="false" placeholder="xxxx-xxxx-xxxx-xxxx" aria-describedby="v-erro"><button class="btn" type="submit"><?= e(__('Verificar')) ?></button></div>
    <div class="v-err" id="v-erro" role="alert"><?= $erroForm ? e($erroForm) : '' ?><?= $bloqueado ? e(__('Demasiadas consultas falhadas. Tente mais tarde.')) : '' ?></div>
  </form>
<?php if ($r): verificacao_html($r, $estado, $m);
elseif ($codigo !== '' && !$bloqueado): ?>
  <section class="v-card"><div class="v-status bad"><span class="v-ico" aria-hidden="true"><span>✕</span></span><div><span><?= e(__('Credencial não reconhecida')) ?></span><small><?= e(__('Este código não corresponde a nenhuma credencial emitida. Se recebeu o documento impresso, confirme com a secretaria.')) ?></small></div></div></section>
<?php elseif ($raw === ''): ?>
  <section class="v-card"><div class="v-vazio-card"><?= e(__('Leia o código QR da credencial ou escreva aqui o código impresso, para confirmar que o estudante está autorizado a estagiar na sua entidade e ver os contactos para confirmação.')) ?></div></section>
<?php endif; ?>
</div>
<?php rodape();
