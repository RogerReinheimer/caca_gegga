<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

// Buscar ranking completo com detalhes
$sql = "SELECT 
            e.id_equipe,
            e.nome,
            e.cor,
            e.logo_url,
            e.pontuacao_total,
            e.nivel_atual,
            e.criado_em,
            COUNT(DISTINCT pe.id_prova) as provas_concluidas,
            COUNT(DISTINCT m.id_membro) as total_membros,
            COUNT(DISTINCT fv.id_foto) as fotos_enviadas,
            COUNT(DISTINCT CASE WHEN fv.status = 'pendente' THEN fv.id_foto END) as fotos_pendentes,
            COUNT(DISTINCT CASE WHEN fv.status = 'aprovada' THEN fv.id_foto END) as fotos_aprovadas,
            COUNT(DISTINCT CASE WHEN fv.status = 'rejeitada' THEN fv.id_foto END) as fotos_rejeitadas,
            MAX(pe.tempo_conclusao) as ultima_atividade
        FROM equipes e
        LEFT JOIN progresso_equipes pe ON e.id_equipe = pe.id_equipe AND pe.concluida = TRUE
        LEFT JOIN membros_equipe m ON e.id_equipe = m.id_equipe
        LEFT JOIN fotos_validacao fv ON e.id_equipe = fv.id_equipe
        GROUP BY e.id_equipe
        ORDER BY e.pontuacao_total DESC, e.nivel_atual DESC, e.nome ASC";

$result = $conn->query($sql);

$ranking = [];
$posicao = 1;

while ($row = $result->fetch_assoc()) {
    $ranking[] = [
        'posicao' => $posicao,
        'id_equipe' => $row['id_equipe'],
        'nome' => $row['nome'],
        'cor' => $row['cor'],
        'logo_url' => $row['logo_url'],
        'pontuacao' => (int)$row['pontuacao_total'],
        'nivel' => (int)$row['nivel_atual'],
        'provas_concluidas' => (int)$row['provas_concluidas'],
        'total_membros' => (int)$row['total_membros'],
        'fotos_enviadas' => (int)$row['fotos_enviadas'],
        'fotos_pendentes' => (int)$row['fotos_pendentes'],
        'fotos_aprovadas' => (int)$row['fotos_aprovadas'],
        'fotos_rejeitadas' => (int)$row['fotos_rejeitadas'],
        'ultima_atividade' => $row['ultima_atividade']
    ];
    $posicao++;
}

// Estatísticas gerais
$stats_sql = "SELECT 
                COUNT(DISTINCT e.id_equipe) as total_equipes,
                COUNT(DISTINCT p.id_prova) as total_provas,
                COUNT(DISTINCT fv.id_foto) as total_fotos,
                COUNT(DISTINCT CASE WHEN fv.status = 'pendente' THEN fv.id_foto END) as fotos_pendentes,
                SUM(e.pontuacao_total) as total_pontos_sistema
              FROM equipes e
              CROSS JOIN provas p
              LEFT JOIN fotos_validacao fv ON 1=1";

$stats = $conn->query($stats_sql)->fetch_assoc();

echo json_encode([
    'sucesso' => true,
    'ranking' => $ranking,
    'estatisticas' => $stats
]);
?>
