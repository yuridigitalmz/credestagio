<?php
/** Desenha a credencial (usada na impressão do estudante e na pré-visualização do chefe) */
function credencial_html(array $u, array $p, string $vurl): void {
    $meses = [3 => '3 (três) meses', 4 => '4 (quatro) meses', 5 => '5 (cinco) meses', 6 => '6 (seis) meses'];
    $v = fn($x) => e($x ?: '—');
    $logo = url('/assets/logo.png');
?>
<article class="carta">
  <img class="agua" src="<?= $logo ?>" alt="" aria-hidden="true">
  <div class="conteudo">
    <div class="cab">
      <img class="logo" src="<?= $logo ?>" alt="Logótipo da <?= e(INSTITUICAO) ?>">
      <strong class="fac"><?= e($u['faculdade']) ?></strong>
      <span class="dep"><?= e($u['departamento']) ?></span>
      <span class="curso">Curso de <?= e($u['curso']) ?></span>
    </div>
    <div class="assunto">Exmo. Senhor Director<b>Assunto: Pedido de Credencial</b></div>
    <p class="texto"><span class="d"><?= e($u['nome']) ?></span>, filho de <span class="d"><?= $v($u['nome_pai']) ?></span> e de <span class="d"><?= $v($u['nome_mae']) ?></span>,
      Bilhete de Identidade Nº: <span class="d"><?= $v($u['bi']) ?></span>, emitido: <span class="d"><?= $v($u['bi_emissao']) ?></span>,
      com contacto: <span class="d"><?= $v($u['contacto']) ?></span>, estudante do <span class="d"><?= (int) $u['ano'] ?>º ano</span>, do curso de <span class="d"><?= e($u['curso']) ?></span>,
      no regime <span class="d"><?= e($u['regime']) ?></span>, vem mui respeitosamente solicitar a V. Excia se digne autorizar a elaboração da credencial do estágio
      com o objectivo de realização do Estágio Profissional, no: <span class="d"><?= e($p['local_estagio']) ?></span><?= $p['sector'] ? ', no sector <span class="d">' . e($p['sector']) . '</span>' : '' ?>,
      com a duração de <span class="d"><?= $meses[(int) $p['meses']] ?? (int) $p['meses'] . ' meses' ?></span>, com início previsto em <span class="d"><?= data_pt($p['data_inicio']) ?></span>. Pelo que:</p>
    <div class="deferimento"><span>Pede Deferimento</span></div>
    <p class="dir"><?= e(LOCAL_EMISSAO) ?>, <?= date('d / m / Y', strtotime($p['decidido_em'])) ?></p>
    <div class="rodape-ass">
      <div class="ass">
        <?php if (!empty($u['assinatura'])): ?><img src="<?= url('/assinatura.php?id=' . (int) $u['dep_id']) ?>" alt="Assinatura do chefe de departamento"><?php endif; ?>
        <?php if (!empty($u['carimbo'])): ?><img class="carimbo" src="<?= url('/assinatura.php?id=' . (int) $u['dep_id'] . '&amp;t=c') ?>" alt="Carimbo do departamento"><?php endif; ?>
        <span class="linha">O Chefe de Departamento</span>
        <?php if (!empty($u['chefe_nome'])): ?><small><?= e($u['chefe_nome']) ?></small><?php endif; ?>
      </div>
    </div>
    <div class="verif"><div class="qr" data-qr="<?= e($vurl) ?>" role="img" aria-label="Código QR de verificação"></div>
      <p>Verifique a autenticidade desta credencial lendo o código QR ou abrindo<br><?= e($vurl) ?><?php if (preg_match('/c=([a-f0-9]{16})/', $vurl, $mc)): ?><br>Código de verificação: <strong><?= e(implode('-', str_split($mc[1], 4))) ?></strong><?php endif; ?></p></div>
    <p class="ref">Referência CE-<?= date('Y', strtotime($p['criado_em'])) ?>-<?= str_pad((string) $p['id'], 5, '0', STR_PAD_LEFT) ?> · <?= e(INSTITUICAO) ?> · Documento emitido pelo <?= APP_NOME ?><?php if (validade_ate($p)): ?> · Válida até <?= validade_ate($p) ?><?php endif; ?></p>
  </div>
</article>
<?php }
