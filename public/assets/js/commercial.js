(() => {
 'use strict';
 const parse=(v,max)=>{const m=String(v).trim().match(/^([0-9]{1,9})(?:[,.]([0-9]{1,2}))?$/);if(!m)return null;const n=Number(m[1])*100+Number((m[2]||'').padEnd(2,'0'));return n<=max?n:null;};
 const fmt=new Intl.NumberFormat('pt-BR',{minimumFractionDigits:2,maximumFractionDigits:2});
 const money=new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'});
 document.querySelectorAll('[data-commercial-form]').forEach(form=>{
  const q=k=>form.querySelector('[data-cm-'+k+']'),price=q('price'),cost=q('cost'),target=q('target'),result=q('result'),apply=q('apply');let suggested=null;
  const update=()=>{const p=parse(price.value,100000000),c=parse(cost.value,100000000);q('margin').textContent=p!==null&&c!==null&&p>0?fmt.format(100*(p-c)/p)+'%':'—';q('markup').textContent=p!==null&&c!==null&&c>0?fmt.format(100*(p-c)/c)+'%':'—';};
  const reset=()=>{suggested=null;apply.hidden=true;result.textContent='';update();};
  price.addEventListener('input',update);cost.addEventListener('input',reset);target.addEventListener('input',reset);
  q('suggest').addEventListener('click',()=>{reset();const c=parse(cost.value,100000000),b=parse(target.value,9999);if(c===null||b===null){result.textContent='Informe um custo válido e margem de 0 a 99,99%.';return;}const s=Math.ceil(c*10000/(10000-b));if(s>100000000){result.textContent='O preço sugerido supera o limite por unidade.';return;}suggested=s;result.textContent='Preço sugerido: '+money.format(s/100)+(c===0?' (custo zero; margem não calculável a preço zero)':'');apply.hidden=false;});
  apply.addEventListener('click',()=>{if(suggested===null)return;price.value=(suggested/100).toFixed(2).replace('.',',');update();});update();
 });
})();
