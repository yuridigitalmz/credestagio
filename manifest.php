<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/manifest+json; charset=UTF-8');
$b = BASE_URL;
echo json_encode([
    'name' => APP_NOME . ' — ' . INSTITUICAO, 'short_name' => APP_NOME, 'lang' => 'pt-MZ',
    'start_url' => $b . '/index.php', 'scope' => $b . '/', 'display' => 'standalone',
    'background_color' => TEMA === 'repositorio' ? '#e5f3f9' : '#dcdcdc', 'theme_color' => TEMA === 'repositorio' ? '#0a7ab8' : '#0b4d9c',
    'icons' => [
        ['src' => $b . '/assets/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ['src' => $b . '/assets/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
