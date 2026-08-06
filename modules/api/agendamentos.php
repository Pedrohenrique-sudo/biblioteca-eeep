<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../../includes/Database.php';
require_once '../../includes/auth.php';

$db = (new Database())->getConnection();

$stmt =$db->prepare("
    SELECT a.id, r.nome as recurso, u.nome as usuario, a.data, a.hora_inicio, a.hora_fim, a.status 
    FROM agendamentos a
    JOIN recursos r ON a.recurso_id = r.id
    JOIN usuarios u ON a.usuario_id = u.id
    ORDER BY a.data DESC, a.hora_inicio DESC
");
$stmt->execute();
$agendamentos =$stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'status' => 'success',
    'data' => $agendamentos
]);
