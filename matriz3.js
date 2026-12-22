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
    document.querySelector('dialog[open]')||busy||drag||$('undo').disabled)return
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
