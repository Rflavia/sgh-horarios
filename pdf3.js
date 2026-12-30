const widths=[[0, 0, 0, 0, 0, 0, 0, 0, 0, 260, 0, 0, 0, 260, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 278, 333, 556, 556, 556, 556, 260, 556, 333, 737, 370, 556, 584, 333, 737, 333, 400, 584, 333, 333, 333, 556, 537, 278, 333, 333, 365, 556, 834, 834, 834, 611, 667, 667, 667, 667, 667, 667, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278, 722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611, 556, 556, 556, 556, 556, 556, 889, 500, 556, 556, 556, 556, 278, 278, 278, 278, 556, 556, 556, 556, 556, 556, 556, 584, 611, 556, 556, 556, 556, 500, 556, 500], [0, 0, 0, 0, 0, 0, 0, 0, 0, 260, 0, 0, 0, 260, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611, 975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556, 333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611, 611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 278, 333, 556, 556, 556, 556, 280, 556, 333, 737, 370, 556, 584, 333, 737, 333, 400, 584, 333, 333, 333, 611, 556, 278, 333, 333, 365, 556, 834, 834, 834, 611, 722, 722, 722, 722, 722, 722, 1000, 722, 667, 667, 667, 667, 278, 278, 278, 278, 722, 722, 778, 778, 778, 778, 778, 584, 778, 722, 722, 722, 722, 667, 667, 611, 556, 556, 556, 556, 556, 556, 889, 556, 556, 556, 556, 556, 278, 278, 278, 278, 611, 611, 611, 611, 611, 611, 611, 584, 611, 611, 611, 611, 611, 556, 611, 556]]
function pdf(week,logo,idx,docente){
 const all=week==="total"
 const W=all?1684:week?1191.12:842,H=all?1191:week?841.92:595,L=20,avail=W-2*L
 let stream='q 40 0 0 20 20 '+(H-31)+' cm /Logo Do Q\n'
 const rgb=c=>[1,3,5].map(i=>(parseInt(c.slice(i,i+2),16)/255).toFixed(3)).join(' ')
 function box(x,y,w,h,c='#ffffff'){
  stream+=rgb(c)+' rg .35 G .32 w '+[x,H-y-h,w,h].join(' ')+' re B\n'
 }
 function txt(x,y,w,h,str,size,b=0,vertical=false,regular=false){
  const a=String(str).replace(/[^\x20-\xff]/g,'-')
  const len=Array.from(a,c=>widths[b][c.charCodeAt(0)]).reduce((a,b)=>a+b,0)/1000||1
  const scale=regular?Math.min(1,(w-3)/(len*size)):1
  const fs=regular?size:Math.min(size,((vertical?h:w)-3)/len)
  const xx=vertical?x+w/2+fs*.34:x+(w-len*fs*scale)/2, yy=vertical?H-y-(h+len*fs)/2:H-y-h/2-fs*.34
  stream+='0 g BT /F'+b+' '+fs+' Tf '+(vertical?'0 1 -1 0 ':scale+' 0 0 1 ')+xx+' '+yy+' Tm ('+a.replace(/[()\\]/g,'\\$&')+') Tj ET\n'
 }
 // Uma página A4 horizontal com os mesmos horários da tela.
 if(docente){
  const a=docente, x0=L+55, cw=(W-L-x0+5)/dias.length
  txt(70,10,W-140,20,a.titulo,15,1)
  txt(L,32,avail,18,a.subtitulo,10.5,1)
  txt(L,58,50,25,'Hora',11,1)
  dias.forEach((dia,i)=>{
   const x=x0+i*cw
   box(x,58,cw-5,25,'#e3a6a5')
   txt(x,58,cw-5,25,dia.toUpperCase(),11,1)
  })
  const n=a.linhas.filter(l=>l.tipo==='Aula').length
  const intervalo=Math.min(24,460/a.linhas.length)
  const rh=(460-intervalo*(a.linhas.length-n))/n
  let y=83
  for(const {inicio,fim,tipo,colunas} of a.linhas){
   if(tipo!=='Aula'){
    txt(L,y,avail,intervalo,tipo.toUpperCase()+'     '+inicio+' - '+fim,Math.min(10,intervalo*.7),1)
    y+=intervalo
    continue
   }
   box(L,y,50,rh)
   const passo=Math.min(15,rh/2)
   ;[inicio,fim].forEach((hora,j)=>txt(L,y+rh/2+(j-1)*passo,50,passo,hora,Math.min(10,passo*.78),1))
   colunas.forEach((lista,i)=>{
    const x=x0+i*cw,w=cw-5
    box(x,y,w,rh,lista.length>1?'#fff0eb':'#ffffff')
    if(!lista.length)txt(x,y,w,rh,'-',11)
    const altura=rh/Math.max(1,lista.length),linha=Math.min(17,altura/2)
    lista.forEach(({turma,detalhe},j)=>{
     const meio=y+(j+.5)*altura
     txt(x,meio-linha,w,linha,turma,Math.min(12.5,linha*.78),1)
     txt(x,meio,w,linha,detalhe,Math.min(10,linha*.72))
    })
   })
   y+=rh
  }
  const resumo=a.resumo.replace(/   /g,' ')
  txt(L,553,Math.min(avail,resumo.length*5.6+15),20,resumo,10,1)
  txt(W-L-103,553,103,20,'Ensino Médio',10)
  return stream
 }
 const sig={'História':'His','Geografia':'Geo','Matemática':'Mat','Física':'Fís','Química':'Quí','Literatura':'Lit','Biologia':'Bio','Redação':'Red','Língua Portuguesa':'Por','Gramática':'Gram','Artes Visuais':'Vis','Artes Cênicas':'Cên','Música':'Mús','Filosofia':'Fil','Sociologia':'Soc','Inglês':'Ing','Educação Física':'Ed. Fís'}
 const colors=['#dc999b','#fbd6b4','#9db9db']
 const time=week?38:23,left=week?18:11,start=L+left+time+3
 const gap=week?4:5, count=bl.filter(b=>b[3]==='Aula').length
 function faixa(se,i,x,y,w){
  const ts=tur.filter(t=>t[1]===se)
  const cw=w/ts.length
  txt(x,y,w,week?29:15,(i+1)+'º ANO - ENSINO MÉDIO',week?16:9,1)
  ts.forEach((t,j)=>{
   const xx=x+j*cw,yy=y+(week?30:16),hh=week?18:13
   box(xx,yy,cw-gap,hh,colors[i]);txt(xx,yy,cw-gap,hh,t[2],all?7.8:week?10:7.4,1)
  })
 }
 function day(day,top,height,so){
  const rh=(height-gap*(bl.length-count))/count
  box(L,top,left,height,'#fcfada');txt(L,top,left,height,dias[day-1].toUpperCase(),week?11:7,1,true)
  let y=top
  for(const [bid,h,f,tipo] of bl){
   if(tipo==='Intervalo'){y+=gap;continue}
   box(L+left+1,y,time,rh)
   ;[h,f].forEach((v,i)=>txt(L+left+1,y+i*rh/2,time,rh/2,v,week?8:5.8))
   const rooms=tur.filter(t=>all||t[1]===so),cw=(W-L-start+gap)/rooms.length
   rooms.forEach(([tid],j)=>{
    const x=start+j*cw,v=grade[[day,tid,bid].join('-')],ns=nomes(v)
    box(x,y,cw-gap,rh,v?.[4]||'#ffffff')
    ns.forEach(([n,m],i)=>{
     const str=n.toUpperCase()+' ('+(sig[m]||m)+')'+(i===0&&ns.length>1?' /':'')
     const size=all?7.3:week?8.8:6.8
     const w=cw-gap
     const measure=t=>Array.from(t,c=>widths[0][c.charCodeAt(0)]||556).reduce((a,b)=>a+b,0)*size/1000
     const words=n.trim().toUpperCase().split(/\s+/)
     let lines=[str],best=measure(str)
     if(best>(w-3)*1.19 && words.length>1 && ns.length===1){
      for(let j=1;j<words.length;j++){
       const first=words.slice(0,j).join(' ')
       const second=words.slice(j).join(' ')+' ('+(sig[m]||m)+')'
       const cost=Math.max(measure(first),measure(second))
       if(cost<best){lines=[first,second];best=cost}
      }
     }
     const lineH=rh/ns.length/lines.length
     lines.forEach((line,j)=>txt(x,y+i*rh/ns.length+j*lineH,w,lineH,line,size,0,false,true))
    })
   })
   y+=rh
  }
 }
 if(all){
  const cw=(W-L-start+gap)/tur.length
  let x=start
  series.forEach((se,i)=>{
   const w=cw*tur.filter(t=>t[1]===se).length
   faixa(se,i,x,25,w)
   x+=w
  })
  dias.forEach((_,i)=>day(i+1,81+i*219,212))
 }else if(week){
  faixa(series[idx],idx,start,6,W-L-start+gap)
  dias.forEach((_,i)=>day(i+1,60+i*153,146,series[idx]))
  return stream
 }else series.forEach((se,i)=>{faixa(se,i,start,17+i*187,W-L-start+gap);day(d,50+i*187,145,se)})
 const objs=['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
 '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '+W+' '+H+'] /Resources << /Font << /F0 4 0 R /F1 5 0 R >> /XObject << /Logo 7 0 R >> >> /Contents 6 0 R >>',
 ...['Helvetica','Helvetica-Bold'].map(n=>'<< /Type /Font /Subtype /Type1 /BaseFont /'+n+' /Encoding /WinAnsiEncoding >>'),
 '<< /Length '+stream.length+' >>\nstream\n'+stream+'endstream',
 '<< /Type /XObject /Subtype /Image /Width 472 /Height 236 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+logo.length+' >>\nstream\n'+logo+'\nendstream']
 let out='%PDF-1.4\n',xref='xref\n0 8\n0000000000 65535 f \n'
 objs.forEach((o,i)=>{xref+=String(out.length).padStart(10,'0')+' 00000 n \n';out+=(i+1)+' 0 obj\n'+o+'\nendobj\n'})
 out+=xref+'trailer\n<< /Size 8 /Root 1 0 R >>\nstartxref\n'+out.length+'\n%%EOF'
 return Uint8Array.from(out,c=>c.charCodeAt(0))
}
async function imprimir(week,agendas=null){
 const tab=window.open('','_blank')
 if(!tab)return alert('Permita abrir a prévia do PDF no navegador.')
 try{
 await $('logo').decode()
 const c=document.createElement('canvas');c.width=472;c.height=236
 const ctx=c.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,472,236);ctx.drawImage($('logo'),0,0,472,236)
 const logo=atob(c.toDataURL('image/jpeg',.98).split(',')[1])
 const bytes=agendas?pdfPaginas(agendas,logo,true):week==="total"?pdf("total",logo):week?pdfPaginas(series.map((_,i)=>i),logo):pdf(false,logo)
 const blob=new Blob([bytes],{type:'application/pdf'})
 const link=URL.createObjectURL(blob)
 tab.location=link
 setTimeout(()=>URL.revokeObjectURL(link),300000)
 }catch(e){
  tab.close()
  console.error(e)
  alert('Não foi possível gerar o PDF. Verifique o carregamento da logo e atualize a página.')
 }
}
$('diario').onclick=()=>imprimir(false)
function pdfPaginas(indices,logo,docentes=false){
 const W=docentes?842:1191.12,H=docentes?595:841.92
 const fonts=['Helvetica','Helvetica-Bold']
 const objs=['','',...fonts.map(f=>'<< /Type /Font /Subtype /Type1 /BaseFont /'+f+' /Encoding /WinAnsiEncoding >>'),
 '<< /Type /XObject /Subtype /Image /Width 472 /Height 236 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '+logo.length+' >>\nstream\n'+logo+'\nendstream']
 const kids=[]
 for(const idx of indices){
  const stream=docentes?pdf(false,logo,null,idx):pdf(true,logo,idx)
  const id=objs.length+1
  kids.push(id+' 0 R')
  objs.push('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '+W+' '+H+'] /Resources << /Font << /F0 3 0 R /F1 4 0 R >> /XObject << /Logo 5 0 R >> >> /Contents '+(id+1)+' 0 R >>','<< /Length '+stream.length+' >>\nstream\n'+stream+'endstream')
 }
 objs[0]='<< /Type /Catalog /Pages 2 0 R >>'
 objs[1]='<< /Type /Pages /Kids ['+kids.join(' ')+'] /Count '+kids.length+' >>'
 let out='%PDF-1.4\n',xref='xref\n0 '+(objs.length+1)+'\n0000000000 65535 f \n'
 objs.forEach((o,i)=>{xref+=String(out.length).padStart(10,'0')+' 00000 n \n';out+=(i+1)+' 0 obj\n'+o+'\nendobj\n'})
 out+=xref+'trailer\n<< /Size '+(objs.length+1)+' /Root 1 0 R >>\nstartxref\n'+out.length+'\n%%EOF'
 return Uint8Array.from(out,c=>c.charCodeAt(0))
}
$('semana').onclick=()=>imprimir(true)

$('total').onclick=()=>imprimir('total')
