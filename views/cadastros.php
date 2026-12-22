<?php
session_start();
require_once __DIR__.'/../config/conexao.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
header('Cache-Control: no-store');
$token=$_SESSION['cad6']??=bin2hex(random_bytes(32));
function cadJson($v){return json_encode($v,JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);}
function cadCheck($ok,$msg='Confira os campos preenchidos.'){if(!$ok)throw new DomainException($msg);}
function cadRows($q,$args=[]){
 global $pdo;
 $s=$pdo->prepare($q);$s->execute($args);return $s->fetchAll(PDO::FETCH_NUM);
}
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post)header('Content-Type: application/json; charset=utf-8');
try{
 cadCheck(cadRows("SHOW COLUMNS FROM sgh_professores LIKE 'aliases_excel'"),'Importe Preparar_Cadastros.sql no banco sgh_bd e atualize a página.');
 $pdo->beginTransaction();
 $lock=$post?' FOR UPDATE':'';
 $people=cadRows("SELECT id,nome,COALESCE(NULLIF(nome_exibicao,''),nome),materia_fixa,meta_semanal,tipo,ativo,COALESCE(aliases_excel,'') FROM sgh_professores ORDER BY nome,id".$lock);
 $rooms=cadRows('SELECT id,serie,nome,ordem FROM sgh_turmas ORDER BY ordem,id'.$lock);
 $hours=cadRows("SELECT id,tipo,LEFT(hora_inicio,5),LEFT(hora_fim,5),ordem,descricao FROM sgh_horarios_bloco ORDER BY ordem,id".$lock);
 $version=hash('sha256',cadJson([$people,$rooms,$hours]));
 if($post){
  cadCheck(hash_equals($token,$_SERVER['HTTP_X_SGH']??''),'Atualize a página.');
  $req=json_decode(file_get_contents('php://input'),true);
  cadCheck(($req['version']??'')===$version,'Outro cadastro mudou. Atualize a página antes de continuar.');
  $kind=$req['kind']??'';
  $v=$req['values']??[];
  cadCheck(is_array($v)&&array_is_list($v)&&isset($v[0])&&ctype_digit((string)$v[0]));
  $id=(int)$v[0];
  $text=function($i,$len=50,$optional=false)use($v){
    $s=trim((string)($v[$i]??''));cadCheck(($optional||$s!=='')&&mb_strlen($s)<=$len);return $s;
  };
  if($kind==='people'){
   $table='sgh_professores';$list=$people;
   $cols=['nome','nome_exibicao','materia_fixa','tipo','ativo','aliases_excel'];
   $role=$text(5);$active=$text(6);
   cadCheck(in_array($role,['Professor','Monitor','Fiscal'],true)&&in_array($active,['0','1'],true));
   $name=$text(1,100);$nick=$text(2);$subject=$text(3,50,$role!=='Professor');
   $aliases=array_unique(array_filter(array_map('trim',explode(',',$text(7,2000,true))),'strlen'));
   $args=[$name,$nick,$subject,$role,$active,implode(', ',$aliases)];
   foreach($people as $p)if($p[0]!=$id)cadCheck(mb_strtolower($p[1])!==mb_strtolower($name)||$p[3]!==$subject||$p[5]!==$role,'Já existe esse cadastro. Use Editar.');
  }elseif($kind==='rooms'){
   $table='sgh_turmas';$list=$rooms;$cols=['serie','nome','ordem'];
   $args=[$text(1),$text(2),$text(3)];
   cadCheck(ctype_digit($args[2])&&(int)$args[2]>0);
   foreach($rooms as $r)if($id!=$r[0])cadCheck($r[1]!==$args[0]||mb_strtolower($r[2])!==mb_strtolower($args[1]),'Turma já cadastrada.');
  }elseif($kind==='hours'){
   $table='sgh_horarios_bloco';$list=$hours;$cols=['tipo','hora_inicio','hora_fim','ordem','descricao'];
   $args=[$text(1),$text(2),$text(3),$text(4),$text(5,50,true)];
   cadCheck(in_array($args[0],['Aula','Intervalo'],true)&&ctype_digit($args[3])&&(int)$args[3]>0);
   foreach([$args[1],$args[2]] as $time)cadCheck(preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D',$time));
   cadCheck($args[1]<$args[2],'Confira início e fim.');
   if($id)foreach($hours as $h)if($h[0]==$id)cadCheck($h[1]===$args[0],'O tipo de um bloco existente deve ser mantido.');
  }else throw new DomainException('Operação inválida.');
  if($id)cadCheck(in_array($id,array_column($list,0)),'Registro não encontrado.');
  if(!empty($req['remove'])){
   cadCheck($id&&$kind!=='people');
   $field=$kind==='rooms'?'turma_id':'bloco_id';
   foreach(['sgh_grade_matriz','sgh_grade_diaria'] as $tab)cadCheck(!cadRows("SELECT 1 FROM $tab WHERE $field=? LIMIT 1 FOR UPDATE",[$id]),'Este item está em uso na grade.');
   if($kind==='hours'){
    cadCheck(!cadRows('SELECT 1 FROM sgh_dias_especiais WHERE posicao_faixa_bloco_id=? LIMIT 1',[$id]),'Horário em uso.');
    if(cadRows("SHOW TABLES LIKE 'sgh_tarjas'"))cadCheck(!cadRows('SELECT 1 FROM sgh_tarjas WHERE bloco_inicio_id=? OR bloco_fim_id=? LIMIT 1',[$id,$id]),'Horário em uso.');
   }
   $pdo->prepare("DELETE FROM $table WHERE id=?")->execute([$id]);
  }elseif($id){
   $set=implode('=?,',$cols).'=?';
   $pdo->prepare("UPDATE $table SET $set WHERE id=?")->execute([...$args,$id]);
  }else{
   $names=implode(',',$cols);$marks=implode(',',array_fill(0,count($cols),'?'));
   $pdo->prepare("INSERT INTO $table ($names) VALUES ($marks)")->execute($args);
   $id=$pdo->lastInsertId();
  }
  $pdo->commit();exit(cadJson(['id'=>$id]));
 }
 $pdo->commit();
}catch(Throwable $e){
 if($pdo->inTransaction())$pdo->rollBack();
 $message=$e instanceof DomainException?$e->getMessage():'Falha no cadastro. Confira o banco e os campos.';
 if($post)exit(cadJson(['erro'=>$message]));
 exit(htmlspecialchars($message));
}
?>
<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Professores | Único</title>
<style>
*{box-sizing:border-box}body{margin:0;font:14px 'Segoe UI',Arial;color:#242933;background:#f7f8fa}header,nav,footer,.row{display:flex;align-items:center;gap:14px}header{background:white;padding:15px 5%;border-bottom:1px solid #e7e8eb;gap:32px}img{width:90px}small,header span,p{color:#68707c}header b{color:#d63727}main{width:92%;max-width:1440px;margin:32px auto}h1{font-size:26px;margin:0}h2{font-size:19px;margin:0}button,input,select{font:inherit;border:1px solid #dfe2e7;border-radius:8px;background:white;padding:10px 13px;color:inherit;min-width:0}button{cursor:pointer;font-weight:600}button:hover{border-color:#db3825}.red{background:#df3c29;color:white;border-color:transparent}.push{margin-left:auto}.layout{display:grid;grid-template-columns: minmax(0,1fr) 360px;gap:22px;margin-top:24px;align-items:start}section,dialog{background:white;border:1px solid #e6e8ec;border-radius:15px;padding:22px;box-shadow:0 3px 10px #21293804}nav{margin-bottom:18px;flex-wrap:wrap}nav input{flex:1}table{border-collapse:collapse;width:100%;text-align:left}th{background:#f6f7f9;color:#606875;font-weight:600;font-size:13px}td,th{padding:15px 10px;border-bottom:1px solid #eef0f3}tr:hover,tr.sel{background:#fff6f3}tbody tr{cursor:pointer}td button{border:0;color:#ca392a;background:none;padding:5px}td small{display:block;margin-top:4px}article{padding:20px 0}article+article{border-top:1px solid #eee}.tag{background:#edf7f0;color:#27724a;padding:4px 9px;border-radius:20px;font-size:12px}.preview{background:#f7f8fa;border-radius:12px;padding:18px}.preview b{display:block;margin-bottom:12px}.grid{text-align:center;border:1px solid #a2a7ad;background:white;font:14px Arial}.grid strong{display:block;padding:9px;background:#e5a6a6;font-style:italic}.grid div{padding:20px 5px;border-top:1px solid #a2a7ad;line-height:1.6;overflow-wrap:anywhere}label{display:grid;gap:7px;font-weight:600;font-size:13px;margin:14px 0}label input,label select{font-weight:400;width:100%}dialog{width:min(880px,96%);padding:28px;color:inherit}dialog::backdrop{background:#20253055}footer{justify-content:flex-end;margin-top:18px}.row>*{flex:1}p{line-height:1.55}#gear{font-size:20px;padding:6px 12px}.scroll{max-height:64vh;overflow:auto}th{position:sticky;top:0}#settings{width:440px}summary{cursor:pointer;padding:14px 0;font-weight:bold}details{border-bottom:1px solid #eee}@media(max-width:1050px){.layout{grid-template-columns:1fr}header span{display:none}main>div.layout>section:last-child{grid-row:1}.preview{max-width:390px}header,.row{flex-wrap:wrap}}
a{color:#515761;text-decoration:none}a:hover,#msg{color:#c93221}#settings{width:min(990px,97vw)}.configrow{display:flex;flex-wrap:wrap;gap:8px;align-items:center;border-top:1px solid #eee}.configrow label{flex:1;min-width:105px}.configrow button{margin-top:22px}.configrow button[type=button]{color:#c93221}select{max-width:100%}dialog{max-height:92vh;overflow:auto}
</style>
<body><header><img src="../unico.webp" alt="Único Educacional"><a href="../index.php">Grade matriz</a><b>Cadastros</b><a href="grade_provas.php">Provas e substituições</a><a href="tv.php" target="_blank">Modo TV ↗</a><small class="push" role="status" id="msg"></small></header>
<main><div class="row"><h1>Professores e equipe</h1><div style="flex:none"><button id="gear" title="Configurações">⚙</button> <button class="red" id="new">＋ Novo professor</button></div></div>
<div class="layout"><section><nav><input type="search" id="search" placeholder="Buscar nome ou apelido…"><select id="filter"><option value="">Todas as disciplinas</option></select><small id="count"></small></nav><div class="scroll"><table><thead><tr><th>Nome completo</th><th>Na grade</th><th>Disciplina</th><th></th></tr></thead><tbody id="list"></tbody></table></div></section>
<section><h2>Como aparece na grade</h2><p id="selected"></p><div id="side"></div><p>Selecione uma pessoa na lista ou clique em Editar para testar outro nome de exibição.</p></section></div><p></p></main>
<dialog id="modal"><form id="form"><h2 id="heading"></h2><div class="layout"><div>
<label>Nome completo<input id="full" maxlength="100" placeholder="Ex. Lúcio Marcos" required></label><label>Nome de exibição<input id="nick" placeholder="Ex. Lúcio" maxlength="50" required></label>
<div class="row"><label>Disciplina<input list="subjects" id="subject" maxlength="50"><datalist id="subjects"></datalist></label></div>
<div class="row"><label>Perfil<select id="role"><option>Professor</option><option>Monitor</option><option>Fiscal</option></select></label><label>Situação<select id="active"><option value="1">Ativo</option><option value="0">Inativo</option></select></label></div>
<label>Nomes alternativos no Excel<input id="aliases" maxlength="2000" placeholder="Lucas F., L. Frega"></label><small>Separe as variações por vírgula.</small></div>
<div><div id="live"></div><p>O nome de exibição aparece na grade. A disciplina é acrescentada automaticamente.</p></div></div>
<footer><button type="button" onclick="this.closest('dialog').close()">Cancelar</button><button class="red">Salvar cadastro</button></footer></form></dialog>
<dialog id="settings"><h2>Configurações</h2><details><summary>Turmas por série</summary><div id="rooms"></div></details><details><summary>Horários e intervalos</summary><div id="hours"></div></details><footer><button onclick="this.closest('dialog').close()">Fechar</button></footer></dialog>
<script>
const people=<?=cadJson($people)?>,rooms=<?=cadJson($rooms)?>,hours=<?=cadJson($hours)?>,token=<?=cadJson($token)?>,version=<?=cadJson($version)?>, $=id=>document.getElementById(id),params=new URLSearchParams(location.search)
const abbr={'Matemática':'Mat','Geografia':'Geo','História':'His','Física':'Fís','Química':'Quí','Biologia':'Bio','Língua Portuguesa':'Por','Literatura':'Lit','Gramática':'Gram','Redação':'Red','Filosofia':'Fil','Sociologia':'Soc','Artes Visuais':'Vis','Artes Cênicas':'Cên','Música':'Mús','Educação Física':'Ed. Fís','Inglês':'Ing','Língua Espanhola':'Esp','Não informada':''}
let selected=people.find(p=>p[0]==params.get('id'))||people[0]||[0,'Nenhum cadastro','',''],editing
function normName(v){return v.normalize('NFD').replace(/[\u0300-\u036f.]/g,'').trim().toLowerCase()}
function shortSubject(m){return abbr[Object.keys(abbr).find(k=>normName(k)===normName(m))]??m}
function clean(n,m){
 const end=n.match(/\s*\(([^()]+)\)$/)
 return end&&[m,shortSubject(m)].some(x=>normName(x)===normName(end[1]))?n.slice(0,end.index).trim():n
}
function cell(p){
 const m=p[3]||'', name=clean(p[2]||'',m), short=shortSubject(m)
 return name?name.toUpperCase()+(short?' ('+short+')':''):'Digite o nome de exibição'
}
function preview(id,p){
 const root=$(id);root.innerHTML='<div class="preview"><b>Exemplo de aula</b><div class="grid"><strong>BRIO</strong><div></div></div></div>'
 root.querySelector('.grid div').textContent=cell(p)
}
function render(){
 $('list').replaceChildren()
 const norm=t=>t.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase()
 const filtered=people.filter(p=>norm(p.join(' ')).includes(norm($('search').value))&&(!$('filter').value||p[3]===$('filter').value))
 $('count').textContent=filtered.length+' registros'
 for(const p of filtered){
 const r=$('list').insertRow();r.className=p===selected?'sel':'';r.onclick=()=>{selected=p;render()}
 const name=r.insertCell();name.textContent=p[1];name.append(document.createElement('small'));name.lastChild.textContent=p[5]+(+p[6]?'':' · Inativo')
 for(const v of [p[2],p[3]])r.insertCell().textContent=v
 const b=document.createElement('button');b.textContent='Editar';b.onclick=e=>{e.stopPropagation();edit(p)};r.insertCell().append(b)
 }
 $('selected').textContent=selected[1];preview('side',selected)
}
const fields=['full','nick','subject',null,'role','active','aliases']
function values(){return [editing?.[0]||Date.now(),...fields.map(k=>k?$(k).value.trim():(editing?.[4]??null))]}
function live(){preview('live',values())}
function edit(p){
 editing=p;$('heading').textContent=p?'Editar cadastro':'Novo professor'
 const defaults=p||[0,'','','',18,'Professor',1,'']
 fields.forEach((k,i)=>{if(k)$(k).value=defaults[i+1]??''})
 live();$('modal').showModal()
}
$('new').onclick=()=>edit(null);$('form').oninput=live
async function save(kind,values,remove=false){
 if(save.pending)return
 save.pending=true
 try{
 const res=await fetch('cadastros.php',{method:'POST',headers:{'Content-Type':'application/json','X-SGH':token},body:JSON.stringify({kind,values,remove,version})})
 const r=await res.json()
 if(!r.id)throw Error(r.erro||'Verifique os campos.')
 location.replace('cadastros.php?'+(kind==='people'?'id='+r.id:'config='+kind)+'&ok='+Date.now())
 }catch(e){alert('Não foi possível confirmar a gravação. '+e.message);save.pending=false}
}
$('form').onsubmit=e=>{
 e.preventDefault()
 const v=values();v[0]=editing?.[0]||0;v[2]=clean(v[2],v[3])
 if(!v[1]||!v[2])return alert('Preencha os dois nomes.')
 if(v[5]==='Professor'&&!v[3])return alert('Informe a disciplina.')
 save('people',v)
}
$('gear').onclick=()=>$('settings').showModal()
function setup(kind,items,labels){
 const root=$(kind),isRoom=kind==='rooms'
 const make=(item)=>{
  const f=document.createElement('form')
  f.className='configrow'
  const controls=labels.map((label,i)=>{
   const l=document.createElement('label');l.textContent=label
   const field=document.createElement(!i?'select':'input')
   if(!i){
    const opts=isRoom?[...new Set(['1ª SÉRIE','2ª SÉRIE','3ª SÉRIE',...rooms.map(t=>t[1])])]:['Aula','Intervalo']
    opts.forEach(n=>field.add(new Option(n,n)))
    field.disabled=!isRoom&&!!item
   }else if(label==='Ordem'){field.type='number';field.min=1}
   else if(label==='Início'||label==='Fim')field.type='time'
   else field.maxLength=50
   if(item)field.value=item[i+1]??''
   else if(label==='Ordem')field.value=1+Math.max(0,...items.map(r=>+r[i+1]))
   field.required=label!=='Descrição'
   l.append(field);f.append(l);return field
  })
  const b=document.createElement('button');b.textContent=item?'Salvar':'Adicionar';f.append(b)
  f.onsubmit=e=>{e.preventDefault();if(confirm('Alterar esta configuração afeta a organização da grade e a leitura do Excel. Continuar?'))save(kind,[item?.[0]||0,...controls.map(c=>c.value.trim())])}
  if(item){
   const del=document.createElement('button');del.type='button';del.textContent='Excluir'
   del.onclick=()=>{if(confirm('Excluir este item sem uso?'))save(kind,item,true)}
   f.append(del)
  }
  root.append(f)
 }
 make(null);items.forEach(make)
}
setup('rooms',rooms,['Série','Turma','Ordem'])
setup('hours',hours,['Tipo','Início','Fim','Ordem','Descrição'])
if(['rooms','hours'].includes(params.get('config'))){
 $(params.get('config')).parentElement.open=true;$('settings').showModal()
}
if(params.has('ok')){
 $('msg').textContent='Alterações salvas.'
 history.replaceState(null,'','cadastros.php')
}
for(const s of [...new Set(people.map(p=>p[3]))].filter(Boolean).sort())for(const k of ['filter','subjects'])$(k).append(new Option(s,s))
$('search').oninput=$('filter').onchange=render;render()
</script></body></html>