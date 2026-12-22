<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
function exigir($ok,$msg){
    if (!$ok) throw new DomainException($msg);
}
try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        throw new DomainException('Confirme pela tela de importação.');
    }
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
        && in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1','::1'], true);
    if (!$local && !isset($_SESSION['usuario_id'])) {
        http_response_code(401);
        throw new DomainException('Entre no painel do Único e reabra a importação.');
    }
    $token = $_SESSION['excel_token'] ?? null;
    if (!is_string($token) || $token === '' || !hash_equals($token, $_SERVER['HTTP_X_SGH'] ?? '')) {
        http_response_code(403);
        throw new DomainException('A prévia expirou. Reabra a importação e selecione a planilha novamente.');
    }
    require __DIR__.'/config/conexao.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $banco = $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($banco === 'u639398302_editoraunico') {
        exigir(isset($_SESSION['usuario_id']), 'Entre no painel do Único e reabra a importação.');
    } else {
        exigir($local && $banco === 'sgh_bd', 'Confira o banco configurado na conexão do módulo Horários.');
    }
    $body=json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
    $pdo->beginTransaction();
    $old=$pdo->query('SELECT * FROM sgh_grade_matriz ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_ASSOC);
    exigir(hash('sha256',json_encode($old))===($_SESSION['excel_hash']??''),'A matriz mudou. Reabra a importação.');
    $turmas=$pdo->query('SELECT id,nome FROM sgh_turmas ORDER BY ordem FOR UPDATE')->fetchAll(PDO::FETCH_KEY_PAIR);
    $horas=$pdo->query("SELECT LEFT(hora_inicio,5),id FROM sgh_horarios_bloco WHERE tipo='Aula'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $prof=$pdo->query("SELECT id,nome_exibicao,materia_fixa FROM sgh_professores WHERE tipo='Professor' AND ativo=1 FOR UPDATE")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    $slots=[];
    foreach(range(1,5) as $d) foreach($horas as $h=>$b) foreach($turmas as $t=>$nome) $slots["$d/$h/$t"]=$b;
    exigir(count($slots)>0 && is_array($body) && count($body)===count($slots),'A semana não corresponde às turmas e horários cadastrados.');
    $novos=[]; $joao=null;
    foreach($body as $cell){
        exigir(is_array($cell)&&count($cell)===4,'Célula inválida.');
        [$d,$h,$t,$ids]=$cell;
        $key="$d/$h/$t";
        exigir(isset($slots[$key])&&is_array($ids)&&count($ids)<=2,'Horário ausente ou duplicado. Confira a planilha.');
        $b=$slots[$key]; unset($slots[$key]);
        if (!$ids) continue;
        $pair=[null,null]; $mat=[null,null];
        foreach(array_values($ids) as $i=>$entry){
            [$id,$hist]=$entry;
            if ($id==='novo'){
                if (!$joao){
                    foreach($prof as $pid=>$p) if ($p['nome_exibicao']==='João' && $p['materia_fixa']==='Química') $joao=$pid;
                    if (!$joao){
                        $pdo->exec("INSERT INTO sgh_professores(nome,nome_exibicao,materia_fixa,tipo,ativo) VALUES('João','João','Química','Professor',1)");
                        $joao=$pdo->lastInsertId();
                        $prof[$joao]=['nome_exibicao'=>'João','materia_fixa'=>'Química'];
                    }
                }
                $id=$joao;
            }
            exigir(isset($prof[$id]) && !in_array((int)$id,$pair,true),'Professor inválido ou repetido na mesma aula.');
            $pair[$i]=(int)$id;
            if ($hist && $prof[$id]['nome_exibicao']==='Pavan') $mat[$i]='História';
        }
        $novos[]=[$d,$t,$b,$pair[0],$pair[1],$mat[0],$mat[1]];
    }
    exigir($novos && !$slots,'Semana incompleta ou vazia.');
    $pdo->prepare('INSERT INTO sgh_copia_excel(conteudo) VALUES(?)')->execute([json_encode($old,JSON_THROW_ON_ERROR)]);
    $pdo->exec("UPDATE sgh_turmas SET nome='EXCELÊNCIA' WHERE id=25 AND serie='3ª SÉRIE' AND nome='EDUCAÇÃO'");
    $pdo->exec('DELETE FROM sgh_grade_matriz WHERE dia_semana BETWEEN 1 AND 5');
    $ins=$pdo->prepare('INSERT INTO sgh_grade_matriz(dia_semana,turma_id,bloco_id,professor_id,parceiro_id,materia_a,materia_b) VALUES(?,?,?,?,?,?,?)');
    foreach($novos as $row) $ins->execute($row);
    $pdo->commit();
    unset($_SESSION['excel_token'], $_SESSION['excel_hash']);
    echo json_encode(['ok'=>true]);
} catch(Throwable $e){
    if(isset($pdo)&&$pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['erro'=>$e instanceof DomainException?$e->getMessage():'Falha ao salvar. Peça ao administrador para conferir a conexão e as tabelas do módulo Horários.']);
}
