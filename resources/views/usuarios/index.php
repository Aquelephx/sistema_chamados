<a href="<?= \App\Core\Url::to('/chamados') ?>" class="voltar">← Voltar</a>

<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
    <h1>Gerenciar Usuários</h1>
    <span style="color: var(--texto-suave); font-size: 0.9rem;"><?= $total ?> usuário(s) <?= (!empty($busca) || !empty($situacao)) ? 'encontrado(s)' : 'cadastrado(s)' ?></span>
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
<?php if ($senha = \App\Core\Session::getFlash('senha_temporaria')): ?>
    <div class="aviso" style="background:var(--alerta-bg); border-color:var(--laranja); color:var(--alerta-texto); margin-bottom: 15px;"><?= $senha ?><br><small>Ela não aparece de novo. O usuário será obrigado a trocá-la no próximo login.</small></div>
<?php endif; ?>

<?php if (!empty($pendentes) && $pendentes > 0): ?>
    <div class="aviso" style="background:var(--info-bg); border-color:var(--info-borda); color:var(--azul-texto); margin-bottom: 15px;"><b><?= $pendentes ?> pedido(s) de nova senha.</b></div>
<?php endif; ?>

<?php if (!empty($aguardandoAprovacao)): ?>
    <div class="aviso" style="background:var(--alerta-bg); border-color:var(--laranja); color:var(--alerta-texto); margin-bottom: 15px;"><b><?= (int) $aguardandoAprovacao ?> cadastro(s) aguardando aprovação.</b> Eles aparecem primeiro na lista.</div>
<?php endif; ?>

<form method="GET" action="<?= \App\Core\Url::to('/usuarios') ?>" class="filtros cartao-pg" role="search">
    <input type="search" name="busca" placeholder="Buscar por nome ou e-mail..." value="<?= htmlspecialchars($busca ?? '') ?>" maxlength="100" aria-label="Buscar usuário">
    <div class="filtros-linha">
        <select name="situacao" aria-label="Filtrar por situação">
            <option value="">Todas as situações</option>
            <?php foreach (['pendente' => 'Aguardando aprovação', 'aprovado' => 'Aprovados', 'rejeitado' => 'Rejeitados', 'inativo' => 'Desativados'] as $val => $rot): ?>
                <option value="<?= $val ?>" <?= ($situacao ?? '') === $val ? 'selected' : '' ?>><?= $rot ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filtros-botoes">
        <button type="submit">Buscar</button>
        <?php if (!empty($busca) || !empty($situacao)): ?>
            <a href="<?= \App\Core\Url::to('/usuarios') ?>" class="limpar">Limpar</a>
        <?php endif; ?>
    </div>
</form>

<div class="tabela cartoes">
    <table>
        <thead>
            <tr>
                <th>Usuário</th>
                <th>Perfil / Secretaria / Local</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($usuarios)): ?>
                <tr><td colspan="5" style="text-align:center;">Nenhum usuário encontrado.</td></tr>
            <?php endif; ?>
            <?php foreach ($usuarios as $u): ?>
                <?php $ehVoce = $u->id === \App\Core\Auth::id(); ?>
                <?php $aprovado = $u->status_aprovacao === 'aprovado'; ?>
                <tr class="<?= (!$u->ativo || !$aprovado) ? 'usr-inativo' : '' ?>">
                    <td data-label="Usuário">
                        <div class="usr-id">
                            <span class="usr-avatar" aria-hidden="true"><?= htmlspecialchars(mb_substr($u->nome, 0, 1)) ?></span>
                            <div class="usr-dados">
                                <b><?= htmlspecialchars($u->nome) ?><?php if ($ehVoce): ?><span class="usr-voce">(você)</span><?php endif; ?></b>
                                <small><?= htmlspecialchars($u->email) ?></small>
                            </div>
                        </div>
                    </td>

                    <td data-label="Acesso">
                        <?php if ($ehVoce || !$u->ativo): ?>
                            <span class="usr-perfil-fixo"><?= htmlspecialchars($u->perfil) ?></span>
                        <?php else: ?>
                            <form method="POST" action="<?= \App\Core\Url::to('/usuarios/' . $u->id . '/atualizar') ?>" class="usr-form">
                                <?= \App\Core\Csrf::field() ?>
                                <div>
                                    <label for="perfil-<?= $u->id ?>">Perfil</label>
                                    <select name="perfil" id="perfil-<?= $u->id ?>">
                                        <option value="solicitante" <?= $u->perfil === 'solicitante' ? 'selected' : '' ?>>Solicitante</option>
                                        <option value="tecnico" <?= $u->perfil === 'tecnico' ? 'selected' : '' ?>>Técnico</option>
                                        <option value="admin" <?= $u->perfil === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        <option value="painel" <?= $u->perfil === 'painel' ? 'selected' : '' ?>>Painel TV</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="sec-<?= $u->id ?>">Secretaria</label>
                                    <select name="secretaria_id" id="sec-<?= $u->id ?>">
                                        <option value="">Sem secretaria</option>
                                        <?php foreach ($secretarias as $sec): ?>
                                            <option value="<?= $sec->id ?>" <?= $u->secretaria_id == $sec->id ? 'selected' : '' ?>><?= htmlspecialchars($sec->nome) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label for="loc-<?= $u->id ?>">Local</label>
                                    <select name="localizacao_id" id="loc-<?= $u->id ?>">
                                        <option value="">Sem local</option>
                                        <?php foreach ($locais as $loc): ?>
                                            <option value="<?= $loc->id ?>" <?= $u->localizacao_id == $loc->id ? 'selected' : '' ?>><?= htmlspecialchars($loc->nome) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="submit" class="btn-mini usr-salvar">Salvar alterações</button>
                            </form>
                        <?php endif; ?>
                    </td>

                    <td data-label="Status">
                        <?php if ($u->status_aprovacao === 'pendente'): ?>
                            <span class="badge s-em_andamento">Aguardando aprovação</span>
                        <?php elseif ($u->status_aprovacao === 'rejeitado'): ?>
                            <span class="badge s-fechado">Rejeitado</span>
                        <?php elseif ($u->pediu_senha_em && $u->ativo): ?>
                            <span class="badge s-em_andamento">Pediu senha</span>
                        <?php elseif ($u->ativo): ?>
                            <span class="badge s-resolvido">Ativo</span>
                        <?php else: ?>
                            <span class="badge s-fechado">Desativado</span>
                        <?php endif; ?>
                    </td>

                    <td data-label="Ações">
                        <div class="acoes">
                            <?php if (!$aprovado && !$ehVoce): ?>
                                <?php if ($u->status_aprovacao === 'pendente' || $u->status_aprovacao === 'rejeitado'): ?>
                                    <form method="POST" action="<?= \App\Core\Url::to('/usuarios/' . $u->id . '/aprovar') ?>">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button type="submit" class="btn-mini ok">Aprovar</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($u->status_aprovacao === 'pendente'): ?>
                                    <form method="POST" action="<?= \App\Core\Url::to('/usuarios/' . $u->id . '/rejeitar') ?>" data-confirmar="Rejeitar este cadastro? A pessoa não poderá entrar.">
                                        <?= \App\Core\Csrf::field() ?>
                                        <button type="submit" class="btn-mini perigo">Rejeitar</button>
                                    </form>
                                <?php endif; ?>
                            <?php elseif (!$u->ativo): ?>
                                <form method="POST" action="<?= \App\Core\Url::to('/usuarios/' . $u->id . '/status') ?>">
                                    <?= \App\Core\Csrf::field() ?>
                                    <input type="hidden" name="acao" value="ativar">
                                    <button type="submit" class="btn-mini ok">Reativar</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="<?= \App\Core\Url::to('/usuarios/' . $u->id . '/resetar-senha') ?>">
                                    <?= \App\Core\Csrf::field() ?>
                                    <button type="submit" class="btn-mini" data-confirmar="Gerar nova senha para este usuário?">Redefinir senha</button>
                                </form>

                                <?php if (!$ehVoce): ?>
                                    <form method="POST" action="<?= \App\Core\Url::to('/usuarios/' . $u->id . '/status') ?>" data-confirmar="Desativar esta conta?">
                                        <?= \App\Core\Csrf::field() ?>
                                        <input type="hidden" name="acao" value="desativar">
                                        <button type="submit" class="btn-mini perigo">Desativar</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($totalPaginas > 1): ?>
<?php $qs = fn(int $p) => '?' . http_build_query(array_filter(['busca' => $busca ?? '', 'situacao' => $situacao ?? '', 'page' => $p], fn($x) => $x !== '')); ?>
<div class="paginacao">
    <a href="<?= htmlspecialchars($qs($pagina - 1)) ?>" class="<?= $pagina <= 1 ? 'desabilitado' : '' ?>">&laquo; Anterior</a>
    <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
        <?php if ($i == $pagina): ?><span class="atual"><?= $i ?></span>
        <?php else: ?><a href="<?= htmlspecialchars($qs($i)) ?>"><?= $i ?></a><?php endif; ?>
    <?php endfor; ?>
    <a href="<?= htmlspecialchars($qs($pagina + 1)) ?>" class="<?= $pagina >= $totalPaginas ? 'desabilitado' : '' ?>">Próxima &raquo;</a>
</div>
<?php endif; ?>
