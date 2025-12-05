<?php
require_once 'config/database.php';

echo json_encode([
    'sucesso' => true,
    'mensagem' => 'Conexão com o banco estabelecida com sucesso!',
    'banco' => $dbname
]);
?>
