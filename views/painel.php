<section id="v-painel" class="hid">
  <div id="p-login" class="card w420">
    <h2>Acesso da equipe</h2><p class="mu sm">Somente pessoas autorizadas.</p>
    <label for="l-e">E-mail</label><input id="l-e" type="email" autocomplete="username">
    <label for="l-p">Senha</label><input id="l-p" type="password" autocomplete="current-password">
    <div id="l-msg"></div><p><button class="btn p" id="l-go">Entrar</button></p>
  </div>

  <div id="p-app" class="hid">
    <div id="p-alerts"></div>
    <div class="toolbar">
      <span class="av lg" id="p-av"></span>
      <div class="grow"><h2 class="nomg">Painel da equipe</h2><p class="mu sm nomg" id="p-who"></p></div>
      <div class="tabs" id="p-tabs">
        <button class="btn s" data-p="list">Denúncias</button>
        <button class="btn s hid" data-p="aud" id="t-aud">Auditoria</button>
        <button class="btn s hid" data-p="ret" id="t-ret">Retenção</button>
        <button class="btn s hid" data-p="usr" id="t-usr">Usuários</button>
      </div>
    </div>

    <div id="p-stats" class="grid stats"></div>
    <div id="p-list" class="card">
      <div class="filters"><input id="q" placeholder="Buscar por protocolo ou tipo" aria-label="Buscar"><select id="fs" aria-label="Filtrar por status"><option value="">Todos os status</option><option>Recebida</option><option>Em análise</option><option>Em apuração</option><option>Concluída</option><option>Arquivada</option></select></div>
      <div id="p-table" class="scroll"></div>
    </div>
    <div id="p-det" class="hid"></div>
    <div id="p-aud" class="card scroll hid"></div>
    <div id="p-ret" class="card w480 hid"><h3>Retenção e eliminação de dados</h3>
      <p class="mu sm">A LGPD pede que os dados sejam guardados só pelo tempo necessário. Aqui você elimina denúncias já encerradas (Concluída ou Arquivada) sem movimentação há mais tempo que o prazo abaixo. A ação é registrada na auditoria.</p>
      <label for="r-days">Prazo de retenção (dias, mínimo 30)</label><input id="r-days" type="number" min="30" max="3650" value="365">
      <p class="mt16">Elegíveis para eliminação: <b id="r-count">–</b></p>
      <div id="r-msg"></div><p><button class="btn p" id="r-go">Eliminar denúncias elegíveis</button></p></div>

    <div id="p-usr" class="hid">
      <div id="u-flash"></div>
      <div class="card scroll" id="u-list"></div>
      <div class="card mt16 w480"><h3>Cadastrar usuário</h3>
        <label for="u-n">Nome</label><input id="u-n"><label for="u-e">E-mail</label><input id="u-e" type="email">
        <label for="u-p">Senha inicial (10+ caracteres)</label><input id="u-p" type="password" autocomplete="new-password"><label for="u-r">Função</label>
        <select id="u-r"><option value="analista">Analista</option><option value="dpo">Encarregado (DPO)</option><option value="admin">Administrador</option></select>
        <div id="u-msg"></div><p><button class="btn p" id="u-go">Cadastrar</button></p></div>
    </div>

  </div>

  <dialog id="dlg"><h3 id="dlg-t"></h3><p class="mu sm" id="dlg-p"></p><div id="dlg-f"></div>
    <p class="dlg-a"><button class="btn s" id="dlg-c">Cancelar</button><button class="btn p" id="dlg-ok">Confirmar</button></p></dialog>
</section>
