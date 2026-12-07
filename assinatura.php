<?php
require_once __DIR__ . '/inc/bootstrap.php';
if (!utilizador()) { http_response_code(403); exit; }
$tipo = ($_GET['t'] ?? '') === 'c' ? 'carimbo' : 'assinatura';
$id = (int) ($_GET['id'] ?? 0);
imagens_tabela(db());
$st = db()->prepare('SELECT mime, dados FROM imagens WHERE departamento_id = ? AND tipo = ?'); $st->execute([$id, $tipo]);
if ($im = $st->fetch()) {
    header('Content-Type: ' . $im['mime']);
    header('Cache-Control: private, max-age=300');
    echo $im['dados']; exit;
}
// Ficheiros antigos guardados em disco
$st = db()->prepare("SELECT $tipo FROM departamentos WHERE id = ?"); $st->execute([$id]);
$a = $st->fetchColumn();
$ficheiro = $a && $a !== 'db' ? __DIR__ . '/uploads/assinaturas/' . basename($a) : null;
if (!$ficheiro || !is_file($ficheiro)) { http_response_code(404); exit; }
header('Content-Type: ' . (str_ends_with($ficheiro, '.png') ? 'image/png' : 'image/jpeg'));
header('Cache-Control: private, max-age=300');
readfile($ficheiro);
