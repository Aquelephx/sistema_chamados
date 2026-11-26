<a href="<?= \App\Core\Url::to('/locais') ?>" class="voltar">← Voltar</a>

<div class="cartao-pg">
    <h1>Novo Local</h1>

    <?php if (!empty($erro)): ?>
        <div class="alerta alerta-erro" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div><?= htmlspecialchars($erro) ?></div>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= \App\Core\Url::to('/locais') ?>">
        <?= \App\Core\Csrf::field() ?>
        
        <div class="campo" style="margin-bottom: 16px;">
            <label class="rot">Secretaria</label>
            <select name="secretaria_id" required style="width: 100%;">
                <option value="">Selecione...</option>
                <?php foreach ($secretarias as $sec): ?>
                    <option value="<?= $sec->id ?>"><?= htmlspecialchars($sec->nome) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo" style="margin-bottom: 16px;">
            <label class="rot">Nome do Local</label>
            <input type="text" name="nome" required placeholder="Ex: Recepção, Sala de TI, Arquivo..." style="width: 100%;">
        </div>
        
        <button type="submit" style="width: 100%;">Cadastrar Local</button>
    </form>
</div>
