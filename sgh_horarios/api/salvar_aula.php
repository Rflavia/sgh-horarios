<?php
// /api/salvar_aula.php
require '../config/conexao.php';
header('Content-Type: application/json');

$dados = json_decode(file_get_contents("php://input"), true);
$professor_id = $dados['professor_id'];
$bloco_id = $dados['bloco_id'];
$dia_semana = $dados['dia_semana'];
$turma_id = $dados['turma_id'];

// 1. Validar Choque de Horário
$sqlCheck = "SELECT t.nome AS turma_conflito 
             FROM sgh_grade g
             JOIN sgh_turmas t ON g.turma_id = t.id
             WHERE g.professor_id = ? AND g.bloco_id = ? AND g.dia_semana = ? AND g.turma_id != ?";
$stmt = $pdo->prepare($sqlCheck);
$stmt->execute([$professor_id, $bloco_id, $dia_semana, $turma_id]);

if ($stmt->rowCount() > 0) {
    $conflito = $stmt->fetch();
    echo json_encode(["status" => "erro", "msg" => "Professor já alocado na turma: " . $conflito['turma_conflito']]);
    exit;
}

// 2. Salvar na Grade (A matéria vem automaticamente pelo Join depois, garantindo que seja fixa)
$sqlInsert = "INSERT INTO sgh_grade (turma_id, bloco_id, dia_semana, professor_id) 
              VALUES (?, ?, ?, ?)
              ON DUPLICATE KEY UPDATE professor_id = ?"; 
// (Você precisaria criar uma UNIQUE KEY combinando turma_id, bloco_id, dia_semana)

$stmt = $pdo->prepare($sqlInsert);
$stmt->execute([$turma_id, $bloco_id, $dia_semana, $professor_id, $professor_id]);

echo json_encode(["status" => "sucesso", "msg" => "Aula registrada!"]);
?>