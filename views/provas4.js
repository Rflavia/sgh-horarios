'use strict'
const $=id=>document.getElementById(id)
const {date,day,tur,bl,pr,series,cfg}=boot
const days=['','Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo']
const br=date.split('-').reverse().join('/'), lessons=bl.filter(b=>b[3]==='Aula')
const prof=new Map(pr.map(p=>[+p[0],p]))
const colors=['#ebf571','#ffe68b','#ffca9e','#ffaaa2','#ffbcd9','#dabfff','#bfc7ff','#a5d5ff','#92e6e8','#9beaca','#c9ed9b','#c8cdd4']
let state=structuredClone(boot.state),history4=[],dirty=false,busy=false,key,drag,editing=-1
let current=series[+location.hash.slice(1)]?+location.hash.slice(1):0
const empty=()=>[null,null,null,null,null,'Falta']
function add(parent,tag,text='',cls=''){
 const e=document.createElement(tag);e.textContent=text;e.className=cls;parent.append(e);return e
}
function btn(parent,text,fn,cls=''){const b=add(parent,'button',text,cls);b.type='button';b.onclick=fn;return b}
function option(id,text,value){$(id).add(new Option(text,value))}
function change(fn){
 if(busy)return
 history4.push(structuredClone(state));if(history4.length>3)history4.shift()
 fn();render()
}
function desfazerDia(){if(history4.length&&!busy){state=history4.pop();render()}}
$('undo').onclick=desfazerDia
$('date').value=date
function go(d){if(d&&!busy)location.href='grade_provas.php?data='+d+'#'+current}
$('date').onchange=e=>{go(e.target.value);e.target.value=date}
for(const [id,n] of [['prev',-1],['next',1]])$(id).onclick=()=>{const d=new Date(date+'T12:00:00Z');d.setUTCDate(d.getUTCDate()+n);go(d.toISOString().slice(0,10))}
window.onbeforeunload=e=>{if(dirty){e.preventDefault();e.returnValue=''}}
$('reverse').onchange=()=>change(()=>state.rev=$('reverse').checked)
$('print').onclick=()=>{hide();window.print()}
$('save').onclick=async()=>{
 if(busy)return
 busy=true;$('save').disabled=true
 try{
 const r=await fetch('grade_provas.php?data='+date,{method:'POST',headers:{'Content-Type':'application/json','X-SGH':boot.token},body:JSON.stringify({date,state,hash:boot.hash})})
 const result=await r.json()
 if(!result.ok)throw Error(result.erro||'Falha ao salvar.')
 dirty=false;location.replace('grade_provas.php?data='+date+'&salvo='+Date.now()+'#'+current)
 }catch(e){busy=false;$('save').disabled=false;alert('O dia não foi salvo. '+e.message)}
}
const value=(id)=>+$(id).value||null
const hour=id=>lessons.findIndex(b=>b[0]==id)+1
const suffix=' – '+br
option('scope','Todas as séries','*')
series.forEach(se=>option('scope',se,se))
lessons.forEach(([id,a,z],i)=>{option('start',(i+1)+'ª · '+a,id);option('end',(i+1)+'ª · '+z,id)})
function caption(){return $('title').value.trim()+($('stamp').checked?suffix:'')}
function sample(){
 $('sample').textContent=caption();$('sample').style.background=$('bg').value;$('sample').style.color=$('fg').value
}
function openBand(i=-1){
 editing=i
 const f=state.bands[i]||['*','',lessons[0][0],lessons[Math.min(2,lessons.length-1)][0],'#b5b5b5','#000000']
 $('scope').value=f[0];$('stamp').checked=i<0||f[1].endsWith(suffix)
 $('title').value=f[1].endsWith(suffix)?f[1].slice(0,-suffix.length):f[1]
 $('start').value=f[2];$('end').value=f[3];$('bg').value=f[4];$('fg').value=f[5]
 $('remove').hidden=i<0;sample();$('banner').showModal();$('title').focus()
}
$('band').onclick=()=>openBand()
$('bf').oninput=sample
$('remove').onclick=()=>{change(()=>state.bands.splice(editing,1));$('banner').close()}
$('bf').onsubmit=e=>{
 e.preventDefault()
 const a=value('start'),z=value('end'),se=$('scope').value
 if(!$('title').value.trim()||caption().length>255)return alert('Preencha o texto com até 255 caracteres incluindo a data.')
 if(hour(a)>hour(z))return alert('A aula final deve ser igual ou posterior à inicial.')
 const targets=se==='*'?series:[se]
 const rest=state.bands.filter((f,i)=>i!==editing)
 if(rest.some(f=>targets.includes(f[0])&&hour(f[2])<=hour(z)&&hour(f[3])>=hour(a)))return alert('Já há uma tarja nesse período. Edite a existente ou escolha outro horário.')
 change(()=>state.bands=rest.concat(targets.map(t=>[t,caption(),a,z,$('bg').value,$('fg').value])))
 $('banner').close()
}
document.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close())
function edit(k,label){
 key=k;const v=state.cells[k]||empty()
 $('where').textContent=label
 for(const [i,id] of ['p','q'].entries()){
  $(id).replaceChildren();option(id,i?'Sem segundo professor':'Livre','')
  for(const [pid,n,m,active,type] of pr)if(+active||v[i]==pid)option(id,n+' · '+(type==='Professor'?m:type),pid)
  $(id).value=v[i]||''
 }
 $('editor').showModal()
}
function conflict(k,v,skip=[]){
 const b=k.split('-')[1]
 for(const [id,,name] of tur){
  const other=id+'-'+b,w=state.cells[other]
  if(other===k||skip.includes(other)||!w)continue
  if(v[1]&&v[0]==w[1]&&v[1]==w[0])continue
  if(v.slice(0,2).some(p=>p&&(p==w[0]||p==w[1])))return name
 }
}
$('ef').onsubmit=e=>{
 e.preventDefault()
 const p=value('p'),q=value('q'),old=state.cells[key]||empty()
 if(q&&(!p||q===p))return alert('Escolha dois professores diferentes.')
 const mat=id=>!id?null:id==old[0]?old[2]:id==old[1]?old[3]:null
 const v=[p,q,mat(p),mat(q),old[4],!p?'Falta':prof.get(p)[4]==='Professor'?'Substituicao':'Prova']
 const c=conflict(key,v)
 if(c&&!(p==old[0]&&q==old[1]))return alert('Conflito de horário com '+c+'.')
 change(()=>state.cells[key]=v);$('editor').close()
}
function swap(k){
 if(!drag||drag===k)return
 const src=drag,a=state.cells[src],b=state.cells[k]||empty()
 if(!a)return
 const c=conflict(k,a,[src])||conflict(src,b,[k])
 if(c)return alert('Conflito de horário com '+c+'.')
 change(()=>{state.cells[k]=a;state.cells[src]=b})
}
const pal=$('palette')
function hide(){pal.hidden=true}
function paint(c){change(()=>{state.cells[key]??=empty();state.cells[key][4]=c});hide()}
for(const c of colors){const b=btn($('colors'),'',()=>paint(c));b.style.background=c;b.title=c;b.setAttribute('aria-label','Cor '+c)}
$('clear').onclick=()=>paint(null)
$('custom').onchange=e=>paint(e.target.value)
function palette(e,k){
 e.preventDefault();key=k;pal.hidden=false
 $('custom').value=state.cells[k]?.[4]||'#e84030'
 pal.style.left=Math.max(5,Math.min(innerWidth-pal.offsetWidth-8,e.clientX))+'px'
 pal.style.top=Math.max(5,Math.min(innerHeight-pal.offsetHeight-8,e.clientY))+'px'
}
document.addEventListener('pointerdown',e=>{if(!pal.contains(e.target))hide()})
$('undo').setAttribute('aria-keyshortcuts','Control+z Meta+z')
window.addEventListener('keydown',e=>{
 if(e.key==='Escape')hide()
 if(e.isComposing||e.repeat||e.shiftKey||e.altKey||!(e.ctrlKey||e.metaKey))return
 if(e.code!=='KeyZ'&&e.key!=='z'&&e.key!=='Z')return
 if(busy||!history4.length||document.querySelector('dialog[open]'))return
 if(e.target?.isContentEditable||e.target?.closest?.('textarea,input[type=text],input[type=date],input:not([type])'))return
 e.preventDefault()
 $('undo').click()
},true)
window.addEventListener('scroll',hide,true)
const abbr={'Matemática':'Mat','Geografia':'Geo','História':'His','Física':'Fís','Química':'Quí','Biologia':'Bio','Língua Portuguesa':'Por','Literatura':'Lit','Gramática':'Gram','Redação':'Red','Filosofia':'Fil','Sociologia':'Soc','Artes Visuais':'Vis','Artes Cênicas':'Cên','Música':'Mús','Educação Física':'Ed. Fís','Inglês':'Ing','Língua Espanhola':'Esp','Não informada':''}
function ink(c){
 const [r,g,b]=c.slice(1).match(/../g).map(x=>parseInt(x,16))
 return r*.299+g*.587+b*.114<130?'white':'#151719'
}
function sheet(se,i){
 const page=add($('sheets'),'article','',i===current?'active':'')
 const rooms=tur.filter(t=>t[1]===se)
 const blocks=state.rev?[...bl].reverse():bl
 const legacy=!state.clearLegacy&&cfg[0]?.[2]&&cfg[0][1]
 if(legacy){const n=blocks.findIndex(b=>b[0]==cfg[0][2]);if(n>=0)blocks.splice(n,0,['old','','','Aviso'])}
 add(page,'h2',(i+1)+'º ANO — ENSINO MÉDIO')
 const grid=add(page,'div','','grid')
 grid.style.setProperty('--n',rooms.length)
 grid.style.setProperty('--tone',['#e3a6a5','#f9d7b7','#a9c5e5'][i%3])
 grid.style.gridTemplateRows='var(--head) '+blocks.map(b=>b[3]==='Aula'?'var(--row)':'var(--gap)').join(' ')
 function place(e,x,y,w=1,h=1){e.style.gridArea=y+' / '+x+' / span '+h+' / span '+w;return e}
 place(add(grid,'div','Hora','hour'),2,1)
 place(add(grid,'div',days[day].toUpperCase()+'  ·  '+br,'vertical'),1,2,1,blocks.length)
 rooms.forEach((t,j)=>place(add(grid,'div',t[2],'room'),3+j,1))
 const covered=new Set()
 state.bands.forEach((f,index)=>{
  if(f[0]!==se)return
  const a=blocks.findIndex(b=>b[0]==f[2]),z=blocks.findIndex(b=>b[0]==f[3])
  if(a<0||z<0)return
  const lo=Math.min(a,z),hi=Math.max(a,z)
  for(let n=lo;n<=hi;n++)covered.add(n)
  const box=place(btn(grid,'',()=>openBand(index),'stripe'),3,lo+2,rooms.length,hi-lo+1)
  add(box,'span',f[1]);box.style.background=f[4];box.style.color=f[5]
 })
 blocks.forEach(([id,start,end,type],n)=>{
  const y=n+2
  if(type==='Aviso'){if(!covered.has(n))place(add(grid,'div',legacy,'break'),3,y,rooms.length);return}
  if(type!=='Aula'){if(!covered.has(n))place(add(grid,'div','INTERVALO　'+start+' – '+end,'break'),3,y,rooms.length);return}
  place(add(grid,'div',start+'\n'+end,'time'),2,y)
  if(covered.has(n))return
  rooms.forEach(([t,,name],j)=>{
   const k=t+'-'+id,v=state.cells[k]||empty()
   const cell=place(btn(grid,'',()=>edit(k,name+' · '+start),'cell'),3+j,y)
   if(v[4]){cell.style.background=v[4];cell.style.color=ink(v[4])}
   if(!v[0])add(cell,'span','Livre','free')
   for(let m=0;m<2;m++)if(v[m]){
    const p=prof.get(+v[m]),subject=v[m+2]||p?.[2]||'',short=abbr[subject]??subject
    add(cell,'span',(p?.[1]||'Ver cadastro').toUpperCase()+(short?'\u00a0('+short.replaceAll(' ','\u00a0')+')':'')+(m===0&&v[1]?' /':''))
   }
   cell.title=Array.from(cell.children,x=>x.textContent).join(' / ');cell.oncontextmenu=e=>palette(e,k)
   cell.draggable=!!v[0];cell.ondragstart=e=>{drag=k;e.dataTransfer.setData('text/plain',k)}
   cell.ondragend=()=>drag=null;cell.ondragover=e=>e.preventDefault();cell.ondrop=e=>{e.preventDefault();swap(k);drag=null}
  })
 })
}
function fit(){
 document.querySelectorAll('.cell span,.stripe span').forEach(x=>{
  const p=x.parentElement;if(!p.clientWidth)return
  x.style.fontSize='';x.style.whiteSpace='nowrap'
  let size=parseFloat(getComputedStyle(x).fontSize)
  const band=p.classList.contains('stripe'),floor=size*(band ? .44 : .83)
  if(x.scrollWidth>x.clientWidth)x.style.fontSize=Math.max(floor,size*x.clientWidth/x.scrollWidth-.25)+'px'
  x.style.whiteSpace='normal'
  for(let n=0;n<18&&(p.scrollHeight>p.clientHeight+1||x.scrollWidth>x.clientWidth+1);n++){
   const s=parseFloat(getComputedStyle(x).fontSize);if(s<=5)break
   x.style.fontSize=(s-.5)+'px'
  }
 })
}
function show(i){current=(i+series.length)%series.length;render()}
function render(){
 hide();dirty=JSON.stringify(state)!==JSON.stringify(boot.state)
 $('status').textContent=dirty?'Alterações pendentes':cfg.length?'Dia salvo':'Prévia da matriz'
 $('undo').disabled=!history4.length;$('reverse').checked=state.rev
 for(const id of ['tabs','tags','sheets'])$(id).replaceChildren()
 btn($('tabs'),'‹',()=>show(current-1))
 series.forEach((s,i)=>{btn($('tabs'),s,()=>show(i),current===i?'selected':'');sheet(s,i)})
 btn($('tabs'),'›',()=>show(current+1))
 state.bands.forEach((f,i)=>btn($('tags'),f[0]+' · '+hour(f[2])+'ª a '+hour(f[3])+'ª  ✎',()=>openBand(i)))
 if(cfg[0]?.[2]&&!state.clearLegacy)btn($('tags'),'Remover faixa antiga ×',()=>change(()=>state.clearLegacy=true))
 fit()
}
window.onresize=fit;window.onbeforeprint=()=>{document.body.classList.add('printing');fit()}
window.onafterprint=()=>{document.body.classList.remove('printing');fit()}
render()
