<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/database.php';

$id_equipe = isset($_GET['id_equipe']) ? intval($_GET['id_equipe']) : 0;

try {
    $nivel_equipe = 1; // Padrão

    // 1. Se tiver ID da equipe, busca o nível dela no banco
    if ($id_equipe > 0) {
        $sql = "SELECT nivel_atual FROM equipes WHERE id_equipe = $id_equipe";
        $res = $conn->query($sql);
        if ($res && $row = $res->fetch_assoc()) {
            $nivel_equipe = intval($row['nivel_atual']);
        }
    }

    // 2. Busca TODAS as provas ativas
    $query = "SELECT id_prova, titulo, enigma, imagem_url, pontuacao, ordem 
              FROM provas 
              WHERE ativa = 1 
              ORDER BY ordem ASC";
              
    $result = $conn->query($query);

    $provas = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Opcional: Se quiser esconder o enigma das fases futuras por segurança no backend:
            /*
            if ($row['ordem'] > $nivel_equipe) {
                $row['enigma'] = "Bloqueado";
                $row['imagem_url'] = null;
            }
            */
            $provas[] = $row;
        }
    }

    echo json_encode([
        'sucesso' => true,
        'nivel_equipe' => $nivel_equipe, // Importante para o cadeado!
        'provas' => $provas
    ]);

} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro: ' . $e->getMessage()]);
}
?>