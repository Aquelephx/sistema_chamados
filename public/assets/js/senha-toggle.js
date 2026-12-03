/**
 * Botão "olho" de mostrar/ocultar senha (login, cadastro, qualquer tela).
 * Uso: <button type="button" class="field-toggle" data-toggle-senha="ID_DO_INPUT">…</button>
 * Um único listener delegado: não há handler inline nem duplicado (dois handlers anulavam o clique).
 */
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-toggle-senha]');
        if (!btn) return;
        e.preventDefault();

        var input = document.getElementById(btn.getAttribute('data-toggle-senha'));
        if (!input) return;

        var mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';

        var eye = btn.querySelector('.icon-eye');
        var eyeOff = btn.querySelector('.icon-eye-off');
        if (eye) eye.style.display = mostrar ? 'none' : 'block';
        if (eyeOff) eyeOff.style.display = mostrar ? 'block' : 'none';

        btn.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
        btn.setAttribute('aria-label', mostrar ? 'Ocultar senha' : 'Mostrar senha');
        btn.title = mostrar ? 'Ocultar senha' : 'Mostrar senha';

        // Devolve o foco ao campo, com o cursor no fim.
        input.focus({ preventScroll: true });
        try { var n = input.value.length; input.setSelectionRange(n, n); } catch (err) {}
    });
})();
