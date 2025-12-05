<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_equipe = $_POST['id_equipe'] ?? null;
    $id_prova = $_POST['id_prova'] ?? null;
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    
    // Validações
    if (!$id_equipe || !$id_prova) {
        echo json_encode(['erro' => true, 'mensagem' => 'Dados incompletos']);
        exit;
    }
    
    // Verifica se o arquivo foi enviado
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        
        $upload_dir = '../uploads/fotos/';
        
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_tmp = $_FILES['foto']['tmp_name'];
        $file_size = $_FILES['foto']['size'];
        $file_ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        
        // Validações
        $extensoes_validas = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_ext, $extensoes_validas)) {
            echo json_encode(['erro' => true, 'mensagem' => 'Formato inválido. Use JPG, PNG ou GIF']);
            exit;
        }
        
        if ($file_size > 5000000) { // 5MB
            echo json_encode(['erro' => true, 'mensagem' => 'Arquivo muito grande. Máximo 5MB']);
            exit;
        }
        
        // Gera nome único
        $nome_arquivo = 'foto_' . $id_equipe . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
        $caminho_completo = $upload_dir . $nome_arquivo;
        
        // Move o arquivo
        if (move_uploaded_file($file_tmp, $caminho_completo)) {
            
            $caminho_relativo = 'uploads/fotos/' . $nome_arquivo;
            
            // Salva no banco
            $sql = "INSERT INTO fotos_validacao (id_equipe, id_prova, foto_url, latitude, longitude, status) 
                    VALUES (?, ?, ?, ?, ?, 'pendente')";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iisdd", $id_equipe, $id_prova, $caminho_relativo, $latitude, $longitude);
            
            if ($stmt->execute()) {
                echo json_encode([
                    'sucesso' => true,
                    'mensagem' => 'Foto enviada com sucesso! Aguarde validação.',
                    'id_foto' => $conn->insert_id,
                    'url' => $caminho_relativo
                ]);
            } else {
                echo json_encode(['erro' => true, 'mensagem' => 'Erro ao salvar no banco']);
            }
            
        } else {
            echo json_encode(['erro' => true, 'mensagem' => 'Erro ao fazer upload']);
        }
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Nenhuma foto enviada']);
    }
}
?>
