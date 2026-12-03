<?php
/** Regras para pedir credencial: 3.º ano ou superior, propinas em dia e cadeiras do 1.º ao 3.º ano aprovadas.
 *  $lang permite gerar os motivos sempre em português (para guardar na base de dados). */
function elegibilidade(array $u, ?string $lang = null): array {
    $lang ??= idioma();
    $motivos = []; $pend = [];
    if ((int) $u['ano'] < 3) $motivos[] = traduzir('Só estudantes do 3.º ano ou superior podem pedir estágio (está no %d.º ano).', $lang, [(int) $u['ano']]);
    if ($u['financeiro'] !== 'Regularizada') $motivos[] = traduzir('Tem propinas em dívida. Regularize a situação na secretaria.', $lang);
    if (EXIGIR_DISCIPLINAS) {
        $pend = consulta('SELECT d.ano, d.nome, n.nota FROM disciplinas d LEFT JOIN notas n ON n.disciplina_id = d.id AND n.estudante_id = ?
            WHERE d.curso_id = ? AND d.ano <= 3 AND (n.nota IS NULL OR n.nota < 10) ORDER BY d.ano, d.nome', [$u['id'], $u['curso_id']]);
        if ($pend) $motivos[] = traduzir('%d cadeira(s) do 1.º ao 3.º ano por aprovar.', $lang, [count($pend)]);
    }
    return ['elegivel' => !$motivos, 'motivos' => $motivos, 'pendentes' => $pend];
}
