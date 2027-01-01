(() => {
  'use strict';
  const panel = document.querySelector('[data-agenda-refs]');
  if (!panel) return;
  const search = panel.querySelector('.pm-ag-ref-search');
  const type = panel.querySelector('#pm-ag-ref-type');
  const query = panel.querySelector('#pm-ag-ref-query');
  const button = panel.querySelector('#pm-ag-ref-search');
  const select = panel.querySelector('#pm-ag-relation');
  const message = panel.querySelector('#pm-ag-ref-message');
  search.hidden = false;
  let request = null;
  button.addEventListener('click', async () => {
    if (request) request.abort();
    const controller = new AbortController();
    request = controller;
    const selectedType = type.value;
    const url = new URL(panel.dataset.agendaRefs, location.href);
    url.searchParams.set('type', selectedType);
    url.searchParams.set('q', query.value.trim());
    button.disabled = true;
    message.textContent = 'Buscando registros…';
    try {
      const response = await fetch(url, { credentials: 'same-origin', signal: controller.signal, headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('Falha na busca');
      const rows = await response.json();
      if (!Array.isArray(rows)) throw new Error('Resposta inválida');
      const previous = select.value;
      const label = select.selectedOptions[0]?.textContent;
      const old = select.querySelector('optgroup[data-found]');
      if (old) old.remove();
      const group = document.createElement('optgroup');
      group.label = 'Resultados da busca';
      group.dataset.found = '1';
      for (const item of rows) {
        if (typeof item.value !== 'string' || typeof item.label !== 'string' || !item.value.startsWith(selectedType + ':')) continue;
        if (![...select.options].some(o => o.value === item.value)) group.append(new Option(item.label, item.value));
      }
      if (previous && ![...select.options, ...group.children].some(o => o.value === previous)) group.append(new Option(label || previous, previous));
      if (group.children.length) select.append(group);
      if (rows.length) {
        select.value = rows[0].value;
        select.focus();
        message.textContent = rows.length + ' registro(s) encontrado(s). Revise o registro selecionado antes de salvar.';
      } else {
        select.value = previous;
        message.textContent = 'Nenhum registro encontrado. O vínculo anterior foi mantido.';
      }
    } catch (error) {
      if (error.name !== 'AbortError') message.textContent = 'Não foi possível buscar. Tente novamente.';
    } finally {
      if (request === controller) { button.disabled = false; request = null; }
    }
  });
  query.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); button.click(); } });
})();
