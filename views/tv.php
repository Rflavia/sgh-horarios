<?php
date_default_timezone_set('America/Sao_Paulo');
header('Cache-Control: no-store');
require_once __DIR__.'/../config/conexao.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
function tvRows($sql,$args=[]){
 global $pdo;
 $st=$pdo->prepare($sql);$st->execute($args);return $st->fetchAll(PDO::FETCH_NUM);
}
try{
 $date=$_GET['data']??date('Y-m-d');
 $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
 if(!$dt||$dt->format('Y-m-d')!==$date)throw new Exception();
 $day=(int)$dt->format('N');
 $mode=$_GET['modo']??'auto';
 if(!in_array($mode,['auto','oficial','provas'],true))$mode='auto';
 $pdo->beginTransaction();
 $cfg=tvRows('SELECT horarios_invertidos,titulo_faixa,posicao_faixa_bloco_id FROM sgh_dias_especiais WHERE data_especial=?',[$date]);
 $special=$mode!=='oficial'&&count($cfg)>0;
 $tur=tvRows('SELECT id,serie,nome FROM sgh_turmas ORDER BY ordem,id');
 $bl=tvRows('SELECT id,LEFT(hora_inicio,5),LEFT(hora_fim,5),tipo FROM sgh_horarios_bloco ORDER BY ordem,id');
 $pr=tvRows("SELECT id,COALESCE(NULLIF(nome_exibicao,''),nome),materia_fixa,tipo FROM sgh_professores");
 $table=$special?'sgh_grade_diaria':'sgh_grade_matriz';
 $cols=array_column(tvRows("SHOW COLUMNS FROM $table"),0);
 $fields=[];
 foreach(['parceiro_id','materia_a','materia_b','cor'] as $col)$fields[]=in_array($col,$cols,true)?$col:'NULL';
 $sql='SELECT turma_id,bloco_id,professor_id,'.implode(',',$fields)." FROM $table WHERE ".($special?'data_especial':'dia_semana').'=?';
 $cells=[];
 foreach(tvRows($sql,[$special?$date:$day]) as $r)$cells[$r[0].'-'.$r[1]]=array_slice($r,2);
 $bands=[];
 if($special&&tvRows("SHOW TABLES LIKE 'sgh_tarjas'"))
  $bands=tvRows('SELECT serie,descricao,bloco_inicio_id,bloco_fim_id,cor_fundo,cor_texto FROM sgh_tarjas WHERE data_prova=? ORDER BY id',[$date]);
 $pdo->commit();
 if(!$special)$cfg=[];
 $out=json_encode(compact('date','day','mode','special','tur','bl','pr','cells','bands','cfg'),JSON_HEX_TAG|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
 if(isset($_GET['json'])){header('Content-Type: application/json');exit($out);}
}catch(Throwable $e){
 if($pdo->inTransaction())$pdo->rollBack();
 http_response_code(500);exit('Não foi possível carregar o telão. Confira a data e a conexão com o banco.');
}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Telão | Único Educacional</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:white;color:#1b222d;font:clamp(12px,1vw,24px) Arial,sans-serif;display:grid;grid-template-rows:auto 1fr auto;height:100vh;height:100dvh;overflow:hidden}
header,footer,nav,.group{display:flex;align-items:center;gap:.65em}
header{padding:.6vh 1vw;border-bottom:1px solid #e2e4e8;background:white;flex-wrap:wrap}
img{width:6.6em;max-height:4vh;object-fit:contain;margin-right:1em}
#today{font-weight:bold;font-size:1.12em;border-left:1px solid #ddd;padding-left:1.3em}
time{font-size:1.4em;font-weight:bold;font-variant-numeric:tabular-nums}
nav{margin-left:auto;flex-wrap:wrap}
button,select,input{font:inherit;background:white;color:inherit;cursor:pointer;border:1px solid #dddfe3;border-radius:.55em;padding:.56em .72em}
button:hover,select:hover{border-color:#de3928}
#full,.on{background:#dc3927;color:white;border-color:#dc3927}
main{display:grid;grid-auto-rows:minmax(0,1fr);gap:1.45vh;padding:.45vh .8vw .9vh;min-height:0}
article{display:grid;grid-template-rows:2.6vh minmax(0,1fr);min-height:0}
h1{margin:auto;font:bold min(1.08vw,2vh) Arial;color:#111}
.grid{display:grid;column-gap:.38vw;min-height:0}
.grid>*{min-width:0;min-height:0;display:flex;align-items:center;justify-content:center;text-align:center;overflow:hidden;color:#121212}
.room,.clock,.cell,.day{border:1px solid #777}
.room{font:bold italic min(.84vw,1.64vh) Arial;background:var(--tone)}
.day{writing-mode:vertical-rl;transform:rotate(180deg);background:#fffdd6;font-size:min(.77vw,1.5vh);letter-spacing:.08em}
.clock,.cell{border-top:0;white-space:pre-line;font-size:min(.71vw,1.42vh);line-height:1.04}
.clock{font-size:min(.55vw,1.13vh);font-variant-numeric:tabular-nums}
.start{border-top:1px solid #777}
.cell span,.band span{flex:none;white-space:nowrap}
.free{color:#797e86;font-style:italic}
.band{font:700 min(2.95vw,5.9vh)/1 Arial}
footer{justify-content:center;color:#a73422;font-weight:bold;font-size:.82em}
footer:has(#notice:empty){display:none}
#source{color:#636872;font-size:.85em}
html:fullscreen header>:not(img),html:fullscreen footer{display:none}
html:fullscreen body{grid-template-rows:minmax(0,1fr);cursor:none}
html:fullscreen header{position:absolute;top:.15vh;left:.8vw;padding:0;border:0;background:transparent;pointer-events:none}
html:fullscreen img{width:5vw;height:2.7vh;object-position:left center;margin:0}
@media(display-mode:fullscreen){
 header>:not(img),footer{display:none}
 body{grid-template-rows:minmax(0,1fr);cursor:none}
 body header{position:absolute;top:.15vh;left:.8vw;padding:0;border:0;background:transparent;pointer-events:none}
 header img{width:5vw;height:2.7vh;object-position:left center;margin:0}
}
@media(max-width:1150px){header{gap:.45em;padding:.65vh 1vw}button,select,input{padding:.3em}nav{font-size:11px}}
</style></head><body>
<header><img src="../unico.webp" alt="Único Educacional"><span id="today"></span>
<span id="source"></span><nav><input type="date" id="date" aria-label="Data"><button id="now">Hoje</button>
<select id="mode" aria-label="Grade exibida"><option value="auto">Automático</option><option value="oficial">Matriz normal</option><option value="provas">Provas e substituições</option></select>
<button id="full">⛶ Tela cheia</button></nav><time id="time"></time></header>
<main id="stage"></main>
<footer><span id="notice" role="status"></span></footer>
<script>
const initial=<?= $out ?>;
const abbr={'Matemática':'Mat','Geografia':'Geo','História':'His','Física':'Fís','Química':'Quí','Biologia':'Bio','Língua Portuguesa':'Por','Literatura':'Lit','Gramática':'Gram','Redação':'Red','Filosofia':'Fil','Sociologia':'Soc','Artes Visuais':'Vis','Artes Cênicas':'Cên','Música':'Mús','Educação Física':'Ed. Fís','Inglês':'Ing','Língua Espanhola':'Esp','Não informada':''}
const $=id=>document.getElementById(id),days=['','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado','Domingo']
const demo=location.protocol==='file:'||document.title.startsWith('Prévia')
const url=new URL(location.href),stage=$('stage')
let data=initial,refreshing=false
function el(parent,tag,text='',cls=''){
 const node=document.createElement(tag);node.textContent=text;node.className=cls;parent.append(node);return node
}
function ink(c){
 const [r,g,b]=c.slice(1).match(/../g).map(v=>parseInt(v,16))
 return r*.299+g*.587+b*.114<130?'white':'#151719'
}
function sheet(se,i){
 const {tur,bl,cells,pr,bands,cfg}=data
 const people=new Map(pr.map(r=>[+r[0],r]))
 const rooms=tur.filter(t=>t[1]===se)
 const page=el(stage,'article')
 el(page,'h1',(i+1)+'º ANO — ENSINO MÉDIO')
 const grid=el(page,'div','','grid')
 grid.style.setProperty('--tone',['#e3a6a5','#f9d7b7','#a9c5e5'][i%3])
 grid.style.gridTemplateColumns='1.15vw 2.45vw repeat('+rooms.length+',minmax(0,1fr))'
 const blocks=+cfg[0]?.[0]?[...bl].reverse():[...bl]
 const legacy=cfg[0]?.[1],pos=blocks.findIndex(b=>b[0]==cfg[0]?.[2])
 if(legacy&&pos>=0)blocks.splice(pos,0,['old','','','Aviso'])
 grid.style.gridTemplateRows='.81fr '+blocks.map(b=>b[3]==='Aula'?'1fr':b[3]==='Aviso'?'.78fr':'.36fr').join(' ')
 function put(x,y,cls,text='',w=1,h=1){
  const e=el(grid,'div',text,cls);e.style.gridArea=y+' / '+(x+1)+' / span '+h+' / span '+w;return e
 }
 put(0,2,'day',days[data.day].split('-')[0].toUpperCase(),1,blocks.length)
 rooms.forEach((t,j)=>put(j+2,1,'room',t[2]))
 const covered=new Set()
 for(const [s,text,a,z,bg,fg] of bands){
  if(s!==se)continue
  const p=blocks.findIndex(b=>b[0]==a),q=blocks.findIndex(b=>b[0]==z)
  if(p<0||q<0)continue
  const start=Math.min(p,q),stop=Math.max(p,q)
  for(let n=start;n<=stop;n++)covered.add(n)
  const box=put(2,start+2,'band','',rooms.length,stop-start+1)
  box.style.backgroundColor=bg||'#b5b5b5';box.style.color=fg||'#000';el(box,'span',text)
 }
 blocks.forEach(([id,a,z,type],n)=>{
  const y=n+2
  const edge=n===0||blocks[n-1][3]!=='Aula'||covered.has(n-1)?' start':''
  if(type==='Aula')put(1,y,'clock'+edge,a+'\n'+z)
  if(covered.has(n))return
  if(type==='Aviso'){const box=put(2,y,'band','',rooms.length);box.style.background='#bbb';el(box,'span',legacy);return}
  if(type!=='Aula')return
  rooms.forEach(([t],j)=>{
   const v=cells[t+'-'+id]||[],box=put(j+2,y,'cell'+edge)
   if(/^#[0-9a-f]{6}$/i.test(v[4])){box.style.backgroundColor=v[4];box.style.color=ink(v[4])}
   if(!v[0]){el(box,'span','Livre','free');return}
   const labels=[]
   for(let m=0;m<2;m++)if(v[m]){
    const p=people.get(+v[m]),subject=v[m+2]||p?.[2]||'',short=abbr[subject]??subject
    labels.push((p?.[1]||'Ver cadastro').toUpperCase()+(short?'\u00a0('+short.replaceAll(' ','\u00a0')+')':''))
   }
   el(box,'span',labels.join(' / '))
  })
 })
 return page
}
function fit(){
 const nodes=[...stage.querySelectorAll('.cell span,.band span,.room,.day,.clock')]
 for(const x of nodes)x.style.fontSize=''
 const sizes=nodes.map(x=>{
  const box=x.tagName==='SPAN'?x.parentElement:x
  const size=parseFloat(getComputedStyle(x).fontSize)
  const scale=Math.min(1,(box.clientWidth-2)/Math.max(1,x.scrollWidth),box.clientHeight/Math.max(1,x.scrollHeight))
  return scale<1?Math.max(1,size*scale*.98)+'px':''
 })
 nodes.forEach((x,i)=>x.style.fontSize=sizes[i])
}
function render(){
 stage.replaceChildren()
 $('date').value=data.date;$('mode').value=data.mode
 $('today').textContent=days[data.day]+'  ·  '+data.date.split('-').reverse().join('/')
 $('source').textContent=(demo?'Prévia · ':'')+(data.special?'Provas e substituições':data.mode==='provas'?'Sem alterações salvas · Matriz normal':'Matriz normal')
 const series=[...new Set(data.tur.map(t=>t[1]))]
 series.forEach(sheet)
 if(!series.length)el(stage,'h2','Nenhuma turma cadastrada')
 fit()
}
$('full').onclick=async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await document.documentElement.requestFullscreen()}catch{$('notice').textContent='Use F11 para tela cheia'}}
document.onfullscreenchange=()=>{$('full').textContent=document.fullscreenElement?'Sair':'⛶ Tela cheia';fit()}
window.onresize=fit
if(window.ResizeObserver)new ResizeObserver(fit).observe(stage)

function clock(){$('time').textContent=new Date().toLocaleTimeString('pt-BR',{timeZone:'America/Sao_Paulo'})}
clock();setInterval(clock,1000)
function navigate(){
 url.searchParams.set('modo',$('mode').value)
 location.assign(url.href)
}
if(!demo){
 $('mode').onchange=navigate
 $('date').onchange=()=>{if($('date').value){url.searchParams.set('data',$('date').value);navigate()}}
 $('now').onclick=()=>{url.searchParams.delete('data');navigate()}
 setInterval(async()=>{
  if(refreshing)return
  refreshing=true
  try{
   const req=new URL(location.href);req.searchParams.set('json','1')
   const res=await fetch(req,{cache:'no-store',signal:AbortSignal.timeout(10000)})
   if(!res.ok)throw Error()
   const updated=await res.json()
   if(JSON.stringify(updated)!==JSON.stringify(data)){
    data=updated;render()
   }
   $('notice').textContent=''
  }catch{$('notice').textContent='Sem atualização · Última grade disponível'}
  finally{refreshing=false}
 },30000)
}
render()

</script></body></html>