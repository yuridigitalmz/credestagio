<?php
/** Idiomas: português (por omissão) e inglês. A chave de cada texto é o próprio texto em português. */
function idioma(): string {
    if (($_SESSION['papel'] ?? '') === 'admin') return 'pt'; // o painel da secretaria é sempre em português
    return ($_COOKIE['lang'] ?? 'pt') === 'en' ? 'en' : 'pt';
}
function traduzir(string $pt, string $lang, array $args = []): string {
    static $en = null;
    if ($lang === 'en') { $en ??= require __DIR__ . '/../lang/en.php'; $pt = $en[$pt] ?? $pt; }
    return $args ? vsprintf($pt, $args) : $pt;
}
function __(string $pt, mixed ...$args): string { return traduzir($pt, idioma(), $args); }

if (isset($_GET['lang']) && in_array($_GET['lang'], ['pt', 'en'], true)) {
    setcookie('lang', $_GET['lang'], ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS'])]);
    $_COOKIE['lang'] = $_GET['lang'];
}
