<?php
session_start();
require_once __DIR__.'/config/conexao.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$_SESSION['matriz3'] ??= bin2hex(random_bytes(24));
function lista($sql){global $pdo;return $pdo->query($sql)->fetchAll(PDO::FETCH_NUM);}
function validar($ok,$msg){if(!$ok)throw new DomainException($msg);}
$tur=lista("SELECT id,serie,nome FROM sgh_turmas ORDER BY ordem");
$bl=lista("SELECT id,LEFT(hora_inicio,5),LEFT(hora_fim,5),tipo FROM sgh_horarios_bloco ORDER BY ordem");
$pr=lista("SELECT id,COALESCE(NULLIF(nome_exibicao,''),nome),materia_fixa,ativo FROM sgh_professores WHERE tipo='Professor' ORDER BY 2");
$post=$_SERVER['REQUEST_METHOD']==='POST';
if(!lista("SHOW COLUMNS FROM sgh_grade_matriz LIKE 'cor'"))exit('Importe Preparar_V3.sql no banco local e atualize esta página.');
if($post){header('Content-Type: application/json');$pdo->beginTransaction();}
try{
 $rows=lista('SELECT dia_semana,turma_id,bloco_id,professor_id,parceiro_id,materia_a,materia_b,cor FROM sgh_grade_matriz ORDER BY id'.($post?' FOR UPDATE':''));
 $grade=[];
 foreach($rows as $r)$grade[implode('-',array_slice($r,0,3))]=array_slice($r,3);
 $hash=hash('sha256',json_encode($rows));
 $undo=$_SESSION['voltar3']??null;
 if($post){
  validar(hash_equals($_SESSION['matriz3'],$_SERVER['HTTP_X_SGH']??''),'Atualize a página.');
  $in=json_decode(file_get_contents('php://input'),true);
  validar(($in['hash']??'')===$hash,'A grade mudou. Atualize a página.');
  $op=$in['op'];$k=$in['k']??'';$j=$in['j']??'';
  $valid=[];
  foreach(range(1,5) as $d)foreach($tur as $t)foreach($bl as $b)if($b[3]==='Aula')$valid[$d.'-'.$t[0].'-'.$b[0]]=true;
  $a=$grade[$k]??null;$prev=[];
  if($op==='undo'){
   validar(($undo['hash']??null)===$hash,'Não é possível desfazer após outra alteração.');
   $changes=$undo['prev'];
  }else{
   validar(isset($valid[$k]),'Horário inválido.');
   if($op==='cor'){
    $c=$in['cor']?:null;
    validar($a && (!$c||preg_match('/^#[0-9a-f]{6}$/iD',$c)),'Selecione uma aula.');
    $a[4]=$c;$changes=[$k=>$a];
   }elseif($op==='mover'){
    validar($a && isset($valid[$j]) && $j!==$k,'Destino inválido.');
    $changes=[$k=>$grade[$j]??null,$j=>$a];
   }else{
    validar($op==='editar','Operação inválida.');
    $p=$in['p']?:null;$q=$in['q']?:null;
    $ativos=array_column(array_filter($pr,fn($r)=>$r[3]),0);
    validar((!$p||in_array($p,$ativos))&&(!$q||($p&&$p!=$q&&in_array($q,$ativos))),'Confira os professores.');
    $mat=fn($id)=>!$id||!$a?null:($id==$a[0]?$a[2]:($id==$a[1]?$a[3]:null));
    $changes=[$k=>$p?[$p,$q,$mat($p),$mat($q),$a[4]??null]:null];
   }
   if($op!=='cor')foreach($changes as $key=>$v){
    if(!$v)continue;
    [$day,$room,$block]=explode('-',$key);
    foreach(array_filter([$v[0],$v[1]]) as $id){
     if(isset($grade[$key])&&in_array($id,array_slice($grade[$key],0,2)))continue;
     foreach($tur as $t){
      $other=$day.'-'.$t[0].'-'.$block;
      if($other===$key||array_key_exists($other,$changes))continue;
      $w=$grade[$other]??null;
      if(!$w||!in_array($id,[$w[0],$w[1]]))continue;
      validar($v[0]==$w[1]&&$v[1]==$w[0],'Conflito de horário com a turma '.$t[2].'.');
     }
    }
   }
  }
  foreach($changes as $key=>$v){
   validar(isset($valid[$key]),'Horário inválido.');
   $prev[$key]=$grade[$key]??null;
   $pos=explode('-',$key);
   if(!$v)$pdo->prepare('DELETE FROM sgh_grade_matriz WHERE dia_semana=? AND turma_id=? AND bloco_id=?')->execute($pos);
   else $pdo->prepare('INSERT INTO sgh_grade_matriz (dia_semana,turma_id,bloco_id,professor_id,parceiro_id,materia_a,materia_b,cor) VALUES(?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE professor_id=VALUES(professor_id),parceiro_id=VALUES(parceiro_id),materia_a=VALUES(materia_a),materia_b=VALUES(materia_b),cor=VALUES(cor)')->execute(array_merge($pos,$v));
  }
  $novo=hash('sha256',json_encode(lista('SELECT dia_semana,turma_id,bloco_id,professor_id,parceiro_id,materia_a,materia_b,cor FROM sgh_grade_matriz ORDER BY id')));
  $pdo->commit();
  $_SESSION['voltar3']=$op==='undo'?null:['prev'=>$prev,'hash'=>$novo];
  echo '{"ok":true}';exit;
 }
}catch(Throwable $e){
 if(!$post)throw $e;
 if($pdo->inTransaction())$pdo->rollBack();
 echo json_encode(['erro'=>$e instanceof DomainException?$e->getMessage():'Erro ao gravar a grade.']);exit;
}
?>
<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Grade matriz | Único</title>
<link rel="stylesheet" href="matriz3.css?v=32">
<header><img id="logo" src="unico.webp" alt="Único Educacional"><strong>Grade matriz</strong><a href="views/cadastros.php">Cadastros</a><a href="views/grade_provas.php">Provas e substituições</a><a href="views/tv.php" target="_blank">Modo TV ↗</a><a class="primary" href="importar.php">↑　Importar Excel</a></header>
<main><nav><button id="ant">‹</button><select id="dia"></select><button id="prox">›</button><button id="diario"></button><button id="semana">Imprimir semana</button><button id="total" title="As três séries e todos os dias em uma folha A2">Imprimir em uma folha</button><button id="undo" <?= ($undo['hash']??null)===$hash?'':'disabled' ?>>↶　Desfazer</button></nav>
<section><nav id="abas"></nav><h1 id="ano"></h1><div id="quadro"></div></section>
<p>Clique para editar · Arraste para trocar aulas · Botão direito para destacar · A impressão inclui as três séries.</p></main>
<dialog id="modal"><form method="dialog"><button style="float:right">×</button></form><h2 id="titulo"></h2><label>Professor<select id="p"></select></label><label>Segundo professor<select id="q"></select></label><button class="primary" id="salvar">Salvar aula</button><details><summary>Mover ou trocar aula</summary><select id="destDia"></select><select id="destTur"></select><select id="destHora"></select><button id="mover">Mover ou trocar</button></details></dialog>
<dialog id="paleta"><form method="dialog"><button style="float:right">×</button></form><h2>Destacar aula</h2><div id="cores"></div></dialog>
<script>const [tur,bl,pr,grade,hash,token]=<?=json_encode([$tur,$bl,$pr,(object)$grade,$hash,$_SESSION['matriz3']],JSON_HEX_TAG)?>;</script>
<script src="matriz3.js?v=<?=hash_file('sha256',__DIR__.'/matriz3.js')?>"></script><script src="pdf3.js?v=<?=hash_file('sha256',__DIR__.'/pdf3.js')?>"></script></html>
