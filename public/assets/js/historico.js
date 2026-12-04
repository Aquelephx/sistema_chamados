document.addEventListener('DOMContentLoaded', function() {
    const path = window.location.pathname;

    if (
        path.endsWith('/chamados') ||
        path.endsWith('/relatorios') ||
        path.endsWith('/locais') ||
        path.endsWith('/equipamentos') ||
        path.endsWith('/usuarios')
    ) {
        sessionStorage.setItem('url_ultima_lista', window.location.href);
    }

    window.addEventListener('pageshow', function(event) {
        if (event.persisted || (typeof window.performance != "undefined" && window.performance.navigation.type === 2)) {
            window.location.reload();
        }
    });

    const btnVoltar = document.getElementById('btn-voltar-lista');
    if (btnVoltar && !btnVoltar.href.includes('voltar=relatorios')) {
        const ultimaLista = sessionStorage.getItem('url_ultima_lista');
        if (ultimaLista) {
            btnVoltar.href = ultimaLista;
        }
    }
});
