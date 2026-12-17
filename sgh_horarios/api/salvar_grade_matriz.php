<?php
require '../config/conexao.php';
header('Content-Type: application/json');

$dados = json_decode(file_get_contents("php://input"), true);

$dia = $dados['dia_semana'] ?? null;
$turma = $dados['turma_id'] ?? null;
$bloco = $dados['bloco_id'] ?? null;
$prof = $dados['professor_id'] ?? null;

if (!$dia || !$turma || !$bloco) {
    echo json_encode(['status' => 'erro', 'msg' => 'Dados incompletos.']);
    exit;
}

try {
    // Se o professor vier vazio, significa que o utilizador quer "Limpar" o horário
    if (empty($prof)) {
        $stmt = $pdo->prepare("DELETE FROM sgh_grade_matriz WHERE dia_semana = ? AND turma_id = ? AND bloco_id = ?");
        $stmt->execute([$dia, $turma, $bloco]);
        echo json_encode(['status' => 'sucesso', 'msg' => 'Horário limpo com sucesso.']);
        exit;
    }

    // REGRA DE NEGÓCIO: Prevenção de Choque de Horário
    // Verifica se o professor já está a dar aula noutra turma NESTE MESMO dia e bloco
    $parceiro = (int)($dados['parceiro_id']??0) ?: null;
    if ((int)$prof===$parceiro) {echo json_encode(['status'=>'erro','msg'=>'Escolha dois professores diferentes.']);exit;}
    $check = $pdo->prepare("
        SELECT t.nome as nome_turma 
        FROM sgh_grade_matriz gm
        JOIN sgh_turmas t ON gm.turma_id = t.id
        WHERE gm.dia_semana = ? AND gm.bloco_id = ? AND (? IN (gm.professor_id,gm.parceiro_id) OR ? IN (gm.professor_id,gm.parceiro_id)) AND gm.turma_id != ?
    ");
    $check->execute([$dia, $bloco, $prof, $parceiro, $turma]);
    
    if ($check->rowCount() > 0) {
        $conflito = $check->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'erro', 'msg' => 'Choque de Horário! Este professor já está alocado na turma ' . $conflito['nome_turma'] . ' neste mesmo horário.']);
        exit;
    }

    // Se não houver choque, insere ou atualiza (Usando INSERT ... ON DUPLICATE KEY UPDATE nativo do MySQL)
    // Como criámos uma UNIQUE KEY (dia_semana, turma_id, bloco_id), isto funciona perfeitamente.
    $sql = "INSERT INTO sgh_grade_matriz (dia_semana, turma_id, bloco_id, professor_id,parceiro_id) 
            VALUES (?, ?, ?, ?,?)
            ON DUPLICATE KEY UPDATE materia_a=IF(professor_id=VALUES(professor_id),materia_a,NULL),materia_b=IF(parceiro_id=VALUES(parceiro_id),materia_b,NULL),professor_id=VALUES(professor_id),parceiro_id=VALUES(parceiro_id)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$dia, $turma, $bloco, $prof,$parceiro]);

    echo json_encode(['status' => 'sucesso', 'msg' => 'Aula alocada!']);

} catch (PDOException $e) {
    echo json_encode(['status' => 'erro', 'msg' => 'Erro BD: ' . $e->getMessage()]);
}
?>