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
});
