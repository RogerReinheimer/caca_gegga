<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// CRIAR DICA
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $id_prova = $dados['id_prova'] ?? null;
    $texto_dica = $dados['texto_dica'] ?? '';
    $custo_pontos = $dados['custo_pontos'] ?? 0;
    $imagem_url = $dados['imagem_url'] ?? null; // NOVO
    
    if (!$id_prova || empty($texto_dica)) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dados incompletos']);
        exit;
    }
    
    // Buscar próxima ordem
    $sql_ordem = "SELECT COALESCE(MAX(ordem), 0) + 1 as proxima_ordem FROM dicas WHERE id_prova = ?";
    $stmt_ordem = $conn->prepare($sql_ordem);
    $stmt_ordem->bind_param("i", $id_prova);
    $stmt_ordem->execute();
    $proxima_ordem = $stmt_ordem->get_result()->fetch_assoc()['proxima_ordem'];
    
    // Inserir dica COM imagem
    $sql = "INSERT INTO dicas (id_prova, texto_dica, imagem_url, custo_pontos, ordem) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issii", $id_prova, $texto_dica, $imagem_url, $custo_pontos, $proxima_ordem);
    
    if ($stmt->execute()) {
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Dica criada com sucesso!',
            'id_dica' => $conn->insert_id
        ]);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao criar dica']);
    }
}


// LISTAR DICAS
elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $id_prova = $_GET['id_prova'] ?? null;
    
    if ($id_prova) {
        // Dicas de uma prova específica
        $sql = "SELECT d.*, p.titulo as titulo_prova 
                FROM dicas d
                INNER JOIN provas p ON d.id_prova = p.id_prova
                WHERE d.id_prova = ?
                ORDER BY d.ordem";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_prova);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        // Todas as dicas
        $sql = "SELECT d.*, p.titulo as titulo_prova 
                FROM dicas d
                INNER JOIN provas p ON d.id_prova = p.id_prova
                ORDER BY p.ordem, d.ordem";
        $result = $conn->query($sql);
    }
    
    $dicas = [];
    while ($row = $result->fetch_assoc()) {
        $dicas[] = $row;
    }
    
    echo json_encode([
        'sucesso' => true,
        'dicas' => $dicas
    ]);
}

// DELETAR DICA
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    
    parse_str(file_get_contents("php://input"), $dados);
    $id_dica = $dados['id'] ?? null;
    
    if (!$id_dica) {
        echo json_encode(['erro' => true, 'mensagem' => 'ID da dica não fornecido']);
        exit;
    }
    
    $sql = "DELETE FROM dicas WHERE id_dica = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_dica);
    
    if ($stmt->execute()) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Dica deletada']);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao deletar dica']);
    }
}

// ATUALIZAR DICA
elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $id_dica = $dados['id_dica'] ?? null;
    $id_prova = $dados['id_prova'] ?? null;
    $texto_dica = $dados['texto_dica'] ?? '';
    $custo_pontos = $dados['custo_pontos'] ?? 0;
    $imagem_url = $dados['imagem_url'] ?? null; // NOVO
    
    if (!$id_dica || !$id_prova || empty($texto_dica)) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dados incompletos']);
        exit;
    }
    
    $sql = "UPDATE dicas SET id_prova = ?, texto_dica = ?, imagem_url = ?, custo_pontos = ? WHERE id_dica = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issii", $id_prova, $texto_dica, $imagem_url, $custo_pontos, $id_dica);
    
    if ($stmt->execute()) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Dica atualizada com sucesso!']);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao atualizar dica']);
    }
}

?>
