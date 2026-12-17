<?php
// api/editar_professor.php
require '../config/conexao.php'; // Certifique-se de que este ficheiro existe e tem os dados do seu MySQL
header('Content-Type: application/json');

// Recebe os dados em formato JSON vindos do JavaScript (fetch)
$dados = json_decode(file_get_contents("php://input"), true);

$nome = $dados['nome'];
$materia_fixa = $dados['materia_fixa'];
$meta_semanal = $dados['meta_semanal'];

try {
    // Atualiza os dados do professor na base de dados usando o PDO
    // NOTA: Num sistema real, é recomendado usar o ID (id_professor) no WHERE em vez do nome
    $sql = "UPDATE sgh_professores SET materia_fixa = ?, meta_semanal = ? WHERE nome = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$materia_fixa, $meta_semanal, $nome]);

    echo json_encode(["status" => "sucesso", "msg" => "Professor atualizado."]);
} catch (PDOException $e) {
    echo json_encode(["status" => "erro", "msg" => $e->getMessage()]);
}
?>