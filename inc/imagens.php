<?php
/** Assinaturas e carimbos guardados na base de dados (o disco do servidor não é permanente). */
function imagens_tabela(PDO $pdo): void {
    static $ok = false;
    if ($ok) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS imagens (
        departamento_id INT NOT NULL,
        tipo VARCHAR(10) NOT NULL,
        mime VARCHAR(20) NOT NULL,
        dados MEDIUMBLOB NOT NULL,
        PRIMARY KEY (departamento_id, tipo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ok = true;
}
function imagens_guardar(PDO $pdo, int $dep, string $tipo, string $mime, string $dados): void {
    imagens_tabela($pdo);
    $pdo->prepare('REPLACE INTO imagens (departamento_id, tipo, mime, dados) VALUES (?,?,?,?)')->execute([$dep, $tipo, $mime, $dados]);
}
function imagens_remover(PDO $pdo, int $dep, string $tipo): void {
    imagens_tabela($pdo);
    $pdo->prepare('DELETE FROM imagens WHERE departamento_id = ? AND tipo = ?')->execute([$dep, $tipo]);
}
