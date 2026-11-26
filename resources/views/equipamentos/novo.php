<a href="<?= \App\Core\Url::to('/equipamentos') ?>" class="voltar">← Voltar</a>

<div class="cartao-pg">
    <h1>Novo Equipamento</h1>

    <?php if (!empty($erro)): ?>
        <div class="alerta alerta-erro" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div><?= htmlspecialchars($erro) ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= \App\Core\Url::to('/equipamentos') ?>">
        <?= \App\Core\Csrf::field() ?>
        
        <div class="campo" style="margin-bottom: 16px;">
            <label class="rot">Nome do Equipamento</label>
            <input type="text" name="nome" required placeholder="Ex: Nobreak, Projetor..." style="width: 100%;">
        </div>
        
        <button type="submit" style="width: 100%;">Cadastrar</button>
    </form>
</div>
