<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagem'])) {
    
    $upload_dir = '../uploads/enigmas/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_tmp = $_FILES['imagem']['tmp_name'];
    $file_size = $_FILES['imagem']['size'];
    $file_ext = strtolower(pathinfo($_FILES['imagem']['name'], PATHINFO_EXTENSION));
    
    $extensoes_validas = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($file_ext, $extensoes_validas)) {
        echo json_encode(['erro' => true, 'mensagem' => 'Formato inválido']);
        exit;
    }
    
    if ($file_size > 5000000) { // 5MB
        echo json_encode(['erro' => true, 'mensagem' => 'Arquivo muito grande. Máximo 5MB']);
        exit;
    }
    
    $nome_arquivo = 'enigma_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($file_tmp, $caminho_completo)) {
        echo json_encode([
            'sucesso' => true,
            'url' => 'uploads/enigmas/' . $nome_arquivo
        ]);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao fazer upload']);
    }
} else {
    echo json_encode(['erro' => true, 'mensagem' => 'Nenhum arquivo enviado']);
}
?>
