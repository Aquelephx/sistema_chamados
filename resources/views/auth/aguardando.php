<div class="cartao-pg" style="max-width: 560px; margin: 40px auto; text-align: center;">
    <div style="font-size: 3rem;" aria-hidden="true">⏳</div>
    <h1 style="margin: 8px 0 12px;">Cadastro aguardando aprovação</h1>
    <p>Olá, <strong><?= htmlspecialchars($usuario->nome) ?></strong>! Sua conta foi criada e você já está conectado,
       mas o acesso ao sistema só será liberado depois que um administrador aprovar o seu cadastro.</p>
    <p style="color: var(--texto-suave);">Assim que for aprovado, basta atualizar esta página (ou entrar novamente) para usar o sistema normalmente.</p>
    <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 20px;">
        <a href="<?= \App\Core\Url::to('/aguardando-aprovacao') ?>" class="btn">Verificar novamente</a>
        <a href="<?= \App\Core\Url::to('/logout') ?>" class="btn">Sair</a>
    </div>
</div>
