<?php
/** Página pública de confirmação para a entidade de estágio (aberta pelo código QR da credencial) */
function iniciais_nome(string $n): string {
    $p = preg_split('/\s+/', trim($n)); $i = mb_substr($p[0] ?? '', 0, 1);
    if (count($p) > 1) $i .= mb_substr(end($p), 0, 1);
    return mb_strtoupper($i);
}
function verif_contacto(string $titulo, ?string $nome, ?string $tel, ?string $mail): string {
    $o = '<div class="v-contacto"><h4>' . e($titulo) . '</h4>';
    if ($nome) $o .= '<div class="v-nome">' . e($nome) . '</div>';
    if ($tel || $mail) {
        $o .= '<div class="v-botoes">';
        if ($tel) $o .= '<a class="v-btn" href="tel:' . e(preg_replace('/[^+\d]/', '', $tel)) . '"><span aria-hidden="true">📞</span> ' . e($tel) . '</a>';
        if ($mail) $o .= '<a class="v-btn" href="mailto:' . e($mail) . '"><span aria-hidden="true">✉️</span> ' . e($mail) . '</a>';
        $o .= '</div>';
    } else $o .= '<p class="v-vazio">' . e(__('Contacto não indicado. Contacte a secretaria.')) . '</p>';
    return $o . '</div>';
}

/** $r: dados da credencial; $estado: valida|expirada|anulada; $m: codigo, consultas, ultima, previa */
function verificacao_html(array $r, string $estado, array $m): void {
    $cls = ['valida' => 'ok', 'expirada' => 'warn', 'anulada' => 'bad'][$estado];
    $ico = ['valida' => '✓', 'expirada' => '!', 'anulada' => '✕'][$estado];
    $titulo = ['valida' => __('Credencial válida'), 'expirada' => __('Credencial expirada'), 'anulada' => __('Credencial anulada')][$estado];
    $selo = ['valida' => __('VÁLIDA'), 'expirada' => __('EXPIRADA'), 'anulada' => __('ANULADA')][$estado];
    $fim = date('Y-m-d', strtotime($r['data_inicio'] . ' +' . (int) $r['meses'] . ' months'));
    $ate = validade_ate($r);
    $sub = $estado === 'anulada' ? __('Anulada pela %s em %s. Não deve ser aceite.', INSTITUICAO, data_pt($r['revogado_em']))
         : ($estado === 'expirada' ? __('Emitida em %s; era válida até %s.', data_pt($r['decidido_em']), $ate)
         : __('Emitida pela %s em %s.', INSTITUICAO, data_pt($r['decidido_em'])) . ($ate ? ' ' . __('Válida até %s.', $ate) : ''));
    $nome = '<strong>' . e($r['nome']) . '</strong>'; $local = '<strong>' . e($r['local_estagio']) . '</strong>';
    $conf = $estado === 'valida'
        ? __('%s confirma que %s (Nº %s), estudante de %s (%s), está autorizado(a) a realizar estágio profissional em %s, durante %d meses, com início previsto em %s.',
            '<strong>' . e(INSTITUICAO) . '</strong>', $nome, e($r['numero']), e($r['curso']), e(__('%d.º ano', $r['ano']) . ' · ' . __($r['regime'])), $local, (int) $r['meses'], '<strong>' . data_pt($r['data_inicio']) . '</strong>')
        : ($estado === 'expirada'
            ? __('Esta credencial já não está dentro do prazo de validade. Para confirmar se %s ainda pode estagiar em %s, contacte os responsáveis indicados abaixo.', $nome, $local)
            : __('Esta credencial foi anulada: %s não está autorizado(a) a estagiar com base neste documento. Não o aceite e contacte os responsáveis indicados abaixo.', $nome));
    $hoje = date('Y-m-d');
    $passos = [[__('Emissão'), substr($r['decidido_em'], 0, 10)], [__('Início'), $r['data_inicio']], [__('Fim previsto'), $fim]];
    $tot = max(1, strtotime($fim) - strtotime($r['data_inicio']));
    $prog = (int) max(0, min(100, round((time() - strtotime($r['data_inicio'])) / $tot * 100)));
    $verif = [
        [true, __('Código de verificação reconhecido')],
        [true, __('Credencial emitida e aprovada pela universidade')],
        [$estado !== 'expirada', __('Dentro do prazo de validade')],
        [$estado !== 'anulada', __('Credencial não anulada')],
    ];
    $ref = 'CE-' . date('Y', strtotime($r['data_inicio'] ? ($r['criado_em'] ?? $r['decidido_em']) : $r['decidido_em'])) . '-' . str_pad((string) ($r['id'] ?? 0), 5, '0', STR_PAD_LEFT);
    ?>
<section class="v-card" aria-labelledby="v-titulo">
  <div class="v-status <?= $cls ?>"><span class="v-ico" aria-hidden="true"><span><?= $ico ?></span></span><div><span id="v-titulo"><?= e($titulo) ?></span><small><?= e($sub) ?></small></div></div>
  <div class="v-body">
    <div class="v-stamp <?= $cls ?>" aria-hidden="true"><?= e($selo) ?></div>
    <p class="v-confirma <?= $cls ?>"><?= $conf ?></p>

    <div class="v-person">
      <div class="v-avatar" aria-hidden="true"><?= e(iniciais_nome($r['nome'])) ?></div>
      <div><h2><?= e($r['nome']) ?></h2><span><?= e(__('Nº')) ?> <?= e($r['numero']) ?></span>
        <div class="v-tags"><span class="v-tag"><?= e($r['curso']) ?></span><span class="v-tag"><?= e($r['faculdade']) ?></span><span class="v-tag"><?= e(__('%d.º ano', $r['ano'])) ?> · <?= e(__($r['regime'])) ?></span></div></div>
    </div>

    <h3><?= e(__('Estágio autorizado')) ?></h3>
    <dl>
      <div class="v-linha"><dt><?= e(__('Entidade de estágio')) ?></dt><dd><?= e($r['local_estagio']) ?></dd></div>
      <?php if (!empty($r['sector'])): ?><div class="v-linha"><dt><?= e(__('Sector / núcleo')) ?></dt><dd><?= e($r['sector']) ?></dd></div><?php endif; ?>
      <div class="v-linha"><dt><?= e(__('Duração')) ?></dt><dd><?= e(__('%d meses', $r['meses'])) ?></dd></div>
      <div class="v-linha"><dt><?= e(__('Período previsto')) ?></dt><dd><?= data_pt($r['data_inicio']) ?> — <?= data_pt($fim) ?></dd></div>
      <div class="v-linha"><dt><?= e(__('Código de verificação')) ?></dt><dd class="v-mono"><?= e(implode('-', str_split($m['codigo'], 4))) ?></dd></div>
      <?php if (empty($m['previa'])): ?><div class="v-linha"><dt><?= e(__('Referência')) ?></dt><dd class="v-mono"><?= e($ref) ?></dd></div><?php endif; ?>
    </dl>

    <h3><?= e(__('Período')) ?></h3>
    <div class="v-time"><?php foreach ($passos as [$rot, $d]): ?><div class="v-step <?= $hoje >= $d ? 'done' : '' ?>"><b><?= e($rot) ?></b><?= data_pt($d) ?></div><?php endforeach; ?></div>
    <progress value="<?= $prog ?>" max="100" aria-label="<?= e(__('Período')) ?>"></progress>

    <h3><?= e(__('Verificações automáticas')) ?></h3>
    <ul class="v-checks"><?php foreach ($verif as [$okv, $txt]): ?><li><span class="v-m <?= $okv ? 'ok' : 'no' ?>" aria-hidden="true"><?= $okv ? '✓' : '✕' ?></span><span class="sr-only"><?= $okv ? e(__('Sim')) : e(__('Não')) ?>: </span><?= e($txt) ?></li><?php endforeach; ?></ul>

    <h3><?= e(__('Confirmação junto da universidade')) ?></h3>
    <p class="v-dica"><?= e(__('Para confirmar este estágio, ligue para os responsáveis:')) ?></p>
    <div class="v-contactos">
      <?= verif_contacto(__('Chefe do curso') . ' · ' . $r['curso'], $r['cc_nome'] ?? null, $r['cc_tel'] ?? null, $r['cc_mail'] ?? null) ?>
      <?= verif_contacto(__('Chefe do departamento') . ' · ' . $r['departamento'], $r['cd_nome'] ?? null, $r['cd_tel'] ?? null, $r['cd_mail'] ?? null) ?>
      <?php if (TELEFONE_SECRETARIA !== '' || EMAIL_SECRETARIA !== ''): ?><?= verif_contacto(__('Secretaria académica'), null, TELEFONE_SECRETARIA ?: null, EMAIL_SECRETARIA ?: null) ?><?php endif; ?>
    </div>

    <?php if (empty($m['previa'])): ?>
    <h3><?= e(__('Consultas anteriores')) ?></h3>
    <p class="v-dica"><?= $m['consultas'] > 0 ? e(__('Esta credencial já foi consultada %d vez(es) antes desta. Última consulta: %s.', $m['consultas'], date('d/m/Y H:i', strtotime($m['ultima'])))) : e(__('Esta é a primeira consulta desta credencial.')) ?></p>
    <?php endif; ?>
    <p class="v-aviso"><?= e(__('Esta página confirma os dados registados na universidade. Em caso de dúvida, confirme sempre por telefone com os responsáveis indicados acima.')) ?></p>
  </div>
  <div class="v-acoes noprint">
    <button class="btn sec" type="button" data-copiar data-msg="<?= e(__('Copiado!')) ?>"><?= e(__('Copiar ligação')) ?></button>
    <button class="btn sec" type="button" data-partilhar data-msg="<?= e(__('Copiado!')) ?>"><?= e(__('Partilhar')) ?></button>
    <button class="btn sec" type="button" data-print><?= e(__('Imprimir')) ?></button>
    <?php if (EMAIL_SECRETARIA !== ''): ?><a class="btn sec" href="mailto:<?= e(EMAIL_SECRETARIA) ?>?subject=<?= e(rawurlencode(__('Irregularidade na credencial') . ' ' . $ref)) ?>"><?= e(__('Reportar irregularidade')) ?></a><?php endif; ?>
  </div>
  <div class="v-rodape"><span><?= e(__('Consulta feita em %s', date('d/m/Y H:i'))) ?></span><span><?= e(INSTITUICAO) ?></span></div>
</section>
<?php }
