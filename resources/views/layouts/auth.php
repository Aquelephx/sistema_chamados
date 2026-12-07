<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('tema');
                var escuro = t === 'dark' || (t === null && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (escuro) document.documentElement.classList.add('dark-mode');
            } catch (e) {}
        })();
    </script>
    <meta name="theme-color" content="#1d4a8f">
    <title>SISATI - Sistema de Serviços e Atendimento de TI</title>
    <link rel="stylesheet" href="<?= \App\Core\Asset::url('/assets/css/auth.css') ?>">
</head>
<body>
    <button type="button" class="btn-tema-auth" id="btn-tema" title="Alternar tema" aria-label="Alternar tema"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></button>
    <div class="auth-wrapper">
        <aside class="auth-brand">
            <div class="auth-brand-content">
                <h1>SISATI</h1>
                <p>Sistema de Serviços e Atendimento de Tecnologia da Informação do CGTI/SEAD: abertura, atendimento e acompanhamento de chamados de TI.</p>
                <ul class="auth-features">
                    <li>
                        <span class="icon-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                        Abertura e acompanhamento em tempo real
                    </li>
                    <li>
                        <span class="icon-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                        SLA monitorado automaticamente
                    </li>
                    <li>
                        <span class="icon-check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                        Relatórios e indicadores em tempo real
                    </li>
                </ul>
            </div>
            <div class="auth-brand-footer">© <?= date('Y') ?> SISATI • CGTI/SEAD. Todos os direitos reservados.</div>
        </aside>

        <main class="auth-panel">
            <div class="auth-panel-inner">
                <?= $content ?>
            </div>
        </main>
    </div>
    <script src="<?= \App\Core\Asset::url('/assets/js/tema.js') ?>"></script>
    <script src="<?= \App\Core\Asset::url('/assets/js/senha-toggle.js') ?>"></script>
    <script src="<?= \App\Core\Asset::url('/assets/js/selects.js') ?>"></script>
    <script src="<?= \App\Core\Asset::url('/assets/js/cadastro.js') ?>"></script>
</body>
</html>
