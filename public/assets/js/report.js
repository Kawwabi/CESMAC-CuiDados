/* CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
/* Denúncia */
['Identificação (nome, CPF, e-mail)','Financeiros','Saúde (sensível)','Biometria (sensível)','Origem racial/étnica (sensível)','Religião/opinião política (sensível)','Credenciais de acesso','Outros'].forEach(t=>$('#f-dt').insertAdjacentHTML('beforeend',`<label class="chk"><input type="checkbox" value="${esc(t)}">${esc(t)}</label>`));
$('#f-anon').onchange=e=>$('#f-contact-w').classList.toggle('hid',e.target.checked);
$('#f-send').onclick=async()=>{
  try{const r=await api('report',{rtype:$('#f-rtype').value,category:$('#f-cat').value,company:$('#f-company').value,occurred:$('#f-occ').value,severity:$('#f-sev').value,body:$('#f-body').value,
    data_types:$$('#f-dt input:checked').map(i=>i.value),anonymous:$('#f-anon').checked,contact:$('#f-contact').value});
    $('#o-proto').textContent=r.protocol;$('#o-key').textContent=r.key;$('#rep-form').classList.add('hid');$('#rep-done').classList.remove('hid');$('#f-body').value='';
  }catch(e){flash('#f-msg',e.message)}};
/* Acompanhar */
let cred=null;
async function track(){try{const r=await api('track',cred);flash('#t-msg','');const d=r.dados_armazenados;
  $('#t-res').classList.remove('hid');$('#t-res').innerHTML=`<div class="card"><span class="tag ac">${esc(r.status)}</span> <span class="tag">${esc(r.protocol)}</span>
  <h3 class="mt12">${esc(r.category)}</h3><p class="mu sm">Registrada em ${fmt(r.created)} · Atualizada em ${fmt(r.updated)}</p>
  <h3>Seus dados armazenados</h3><div class="sm"><p><b>Tipo:</b> ${esc(d.tipo_denunciante)} · <b>Anônima:</b> ${d.anonima?'sim':'não'} · <b>Gravidade:</b> ${esc(d.gravidade)}</p>
  <p><b>Organização:</b> ${esc(d.organizacao)||'—'} · <b>Data do fato:</b> ${esc(d.data_do_fato)||'—'}</p><p><b>Dados envolvidos:</b> ${esc((d.tipos_de_dados||[]).join(', '))||'—'}</p>
  <p><b>Contato:</b> ${esc(d.contato)||'não armazenado'}</p><p><b>Descrição:</b></p><pre>${esc(d.descricao)}</pre></div></div>
  <div class="card mt16"><h3>Mensagens</h3>${r.messages.map(m=>`<div class="tl"><b>${m.author}</b> <span class="mu sm">${fmt(m.created)}</span><pre>${esc(m.text)}</pre></div>`).join('')||'<p class="mu sm">Nenhuma mensagem ainda.</p>'}
  <label for="t-m">Enviar informação adicional à equipe</label><textarea id="t-m" class="h90"></textarea><p><button class="btn p" id="t-send">Enviar mensagem</button></p></div>`;
  $('#t-send').onclick=async()=>{try{await api('reply',{...cred,text:$('#t-m').value});track()}catch(e){flash('#t-msg',e.message)}};
}catch(e){$('#t-res').classList.add('hid');flash('#t-msg',e.message)}}
$('#t-go').onclick=()=>{cred={protocol:$('#t-p').value,key:$('#t-k').value};track()};

/* Copiar protocolo/chave */
document.addEventListener('click',async e=>{const b=e.target.closest('[data-copy]');if(!b)return;
  try{await navigator.clipboard.writeText($('#'+b.dataset.copy).textContent);const t=b.textContent;b.textContent='Copiado!';setTimeout(()=>b.textContent=t,1500)}catch(_){}});
