'use strict';
document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('[data-blog-list]').forEach(scope=>{
  const buttons=[...scope.querySelectorAll('[data-blog-filter]')];
  const posts=[...scope.querySelectorAll('.blog-post')];
  const search=scope.querySelector('#blog-search');
  const empty=scope.querySelector('[data-blog-empty]');
  const featured=scope.querySelector('[data-featured-wrapper]');
  let category='all';
  const normalize=value=>String(value??'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().trim();
  function apply(){
   const query=normalize(search?.value);let count=0;
   posts.forEach(post=>{
    const matches=(category==='all'||post.dataset.category===category)&&normalize([post.dataset.title,post.dataset.searchOriginal,post.textContent].filter(Boolean).join(' ')).includes(query);
    post.style.display=matches?'':'none';
    if(matches)count++;
   });
   if(featured){const card=featured.querySelector('.blog-post');featured.hidden=card?.style.display==='none';}
   if(empty)empty.classList.toggle('hidden',count!==0);
   window.AOS?.refresh();
  }
  buttons.forEach(button=>button.addEventListener('click',()=>{
   category=button.dataset.blogFilter;
   buttons.forEach(btn=>{
    const selected=btn===button; btn.setAttribute('aria-pressed',String(selected));
    ['bg-primary','text-white','border-primary'].forEach(c=>btn.classList.toggle(c,selected));
    ['glass','text-grayLight','border-white/20'].forEach(c=>btn.classList.toggle(c,!selected));
   });
   apply();
  }));
  search?.addEventListener('input',apply);
  document.addEventListener('pm:languagechange',apply);
  apply();
 });
});
