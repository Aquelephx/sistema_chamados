<a href="<?= \App\Core\Url::to('/chamados') ?>" class="voltar">← Voltar</a>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 16px;">
    <h1>Gerenciar Secretarias</h1>
    <a href="<?= \App\Core\Url::to('/secretarias/novo') ?>" class="btn">+ Nova Secretaria</a>
</div>

<?php if ($sucesso = \App\Core\Session::getFlash('sucesso')): ?>
    <div class="alerta alerta-sucesso" role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <div><?= htmlspecialchars($sucesso) ?></div>
    </div>
<?php endif; ?>
<?php if ($erro = \App\Core\Session::getFlash('erro')): ?>
    <div class="alerta alerta-erro" role="alert">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <div><?= htmlspecialchars($erro) ?></div>
    </div>
<?php endif; ?>

<div class="tabela cartoes">
    <table>
        <thead>
            <tr>
                <th>Nº</th>
                <th>Nome da Secretaria</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($secretarias)): ?>
                <tr><td colspan="4" style="text-align:center;">Nenhuma secretaria cadastrada.</td></tr>
            <?php endif; ?>

            <?php foreach ($secretarias as $s): ?>
                <tr>
                    <td data-label="Nº"><?= $s->numero ?></td>
                    <td data-label="Nome"><a href="<?= \App\Core\Url::to('/secretarias/' . $s->numero) ?>" title="Gerenciar locais de <?= htmlspecialchars($s->nome) ?>"><strong><?= htmlspecialchars($s->nome) ?></strong></a></td>
                    <td data-label="Status">
                        <?php if ($s->ativo === 1): ?>
                            <span class="badge s-resolvido">Ativa</span>
                        <?php else: ?>
                            <span class="badge s-fechado">Inativa</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Ações">
                        <div style="display: flex; gap: 8px; justify-content: center;">
                            <form method="POST" action="<?= \App\Core\Url::to('/secretarias/' . $s->numero . '/status') ?>" style="margin: 0;">
                                <?= \App\Core\Csrf::field() ?>
                                <?php if ($s->ativo === 1): ?>
                                    <button type="submit" style="background: var(--laranja); padding: 5px 10px; font-size: 0.8rem; min-height: 30px;">Desativar</button>
                                <?php else: ?>
                                    <button type="submit" style="background: var(--verde); padding: 5px 10px; font-size: 0.8rem; min-height: 30px;">Ativar</button>
                                <?php endif; ?>
                            </form>

                            <form method="POST" action="<?= \App\Core\Url::to('/secretarias/' . $s->numero . '/excluir') ?>" style="margin: 0;" data-confirmar="Tem certeza que deseja excluir esta secretaria?">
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
