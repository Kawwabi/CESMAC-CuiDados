<section id="v-denunciar" class="hid">
  <h2>Nova denúncia</h2>
  <p class="lead">Respire: você está no lugar certo. Conte o que viu do seu jeito, sem se preocupar com termos técnicos. Informe só o necessário e evite colar senhas, documentos completos ou dados pessoais de terceiros.</p>
  <div id="rep-form" class="card">
    <div class="row">
      <div><label for="f-rtype">Você é</label><select id="f-rtype"><option value="colaborador">Colaborador</option><option value="parceiro">Parceiro</option><option value="terceiro">Terceiro</option></select></div>
      <div><label for="f-cat">Tipo de denúncia</label><select id="f-cat"><option>Vazamento de dados</option><option>Prática inadequada de segurança</option><option>Atividade suspeita</option></select></div>
    </div>
    <label for="f-company">Empresa, sistema ou setor envolvido</label><input id="f-company" maxlength="200">
    <div class="row">
      <div><label for="f-occ">Quando aconteceu (aproximadamente)</label><input type="date" id="f-occ"></div>
      <div><label for="f-sev">Gravidade percebida</label><select id="f-sev"><option>Baixa</option><option selected>Média</option><option>Alta</option></select></div>
    </div>
    <label for="f-body">O que aconteceu?</label><textarea id="f-body" maxlength="8000" placeholder="Descreva o fato, como você soube e quem pode ter sido afetado."></textarea>
    <label>Tipos de dados envolvidos <span class="mu sm">(opcional)</span></label>
    <div class="chips" id="f-dt"></div>
    <label class="chk mt20"><input type="checkbox" id="f-anon" checked> Denúncia anônima: nenhum dado de contato será guardado</label>
    <div id="f-contact-w" class="hid"><label for="f-contact">Contato para retorno (e-mail ou telefone)</label><input id="f-contact" maxlength="200"><p class="mu sm">Guardado cifrado. Só o Encarregado de Dados (DPO) pode ler, e cada leitura é auditada.</p></div>
    <div id="f-msg"></div>
    <p><button class="btn p" id="f-send">Enviar denúncia</button></p>
  </div>
  <div id="rep-done" class="card hid">
    <h2>Obrigado por falar</h2>
    <p>Sua denúncia foi registrada e será tratada com sigilo. Guarde estes dados agora. A chave aparece <b>uma única vez</b> e não pode ser recuperada, pois não guardamos como ela é.</p>
    <p class="sm mu">Protocolo</p><div class="keyrow"><div class="key" id="o-proto"></div><button class="btn s sm-b" data-copy="o-proto">Copiar</button></div>
    <p class="sm mu">Chave de acesso</p><div class="keyrow"><div class="key" id="o-key"></div><button class="btn s sm-b" data-copy="o-key">Copiar</button></div>
    <p><button class="btn s" data-go="acompanhar">Ir para acompanhamento</button></p>
  </div>
</section>
