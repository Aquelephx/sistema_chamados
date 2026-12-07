<div class="auth-heading">
    <h2>Criar nova senha</h2>
    <p>Escolha uma senha nova para a sua conta.</p>
</div>

<?php if (!empty($erro)): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <span><?= htmlspecialchars($erro) ?></span>
    </div>
<?php endif; ?>

<?php if (empty($valido)): ?>
    <div class="alert alert-error">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        <span>Este link é inválido ou expirou. Peça um novo.</span>
    </div>
    <div class="auth-links">
        <a href="<?= \App\Core\Url::to('/esqueci') ?>">Pedir novo link</a>
    </div>
<?php else: ?>
    <form method="POST" action="<?= \App\Core\Url::to('/redefinir-senha') ?>" class="auth-form" id="form-redefinir">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="field">
            <div class="field-input-wrap">
                <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                <input type="password" name="senha" id="senha-nova" placeholder=" " autocomplete="new-password" required>
                <label for="senha-nova" class="field-label">Nova senha</label>
            <button type="button" class="field-toggle" data-toggle-senha="senha-nova" aria-label="Mostrar senha" aria-pressed="false" title="Mostrar senha">
                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
            </button>
            </div>
        </div>

        <div class="field">
            <div class="field-input-wrap">
                <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                <input type="password" name="confirmacao" id="senha-confirmacao" placeholder=" " autocomplete="new-password" required>
                <label for="senha-confirmacao" class="field-label">Repita a nova senha</label>
            <button type="button" class="field-toggle" data-toggle-senha="senha-confirmacao" aria-label="Mostrar senha" aria-pressed="false" title="Mostrar senha">
                <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                <svg class="icon-eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
            </button>
            </div>
        </div>

        <small style="color: var(--texto-suave); display: block; margin-bottom: 14px;">Mínimo de 8 caracteres, com letra maiúscula, minúscula e número.</small>

        <button type="submit" class="btn-auth">
            <span class="btn-text">Salvar nova senha</span>
        </button>
    </form>

    <div class="auth-links">
        <a href="<?= \App\Core\Url::to('/login') ?>">← Voltar ao login</a>
    </div>
<?php endif; ?>
