'use strict';
document.addEventListener('DOMContentLoaded',()=>{
 const dialog=document.getElementById('delete-dialog');
 if(dialog){
  document.querySelectorAll('[data-delete-id]').forEach(button=>button.addEventListener('click',()=>{
   document.getElementById('delete-id').value=button.dataset.deleteId;
   document.getElementById('delete-title').textContent=button.dataset.deleteTitle;
   dialog.showModal();
  }));
  dialog.querySelector('[data-close-dialog]').addEventListener('click',()=>dialog.close());
 }
 const editor=document.getElementById('article-content');
 if(editor){
  document.querySelectorAll('[data-insert]').forEach(btn=>btn.addEventListener('click',()=>{
   const start=editor.selectionStart,end=editor.selectionEnd,selected=editor.value.slice(start,end);
   const prefix=btn.dataset.insert;
   const fallback=btn.dataset.sample || 'Texto';
   const insert=prefix+(selected||fallback);
   const leading=start>0&&editor.value[start-1]!=='\n'?'\n':'';
   editor.setRangeText(leading+insert,start,end,'end');
   editor.focus();
  }));
 }

 document.querySelectorAll('[data-media-picker]').forEach(scope=>{
  const select=scope.querySelector('[data-media-select]'),search=scope.querySelector('[data-media-search]'),preview=scope.querySelector('[data-media-preview]');
  if(!select||!preview)return;
  const settingsFile=scope.querySelector('[data-settings-file]');
  let objectUrl='';
  const update=()=>{
   if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl='';
   const file=settingsFile?.files?.[0];
   if(file&&['image/jpeg','image/png','image/webp'].includes(file.type))objectUrl=URL.createObjectURL(file);
   const src=objectUrl||select.selectedOptions[0]?.dataset.preview;
   if(src){preview.src=src;preview.hidden=false;}else{preview.hidden=true;preview.removeAttribute('src');}
   const current=scope.querySelector('[data-settings-current]');
   if(current)current.hidden=Boolean(src);
  };
  settingsFile?.addEventListener('change',update);
  select.addEventListener('change',update);
  search?.addEventListener('input',()=>{const query=search.value.toLocaleLowerCase();for(const option of select.options){option.hidden=Boolean(option.value)&&option.value!==select.value&&!option.textContent.toLocaleLowerCase().includes(query);}});
  update();
 });
 document.querySelectorAll('[data-copy-url]').forEach(button=>button.addEventListener('click',async()=>{
  let url;
  try{url=new URL(button.dataset.copyUrl,window.location.href).href;}catch{return;}
  const feedback=document.getElementById('copy-feedback');
  try{await navigator.clipboard.writeText(url);if(feedback)feedback.textContent='Link copiado.';}
  catch{window.prompt('Copie o link da imagem:',url);}
 }));
 const file=document.getElementById('image_upload'),uploadPreview=document.getElementById('upload-preview'),uploadPlaceholder=document.getElementById('upload-placeholder');
 if(file&&uploadPreview){
  let objectUrl='';
  file.addEventListener('change',()=>{if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl='';const selected=file.files?.[0];if(selected&&['image/jpeg','image/png','image/webp'].includes(selected.type)){objectUrl=URL.createObjectURL(selected);uploadPreview.src=objectUrl;uploadPreview.hidden=false;if(uploadPlaceholder)uploadPlaceholder.hidden=true;}else{uploadPreview.removeAttribute('src');uploadPreview.hidden=true;if(uploadPlaceholder)uploadPlaceholder.hidden=false;}});
 }
});
