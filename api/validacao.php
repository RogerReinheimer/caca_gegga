<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// LISTAR FOTOS PENDENTES (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    
    $status = $_GET['status'] ?? 'pendente';
    
    $sql = "SELECT 
                fv.*,
                e.nome as nome_equipe,
                e.cor as cor_equipe,
                p.titulo as titulo_prova,
                p.local_correto
            FROM fotos_validacao fv
            INNER JOIN equipes e ON fv.id_equipe = e.id_equipe
            INNER JOIN provas p ON fv.id_prova = p.id_prova
            WHERE fv.status = ?
            ORDER BY fv.enviado_em DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $status);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $fotos = [];
    while ($row = $result->fetch_assoc()) {
        $fotos[] = $row;
    }
    
    echo json_encode([
        'sucesso' => true,
        'fotos' => $fotos,
        'total' => count($fotos)
    ]);
}

// VALIDAR FOTO (POST)
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $id_foto = $dados['id_foto'] ?? null;
    $acao = $dados['acao'] ?? null;
    // Se quiser salvar comentário no futuro, adicione aqui
    
    if (!$id_foto || !$acao) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dados incompletos']);
        exit;
    }
    
    // Buscar informações
    $sql = "SELECT fv.*, p.pontuacao 
            FROM fotos_validacao fv
            INNER JOIN provas p ON fv.id_prova = p.id_prova
            WHERE fv.id_foto = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_foto);
    $stmt->execute();
    $foto = $stmt->get_result()->fetch_assoc();
    
    if (!$foto) {
        echo json_encode(['erro' => true, 'mensagem' => 'Foto não encontrada']);
        exit;
    }
    
    $conn->begin_transaction();
    
    try {
        if ($acao === 'aprovar') {
            // 1. Atualizar status da foto
            $sql = "UPDATE fotos_validacao 
                    SET status = 'aprovada', validado_em = NOW() 
                    WHERE id_foto = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_foto);
            $stmt->execute();
            
            // 2. Adicionar pontos à equipe
            $sql = "UPDATE equipes SET pontuacao_total = pontuacao_total + ? WHERE id_equipe = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $foto['pontuacao'], $foto['id_equipe']);
            $stmt->execute();
            
            // 3. Marcar progresso como concluído
            $sql = "INSERT INTO progresso_equipes (id_equipe, id_prova, concluida, pontos_ganhos, tempo_conclusao)
                    VALUES (?, ?, TRUE, ?, NOW())
                    ON DUPLICATE KEY UPDATE 
                    concluida = TRUE, 
                    pontos_ganhos = ?, 
                    tempo_conclusao = NOW()";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiii", $foto['id_equipe'], $foto['id_prova'], $foto['pontuacao'], $foto['pontuacao']);
            $stmt->execute();
            
            // 4. Recalcular Nível (CORREÇÃO AQUI)
            $sqlNivel = "UPDATE equipes SET nivel_atual = (
                            SELECT COUNT(*) + 1 FROM progresso_equipes 
                            WHERE id_equipe = ? AND concluida = 1
                         ) WHERE id_equipe = ?";
            $stmtNivel = $conn->prepare($sqlNivel);
            $stmtNivel->bind_param("ii", $foto['id_equipe'], $foto['id_equipe']);
            $stmtNivel->execute();
            
            $conn->commit();
            
            echo json_encode([
                'sucesso' => true,
                'mensagem' => 'Foto aprovada! Pontos e nível atualizados.'
            ]);
            
        } elseif ($acao === 'rejeitar') {
            // Apenas rejeitar
            $sql = "UPDATE fotos_validacao 
                    SET status = 'rejeitada', validado_em = NOW() 
                    WHERE id_foto = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_foto);
            $stmt->execute();
            
            $conn->commit();
            
            echo json_encode([
                'sucesso' => true,
                'mensagem' => 'Foto rejeitada.'
            ]);
        }
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao processar: ' . $e->getMessage()]);
    }
}
?>