// Menu, "aberto agora", mensagem do WhatsApp e copiar endereço. Sem isto o site continua funcionando.
(() => {
  document.documentElement.classList.add('js');
  const $ = (s) => document.querySelector(s);
  document.querySelectorAll('.so-js').forEach((el) => { el.hidden = false; });

  // Menu do celular
  const botao = $('.menu-botao');
  const menu = $('#menu');
  botao.hidden = getComputedStyle(menu).position !== 'absolute';
  matchMedia('(max-width:1080px)').addEventListener('change', (e) => { botao.hidden = !e.matches; alternar(false); });
  function alternar(abrir) {
    menu.classList.toggle('aberto', abrir);
    botao.setAttribute('aria-expanded', String(abrir));
    botao.textContent = abrir ? 'Fechar' : 'Menu';
  }
  botao.addEventListener('click', () => alternar(!menu.classList.contains('aberto')));
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) alternar(false); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu.classList.contains('aberto')) { alternar(false); botao.focus(); }
  });

  // Aberto agora, sempre no horário de Brasília
  const agora = $('#agora');
  const semana = JSON.parse(agora.dataset.semana);
  const DIAS = ['', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado', 'domingo'];
  const hora = (h) => { const [a, b] = h.split(':'); return `${+a}h${b === '00' ? '' : b}`; };
  function atualizar() {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-US', {
      timeZone: 'America/Sao_Paulo', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
    }).formatToParts(new Date()).map((x) => [x.type, x.value]));
    const dia = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].indexOf(p.weekday) + 1;
    const hm = `${p.hour}:${p.minute}`;
    const atual = semana[dia].find(([a, f]) => hm >= a && hm < f);
    let texto = '';
    if (atual) {
      texto = `Aberta agora, fecha às ${hora(atual[1])}`;
    } else {
      for (let i = 0; i < 8 && !texto; i++) {
        const d = (dia - 1 + i) % 7 + 1;
        const prox = semana[d].find(([a]) => i > 0 || a > hm);
        if (prox) texto = `Fechada agora, abre ${i === 0 ? 'hoje' : i === 1 ? 'amanhã' : (d > 5 ? 'no ' : 'na ') + DIAS[d]} às ${hora(prox[0])}`;
      }
    }
    if (agora.textContent !== texto) agora.textContent = texto;
    agora.hidden = !texto;
    agora.classList.toggle('sim', Boolean(atual));
    document.querySelectorAll('.grade li').forEach((li) => {
      const hoje = +li.dataset.dia === dia;
      li.classList.toggle('hoje', hoje);
      li.querySelectorAll('i').forEach((b) => b.classList.toggle('agora-barra', hoje && Boolean(atual) && +b.dataset.h === +p.hour));
    });
  }
  atualizar();
  setInterval(atualizar, 30000);

  // Mensagem do WhatsApp
  const monta = $('#monta');
  const form = monta.querySelector('form');
  function montar() {
    const d = new FormData(form);
    let m = `Olá! Vim pelo site da Fisio Corpus e quero ${d.get('quero')}`;
    if (d.get('treino')) m += `. Tenho interesse em ${d.get('treino')}`;
    if (d.get('periodo')) m += `${d.get('treino') ? ' e' : '. Quero'} treinar ${d.get('periodo')}`;
    m += '.';
    $('#mensagem').textContent = m;
    $('#enviar').href = `https://wa.me/55${monta.dataset.numero}?text=${encodeURIComponent(m)}`;
  }
  form.addEventListener('change', montar);
  form.addEventListener('submit', (e) => e.preventDefault());
  montar();

  // Copiar endereço
  const copiar = $('#copiar');
  copiar.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(copiar.dataset.texto);
      $('#copiado').textContent = 'Endereço copiado';
    } catch {
      $('#copiado').textContent = copiar.dataset.texto;
    }
  });
})();
