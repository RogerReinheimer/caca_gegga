<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['logo'])) {
    
    $upload_dir = '../uploads/logos/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_tmp = $_FILES['logo']['tmp_name'];
    $file_size = $_FILES['logo']['size'];
    $file_ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
    
    $extensoes_validas = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array($file_ext, $extensoes_validas)) {
        echo json_encode(['erro' => true, 'mensagem' => 'Formato inválido']);
        exit;
    }
    
    if ($file_size > 2000000) { // 2MB
        echo json_encode(['erro' => true, 'mensagem' => 'Arquivo muito grande. Máximo 2MB']);
        exit;
    }
    
    $nome_arquivo = 'logo_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
    $caminho_completo = $upload_dir . $nome_arquivo;
    
    if (move_uploaded_file($file_tmp, $caminho_completo)) {
        echo json_encode([
            'sucesso' => true,
            'url' => 'uploads/logos/' . $nome_arquivo
        ]);
    } else {
        echo json_encode(['erro' => true, 'mensagem' => 'Erro ao fazer upload']);
    }
} else {
    echo json_encode(['erro' => true, 'mensagem' => 'Nenhum arquivo enviado']);
}
?>
