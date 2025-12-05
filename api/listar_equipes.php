
<?php
//teste//
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

$sql = "SELECT id_equipe, nome, cor FROM equipes ORDER BY nome";
$result = $conn->query($sql);

$equipes = [];
while ($row = $result->fetch_assoc()) {
    $equipes[] = $row;
}

echo json_encode([
    'sucesso' => true,
    'equipes' => $equipes
]);
?>
