(() => {
  const nav = document.getElementById('mainNav');
  const toggle = document.getElementById('menuToggle');
  const progress = document.getElementById('readingProgress');
  const navLinks = [...document.querySelectorAll('.nav a')];
  const chapters = [...document.querySelectorAll('.chapter')];

  toggle?.addEventListener('click', () => {
    const opened = nav.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(opened));
    toggle.textContent = opened ? '×' : '☰';
  });

  navLinks.forEach(link => link.addEventListener('click', () => {
    nav.classList.remove('open');
    toggle?.setAttribute('aria-expanded', 'false');
    if (toggle) toggle.textContent = '☰';
  }));

  const updatePageState = () => {
    const max = document.documentElement.scrollHeight - window.innerHeight;
    progress.style.width = `${max > 0 ? (window.scrollY / max) * 100 : 0}%`;
    let active = '';
    chapters.forEach(section => {
      if (section.getBoundingClientRect().top < window.innerHeight * 0.42) active = section.id;
    });
    navLinks.forEach(link => link.classList.toggle('active', link.getAttribute('href') === `#${active}`));
  };
  window.addEventListener('scroll', updatePageState, { passive: true });
  updatePageState();

  const cep = document.getElementById('cep');
  const formatCep = value => {
    const digits = value.replace(/\D/g, '').slice(0, 8);
    return digits.length > 5 ? `${digits.slice(0, 5)}-${digits.slice(5)}` : digits;
  };
  cep?.addEventListener('input', () => { cep.value = formatCep(cep.value); });
  document.querySelector('[data-cep]')?.addEventListener('click', event => {
    cep.value = formatCep(event.currentTarget.dataset.cep);
    cep.focus();
  });

  const copyButton = document.getElementById('copyCode');
  copyButton?.addEventListener('click', async () => {
    const code = document.querySelector('#phpCode code')?.innerText ?? '';
    const original = copyButton.textContent;
    try {
      await navigator.clipboard.writeText(code);
      copyButton.textContent = 'COPIADO ✓';
    } catch {
      copyButton.textContent = 'SELECIONE O CÓDIGO';
    }
    window.setTimeout(() => { copyButton.textContent = original; }, 1800);
  });
})();
