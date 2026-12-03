<a href="<?= \App\Core\Url::to('/secretarias') ?>" class="voltar">← Voltar às secretarias</a>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
    <h1>Secretaria nº <?= (int) $secretaria->numero ?> — <?= htmlspecialchars($secretaria->nome) ?></h1>
    <?php if ($secretaria->ativo === 1): ?>
        <span class="badge s-resolvido">Ativa</span>
    <?php else: ?>
        <span class="badge s-fechado">Inativa</span>
    <?php endif; ?>
</div>

<?php if ($sucesso = \App\Core\Session::getFlash('sucesso')): ?>
    <div class="alerta alerta-sucesso" role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <div><?= htmlspecialchars($sucesso) ?></div>
    </div>
<?php endif; ?>
<?php $erro = ($erro ?? null) ?: \App\Core\Session::getFlash('erro'); ?>
<?php if ($erro): ?>
    <div class="alerta alerta-erro" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <div><?= htmlspecialchars($erro) ?></div>
    </div>
<?php endif; ?>

<div class="cartao-pg" style="margin-bottom: 20px;">
    <h2>Novo local em <?= htmlspecialchars($secretaria->nome) ?></h2>
    <form method="POST" action="<?= \App\Core\Url::to('/secretarias/' . $secretaria->numero . '/locais') ?>">
        <?= \App\Core\Csrf::field() ?>
        <div class="campo" style="margin-bottom: 16px;">
            <label class="rot" for="nome-local">Nome do Local</label>
            <input type="text" id="nome-local" name="nome" required maxlength="150" value="<?= htmlspecialchars($nomeDigitado ?? '') ?>" placeholder="Ex: Recepção, Sala de TI, Arquivo..." style="width: 100%;">
            <small style="color: var(--texto-suave); font-size: 0.8rem;">O local será vinculado automaticamente a esta secretaria.</small>
        </div>
        <button type="submit" style="width: 100%;">Cadastrar Local</button>
    </form>
</div>

<p><?= count($locais) ?> local(is) cadastrado(s) nesta secretaria.</p>

<div class="tabela cartoes">
    <table>
        <thead>
            <tr>
                <th>Nome do Local</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($locais)): ?>
                <tr><td colspan="3" style="text-align:center;">Nenhum local cadastrado nesta secretaria.</td></tr>
            <?php endif; ?>

            <?php foreach ($locais as $local): ?>
                <tr>
                    <td data-label="Nome"><?= htmlspecialchars($local->nome) ?></td>
                    <td data-label="Status">
                        <?php if ($local->ativo === 1): ?>
                            <span class="badge s-resolvido">Ativo</span>
                        <?php else: ?>
                            <span class="badge s-fechado">Inativo</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Ações">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <form method="POST" action="<?= \App\Core\Url::to('/secretarias/' . $secretaria->numero . '/locais/' . $local->id . '/status') ?>" style="margin: 0;">
                                <?= \App\Core\Csrf::field() ?>
                                <?php if ($local->ativo === 1): ?>
                                    <button type="submit" style="background: var(--laranja); padding: 5px 10px; font-size: 0.8rem; min-height: 30px;">Desativar</button>
                                <?php else: ?>
                                    <button type="submit" style="background: var(--verde); padding: 5px 10px; font-size: 0.8rem; min-height: 30px;">Ativar</button>
                                <?php endif; ?>
                            </form>
                            <form method="POST" action="<?= \App\Core\Url::to('/secretarias/' . $secretaria->numero . '/locais/' . $local->id . '/excluir') ?>" style="margin: 0;" data-confirmar="Tem certeza que deseja excluir este local?">
                                <?= \App\Core\Csrf::field() ?>
                                <button type="submit" class="perigo" style="padding: 5px 10px; font-size: 0.8rem; min-height: 30px;">Excluir</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
