<?php
// api/mover_grade_matriz.php
header('Content-Type: application/json; charset=utf-8');
require_once '../config/conexao.php';

$dados = json_decode(file_get_contents('php://input'), true);

$dia_origem    = isset($dados['dia_origem']) ? (int)$dados['dia_origem'] : 0;
$turma_origem  = isset($dados['turma_origem']) ? (int)$dados['turma_origem'] : 0;
$bloco_origem  = isset($dados['bloco_origem']) ? (int)$dados['bloco_origem'] : 0;

$dia_destino   = isset($dados['dia_destino']) ? (int)$dados['dia_destino'] : 0;
$turma_destino = isset($dados['turma_destino']) ? (int)$dados['turma_destino'] : 0;
$bloco_destino = isset($dados['bloco_destino']) ? (int)$dados['bloco_destino'] : 0;

if (!$dia_origem || !$turma_origem || !$bloco_origem || !$dia_destino || !$turma_destino || !$bloco_destino) {
    echo json_encode(['status' => 'erro', 'msg' => 'Dados incompletos para movimentação.']);
    exit;
}

if ($dia_origem === $dia_destino && $turma_origem === $turma_destino && $bloco_origem === $bloco_destino) {
    echo json_encode(['status' => 'erro', 'msg' => 'A origem e o destino são a mesma célula.']);
    exit;
}

$nomes_dias = [1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta'];

try {
    // Função auxiliar para buscar professor alocado numa célula
    $buscarCelula = $pdo->prepare("
        SELECT gm.*, COALESCE(NULLIF(p.nome_exibicao, ''), p.nome) AS nome, p.materia_fixa
        FROM sgh_grade_matriz gm
        JOIN sgh_professores p ON gm.professor_id = p.id
        WHERE gm.dia_semana = ? AND gm.turma_id = ? AND gm.bloco_id = ?
        LIMIT 1
    ");

    $buscarCelula->execute([$dia_origem, $turma_origem, $bloco_origem]);
    $profOrigem = $buscarCelula->fetch(PDO::FETCH_ASSOC);

    if (!$profOrigem) {
        echo json_encode(['status' => 'erro', 'msg' => 'A célula de origem está vazia.']);
        exit;
    }

    $buscarCelula->execute([$dia_destino, $turma_destino, $bloco_destino]);
    $profDestino = $buscarCelula->fetch(PDO::FETCH_ASSOC);

    if ($profDestino && (int)$profDestino['professor_id'] === (int)$profOrigem['professor_id']) {
        echo json_encode(['status' => 'erro', 'msg' => 'O mesmo professor já está alocado no destino selecionado.']);
        exit;
    }

    // Função auxiliar para checar choque de horário (ignorando as duas células envolvidas na operação)
    $checarConflito = $pdo->prepare("
        SELECT t.serie, t.nome AS turma_nome
        FROM sgh_grade_matriz gm
        JOIN sgh_turmas t ON gm.turma_id = t.id
        WHERE gm.dia_semana = :dia_check
          AND gm.bloco_id = :bloco_check
          AND :prof_id IN (gm.professor_id,gm.parceiro_id)
          AND NOT (gm.dia_semana = :dia_o AND gm.turma_id = :turma_o AND gm.bloco_id = :bloco_o)
          AND NOT (gm.dia_semana = :dia_d AND gm.turma_id = :turma_d AND gm.bloco_id = :bloco_d)
        LIMIT 1
    ");

    // 1. Verifica conflito do professor de ORIGEM indo para o DESTINO
    $checarConflito->execute([
        ':dia_check'   => $dia_destino,
        ':bloco_check' => $bloco_destino,
        ':prof_id'     => $profOrigem['professor_id'],
        ':dia_o'       => $dia_origem,
        ':turma_o'     => $turma_origem,
        ':bloco_o'     => $bloco_origem,
        ':dia_d'       => $dia_destino,
        ':turma_d'     => $turma_destino,
        ':bloco_d'     => $bloco_destino,
    ]);
    if ($conflito = $checarConflito->fetch(PDO::FETCH_ASSOC)) {
        $diaTxt = $nomes_dias[$dia_destino] ?? "Dia $dia_destino";
        echo json_encode([
            'status' => 'erro',
            'msg' => "Choque de horário! {$profOrigem['nome']} já tem aula na {$conflito['serie']} - {$conflito['turma_nome']} neste horário ({$diaTxt})."
        ]);
        exit;
    }

    // 2. Se houver troca, verifica conflito do professor de DESTINO indo para a ORIGEM
    if ($profDestino) {
        $checarConflito->execute([
            ':dia_check'   => $dia_origem,
            ':bloco_check' => $bloco_origem,
            ':prof_id'     => $profDestino['professor_id'],
            ':dia_o'       => $dia_origem,
            ':turma_o'     => $turma_origem,
            ':bloco_o'     => $bloco_origem,
            ':dia_d'       => $dia_destino,
            ':turma_d'     => $turma_destino,
            ':bloco_d'     => $bloco_destino,
        ]);
        if ($conflitoDest = $checarConflito->fetch(PDO::FETCH_ASSOC)) {
            $diaTxt = $nomes_dias[$dia_origem] ?? "Dia $dia_origem";
            echo json_encode([
                'status' => 'erro',
                'msg' => "Choque na troca! {$profDestino['nome']} já tem aula na {$conflitoDest['serie']} - {$conflitoDest['turma_nome']} neste horário ({$diaTxt})."
            ]);
            exit;
        }
    }

    // Executa a movimentação ou troca de forma atômica
    foreach ([[$profOrigem,$dia_destino,$bloco_destino],[$profDestino,$dia_origem,$bloco_origem]] as [$item,$dia,$bloco]) {
        if(empty($item['parceiro_id'])) continue;
        $checarConflito->execute([':dia_check'=>$dia,':bloco_check'=>$bloco,':prof_id'=>$item['parceiro_id'],
            ':dia_o'=>$dia_origem,':turma_o'=>$turma_origem,':bloco_o'=>$bloco_origem,
            ':dia_d'=>$dia_destino,':turma_d'=>$turma_destino,':bloco_d'=>$bloco_destino]);
        if($checarConflito->fetch()){
            echo json_encode(['status'=>'erro','msg'=>'Choque com o segundo professor.']);exit;
        }
    }
    $pdo->beginTransaction();

    $stmtDelete = $pdo->prepare("DELETE FROM sgh_grade_matriz WHERE dia_semana = ? AND turma_id = ? AND bloco_id = ?");
    $stmtInsert = $pdo->prepare("INSERT INTO sgh_grade_matriz (dia_semana, turma_id, bloco_id, professor_id,parceiro_id,materia_a,materia_b) VALUES (?, ?, ?, ?,?,?,?)");

    // Remove ambos primeiro para evitar conflito de chave única durante a troca
    $stmtDelete->execute([$dia_origem, $turma_origem, $bloco_origem]);
    if ($profDestino) {
        $stmtDelete->execute([$dia_destino, $turma_destino, $bloco_destino]);
    }

    // Insere professor de origem no destino
    $stmtInsert->execute([$dia_destino, $turma_destino, $bloco_destino, $profOrigem['professor_id'],$profOrigem['parceiro_id'],$profOrigem['materia_a'],$profOrigem['materia_b']]);

    // Se era troca, insere professor de destino na origem
    if ($profDestino) {
        $stmtInsert->execute([$dia_origem, $turma_origem, $bloco_origem, $profDestino['professor_id'],$profDestino['parceiro_id'],$profDestino['materia_a'],$profDestino['materia_b']]);
    }

    $pdo->commit();

    echo json_encode([
        'status'            => 'sucesso',
        'acao'              => $profDestino ? 'trocar' : 'mover',
        'msg'               => $profDestino ? 'Professores trocados com sucesso!' : 'Professor movido com sucesso!',
        'origem_atualizada' => $profDestino ?: null,
        'destino_atualizado'=> $profOrigem
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status' => 'erro', 'msg' => 'Erro ao mover horário: ' . $e->getMessage()]);
}
