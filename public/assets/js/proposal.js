(() => {
 'use strict';
 const fmt = new Intl.NumberFormat('pt-BR', {style:'currency',currency:'BRL'});
 const money = cents => fmt.format(cents / 100);
 const parse = (input,max) => {
  const m=String(input).trim().match(/^([0-9]{1,9})(?:[,.]([0-9]{1,2}))?$/);
  if(!m)return null;
  const n=Number(m[1])*100+Number((m[2]||'').padEnd(2,'0'));
  return n<=max?n:null;
 };
 document.querySelectorAll('[data-proposal-form]').forEach(form=>{
  const items=form.querySelector('[data-proposal-items]'),template=form.querySelector('[data-proposal-template]');
  const discountType=form.querySelector('#discount-type'),discountInput=form.querySelector('#discount-value');
  const error=form.querySelector('[data-proposal-error]');
  const rows=()=>Array.from(items.querySelectorAll('[data-proposal-item]'));
  const names=()=>{
   const all=rows();
   all.forEach((row,i)=>{
    row.querySelector('[data-item-number]').textContent='Item '+(i+1);
    row.querySelectorAll('[data-item-field]').forEach(el=>el.name='items['+i+']['+el.dataset.itemField+']');
    const remove=row.querySelector('[data-remove-item]');remove.disabled=all.length===1;remove.setAttribute('aria-label','Remover item '+(i+1));
   });
   form.querySelector('[data-add-item]').disabled=all.length>=20;
  };
  const update=()=>{
   let subtotal=0,valid=true;
   for(const row of rows()){
    const v=row.querySelector('[data-item-field="quantity"]').value;
    const qty=/^[1-9][0-9]{0,3}$/.test(v)&&Number(v)<=1000?Number(v):null;
    const unit=parse(row.querySelector('[data-item-field="unit"]').value,100000000);
    const total=qty!==null&&unit!==null?qty*unit:null;
    if(total===null)valid=false;else subtotal+=total;
    row.querySelector('[data-item-total]').textContent=total===null?'—':money(total);
   }
   if(subtotal>100000000000)valid=false;
   const t=discountType.value;
   discountInput.readOnly=t==='none';
   const discountRaw=t==='none'?0:parse(discountInput.value.trim()||'0',t==='percent'?10000:100000000000);
   const discount=discountRaw===null?null:t==='percent'?Math.floor((subtotal*discountRaw+5000)/10000):discountRaw;
   if(discount===null||discount>subtotal)valid=false;
   form.querySelector('[data-proposal-subtotal]').textContent=money(subtotal);
   form.querySelector('[data-proposal-discount]').textContent=discount===null?'—':money(discount);
   form.querySelector('[data-proposal-total]').textContent=valid?money(subtotal-discount):'—';
   error.textContent=valid?'Valores conferidos novamente ao salvar.':'Confira quantidades, valores e desconto.';
   return valid;
  };
  form.querySelector('[data-add-item]').addEventListener('click',()=>{
   if(rows().length>=20)return;
   items.appendChild(template.content.cloneNode(true));names();update();
   rows().at(-1).querySelector('[data-item-field="title"]').focus();
  });
  items.addEventListener('click',event=>{
   const button=event.target.closest('[data-remove-item]');
   if(button&&rows().length>1){button.closest('[data-proposal-item]').remove();names();update();}
  });
  form.addEventListener('input',update);form.addEventListener('change',update);
  form.addEventListener('submit',event=>{if(!update()){event.preventDefault();error.focus();}});
  names();update();
 });
 const share=document.querySelector('[data-share-url]'),copy=document.querySelector('[data-copy-proposal]');
 if(share&&copy){
  try{share.value=new URL(share.value,location.origin).href;}catch{}
  copy.addEventListener('click',async()=>{
   const status=document.querySelector('[data-copy-status]');
   try{await navigator.clipboard.writeText(share.value);status.textContent='Link copiado.';}
   catch{share.focus();share.select();status.textContent='Selecione e copie o endereço (Ctrl+C).';}
  });
 }
})();
