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
  const picker=form.querySelector('[data-catalog-picker]');
  const cq=k=>picker?.querySelector('[data-catalog-'+k+']');
  const rows=()=>Array.from(items.querySelectorAll('[data-proposal-item]'));
  const names=()=>{
   const all=rows();
   all.forEach((row,i)=>{
    row.querySelector('[data-item-number]').textContent='Item '+(i+1);
    row.querySelectorAll('[data-item-field]').forEach(el=>el.name='items['+i+']['+el.dataset.itemField+']');
    const remove=row.querySelector('[data-remove-item]');remove.disabled=all.length===1;remove.setAttribute('aria-label','Remover item '+(i+1));
   });
   form.querySelector('[data-add-item]').disabled=all.length>=20;
   if(picker){const target=cq('target'),old=target.value;target.replaceChildren(new Option('Novo item',''));all.forEach((row,i)=>target.add(new Option('Preencher item '+(i+1),String(i))));target.value=old!==''&&Number(old)<all.length?old:'';}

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
   const detach=event.target.closest('[data-catalog-detach]');
   if(detach){const row=detach.closest('[data-proposal-item]');['catalog_id','catalog_revision','source_item_id'].forEach(k=>row.querySelector('[data-item-field="'+k+'"]').value='');row.querySelector('[data-catalog-origin]').hidden=true;update();return;}
   const button=event.target.closest('[data-remove-item]');
   if(button&&rows().length>1){button.closest('[data-proposal-item]').remove();names();update();}
  });
  form.addEventListener('input',update);form.addEventListener('change',update);
  form.addEventListener('submit',event=>{if(!update()){event.preventDefault();error.focus();}});
  names();update();
  if(picker){
   let page=1,pages=1,request=null,found=new Map(),timer=null;
   const results=cq('results'),msg=cq('message'),apply=cq('apply');
   const search=async(wanted=1)=>{
    if(request)request.abort();const current=new AbortController();request=current;
    results.replaceChildren(new Option('Carregando…',''));found.clear();apply.disabled=true;cq('prev').disabled=true;cq('next').disabled=true;msg.textContent='Buscando…';
    try{
     const url=new URL(picker.dataset.catalogUrl,location.href);url.searchParams.set('q',cq('q').value.trim());url.searchParams.set('kind',cq('kind').value);url.searchParams.set('category_id',cq('category').value);url.searchParams.set('page',String(wanted));
     const response=await fetch(url,{credentials:'same-origin',signal:current.signal,headers:{'Accept':'application/json'}});
     if(!response.ok||!response.headers.get('content-type')?.includes('application/json'))throw Error('Catálogo indisponível');
     const data=await response.json();if(request!==current)return;page=data.page;pages=data.pages;results.replaceChildren(new Option('Selecione um item',''));
     for(const item of data.items){found.set(item.id,item);results.add(new Option(item.ref+' · '+item.title+' — '+money(item.price_cents)+' ('+item.unit_label+')',item.id));}
     cq('prev').disabled=page<=1;cq('next').disabled=page>=pages;msg.textContent=data.total?data.total+' item(ns) · Página '+page+' de '+pages:'Nenhum item ativo encontrado.';
    }catch(e){if(e.name==='AbortError'||request!==current)return;results.replaceChildren(new Option('Sem resultados',''));msg.textContent='Não foi possível buscar o catálogo. Confira a sessão e tente novamente.';}
   };
   const restart=()=>{clearTimeout(timer);search(1);};
   cq('search').addEventListener('click',restart);cq('kind').addEventListener('change',restart);cq('category').addEventListener('change',restart);cq('q').addEventListener('input',()=>{clearTimeout(timer);apply.disabled=true;timer=setTimeout(restart,300);});cq('q').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();restart();}});
   cq('prev').addEventListener('click',()=>search(page-1));cq('next').addEventListener('click',()=>search(page+1));
   results.addEventListener('change',()=>{const i=found.get(results.value);apply.disabled=!i;if(i)msg.textContent=i.kind+' · '+i.unit_label+' · Referência '+money(i.price_cents)+' · Custo '+money(i.cost_cents);});
   apply.addEventListener('click',()=>{
    const i=found.get(results.value);if(!i)return;const target=cq('target').value;let row;
    if(target!==''){row=rows()[Number(target)];if(!row)return;if(!window.confirm('Substituir título, descrição, valor e vínculo deste item? A quantidade será mantida.'))return;}
    else{if(rows().length>=20){msg.textContent='Limite de 20 itens. Selecione um item existente.';return;}items.appendChild(template.content.cloneNode(true));row=rows().at(-1);}
    const set=(k,value)=>row.querySelector('[data-item-field="'+k+'"]').value=value;
    set('title',i.title);set('description',i.description);set('unit',i.unit_price);set('catalog_id',i.id);set('catalog_revision',i.revision);set('source_item_id','');
    row.querySelector('[data-catalog-info]').textContent=i.ref+' · Versão '+i.revision+' · Referência: '+money(i.price_cents)+' · Custo: '+money(i.cost_cents);row.querySelector('[data-catalog-origin]').hidden=false;
    names();update();msg.textContent=i.title+' aplicado. Você pode ajustar o preço negociado.';row.querySelector('[data-item-field="unit"]').focus();
   });search();
  }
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
