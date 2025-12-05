<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// ==========================================================
// 1. CRIAR NOVA PROVA (POST)
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $dados = json_decode($input, true);
    
    $titulo = $dados['titulo'] ?? '';
    $enigma = $dados['enigma'] ?? '';
    $imagem_url = $dados['imagem_url'] ?? null;
    $local_correto = $dados['local_correto'] ?? '';
    $pontuacao = $dados['pontuacao'] ?? 0;
    
    if (empty($titulo) || empty($enigma) || empty($local_correto)) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Dados incompletos']);
        exit;
    }
    
    // Pega a próxima ordem
    $sql_ordem = "SELECT COALESCE(MAX(ordem), 0) + 1 as proxima_ordem FROM provas";
    $res_ordem = $conn->query($sql_ordem);
    $proxima_ordem = $res_ordem->fetch_assoc()['proxima_ordem'];
    
    $sql = "INSERT INTO provas (titulo, enigma, imagem_url, local_correto, pontuacao, ordem) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssii", $titulo, $enigma, $imagem_url, $local_correto, $pontuacao, $proxima_ordem);
    
    if ($stmt->execute()) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Fase criada!']);
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao criar: ' . $stmt->error]);
    }
}

// ==========================================================
// 2. LISTAR PROVAS (GET)
// ==========================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id_prova = $_GET['id'] ?? null;
    
    if ($id_prova) {
        $sql = "SELECT * FROM provas WHERE id_prova = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_prova);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        
        if($res) echo json_encode(['sucesso' => true, 'prova' => $res]);
        else echo json_encode(['sucesso' => false, 'mensagem' => 'Não encontrada']);
    } else {
        $sql = "SELECT id_prova, titulo, enigma, imagem_url, pontuacao, ordem, local_correto FROM provas ORDER BY ordem ASC";
        $result = $conn->query($sql);
        $provas = [];
        if($result) {
            while ($row = $result->fetch_assoc()) {
                $provas[] = $row;
            }
        }
        echo json_encode(['sucesso' => true, 'provas' => $provas]);
    }
}

// ==========================================================
// 3. ATUALIZAR PROVA (PUT)
// ==========================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = file_get_contents('php://input');
    $dados = json_decode($input, true);
    
    $id = $dados['id_prova'] ?? 0;
    $titulo = $dados['titulo'] ?? '';
    $enigma = $dados['enigma'] ?? '';
    $imagem_url = $dados['imagem_url'] ?? null;
    $local_correto = $dados['local_correto'] ?? '';
    $pontuacao = $dados['pontuacao'] ?? 0;
    
    if (!$id) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'ID inválido']);
        exit;
    }
    
    $sql = "UPDATE provas SET titulo=?, enigma=?, imagem_url=?, local_correto=?, pontuacao=? WHERE id_prova=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssii", $titulo, $enigma, $imagem_url, $local_correto, $pontuacao, $id);
    
    if ($stmt->execute()) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Fase atualizada!']);
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao atualizar: ' . $stmt->error]);
    }
}

// ==========================================================
// 4. DELETAR PROVA (DELETE)
// ==========================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    // Lê o JSON enviado pelo JavaScript
    $input = file_get_contents("php://input");
    $dados = json_decode($input, true);
    $id = $dados['id'] ?? null;

    // Fallback: se não veio JSON, tenta ler da URL ou form-data
    if (!$id) {
        parse_str($input, $parsed);
        $id = $parsed['id'] ?? $_GET['id'] ?? null;
    }

    if (!$id) { 
        echo json_encode(['sucesso' => false, 'mensagem' => 'ID não fornecido']); 
        exit; 
    }
    
    if ($conn->query("DELETE FROM provas WHERE id_prova = $id")) {
        echo json_encode(['sucesso' => true, 'mensagem' => 'Deletado com sucesso']);
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao deletar: ' . $conn->error]);
    }
}
?>