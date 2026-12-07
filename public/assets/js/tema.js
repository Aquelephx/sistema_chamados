window.APP_BASE_URL = document.currentScript.getAttribute('data-base-url') || '';

(function() {
    const raiz = document.documentElement;
    const metaCor = document.querySelector('meta[name="theme-color"]');

    function aplicarTemaSalvo() {
        try {
            const temaSalvo = localStorage.getItem('tema');
            const prefereEscuro = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const escuro = temaSalvo === 'dark' || (temaSalvo === null && prefereEscuro);

            if (escuro) {
                raiz.classList.add('dark-mode');
            } else {
                raiz.classList.remove('dark-mode');
            }

            if (metaCor) {
                metaCor.setAttribute('content', escuro ? '#14274a' : '#1d4a8f');
            }
        } catch (e) {}
    }

    aplicarTemaSalvo();

    document.addEventListener('DOMContentLoaded', () => {
        const btnTema = document.getElementById('btn-tema');
        if (!btnTema) return;

        function atualizarBotao() {
    const escuro = raiz.classList.contains('dark-mode');
    btnTema.innerHTML = escuro 
        ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>' 
        : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
    btnTema.setAttribute('aria-label', escuro ? 'Ativar modo claro' : 'Ativar modo escuro');
}

        atualizarBotao();

        btnTema.addEventListener('click', () => {
            const ficouEscuro = raiz.classList.toggle('dark-mode');
            try { localStorage.setItem('tema', ficouEscuro ? 'dark' : 'light'); } catch (e) {}

            if (metaCor) {
                metaCor.setAttribute('content', ficouEscuro ? '#14274a' : '#1d4a8f');
            }
            atualizarBotao();
        });
    });
})();