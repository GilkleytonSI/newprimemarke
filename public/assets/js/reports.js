(() => {
 'use strict';
 document.querySelectorAll('[data-mr-select]').forEach(el=>{
  el.addEventListener('change',()=>{
   const url=el.selectedOptions[0]?.dataset.url;
   if(url)location.assign(url);
  });
 });
})();
