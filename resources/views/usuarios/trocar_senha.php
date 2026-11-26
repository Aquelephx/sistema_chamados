<a href="<?= \App\Core\Url::to('/chamados') ?>" class="voltar">← Voltar</a>

<h1>Trocar Senha</h1>

<?php if ($senha = \App\Core\Session::getFlash('senha_temporaria')): ?>
    <div class="alerta alerta-aviso" role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div><?= $senha ?></div>
    </div>
<?php endif; ?>

<?php if (\App\Core\Auth::user()->trocar_senha === 1): ?>
    <div class="alerta alerta-aviso" role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div>
            <strong>Atenção</strong>
            Você está usando uma senha temporária. Crie uma nova senha para continuar usando o sistema.
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($erro)): ?>
    <div class="alerta alerta-erro" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <div><?= htmlspecialchars($erro) ?></div>
    </div>
<?php endif; ?>

<form method="POST" action="<?= \App\Core\Url::to('/trocar-senha') ?>">
    <?= \App\Core\Csrf::field() ?>
    
    <div>
        <label>Senha Atual (ou temporária)</label>
        <input type="password" name="senha_atual" required>
    </div>
    
    <div>
        <label>Nova Senha</label>
        <input type="password" name="nova_senha" required>
    </div>

    <div>
        <label>Confirme a Nova Senha</label>
        <input type="password" name="confirmacao" required>
    </div>
    
    <button type="submit">Alterar Senha</button>
</form>
