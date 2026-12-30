// Prévia da foto escolhida e proteção contra envio duplo.
const arquivo = document.getElementById('arquivo');
arquivo?.addEventListener('change', () => {
  const previa = document.getElementById('previa');
  const f = arquivo.files[0];
  previa.hidden = !f;
  if (f) previa.src = URL.createObjectURL(f);
});
document.querySelectorAll('main form').forEach((form) => {
  form.addEventListener('submit', (ev) => {
    if (form.dataset.enviando) { ev.preventDefault(); return; }
    form.dataset.enviando = '1';
    if (ev.submitter) ev.submitter.textContent = 'Salvando…';
  });
});
addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });
