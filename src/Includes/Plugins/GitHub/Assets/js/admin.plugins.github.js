(() => {
  const panel = document.querySelector('.projectpress-github-panel');
  if (!panel) {
    return;
  }

  panel.querySelectorAll('.nav-tabs .nav-link').forEach((link) => {
    link.addEventListener('click', () => {
      panel.setAttribute('aria-busy', 'true');
    });
  });
})();
