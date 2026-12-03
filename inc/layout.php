<?php
function seletor_idioma(string $classe = ''): string {
    if (($_SESSION['papel'] ?? '') === 'admin') return '';
    $q = $_GET;
    $o = '<div class="idiomas' . $classe . '" role="group" aria-label="Idioma / Language">';
    foreach (['pt' => 'PT', 'en' => 'EN'] as $c => $r) {
        $q['lang'] = $c;
        $o .= '<a href="?' . e(http_build_query($q)) . '" lang="' . $c . '" hreflang="' . $c . '"' . (idioma() === $c ? ' aria-current="true"' : '') . '>' . $r . '</a>';
    }
    return $o . '</div>';
}

function tema(): string { return defined('TEMA') && TEMA === 'repositorio' ? 'repositorio' : 'sigeul'; }

/** Uma ligação do menu (interna, externa ou "em breve") */
function nav_item(string $k, ?string $href, string $rot, string $ativo, string $cls = ''): void {
    if ($href === null): ?>
<span class="em-breve" aria-disabled="true"><?= e($rot) ?> <small><?= e(__('em breve')) ?></small></span>
<?php elseif (str_starts_with($href, 'http')): ?>
<a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer"><?= e($rot) ?><span class="sr-only"> <?= e(__('(abre noutro separador)')) ?></span></a>
<?php else: ?>
<a<?= $cls ? ' class="' . $cls . '"' : '' ?> href="<?= url($href) ?>"<?= $k === $ativo ? ' aria-current="page"' : '' ?>><?= e($rot) ?></a>
<?php endif;
}

function topo(string $titulo, ?array $u = null, array $nav = [], string $ativo = ''): void {
    $sg = tema() === 'sigeul';
    $GLOBALS['__sg_corpo'] = $sg && $u;
    $inicio = url(($_SESSION['papel'] ?? '') === 'admin' ? '/admin/painel.php' : '/aluno/painel.php');
?>
<!DOCTYPE html>
<html lang="<?= idioma() === 'en' ? 'en' : 'pt-MZ' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="<?= $sg ? '#0b4d9c' : '#0a7ab8' ?>">
<title><?= e($titulo) ?> — <?= APP_NOME ?></title>
<link rel="manifest" href="<?= url('/manifest.php') ?>">
<link rel="icon" type="image/png" href="<?= url('/assets/icon-192.png') ?>">
<link rel="apple-touch-icon" href="<?= url('/assets/icon-192.png') ?>">
<link rel="stylesheet" href="<?= url('/assets/style.css') ?>?v=<?= (int) @filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body class="tema-<?= tema() ?>">
<a class="skip" href="#conteudo"><?= e(__('Saltar para o conteúdo')) ?></a>
<?php if ($u && $sg):
    $papel = $_SESSION['papel'] ?? '';
    $grupo = $papel !== 'admin' ? __('Portal do Estudante') : (!empty($u['departamento_id']) ? 'Chefe de Departamento' : 'Secretaria Académica');
    $cima = []; $lado = []; $conta = null;
    foreach ($nav as $k => [$href, $rot]) {
        if (in_array($k, ['horario', 'jornal'], true)) $cima[$k] = [$href, $rot];
        elseif ($k === 's') $conta = [$k, $href, $rot];
        else $lado[$k] = [$href, $rot];
    }
?>
<header class="sg-topo">
  <div class="sg-barra">
    <a class="sg-marca" href="<?= $inicio ?>"><?= APP_NOME ?></a>
    <nav class="sg-nav" aria-label="<?= e(__('Principal')) ?>">
      <a href="<?= $inicio ?>"><?= idioma() === 'en' ? 'Home' : 'Início' ?></a>
      <?php foreach ($cima as $k => [$href, $rot]) nav_item($k, $href, $rot, $ativo); ?>
    </nav>
    <div class="sg-user"><?= seletor_idioma() ?>
      <div class="sg-nome"><small><?= e(__('Nome do utilizador:')) ?></small><b><?= e($u['nome']) ?></b></div>
      <a class="sg-sair" href="<?= url('/logout.php') ?>"><svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 2v10M6.3 5.6a9 9 0 1 0 11.4 0"/></svg><?= e(__('Sair')) ?></a>
    </div>
  </div>
</header>
<div class="sg-corpo">
  <input type="checkbox" id="mn" class="sr-only"><label for="mn" class="burger"><?= e(__('Menu')) ?></label>
  <aside class="sg-menu" aria-label="<?= e(__('Menu do sistema')) ?>">
    <h2><?= e(__('Menu do sistema')) ?></h2>
    <ul class="sg-l1">
      <li><strong><?= e($grupo) ?></strong>
        <ul class="sg-l2"><?php foreach ($lado as $k => [$href, $rot]): ?><li><?php nav_item($k, $href, $rot, $ativo); ?></li><?php endforeach; ?></ul>
      </li>
      <?php if ($conta): ?><li class="forte"><?php nav_item($conta[0], $conta[1], $conta[2], $ativo, 'forte'); ?></li><?php endif; ?>
    </ul>
  </aside>
  <main id="conteudo" class="sg-main">
<?php elseif ($u): ?>
<header class="topo">
  <div class="faixa">
    <a class="marca" href="<?= $inicio ?>">
      <img src="<?= url('/assets/logo.png') ?>" alt="">
      <span><b><?= e(INSTITUICAO) ?></b><small><?= APP_NOME ?> · <?= e(__('Pedido de credencial de estágio')) ?></small></span>
    </a>
    <div class="user"><?= seletor_idioma() ?><span><?= e($u['nome']) ?></span><a class="btn am peq" href="<?= url('/logout.php') ?>"><?= e(__('Sair')) ?></a></div>
  </div>
  <div class="menu-bar">
  <input type="checkbox" id="mn" class="sr-only"><label for="mn" class="burger"><?= e(__('Menu')) ?></label>
  <nav aria-label="<?= e(__('Principal')) ?>">
    <?php foreach ($nav as $k => [$href, $rot]) nav_item($k, $href, $rot, $ativo); ?>
  </nav>
  </div>
</header>
<main id="conteudo" class="wrap">
<?php else: echo seletor_idioma(' solto'); ?>
<main id="conteudo">
<?php endif; ?>
<?php if ($f = flash()): ?><div class="aviso <?= e($f[0]) ?>" role="status"><?= e($f[1]) ?></div><?php endif;
}
function rodape(array $scripts = []): void {
    if (!empty($GLOBALS['__sg_corpo'])): ?>
</main>
</div>
<footer class="sg-rod">© <?= date('Y') ?> | <?= e(INSTITUICAO) ?> · <?= APP_NOME ?></footer>
<?php elseif (tema() === 'sigeul'): ?>
</main>
<footer class="sg-rod">© <?= date('Y') ?> | <?= e(INSTITUICAO) ?> · <?= APP_NOME ?></footer>
<?php else: ?>
</main>
<footer class="rod">
<?php if (!empty($_SESSION['papel'])): ?>
  <div class="rod-in">
    <div>
      <div class="rod-marca"><img src="<?= url('/assets/logo.png') ?>" alt=""><div><strong><?= APP_NOME ?></strong><span><?= e(INSTITUICAO) ?></span></div></div>
      <p><?= e(__('Plataforma de pedido e verificação de credenciais de estágio da Universidade Licungo.')) ?></p>
    </div>
    <div>
      <h2><?= e(__('Ligações úteis')) ?></h2>
      <a href="https://www.unilicungo.ac.mz" target="_blank" rel="noopener noreferrer"><?= e(INSTITUICAO) ?></a>
      <a href="https://sigeul.ac.mz" target="_blank" rel="noopener noreferrer">SIGEUL</a>
      <a href="https://repositorio.unilicungo.ac.mz" target="_blank" rel="noopener noreferrer"><?= e(__('Repositório Científico')) ?></a>
    </div>
  </div>
<?php endif; ?>
  <div class="rod-fim">© <?= date('Y') ?> · <?= e(INSTITUICAO) ?> · <?= APP_NOME ?></div>
</footer>
<?php endif;
    foreach (array_merge(['/assets/app.js', '/assets/pwa.js'], $scripts) as $js): ?><script src="<?= url($js) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php }

function paginacao(int $total, int $pag, int $por): void {
    $n = (int) ceil($total / $por);
    if ($n <= 1) return;
    $q = $_GET;
    $link = function (int $p) use ($q) { $q['p'] = $p; return '?' . http_build_query($q); };
    echo '<nav class="paginas" aria-label="Páginas">';
    if ($pag > 1) echo '<a class="btn sec peq" href="' . e($link($pag - 1)) . '">« Anterior</a>';
    echo '<span>Página ' . $pag . ' de ' . $n . ' · ' . $total . ' registos</span>';
    if ($pag < $n) echo '<a class="btn sec peq" href="' . e($link($pag + 1)) . '">Seguinte »</a>';
    echo '</nav>';
}
