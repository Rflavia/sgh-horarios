<?php
// api/editar_bloco.php
require '../config/conexao.php';
header('Content-Type: application/json');

$dados = json_decode(file_get_contents("php://input"), true);

$id = $dados['id'];
$ordem = $dados['ordem'];
$tipo = $dados['tipo'];
$hora_inicio = $dados['hora_inicio'];
$hora_fim = $dados['hora_fim'];
$descricao = $dados['descricao'];

try {
    $sql = "UPDATE sgh_horarios_bloco 
            SET ordem = ?, tipo = ?, hora_inicio = ?, hora_fim = ?, descricao = ? 
            WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ordem, $tipo, $hora_inicio, $hora_fim, $descricao, $id]);

    echo json_encode(["status" => "sucesso", "msg" => "Horário atualizado com sucesso!"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "erro", "msg" => $e->getMessage()]);
}
?>