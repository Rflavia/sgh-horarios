<?php
// api/excluir_bloco.php
require '../config/conexao.php';
header('Content-Type: application/json');

$dados = json_decode(file_get_contents("php://input"), true);
$id =$dados['id'];

try {
    // Proteção: Verifica se este bloco já tem aulas alocadas na grade principal
    $check =$pdo->prepare("SELECT id FROM sgh_grade WHERE bloco_id = ? LIMIT 1");
    $check->execute([$id]);
    
    if($check->rowCount() > 0) {
        echo json_encode(["status" => "erro", "msg" => "Não pode excluir este horário porque já existem professores alocados nele na Grade Regular. Limpe a grade primeiro."]);
        exit;
    }

    // Se estiver livre, exclui o bloco
    $sql = "DELETE FROM sgh_horarios_bloco WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);

    echo json_encode(["status" => "sucesso", "msg" => "Horário excluído com sucesso!"]);
} catch (PDOException $e) {
    echo json_encode(["status" => "erro", "msg" => $e->getMessage()]);
}
?>