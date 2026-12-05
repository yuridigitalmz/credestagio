<?php
function nav_admin(array $u): array {
    $dep = $u['departamento_id'] ? (int) $u['departamento_id'] : null;
    $pend = (int) consulta('SELECT COUNT(*) n FROM pedidos p JOIN estudantes e ON e.id = p.estudante_id JOIN cursos c ON c.id = e.curso_id WHERE p.estado = \'Pendente\'' . ($dep ? ' AND c.departamento_id = ?' : ''), $dep ? [$dep] : [])[0]['n'];
    $n = ['p' => ['/admin/painel.php', 'Estatísticas'], 'r' => ['/admin/pedidos.php', 'Pedidos' . ($pend ? " ($pend)" : '')]];
    if (!$u['departamento_id']) {
        $n['e'] = ['/admin/estudantes.php', 'Estudantes'];
        $n['n'] = ['/admin/notas.php', 'Notas'];
        $n['d'] = ['/admin/disciplinas.php', 'Disciplinas'];
        $n['x'] = ['/admin/estrutura.php', 'Estrutura'];
        $n['l'] = ['/admin/ligacoes.php', 'Horário e Jornal'];
    }
    $n['a'] = ['/admin/assinaturas.php', 'Assinaturas e contactos'];
    if (!$u['departamento_id']) $n['g'] = ['/admin/registo.php', 'Registo'];
    $n['s'] = ['/conta/senha.php', 'A minha conta'];
    return $n;
}
/** Navegação do estudante: Horário e Jornal abrem os sistemas externos (ou "em breve" se ainda não houver ligação) */
function nav_aluno(): array {
    $novas = (int) (consulta('SELECT COUNT(*) n FROM notificacoes WHERE estudante_id = ? AND lida = 0', [$_SESSION['uid'] ?? 0])[0]['n'] ?? 0);
    $n = ['p' => ['/aluno/painel.php', __('O meu painel') . ($novas ? " ($novas)" : '')], 'c' => ['/aluno/curricular.php', __('Plano curricular')], 'd' => ['/aluno/dados.php', __('Os meus dados')]];
    foreach (consulta('SELECT chave, url FROM ligacoes ORDER BY chave') as $l) {
        $n[$l['chave']] = [$l['url'] ?: null, $l['chave'] === 'horario' ? __('Horário') : __('Jornal')];
    }
    $n['s'] = ['/conta/senha.php', __('Alterar senha')];
    return $n;
}
function escopo(array $u): ?int { return $u['departamento_id'] ? (int) $u['departamento_id'] : null; }
function so_secretaria(array $u): void { if ($u['departamento_id']) redirect('/admin/painel.php'); }
