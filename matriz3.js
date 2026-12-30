const $=id=>document.getElementById(id),dias=['Segunda','Terça','Quarta','Quinta','Sexta']
const series=[...new Set(tur.map(t=>t[1]))],prof=new Map(pr.map(p=>[+p[0],p]))
const url=new URL(location.href)
let d=Math.min(5,Math.max(1,+url.searchParams.get('dia')||1)),s=+url.searchParams.get('serie')||0,k,drag,busy=false
if(!series[s])s=0
function nomes(v){
 return v?[0,1].filter(i=>v[i]).map(i=>[prof.get(+v[i])?.[1]||'Ver cadastro',v[i+2]||prof.get(+v[i])?.[2]||'']):[]
}
function el(parent,tag,txt=''){const x=document.createElement(tag);x.textContent=txt;parent.append(x);return x}
function btn(parent,text,fn){const b=el(parent,'button',text);b.onclick=fn;return b}
function opt(id,text,value){$(id).add(new Option(text,value))}
dias.forEach((x,i)=>['dia','destDia'].forEach(id=>opt(id,x,i+1)))
tur.forEach(([id,se,n])=>opt('destTur',se+' · '+n,id))
bl.filter(b=>b[3]==='Aula').forEach(b=>opt('destHora',b[1],b[0]))
for(const id of ['p','q']){
 opt(id,id==='p'?'Livre':'Sem segundo professor','')
 for(const [pid,n,m,a] of pr)if(+a)opt(id,n+' · '+m,pid)
}
async function gravar(op,extra={}){
 if(busy)return
 busy=true
 try{
  const r=await fetch('index.php',{method:'POST',headers:{'Content-Type':'application/json','X-SGH':token},body:JSON.stringify({hash,op,k,...extra})})
  const data=await r.json()
  if(!data.ok)throw Error(data.erro)
  location.reload()
 }catch(e){busy=false;alert(e.message)}
}
$('undo').onclick=()=>gravar('undo')
$('undo').title='Desfazer a última alteração (Ctrl+Z)'
$('undo').setAttribute('aria-keyshortcuts','Control+z Meta+z')
document.addEventListener('keydown',e=>{
 if(e.defaultPrevented||e.isComposing||e.repeat||e.shiftKey||e.altKey||
    !(e.ctrlKey||e.metaKey)||e.key.toLowerCase()!=='z')return
 if(e.target.isContentEditable||e.target.closest('input,textarea,select')||
    document.querySelector('dialog[open]')||busy||drag||$('undo').hidden||$('undo').disabled)return
 e.preventDefault()
 $('undo').click()
})
$('salvar').onclick=()=>gravar('editar',{p:$('p').value,q:$('q').value})
$('mover').onclick=()=>gravar('mover',{j:['destDia','destTur','destHora'].map(id=>$(id).value).join('-')})
for(const [nome,c] of Object.entries({Amarelo:'#fff272',Verde:'#96edaf',Azul:'#a3cff9',Rosa:'#ffb8d3',Lilás:'#d7b6ff',Laranja:'#ffc990',Cinza:'#d4d9df','Remover cor':''})){
 const b=btn($('cores'),c?'':nome,()=>gravar('cor',{cor:c}));b.title=nome;b.setAttribute('aria-label',nome);b.style.background=c
}
function mostrar(next=s){

 s=(next+series.length)%series.length
 url.searchParams.set('dia',d);url.searchParams.set('serie',s);history.replaceState(null,'',url);document.documentElement.style.setProperty('--tom',['#e3a6a5','#f9d7b7','#a9c5e5'][s]);$('ano').textContent=(s+1)+'º ANO — ENSINO MÉDIO'
 $('dia').value=d;$('diario').textContent='Imprimir '+dias[d-1].toLowerCase()
 const abas=$('abas');abas.replaceChildren()
 btn(abas,'‹',()=>mostrar(s-1))
 series.forEach((se,i)=>btn(abas,se,()=>mostrar(i)).className=i===s?'ativo':'')
 btn(abas,'›',()=>mostrar(s+1))
 const rooms=tur.filter(t=>t[1]===series[s])
 $('quadro').replaceChildren()
 const table=el($('quadro'),'table');table.style.animation='none';table.style.minWidth=(rooms.length+1)*125+'px'
 const head=el(table,'tr');el(head,'th');el(head,'th','Hora');rooms.forEach(t=>el(head,'th',t[2]))
 let aula=0
 for(const [id,h,f,tipo] of bl){
  const tr=el(table,'tr');if(!aula)el(tr,'th',dias[d-1].toUpperCase()).rowSpan=bl.length
  if(tipo==='Intervalo'){tr.className='intervalo';el(tr,'th','INTERVALO　'+h+' – '+f).colSpan=rooms.length+1;continue}
  aula++;el(el(tr,'th',h),'small',f)
  for(const [tid,,nome] of rooms){
   const key=[d,tid,id].join('-'),v=grade[key],td=el(tr,'td')
   td.tabIndex=0;td.draggable=!!v
   if(v?.[4])td.style.background=v[4]
   if(!v)td.textContent='Livre'
   for(const [idx,[n,m]] of nomes(v).entries()){
    const words=n.trim().toUpperCase().split(/\s+/)
    const last=words.pop()
    const line=el(td,'div',words.length?words.join(' ')+' ':'')
    line.className='docente'
    el(line,'span',last+'\u00a0('+(abbr[m]||m)+')'+(idx===0&&v[1]?' /':''))
   }
   td.onclick=()=>{
    k=key;$('titulo').textContent=nome+' · '+dias[d-1]+' · '+h
    $('p').value=v?.[0]||'';$('q').value=v?.[1]||''
    $('destDia').value=d;$('destTur').value=tid;$('destHora').value=id
    $('mover').disabled=!v;$('modal').showModal()
   }
   td.onkeydown=e=>{if(e.key==='Enter')td.click()}
   td.oncontextmenu=e=>{if(v){e.preventDefault();k=key;$('paleta').showModal()}}
   td.ondragstart=e=>{
    if(busy||!v){e.preventDefault();return}
    drag=key
    e.dataTransfer.effectAllowed='move'
    e.dataTransfer.setData('text/plain',key)
    // Evita a cópia flutuante da célula durante a troca.
    e.dataTransfer.setDragImage(document.createElement('canvas'),0,0)
   }
   td.ondragend=()=>drag=null
   td.ondragover=e=>{if(drag){e.preventDefault();e.dataTransfer.dropEffect='move'}}
   td.ondrop=e=>{e.preventDefault();if(drag&&drag!==key)gravar('mover',{k:drag,j:key})}
  }
 }
}
$('dia').onchange=e=>{d=+e.target.value;mostrar()}
$('ant').onclick=()=>{d=d===1?5:d-1;mostrar()}
$('prox').onclick=()=>{d=d%5+1;mostrar()}
 const abbr={'História':'His','Geografia':'Geo','Matemática':'Mat','Física':'Fís','Química':'Quí','Literatura':'Lit','Biologia':'Bio','Redação':'Red','Língua Portuguesa':'Por','Gramática':'Gram','Artes Visuais':'Vis','Artes Cênicas':'Cên','Música':'Mús','Filosofia':'Fil','Sociologia':'Soc','Inglês':'Ing','Educação Física':'Ed. Fís'}
mostrar()


function ajustarNomes(){
 const lines=[...document.querySelectorAll('.docente')]
 lines.forEach(l=>{l.style.fontSize='';l.style.whiteSpace='nowrap'})
 const sizes=lines.map(l=>l.clientWidth/Math.max(1,l.scrollWidth))
 lines.forEach((l,i)=>{
  l.style.whiteSpace=''
  if(sizes[i]<1)l.style.fontSize=(Math.max(.84,sizes[i])*.99)+'em'
 })
}
new ResizeObserver(ajustarNomes).observe($('quadro'))
new MutationObserver(ajustarNomes).observe($('quadro'),{childList:true})
ajustarNomes()

// Consulta semanal somente leitura. Chaves numéricas distinguem homônimos.
function horariosPorProfessor(){
 const agendas=new Map()
 dias.forEach((_,dia)=>{
  for(const [bid,,,tipo] of bl){
   if(tipo!=='Aula')continue
   for(const [tid,serie,turma] of tur){
    const aula=grade[[dia+1,tid,bid].join('-')]
    if(!aula)continue
    const ids=[+aula[0],+aula[1]]
    ids.forEach((id,i)=>{
     if(!id||ids.indexOf(id)!==i)return
     const cadastro=prof.get(id)
     if(!agendas.has(id))agendas.set(id,{
      id,nome:cadastro?.[1]||'Ver cadastro #'+id,
      materias:new Set(),dias:new Set(),total:0,conflitos:0,
      linhas:bl.map(([,inicio,fim,tipo])=>({inicio,fim,tipo,colunas:dias.map(()=>[])}))
     })
     const a=agendas.get(id)
     const materia=String(aula[i+2]||cadastro?.[2]||'').trim()
     if(materia)a.materias.add(materia)
     const lista=a.linhas[blocos.get(bid)].colunas[dia]
     if(lista.length===1)a.conflitos++
     lista.push({turma,serie,materia})
     a.total++
     a.dias.add(dia)
    })
   }
  }
 })
 const lista=[...agendas.values()].sort((a,b)=>a.nome.localeCompare(b.nome,'pt-BR',{sensitivity:'base'})||a.id-b.id)
 const nomesVistos=new Set(),repetidos=new Set()
 for(const a of lista){
  const chave=a.nome.trim().toUpperCase()
  if(nomesVistos.has(chave))repetidos.add(chave)
  nomesVistos.add(chave)
 }
 for(const a of lista){
  a.titulo=a.nome.trim().toUpperCase()
  if(repetidos.has(a.titulo))a.titulo+=' (#'+a.id+')'
  a.subtitulo=[...a.materias,'Horário semanal'].join(' · ')
  a.resumo=a.total+(a.total===1?' aula':' aulas')+' na semana   ·   '+a.dias.size+(a.dias.size===1?' dia':' dias')+' de aula'
  if(a.conflitos)a.resumo+='   ·   Conferir sobreposição de horários'
  for(const linha of a.linhas)for(const celula of linha.colunas)for(const item of celula){
   item.detalhe=[item.serie,a.materias.size>1?item.materia:''].filter(Boolean).join(' · ')
  }
 }
 return lista
}

function iniciarConsultaDocente(){
 // Em instalações que ainda entregam a folha antiga, aplica os estilos
 // da consulta junto com o script versionado. Não altera a tabela de turmas.
 if(getComputedStyle(document.documentElement).getPropertyValue('--sgh-grade').trim()!=='33'){
  const estilo=document.createElement('style')
  estilo.id='estiloConsultaDocente'
  estilo.textContent=`
#undo{display:none}
:root{--sgh-grade:33;scrollbar-gutter:stable}
#barraGrade{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start}
#acoesTurma:not([hidden]),#acoesDocente:not([hidden]),#alternarGrade{display:flex;align-items:center;flex-wrap:wrap;gap:8px}
#alternarGrade{grid-column:2;grid-row:1;gap:0;flex-wrap:nowrap}
#alternarGrade button:first-child{border-radius:7px 0 0 7px}
#alternarGrade button:last-child{border-radius:0 7px 7px 0}
#alternarGrade [aria-pressed=true]{background:#e8412c;color:white;border-color:#e8412c}
#acoesDocente select{max-width:min(65vw,390px)}
#acoesDocente .imprimirDocente{color:#d03925}
#fichaDocente{padding:6px 12px 16px;--tom:#e3a6a5}
#fichaDocente>div{overflow:auto}
#fichaDocente table{min-width:700px}
#fichaDocente tr:first-child th{width:auto;background:var(--tom);border:1px solid #7f7373}
#fichaDocente tr:first-child th:first-child{width:76px;background:white;border:0;font:bold italic 15px Arial;color:inherit}
#fichaDocente tr:nth-child(2)>th:first-child{writing-mode:horizontal-tb;transform:none;letter-spacing:normal;background:white;border:1px solid #888b90;border-bottom:0;font:600 12px Arial}
#fichaDocente h1{font:600 17px Arial}
#fichaDocente tr:first-child th{font:600 14px Arial;white-space:nowrap}
#fichaDocente tr:first-child th:first-child{font:600 14px Arial}
#fichaDocente tr:not(:first-child):not(.intervalo) th:first-child{white-space:nowrap;font:400 12px Arial}
#fichaDocente th small{font-size:12px}
#fichaDocente td{font:400 14px Arial;cursor:default}
#fichaDocente .intervalo th{font:600 13px Arial;letter-spacing:1px}
#fichaDocente td:hover{outline:0;background:white}
#fichaDocente td small{display:block;font-size:12px;margin-top:3px}
#fichaDocente td.conflito{background:#fff0eb;color:#af301f}
#fichaDocente footer{font-weight:500;padding:16px 8px 0;font-size:13px}
@media(max-width:980px){#barraGrade{grid-template-columns:1fr}#alternarGrade{grid-column:1;justify-self:end}}
`
  document.head.append(estilo)
 }
 const nav=$('undo').parentElement, painel=$('quadro').parentElement
 const originais=[...nav.children],ajuda=painel.nextElementSibling
 nav.id='barraGrade'
 const turma=el(nav,'div')
 turma.id='acoesTurma'
 turma.append(...originais)
 const controles=el(nav,'div'),alternar=el(nav,'div')
 controles.id='acoesDocente';alternar.id='alternarGrade'
 alternar.title='Horários V4'
 const porTurma=btn(alternar,'Por turma',()=>trocar(false))
 const porProf=btn(alternar,'Por professor',()=>trocar(true))
 const ficha=el(painel.parentElement,'section')
 ficha.id='fichaDocente'
 painel.after(ficha)
 const agendas=horariosPorProfessor()
 const atual=()=>agendas[escolha.selectedIndex]
 function avancar(passo){
  escolha.selectedIndex=(escolha.selectedIndex+passo+agendas.length)%agendas.length
  desenhar()
 }
 const anterior=btn(controles,'‹',()=>avancar(-1))
 anterior.setAttribute('aria-label','Professor anterior')
 const escolha=el(controles,'select')
 escolha.setAttribute('aria-label','Professor')
 for(const a of agendas)escolha.add(new Option(a.titulo,a.id))
 escolha.onchange=desenhar
 const proximo=btn(controles,'›',()=>avancar(1))
 proximo.setAttribute('aria-label','Próximo professor')
 const um=btn(controles,'Imprimir professor',()=>imprimir(false,[atual()]))
 um.className='imprimirDocente'
 btn(controles,'Imprimir todos',()=>imprimir(false,agendas))
 if(!agendas.length){
  escolha.add(new Option('Sem aulas cadastradas',''))
  for(const controle of controles.children)controle.disabled=true
 }
 function trocar(docente){
  turma.hidden=docente
  $('undo').hidden=docente
  painel.hidden=docente
  ajuda.hidden=docente
  controles.hidden=ficha.hidden=!docente
  porTurma.setAttribute('aria-pressed',!docente)
  porProf.setAttribute('aria-pressed',docente)
  if(docente)desenhar()
  else ajustarNomes()
 }
 function desenhar(){
  ficha.replaceChildren()
  const a=atual()
  if(!a){el(ficha,'h1','Nenhum professor com aulas na grade.');return}
  const titulo=el(ficha,'h1',a.titulo)
  el(titulo,'small',a.subtitulo)
  const tabela=el(el(ficha,'div'),'table')
  const cab=el(tabela,'tr')
  el(cab,'th','Hora')
  for(const dia of dias)el(cab,'th',dia.toUpperCase())
  for(const {inicio,fim,tipo,colunas} of a.linhas){
   const tr=el(tabela,'tr')
   if(tipo!=='Aula'){
    tr.className='intervalo'
    el(tr,'th',tipo.toUpperCase()+'　'+inicio+' – '+fim).colSpan=dias.length+1
    continue
   }
   el(el(tr,'th',inicio),'small',fim)
   for(const lista of colunas){
    const td=el(tr,'td',lista.length?'':'—')
    if(lista.length>1)td.className='conflito'
    for(const item of lista)el(el(td,'div',item.turma),'small',item.detalhe)
   }
  }
  el(ficha,'footer',a.resumo)
 }
 trocar(false)
}
const blocos=new Map(bl.map(([id],i)=>[id,i]))
iniciarConsultaDocente()
