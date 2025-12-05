<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// LISTAR DICAS COM STATUS DE DESBLOQUEIO
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $id_equipe = $_GET['id_equipe'] ?? null;
    
    if (!$id_equipe) {
        echo json_encode(['erro' => true, 'mensagem' => 'ID da equipe não fornecido']);
        exit;
    }
    
    // Buscar dicas com informação se está desbloqueada
    $sql = "SELECT 
                d.*,
                p.titulo as titulo_prova,
                CASE WHEN dd.id IS NOT NULL THEN TRUE ELSE FALSE END as desbloqueada
            FROM dicas d
            INNER JOIN provas p ON d.id_prova = p.id_prova
            LEFT JOIN dicas_desbloqueadas dd ON d.id_dica = dd.id_dica AND dd.id_equipe = ?
            ORDER BY p.ordem, d.ordem";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_equipe);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $dicas = [];
    while ($row = $result->fetch_assoc()) {
        $row['desbloqueada'] = (bool)$row['desbloqueada'];
        $dicas[] = $row;
    }
    
    echo json_encode([
        'sucesso' => true,
        'dicas' => $dicas
    ]);
}

// DESBLOQUEAR DICA
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $id_equipe = $dados['id_equipe'] ?? null;
    $id_dica = $dados['id_dica'] ?? null;
    
    if (!$id_equipe || !$id_dica) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dados incompletos']);
        exit;
    }
    
    // Buscar informações da dica e da equipe
    $sql = "SELECT d.custo_pontos, e.pontuacao_total 
            FROM dicas d, equipes e 
            WHERE d.id_dica = ? AND e.id_equipe = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $id_dica, $id_equipe);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dica ou equipe não encontrada']);
        exit;
    }
    
    $info = $result->fetch_assoc();
    $custo = $info['custo_pontos'];
    $pontos_equipe = $info['pontuacao_total'];
    
    // Verificar se tem pontos suficientes
    if ($pontos_equipe < $custo) {
        echo json_encode([
            'erro' => true, 
            'mensagem' => "Pontos insuficientes! Você tem {$pontos_equipe} pontos e precisa de {$custo}."
        ]);
        exit;
    }
    
    // Verificar se já está desbloqueada
    $sql_check = "SELECT id FROM dicas_desbloqueadas WHERE id_equipe = ? AND id_dica = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $id_equipe, $id_dica);
    $stmt_check->execute();
    
    if ($stmt_check->get_result()->num_rows > 0) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dica já desbloqueada']);
        exit;
    }
    
    $conn->begin_transaction();
    
    try {
        // Desbloquear dica
        $sql = "INSERT INTO dicas_desbloqueadas (id_equipe, id_dica) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $id_equipe, $id_dica);
        $stmt->execute();
        
        // Descontar pontos (se custo > 0)
        if ($custo > 0) {
            $sql = "UPDATE equipes SET pontuacao_total = pontuacao_total - ? WHERE id_equipe = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $custo, $id_equipe);
            $stmt->execute();
        }
        
        $conn->commit();
        
        echo json_encode([
            'sucesso' => true,
            'mensagem' => $custo > 0 ? "Dica desbloqueada! {$custo} pontos foram descontados." : "Dica desbloqueada!"
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao desbloquear dica']);
    }
}
?>
