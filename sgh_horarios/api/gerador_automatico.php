<?php
// api/gerador_automatico.php
require '../config/conexao.php';
header('Content-Type: application/json');

try {
    // 1. Limpa toda a Grade Matriz para gerar uma nova (Opcional, mas recomendado para o gerador rodar limpo)
    $pdo->exec("DELETE FROM sgh_grade_matriz");

    // 2. Carrega as estruturas
    $turmas = $pdo->query("SELECT id FROM sgh_turmas ORDER BY ordem ASC")->fetchAll(PDO::FETCH_COLUMN);
    $blocos = $pdo->query("SELECT id FROM sgh_horarios_bloco WHERE tipo = 'Aula' ORDER BY ordem ASC")->fetchAll(PDO::FETCH_COLUMN);
    
    // Carrega professores ativos (exclui Monitores e Fiscais da Grade Matriz)
    $stmtProf = $pdo->query("SELECT id, meta_semanal FROM sgh_professores WHERE tipo = 'Professor' AND ativo = 1");
    $professores = [];
    while ($p = $stmtProf->fetch(PDO::FETCH_ASSOC)) {
        $p['aulas_alocadas'] = 0; // Inicia o contador de aulas dadas na semana
        $professores[$p['id']] = $p;
    }

    $dias = [1, 2, 3, 4, 5]; // Segunda a Sexta
    $aulas_sucesso = 0;
    $buracos = 0;

    // 3. O Algoritmo de Preenchimento (Dia -> Bloco de Horário -> Turma)
    $stmtInsert = $pdo->prepare("INSERT INTO sgh_grade_matriz (dia_semana, turma_id, bloco_id, professor_id) VALUES (?, ?, ?, ?)");

    foreach ($dias as $dia) {
        foreach ($blocos as $bloco) {
            
            // Registo de quem já está a dar aula neste exato dia e horário
            $professores_ocupados_agora = []; 

            foreach ($turmas as $turma) {
                
                // Filtra os professores disponíveis para ESTA célula
                $candidatos = [];
                foreach ($professores as $id => $dados) {
                    if (
                        !in_array($id, $professores_ocupados_agora) && // Não está noutra sala agora
                        $dados['aulas_alocadas'] < $dados['meta_semanal'] // Ainda não bateu a meta semanal
                    ) {
                        $candidatos[] = $id;
                    }
                }

                if (count($candidatos) > 0) {
                    // Escolhe um professor aleatório entre os disponíveis
                    $prof_escolhido = $candidatos[array_rand($candidatos)];
                    
                    // Aloca no banco
                    $stmtInsert->execute([$dia, $turma, $bloco, $prof_escolhido]);
                    
                    // Regista que ele está ocupado neste horário e soma 1 na carga horária dele
                    $professores_ocupados_agora[] = $prof_escolhido;
                    $professores[$prof_escolhido]['aulas_alocadas']++;
                    $aulas_sucesso++;
                } else {
                    // Se não sobrou ninguém livre com meta disponível, o horário fica vago (Buraco)
                    $buracos++;
                }
            }
        }
    }

    echo json_encode([
        'status' => 'sucesso', 
        'msg' => "Grade gerada! Foram alocadas $aulas_sucesso aulas. Ficaram $buracos horários vagos devido à limitação de carga horária."
    ]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'erro', 'msg' => 'Erro ao gerar: ' . $e->getMessage()]);
}
?>