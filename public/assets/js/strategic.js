(() => {
 'use strict';
 document.querySelectorAll('[data-sd-filter]').forEach(form=>{
  const preset=form.querySelector('[data-sd-preset]');
  const dates=[...form.querySelectorAll('[data-sd-date]')];
  const sync=()=>{dates.forEach(input=>{input.disabled=preset.value!=='custom';input.required=preset.value==='custom';});};
  preset.addEventListener('change',sync);sync();
 });
})();
