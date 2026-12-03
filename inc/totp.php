<?php
/** Autenticação em dois passos (TOTP, RFC 6238) — compatível com Google Authenticator, Microsoft Authenticator, Authy... */
const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function base32_codificar(string $bin): string {
    $bits = ''; foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = ''; foreach (str_split($bits, 5) as $g) $out .= B32[bindec(str_pad($g, 5, '0'))];
    return $out;
}
function base32_decodificar(string $s): string {
    $bits = ''; foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/i', '', $s))) as $c) $bits .= str_pad(decbin((int) strpos(B32, $c)), 5, '0', STR_PAD_LEFT);
    $out = ''; foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $out .= chr(bindec($b));
    return $out;
}
function totp_novo_segredo(): string { return base32_codificar(random_bytes(20)); }
function totp_codigo(string $segredoB32, int $passo): string {
    $h = hash_hmac('sha1', pack('N2', 0, $passo), base32_decodificar($segredoB32), true);
    $o = ord($h[19]) & 15;
    $v = unpack('N', substr($h, $o, 4))[1] & 0x7fffffff;
    return str_pad((string) ($v % 1000000), 6, '0', STR_PAD_LEFT);
}
/** Devolve o passo de tempo aceite (>0) ou 0 se o código for inválido ou já tiver sido usado */
function totp_verificar(string $segredoB32, string $codigo, int $ultimo = 0): int {
    $codigo = preg_replace('/\D/', '', $codigo);
    if (strlen($codigo) !== 6) return 0;
    $agora = intdiv(time(), 30);
    for ($i = -1; $i <= 1; $i++) {
        $passo = $agora + $i;
        if ($passo > $ultimo && hash_equals(totp_codigo($segredoB32, $passo), $codigo)) return $passo;
    }
    return 0;
}
function totp_uri(string $segredo, string $conta): string {
    return 'otpauth://totp/' . rawurlencode(APP_NOME . ':' . $conta) . '?secret=' . $segredo . '&issuer=' . rawurlencode(APP_NOME);
}
/** 8 códigos de recuperação de uso único: devolve [claros, hashesJson] */
function totp_recuperacao_gerar(): array {
    $c = []; for ($i = 0; $i < 8; $i++) $c[] = bin2hex(random_bytes(5));
    return [$c, json_encode(array_map(fn($x) => hash('sha256', $x), $c))];
}
/** Se o código de recuperação existir, devolve o novo JSON (sem ele); caso contrário null */
function totp_recuperacao_usar(?string $json, string $codigo): ?string {
    $lista = json_decode($json ?: '[]', true) ?: [];
    $h = hash('sha256', strtolower(preg_replace('/[^a-f0-9]/i', '', $codigo)));
    $i = array_search($h, $lista, true);
    if ($i === false) return null;
    unset($lista[$i]); return json_encode(array_values($lista));
}
