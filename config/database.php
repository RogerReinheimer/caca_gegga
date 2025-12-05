<?php
// Configurações do banco de dados
$host = '127.0.0.1';  // Sua porta customizada
$dbname = 'caca_tesouro';
$username = 'root';
$password = '';  // Senha vazia no XAMPP por padrão

// Criar conexão
$conn = new mysqli($host, $username, $password, $dbname);

// Verificar conexão
if ($conn->connect_error) {
    die(json_encode([
        'erro' => true,
        'mensagem' => 'Falha na conexão com o banco de dados'
    ]));
}

// Definir charset para UTF-8
$conn->set_charset("utf8mb4");

// Configurar timezone
date_default_timezone_set('America/Sao_Paulo');
?>
