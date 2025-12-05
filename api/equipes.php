<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// ==========================================================
// CRIAR NOVA EQUIPE (POST)
// ==========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $nome = $dados['nome'] ?? '';
    $senha = $dados['senha'] ?? '';
    $cor = $dados['cor'] ?? '#333';
    $logo = $dados['logo_url'] ?? null;
    $lider = $dados['lider'] ?? '';
    $vice = $dados['vice'] ?? '';
    $membrosExtras = $dados['membros'] ?? []; // Pega a lista de membros extras

    if (empty($nome) || empty($senha)) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Nome e senha obrigatórios']); exit;
    }

    $conn->begin_transaction();
    try {
        // 1. Criar a Equipe
        $stmt = $conn->prepare("INSERT INTO equipes (nome, senha, cor, logo_url) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nome, $senha, $cor, $logo);
        $stmt->execute();
        $id = $conn->insert_id;

        // Preparar query para inserir membros
        $stmtM = $conn->prepare("INSERT INTO membros_equipe (id_equipe, nome, cargo) VALUES (?, ?, ?)");

        // 2. Inserir Líder
        $liderCargo = 'lider';
        $stmtM->bind_param("iss", $id, $lider, $liderCargo);
        $stmtM->execute();

        // 3. Inserir Vice (se houver)
        if (!empty($vice)) {
            $viceCargo = 'vice';
            $stmtM->bind_param("iss", $id, $vice, $viceCargo);
            $stmtM->execute();
        }

        // 4. Inserir Membros Extras (AQUI ESTAVA FALTANDO)
        $membroCargo = 'membro';
        foreach ($membrosExtras as $nm) {
            if (!empty($nm)) {
                $stmtM->bind_param("iss", $id, $nm, $membroCargo);
                $stmtM->execute();
            }
        }

        $conn->commit();
        echo json_encode(['sucesso' => true, 'mensagem' => 'Equipe criada com sucesso!']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['sucesso' => false, 'mensagem' => 'Erro: ' . $e->getMessage()]);
    }
}

// ==========================================================
// LISTAR EQUIPES (GET)
// ==========================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "SELECT * FROM equipes ORDER BY nome";
    $result = $conn->query($sql);
    $equipes = [];
    
    while ($row = $result->fetch_assoc()) {
        // Buscar membros dessa equipe
        $resMem = $conn->query("SELECT nome, cargo FROM membros_equipe WHERE id_equipe = " . $row['id_equipe']);
        $membros = [];
        while ($m = $resMem->fetch_assoc()) {
            $membros[] = $m;
        }
        
        $row['membros'] = $membros;
        $equipes[] = $row;
    }
    echo json_encode(['sucesso' => true, 'equipes' => $equipes]);
}

// ==========================================================
// ATUALIZAR EQUIPE (PUT)
// ==========================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $dados = json_decode(file_get_contents('php://input'), true);
    $id = $dados['id_equipe'] ?? 0;
    
    if(!$id) { echo json_encode(['sucesso' => false, 'mensagem' => 'ID faltando']); exit; }

    $nome = $dados['nome'];
    $senha = $dados['senha'];
    $cor = $dados['cor'];
    $logo = $dados['logo_url'];
    $lider = $dados['lider'];
    $vice = $dados['vice'];
    $membrosExtras = $dados['membros'] ?? [];

    $conn->begin_transaction();
    try {
        // 1. Atualizar dados básicos
        $stmt = $conn->prepare("UPDATE equipes SET nome=?, senha=?, cor=?, logo_url=? WHERE id_equipe=?");
        $stmt->bind_param("ssssi", $nome, $senha, $cor, $logo, $id);
        $stmt->execute();

        // 2. Limpar membros antigos para recriar (Maneira mais fácil de atualizar lista)
        $conn->query("DELETE FROM membros_equipe WHERE id_equipe = $id");
        
        $stmtM = $conn->prepare("INSERT INTO membros_equipe (id_equipe, nome, cargo) VALUES (?, ?, ?)");
        
        // 3. Re-inserir Líder
        $c1 = 'lider'; 
        $stmtM->bind_param("iss", $id, $lider, $c1); 
        $stmtM->execute();
        
        // 4. Re-inserir Vice
        if(!empty($vice)) {
            $c2 = 'vice'; 
            $stmtM->bind_param("iss", $id, $vice, $c2); 
            $stmtM->execute();
        }

        // 5. Re-inserir Membros Extras (AQUI TAMBÉM FALTAVA)
        $c3 = 'membro';
        foreach ($membrosExtras as $nm) {
            if (!empty($nm)) {
                $stmtM->bind_param("iss", $id, $nm, $c3);
                $stmtM->execute();
            }
        }

        $conn->commit();
        echo json_encode(['sucesso' => true]);
    } catch(Exception $e) {
        $conn->rollback();
        echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
    }
}

// ==========================================================
// DELETAR EQUIPE (DELETE)
// ==========================================================
elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = file_get_contents("php://input");
    $dados = json_decode($input, true);
    $id = $dados['id'] ?? null;

    if (!$id) {
        parse_str($input, $parsed);
        $id = $parsed['id'] ?? null;
    }

    if (!$id) { echo json_encode(['sucesso' => false, 'mensagem' => 'ID invalido']); exit; }

    // O DELETE CASCADE do banco deve apagar os membros automaticamente
    if ($conn->query("DELETE FROM equipes WHERE id_equipe = $id")) {
        echo json_encode(['sucesso' => true]);
    } else {
        echo json_encode(['sucesso' => false]);
    }
}
?>