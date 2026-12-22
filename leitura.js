async function readZip(bytes,wanted){let view=new DataView(bytes),files={};let end=-1;for(let i=bytes.byteLength-22;i>=Math.max(0,bytes.byteLength-65557);i--){if(view.getUint32(i,true)===0x06054b50){end=i;break}}if(end<0)throw Error('Arquivo XLSX inválido.');let pos=view.getUint32(end+16,true),count=view.getUint16(end+10,true);for(let i=0;i<count;i++){if(view.getUint32(pos,true)!==0x02014b50)throw Error('Estrutura ZIP inválida.');let method=view.getUint16(pos+10,true),compressed=view.getUint32(pos+20,true),n=view.getUint16(pos+28,true),extra=view.getUint16(pos+30,true),comment=view.getUint16(pos+32,true),offset=view.getUint32(pos+42,true),name=new TextDecoder().decode(new Uint8Array(bytes,pos+46,n));if(wanted.includes(name)){if(view.getUint32(pos+24,true)>8000000)throw Error("Aba muito grande");let start=offset+30+view.getUint16(offset+26,true)+view.getUint16(offset+28,true),raw=new Uint8Array(bytes,start,compressed);if(method===0)files[name]=new TextDecoder().decode(raw);else if(method===8){let stream=new Blob([raw]).stream().pipeThrough(new DecompressionStream('deflate-raw'));files[name]=await new Response(stream).text()}else throw Error('Compactação XLSX não suportada.')}pos+=46+n+extra+comment}return files}function parseExcel(xml,shared){let doc=new DOMParser().parseFromString(xml,'application/xml');if(doc.querySelector('parsererror'))throw Error('XML da planilha inválido.');let rows=[];for(let row of doc.getElementsByTagName('row')){let out={};for(let cell of row.getElementsByTagName('c')){let ref=cell.getAttribute('r'),type=cell.getAttribute('t'),v=cell.getElementsByTagName('v')[0]?.textContent;let value=type==='s'?shared[Number(v)]:type==='inlineStr'?Array.from(cell.getElementsByTagName('t')).map(x=>x.textContent).join(''):v;if(value!=null)out[ref.replace(/[0-9]/g,'')]=value}rows.push({n:Number(row.getAttribute('r')),cells:out})}return rows}function colNumber(letters){let n=0;for(let c of letters)n=n*26+c.charCodeAt(0)-64;return n}function excelTime(value){let v=String(value||'').trim();if(/^\d{1,2}:\d\d/.test(v))return v.slice(0,5).padStart(5,'0');let n=Number(v);if(n>0&&n<1){let m=Math.round(n*1440);return String(Math.floor(m/60)).padStart(2,'0')+':'+String(m%60).padStart(2,'0')}return ''}
const $=id=>document.getElementById(id)
const norm=s=>String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').trim().toUpperCase().replace(/\s+/g,' ')
const dias=['Segunda','Terça','Quarta','Quinta','Sexta']
const materias={GEO:'Geografia','ART C':'Artes Cênicas',FIS:'Física',SOC:'Sociologia',HIS:'História',FIL:'Filosofia',MAT:'Matemática','ART V':'Artes Visuais',MUS:'Música',POR:'Língua Portuguesa',QUI:'Química',BIO:'Biologia'}
function xml(s){
 const doc=new DOMParser().parseFromString(s,'application/xml')
 if(!s||doc.querySelector('parsererror'))throw Error('Estrutura do Excel inválida.')
 return doc
}
async function ler(file){
 if(file.size>12000000)throw Error('Escolha um XLSX de até 12 MB.')
 const buf=await file.arrayBuffer()
 const wb='xl/workbook.xml', rel='xl/_rels/workbook.xml.rels', ss='xl/sharedStrings.xml'
 const meta=await readZip(buf,[wb,rel,ss])
 const sheet=[...xml(meta[wb]).querySelectorAll('sheet')].find(s=>norm(s.getAttribute('name'))==='TURMAS GERAL')
 if(!sheet)throw Error('Aba Turmas Geral ausente.')
 const id=sheet.getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships','id')
 const path=[...xml(meta[rel]).querySelectorAll('Relationship')].find(r=>r.getAttribute('Id')===id)?.getAttribute('Target')
 const key=new URL(path,'https://local.invalid/xl/').pathname.slice(1)
 const data=await readZip(buf,[key])
 if(!data[key])throw Error('Não encontrei os dados dessa aba.')
 const shared=meta[ss]?[...xml(meta[ss]).querySelectorAll('si')].map(s=>s.textContent):[]
 return parseExcel(data[key],shared)
}
function add(parent,tag,value=''){
 const el=document.createElement(tag);el.textContent=value;parent.append(el);return el
}
function opt(el,text,value){el.add(new Option(text,value))}
dias.forEach((d,i)=>opt($('dia'),d,i))
const series=[...new Set(tur.map(t=>t[1]))]
series.forEach((s,i)=>opt($('serie'),s,i))
function distancia(a,b){
 let r=Array.from({length:b.length+1},(_,i)=>i)
 for(let i=0;i<a.length;i++){
  const next=[i+1]
  for(let j=0;j<b.length;j++)next.push(Math.min(next[j]+1,r[j+1]+1,r[j]+Number(a[i]!==b[j])))
  r=next
 }
 return r[b.length]
}
function compativel(p,s){
 const m=norm(p[2])
 return !s || norm(materias[s]||s)===m || (s==='POR'&&['GRAMATICA','LITERATURA','REDACAO','PORTUGUES'].includes(m))
}
function sugerir(nome,s){
 const chave=x=>norm(x).replaceAll('.','')
 const encontrados=prof.filter(p=>[p[1],p[3],...(p[4]||'').split(',')].some(n=>n&&chave(n)===chave(nome)))
 if(encontrados.length>1){
  const filtrados=encontrados.filter(p=>compativel(p,s))
  return filtrados.length===1?filtrados[0]:null
 }
 const exatos=encontrados
 if(exatos.length===1)return exatos[0]
 const candidatos=prof.filter(p=>compativel(p,s))
 const completos=candidatos.filter(p=>norm(p[3])===nome ||
   (nome.includes(' ')&&nome.length>=7&&norm(p[3]).startsWith(nome)))
 if(completos.length===1)return completos[0]
 if(!s||nome.length<5||nome.length>100)return null
 const proximos=candidatos.filter(p=>distancia(norm(p[1]),nome)<=(nome.length>=11?2:1))
 return proximos.length===1?proximos[0]:null
}
if(!prof.some(p=>norm(p[1])==='JOAO'&&norm(p[2])==='QUIMICA'))prof.push(['novo','João','Química','João'])

function montar(rows){
 const header=rows.shift()?.cells||{}, cols=[], grupos=new Map(), aulas=[]
 $('mapa').replaceChildren();$('revisao').replaceChildren()
 for(const [i,s] of series.entries()){
  const box=add($('mapa'),'div');add(box,'h3',s)
  const lista=tur.filter(t=>t[1]===s)
  const nome=t=>i===2&&norm(t[2])==='EDUCACAO'?'EXCELÊNCIA':t[2]
  lista.forEach((t,j)=>{
   const code=(i+1)+' '+(j+1), found=Object.keys(header).filter(k=>norm(header[k])===code)
   if(found.length!==1)throw Error('Código ausente ou duplicado — '+code)
   const select=add(add(box,'label',code+' '),'select')
   lista.forEach(x=>opt(select,nome(x),x[0]))
   select.value=t[0]
   const col={k:found[0],i,select,prev:select.value}
   cols.push(col)
   select.onchange=()=>{
    const other=cols.find(c=>c!==col&&c.prev===select.value)
    if(other)other.prev=other.select.value=col.prev
    col.prev=select.value;render()
   }
  })
 }
 if(!cols.length||Object.keys(header).some(k=>!['A','B'].includes(k)&&norm(header[k])&&!cols.some(c=>c.k===k)))throw Error('Turmas diferentes do cadastro. Confira o cabeçalho.')
 let d=-1,total=0,duplas=0
 for(const {cells:c,n} of rows){
  if(!Object.values(c).some(norm))continue
  if(norm(c.A))d=dias.findIndex(x=>norm(x).slice(0,3)===norm(c.A).slice(0,3))
  const hora=excelTime(c.B)
  if(d<0||!hora||aulas.some(a=>a.d===d&&a.hora===hora))throw Error('Confira dia e horário na linha '+n)
  const partes=cols.map(({k})=>{
   if(!norm(c[k]))return []
   total++
   const itens=c[k].split('/')
   if(itens.length===2)duplas++
   if(itens.length>2||itens.some(x=>!norm(x)))throw Error('Confira '+k+n)
   return itens.map(raw=>{
    const key=norm(raw)
    if(!grupos.has(key)){
     const [,nome,sigla]=key.match(/^(.+?)(?:\s*\(([^()]*)\))?$/)
     const p=sugerir(nome.trim(),sigla)
     const revisar=!p||p[0]==='novo'||norm(p[1])!==nome.trim()||!compativel(p,sigla)
     const escolha=p&&(!compativel(p,sigla)&&!(nome==='PAVAN'&&sigla==='HIS')?null:p)
     grupos.set(key,{raw,nome,sigla,p:escolha,revisar,count:0})
    }
    const g=grupos.get(key);g.count++;return g
   })
  })
  aulas.push({d,hora,partes})
 }
 if(dias.some((_,i)=>!aulas.some(a=>a.d===i)))throw Error('Faltam dias da semana.')
 const tab=add($('revisao'),'table')
 const head=add(tab,'tr')
 for(const t of ['Nome no Excel','Aulas','Conferência','Professor na matriz'])add(head,'th',t)
 const label=p=>p[1]+' ('+(p[2]||'sem disciplina')+')'
 const hist=(g,p)=>g.nome==='PAVAN'&&g.sigla==='HIS'&&norm(p?.[1])==='PAVAN'
 const mostrar=(g,p)=>hist(g,p)?'Pavan (História)':label(p)
 const lista=[...grupos.values()].sort((a,b)=>Number(b.revisar)-Number(a.revisar)||a.nome.localeCompare(b.nome))
 for(const g of lista){
  const row=g.row=add(tab,'tr')
  add(row,'td',g.raw);add(row,'td',g.count)
  add(row,'td',!g.p?'Escolher professor':g.p[0]==='novo'?'Cadastrar ao salvar':hist(g,g.p)?'História só nesta grade':g.revisar?'Sugestão pelo nome e matéria':'Identificado')
  const sel=g.sel=add(add(row,'td'),'select');opt(sel,'Escolha…','')
  prof.forEach((p,i)=>opt(sel,mostrar(g,p),i))
  if(g.p)sel.value=String(prof.indexOf(g.p))
  g.escolha=g.p
  sel.onchange=()=>{g.manual=true;g.escolha=prof[sel.value];render()}
 }
 $('retorno').textContent=''
 $('atualizar').onclick=async()=>{
  const botao=$('atualizar')
  botao.disabled=true
  $('arquivo').disabled=true
  try{
   const r=await fetch('importar.php?lista=1',{headers:{'X-SGH':token},cache:'no-store'})
   if(!r.ok)throw Error()
   const novos=await r.json()
   if(!Array.isArray(novos))throw Error()
   const joao=prof.find(p=>p[0]==='novo')
   if(joao&&!novos.some(p=>norm(p[1])==='JOAO'&&norm(p[2])==='QUIMICA'))novos.push(joao)
   prof.splice(0,prof.length,...novos)
   for(const g of lista){
    const antes=g.escolha
    const possivel=sugerir(g.nome.trim(),g.sigla)
    const atual=antes&&prof.find(p=>String(p[0])===String(antes[0]))
    g.escolha=atual||(!g.manual&&possivel&&compativel(possivel,g.sigla)?possivel:null)
    if(!g.escolha||!atual)g.revisar=true
    g.sel.replaceChildren();opt(g.sel,'Escolha…','')
    prof.forEach((p,i)=>opt(g.sel,mostrar(g,p),i))
    if(g.escolha)g.sel.value=String(prof.indexOf(g.escolha))
    if(!atual)g.row.cells[2].textContent=g.escolha?'Conferir associação':'Escolher professor'
   }
   render()
   $('retorno').textContent='Lista atualizada. Confira as associações.'
  }catch(e){$('retorno').textContent='Falha ao atualizar. Confira a sessão e tente de novo.'}
  finally{botao.disabled=false;$('arquivo').disabled=false}
 }
 $('todos').checked=false;$('todos').onchange=render
 function payload(){
  return aulas.flatMap(a=>cols.map((c,k)=>[a.d+1,a.hora,+c.select.value,a.partes[k].map(g=>[g.escolha[0],hist(g,g.escolha)])]))
 }
 $('salvar').onclick=async()=>{
  const btn=$('salvar');btn.disabled=true
  try{
   const res=await fetch('confirmar.php',{method:'POST',headers:{'Content-Type':'application/json','X-SGH':token},body:JSON.stringify(payload())})
   const result=await res.json()
   if(!result.ok)throw Error(result.erro)
   location.href='index.php?dia='+(+$('dia').value+1)
  }catch(e){alert(e.message);btn.disabled=false}
 }
 function render(){
  const pend=lista.filter(g=>!g.escolha).length
  for(const g of lista)g.row.hidden=!g.revisar&&!$('todos').checked
  const avisos=[], erros=[]
  for(const a of aulas){
   const vistos=new Map()
   a.partes.forEach((parte,k)=>{
    const ids=parte.map(g=>g.escolha?.[0]).filter(Boolean)
    if(ids.length===2&&ids[0]===ids[1])erros.push('Professor duplicado na mesma aula.')
    for(const id of ids){
     const turmas=vistos.get(id)||[]
     turmas.push({ids,turma:cols[k].select.selectedOptions[0].text})
     vistos.set(id,turmas)
    }
   })
   for(const [id,ts] of vistos){
    if(ts.length<2)continue
    if(ts.length===2&&ts[0].ids.length===2&&ts[0].ids.join()===ts[1].ids.slice().reverse().join())continue
    avisos.push(dias[a.d]+' '+a.hora+' · '+prof.find(p=>p[0]===id)[1]+' em '+ts.map(t=>t.turma).join(', '))
   }
  }
  $('avisos').textContent=[...new Set(erros),...(avisos.length?['Sobreposições mantidas conforme o Excel. Confira antes de salvar.',...avisos]:[])].join(' • ')
  $('estado').textContent=pend?pend+' pendência(s)':erros.length?'Corrija as duplas':avisos.length?avisos.length+' sobreposições · confira antes de salvar':'Semana pronta'
  $('salvar').disabled=!!(pend||erros.length)
  $('aviso').textContent=cols.length+' turmas · '+total+' aulas preenchidas · '+(aulas.length*cols.length-total)+' livres · '+duplas+' compartilhadas · '+pend+' associações pendentes'
  $('saldo').textContent=' Aulas compartilhadas mantêm a ordem do Excel.'
  $('grade').replaceChildren()
  const table=add($('grade'),'table'),tr=add(table,'tr')
  add(tr,'th','Horário')
  const vis=cols.filter(c=>c.i===+$('serie').value).sort((a,b)=>a.select.selectedIndex-b.select.selectedIndex)
  vis.forEach(c=>add(tr,'th',c.select.selectedOptions[0].text))
  for(const a of aulas.filter(a=>a.d===+$('dia').value)){
   const r=add(table,'tr');add(r,'th',a.hora)
   for(const c of vis){
    const td=add(r,'td')
    td.textContent=a.partes[cols.indexOf(c)].map(g=>{
     if(!g.escolha){td.className='alerta';return g.raw}
     return mostrar(g,g.escolha)
    }).join(' / ')||'Livre'
   }
  }
 }
 $('dia').onchange=$('serie').onchange=render
 render();$('painel').hidden=false
}
$('arquivo').onchange=async e=>{
 const input=e.target,file=input.files[0]
 if(!file)return
 input.disabled=true;$('painel').hidden=true;$('aviso').textContent='Lendo…'
 try{montar(await ler(file))}catch(err){$('aviso').textContent=err.message}
 finally{input.disabled=false;input.value=''}
}
