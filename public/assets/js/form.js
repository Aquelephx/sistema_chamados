document.addEventListener('DOMContentLoaded', function() {

    if (typeof initFotoPreviews === 'function') {
        initFotoPreviews({
            inputSelector: '.foto-input-anexo',
            saidaId: 'anexo-saida',
            containerId: 'anexo-previews',
            contadorId: 'anexo-contador',
            maxFotos: 5
        });
    }

    const selectStatus = document.getElementById('select-status');
    const campoMotivo = document.getElementById('campo-motivo-pausa');
    const inputMotivo = document.getElementById('input-motivo-pausa');

    if (selectStatus && campoMotivo && inputMotivo) {
        const verificarStatus = () => {
            if (selectStatus.value === 'aguardando') {
                campoMotivo.style.display = 'block';
                inputMotivo.required = true;
            } else {
                campoMotivo.style.display = 'none';
                inputMotivo.required = false;
            }
        };

        selectStatus.addEventListener('change', verificarStatus);
        verificarStatus(); // Executa ao carregar a página
    }
});
