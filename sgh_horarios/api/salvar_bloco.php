<?php
// api/salvar_bloco.php
require '../config/conexao.php';
header('Content-Type: application/json');

$dados = json_decode(file_get_contents("php://input"), true);

$ordem = $dados['ordem'];
$tipo = $dados['tipo']; // 'Aula' ou 'Intervalo'
$hora_inicio = $dados['hora_inicio'];
$hora_fim = $dados['hora_fim'];
$descricao = $dados['descricao'];

try {
    $sql = "INSERT INTO sgh_horarios_bloco (ordem, tipo, hora_inicio, hora_fim, descricao) 
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$ordem, $tipo, $hora_inicio, $hora_fim, $descricao]);

    echo json_encode(["status" => "sucesso", "msg" => "Bloco/Intervalo registado com sucesso!"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "erro", "msg" => $e->getMessage()]);
}
?>