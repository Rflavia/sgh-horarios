<?php
session_start();
header('Cache-Control: no-store');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__.'/../config/conexao.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$_SESSION['provas4'] ??= bin2hex(random_bytes(32));
$token=$_SESSION['provas4'];
$post=$_SERVER['REQUEST_METHOD']==='POST';
header('Cache-Control: no-store');
function check4($ok,$msg='Dados inválidos.'){if(!$ok)throw new DomainException($msg);}
function rows4($sql,$args=[]){
 global $pdo;
 $q=$pdo->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_NUM);
}
function color4($c){return is_string($c)&&preg_match('/^#[0-9a-f]{6}$/iD',$c);}
try {
 $date=$_GET['data']??date('Y-m-d');
 $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
 check4($dt&&$dt->format('Y-m-d')===$date,'Data inválida.');
 $day=(int)$dt->format('N');
 if($post){
  header('Content-Type: application/json');
  check4(hash_equals($token,$_SERVER['HTTP_X_SGH']??''),'Atualize a página.');
  $in=json_decode(file_get_contents('php://input'),true);
  check4(($in['date']??'')===$date);
 }
 $pdo->beginTransaction();
 $lock=$post?' FOR UPDATE':'';
 $tur=rows4('SELECT id,serie,nome FROM sgh_turmas ORDER BY ordem');
 $bl=rows4('SELECT id,LEFT(hora_inicio,5),LEFT(hora_fim,5),tipo FROM sgh_horarios_bloco ORDER BY ordem');
 $pr=rows4("SELECT id,COALESCE(NULLIF(nome_exibicao,''),nome),materia_fixa,ativo,tipo FROM sgh_professores ORDER BY 2");
 $cfg=rows4('SELECT horarios_invertidos,titulo_faixa,posicao_faixa_bloco_id FROM sgh_dias_especiais WHERE data_especial=?'.$lock,[$date]);
 $cols='turma_id,bloco_id,professor_id,parceiro_id,materia_a,materia_b,cor';
 $src=$cfg?"SELECT $cols,tipo_registro FROM sgh_grade_diaria WHERE data_especial=?":"SELECT $cols,'Matriz' FROM sgh_grade_matriz WHERE dia_semana=?";
 $data=rows4($src.' ORDER BY turma_id,bloco_id'.$lock,[$cfg?$date:$day]);
 $bands=rows4('SELECT serie,descricao,bloco_inicio_id,bloco_fim_id,cor_fundo,cor_texto FROM sgh_tarjas WHERE data_prova=? ORDER BY id'.$lock,[$date]);
 $hash=hash('sha256',serialize([$date,$cfg,$data,$bands,$tur,$bl,$pr]));
 $cells=[];
 foreach($data as $r)$cells[$r[0].'-'.$r[1]]=array_slice($r,2);
 $series=array_values(array_unique(array_column($tur,1)));
 $lessons=array_values(array_column(array_filter($bl,fn($b)=>$b[3]==='Aula'),0));
 if($post){
  check4(($in['hash']??'')===$hash,'A grade mudou em outra aba. Atualize antes de salvar.');
  $state=$in['state'];$next=$state['cells'];$ranges=$state['bands'];
  check4(is_array($next)&&is_array($ranges)&&is_bool($state['rev']));
  $valid=[];$ids=array_column($pr,0);
  foreach($tur as $t)foreach($lessons as $b)$valid[$t[0].'-'.$b]=[$t[0],$b];
  $used=[];
  foreach($ranges as $f){
   check4(count($f)===6);
   [$se,$title,$a,$z,$bg,$fg]=$f;
   $i=array_search($a,$lessons);$j=array_search($z,$lessons);
   check4(in_array($se,$series,true)&&$i!==false&&$j!==false&&$i<=$j&&color4($bg)&&color4($fg)&&is_string($title)&&trim($title)!==''&&mb_strlen($title)<=255,'Confira a tarja.');
   for(;$i<=$j;$i++){check4(!isset($used[$se][$i]),'Duas tarjas ocupam a mesma aula.');$used[$se][$i]=true;}
  }
  $pdo->prepare('INSERT INTO sgh_dias_especiais(data_especial,horarios_invertidos) VALUES(?,?) ON DUPLICATE KEY UPDATE horarios_invertidos=VALUES(horarios_invertidos)')->execute([$date,(int)$state['rev']]);
  if(!empty($state['clearLegacy']))$pdo->prepare('UPDATE sgh_dias_especiais SET titulo_faixa=NULL,posicao_faixa_bloco_id=NULL WHERE data_especial=?')->execute([$date]);
  $save=$pdo->prepare("INSERT INTO sgh_grade_diaria(data_especial,$cols,tipo_registro) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE professor_id=VALUES(professor_id),parceiro_id=VALUES(parceiro_id),materia_a=VALUES(materia_a),materia_b=VALUES(materia_b),cor=VALUES(cor),tipo_registro=VALUES(tipo_registro)");
  foreach($cells as $k=>$v)check4(isset($next[$k]),'Grade incompleta.');
  foreach($next as $k=>$v){
   check4(isset($valid[$k])&&count($v)===6);
   [$p,$q,$ma,$mb,$c,$type]=$v;
   foreach([$p,$q] as $id)check4($id===null||(ctype_digit((string)$id)&&in_array($id,$ids)));
   check4(!$q||($p&&$p!=$q),'Confira a dupla.');
   foreach([$ma,$mb] as $m)check4($m===null||(is_string($m)&&mb_strlen($m)<=100));
   check4(($c===null||color4($c))&&in_array($type,['Matriz','Substituicao','Falta','Prova'],true));
   $save->execute(array_merge([$date],$valid[$k],array_values($v)));
  }
  $pdo->prepare('DELETE FROM sgh_tarjas WHERE data_prova=?')->execute([$date]);
  $ins=$pdo->prepare('INSERT INTO sgh_tarjas(data_prova,serie,descricao,bloco_inicio_id,bloco_fim_id,cor_fundo,cor_texto) VALUES(?,?,?,?,?,?,?)');
  foreach($ranges as $f)$ins->execute(array_merge([$date],array_values($f)));
  $pdo->commit();echo '{"ok":true}';exit;
 }
 $pdo->commit();
 $boot=compact('date','day','tur','bl','pr','series','hash','token','cfg');
 $boot['state']=['cells'=>(object)$cells,'bands'=>$bands,'rev'=>!empty($cfg[0][0]),'clearLegacy'=>false];
}catch(Throwable $e){
 if($pdo->inTransaction())$pdo->rollBack();
 $msg=$e instanceof DomainException?$e->getMessage():'Confira se Preparar_V4.sql foi importado no banco do sistema.';
 if($post)exit(json_encode(['erro'=>$msg]));
 exit(htmlspecialchars($msg));
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Provas e substituições | Único</title><link rel="stylesheet" href="provas4.css?v=4"></head>
<body>
<header><img src="../unico.webp" alt="Único Educacional"><a href="../index.php">Grade matriz</a><a href="cadastros.php">Cadastros</a><strong>Provas e substituições</strong><a href="tv.php" target="_blank">Modo TV ↗</a></header>
<main>
<nav><button id="prev" aria-label="Dia anterior">‹</button><input type="date" id="date" aria-label="Data"><button id="next" aria-label="Próximo dia">›</button>
<button id="band">＋ Tarja de prova</button><label class="switch"><input type="checkbox" id="reverse"> Inverter aulas</label>
<span id="status" role="status"></span><button id="undo">↶ Desfazer</button><button id="print">Imprimir dia</button><button class="red" id="save">Salvar dia</button></nav>
<div id="tags"></div>
<section><div id="tabs"></div><div id="sheets"></div></section>
</main>
<dialog id="banner"><form id="bf"><h2>Tarja de prova</h2>
<label>Texto da tarja<input required maxlength="255" id="title" placeholder="Prova de Sala – Química, História e Sociologia"></label>
<label>Série<select id="scope"></select></label>
<div class="pair"><label>Da aula<select id="start"></select></label><label>Até a aula<select id="end"></select></label></div>
<div class="pair"><label>Fundo<input id="bg" type="color"></label><label>Texto<input id="fg" type="color"></label></div>
<label class="switch"><input type="checkbox" id="stamp" checked> Incluir data no texto</label>
<div id="sample"></div>
<aside><button type="button" id="remove">Excluir</button><button type="button" data-close>Cancelar</button><button class="red">Aplicar tarja</button></aside></form></dialog>
<dialog id="editor"><form id="ef"><h2 id="where"></h2><label>Professor, monitor ou fiscal<select id="p"></select></label><label>Segundo professor<select id="q"></select></label>
<aside><button type="button" data-close>Cancelar</button><button class="red">Aplicar</button></aside></form></dialog>
<div id="palette" hidden><b>Destacar aula</b><div id="colors"></div><div class="pair"><label class="switch"><input type="color" id="custom"> Outra cor</label><button id="clear">Sem cor</button></div></div>
<script>const boot=<?=json_encode($boot,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE)?>;</script>
<script src="provas4.js?v=<?=hash_file('sha256',__DIR__.'/provas4.js')?>"></script></body></html>
