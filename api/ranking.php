<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

// Buscar equipes ordenadas por pontuação
$sql = "SELECT 
            e.id_equipe,
            e.nome,
            e.cor,
            e.pontuacao_total,
            e.nivel_atual,
            COUNT(DISTINCT pe.id_prova) as provas_concluidas
        FROM equipes e
        LEFT JOIN progresso_equipes pe ON e.id_equipe = pe.id_equipe AND pe.concluida = TRUE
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
        'pontuacao' => (int)$row['pontuacao_total'],
        'nivel' => (int)$row['nivel_atual'],
        'provas_concluidas' => (int)$row['provas_concluidas']
    ];
    $posicao++;
}

echo json_encode([
    'sucesso' => true,
    'ranking' => $ranking
]);
?>
