<?php
// api/equipe_detalhes.php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

// AJUSTE AQUI: O arquivo database.php está na pasta config, que fica uma pasta acima (../)
require_once '../config/database.php'; 

// Pega o ID da URL (?id_equipe=1)
$id_equipe = isset($_GET['id_equipe']) ? intval($_GET['id_equipe']) : 0;

if ($id_equipe <= 0) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'ID da equipe inválido']);
    exit;
}

try {
    // 1. Dados Básicos da Equipe
    $query = "SELECT nome, cor, logo_url, pontuacao_total, nivel_atual, criado_em FROM equipes WHERE id_equipe = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_equipe);
    $stmt->execute();
    $result = $stmt->get_result();
    $equipe = $result->fetch_assoc();

    if (!$equipe) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Equipe não encontrada']);
        exit;
    }

    // 2. Buscar Membros
    $queryMembros = "SELECT nome, cargo FROM membros_equipe WHERE id_equipe = ? ORDER BY cargo ASC";
    $stmt = $conn->prepare($queryMembros);
    $stmt->bind_param("i", $id_equipe);
    $stmt->execute();
    $resMembros = $stmt->get_result();
    $membros = [];
    while ($row = $resMembros->fetch_assoc()) {
        $membros[] = $row;
    }

    // 3. Estatísticas (Contagem de fotos)
    $queryFotos = "
        SELECT 
            COUNT(CASE WHEN status = 'aprovada' THEN 1 END) as aprovadas,
            COUNT(CASE WHEN status = 'pendente' THEN 1 END) as pendentes,
            COUNT(CASE WHEN status = 'rejeitada' THEN 1 END) as rejeitadas
        FROM fotos_validacao 
        WHERE id_equipe = ?
    ";
    $stmt = $conn->prepare($queryFotos);
    $stmt->bind_param("i", $id_equipe);
    $stmt->execute();
    $fotosStats = $stmt->get_result()->fetch_assoc();

    // 4. Contar Provas Concluídas
    $queryProvas = "SELECT COUNT(*) as total FROM progresso_equipes WHERE id_equipe = ? AND concluida = 1";
    $stmt = $conn->prepare($queryProvas);
    $stmt->bind_param("i", $id_equipe);
    $stmt->execute();
    $provasStats = $stmt->get_result()->fetch_assoc();

    // 5. Calcular Ranking
    // Conta quantas equipes têm pontuação MAIOR que a minha. Se 0 tiverem, sou o 1º.
    $queryRanking = "SELECT COUNT(*) + 1 as rank FROM equipes WHERE pontuacao_total > ?";
    $stmt = $conn->prepare($queryRanking);
    $stmt->bind_param("i", $equipe['pontuacao_total']);
    $stmt->execute();
    $rankingStats = $stmt->get_result()->fetch_assoc();

    // Resposta Final
    echo json_encode([
        'sucesso' => true,
        'equipe' => $equipe,
        'membros' => $membros,
        'estatisticas' => [
            'fotos_aprovadas' => intval($fotosStats['aprovadas'] ?? 0),
            'fotos_pendentes' => intval($fotosStats['pendentes'] ?? 0),
            'fotos_rejeitadas' => intval($fotosStats['rejeitadas'] ?? 0),
            'provas_concluidas' => intval($provasStats['total'] ?? 0),
            'posicao_ranking' => intval($rankingStats['rank'] ?? 0)
        ]
    ]);

} catch (Exception $e) {
    // Se der erro, mostra no JSON para facilitar a depuração
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro no servidor: ' . $e->getMessage()]);
}
?>