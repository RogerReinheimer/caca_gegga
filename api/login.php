<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Recebe os dados JSON
    $dados = json_decode(file_get_contents('php://input'), true);
    
    $tipo_login = $dados['tipo'] ?? '';
    
    // LOGIN DO ADMIN
    if ($tipo_login === 'admin') {
        $email = $dados['email'] ?? '';
        $senha = $dados['senha'] ?? '';
        
        if (empty($email) || empty($senha)) {
            echo json_encode(['erro' => true, 'mensagem' => 'Preencha todos os campos']);
            exit;
        }
        
        $sql = "SELECT * FROM usuarios WHERE email = ? AND tipo = 'admin'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $usuario = $result->fetch_assoc();
            
            // Verifica a senha com password_verify
            if (password_verify($senha, $usuario['senha'])) {
                echo json_encode([
                    'sucesso' => true,
                    'tipo' => 'admin',
                    'usuario' => [
                        'id' => $usuario['id_usuario'],
                        'nome' => $usuario['nome'],
                        'email' => $usuario['email']
                    ]
                ]);
            } else {
                echo json_encode(['erro' => true, 'mensagem' => 'Senha incorreta']);
            }
        } else {
            echo json_encode(['erro' => true, 'mensagem' => 'Usuário não encontrado']);
        }
    }
    
    // LOGIN DA EQUIPE
    elseif ($tipo_login === 'equipe') {
        $id_equipe = $dados['id_equipe'] ?? '';
        $senha = $dados['senha'] ?? '';
        
        if (empty($id_equipe) || empty($senha)) {
            echo json_encode(['erro' => true, 'mensagem' => 'Selecione uma equipe e digite a senha']);
            exit;
        }
        
        $sql = "SELECT * FROM equipes WHERE id_equipe = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_equipe);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $equipe = $result->fetch_assoc();
            
            // Verifica senha (pode ser simples por enquanto, depois usamos hash)
            if ($senha === $equipe['senha']) {
                echo json_encode([
                    'sucesso' => true,
                    'tipo' => 'equipe',
                    'equipe' => [
                        'id' => $equipe['id_equipe'],
                        'nome' => $equipe['nome'],
                        'cor' => $equipe['cor'],
                        'pontuacao' => $equipe['pontuacao_total'],
                        'nivel' => $equipe['nivel_atual']
                    ]
                ]);
            } else {
                echo json_encode(['erro' => true, 'mensagem' => 'Senha incorreta']);
            }
        } else {
            echo json_encode(['erro' => true, 'mensagem' => 'Equipe não encontrada']);
        }
    }
    
    else {
        echo json_encode(['erro' => true, 'mensagem' => 'Tipo de login inválido']);
    }
    
} else {
    echo json_encode(['erro' => true, 'mensagem' => 'Método não permitido']);
}
?>
