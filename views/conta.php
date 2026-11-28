<section id="v-conta" class="hid">
  <div id="c-alerts"></div>
  <h2>Minha conta</h2>
  <div class="grid">
    <div class="card"><div class="idrow"><span class="av lg" id="a-av"></span><div><h3 class="nomg" id="a-name"></h3><p class="mu sm nomg" id="a-mail"></p><p class="nomg mt12"><span class="tag ac" id="a-role"></span></p></div></div>
      <p class="mu sm mt16" id="a-pw"></p></div>
    <div class="card"><h3>Trocar senha</h3>
      <label for="pw-c">Senha atual</label><input id="pw-c" type="password" autocomplete="current-password">
      <label for="pw-n">Nova senha</label><input id="pw-n" type="password" autocomplete="new-password"><p class="mu sm nomg">Mínimo de 10 caracteres.</p>
      <label for="pw-r">Confirmar nova senha</label><input id="pw-r" type="password" autocomplete="new-password">
      <div id="pw-msg"></div><p><button class="btn p" id="pw-go">Salvar nova senha</button></p></div>
  </div>
  <div class="card mt16"><h3>Livre acesso aos meus dados (LGPD)</h3>
    <p class="mu sm">Você tem o direito de saber o que o sistema armazena sobre você: dados da conta, registros de auditoria das suas ações e as notas que escreveu. Cada consulta fica registrada na auditoria.</p>
    <div id="md-msg"></div>
    <p><button class="btn p" id="md-view">Ver meus dados</button> <button class="btn s" id="md-dl">Baixar (JSON)</button></p>
    <div id="md-out"></div></div>
</section>
