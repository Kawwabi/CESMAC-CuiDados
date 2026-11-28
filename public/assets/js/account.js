/* Livre acesso da equipe (LGPD) · CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
async function loadMyData(){return api('my_data')}
function renderMyData(d){
  const c=d.conta,au=d.registros_de_auditoria,nt=d.notas;
  return `<div class="tl"><b>Dados da conta</b><p class="sm">Nome: ${esc(c.nome)}<br>E-mail: ${esc(c.email)}<br>Função: ${esc(ROLES[c.funcao]||c.funcao)}<br>Senha: ${esc(c.senha)}<br>Última troca de senha: ${c.senha_alterada_em?fmt(c.senha_alterada_em):'nunca (senha inicial)'}</p></div>
  <div class="tl"><b>Finalidade</b><p class="sm">${esc(d.finalidade)}</p><p class="sm mu">Dados coletados: ${esc(d.dados_coletados.join('; '))}.</p></div>
  <div class="tl"><b>Registros de auditoria (${au.length})</b><p class="mu sm">Ações feitas por você ou sobre a sua conta.</p>
  <div class="box scroll"><table class="st"><thead><tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Alvo</th><th>IP</th></tr></thead><tbody>${au.map(r=>`<tr><td>${fmt(r.ts)}</td><td>${esc(r.actor)}</td><td>${esc(r.action)}</td><td>${esc(r.target)}</td><td>${esc(r.ip)}</td></tr>`).join('')}</tbody></table></div></div>
  <div class="tl"><b>Notas que você escreveu (${nt.length})</b>${nt.map(n=>`<p class="sm"><span class="tag">${esc(n.protocolo)}</span> <span class="tag">${esc(n.visibilidade)}</span> <span class="mu">${fmt(n.data)}</span></p><pre class="sm">${esc(n.texto)}</pre>`).join('')||'<p class="mu sm">Nenhuma nota.</p>'}</div>`;
}
$('#md-view').onclick=async()=>{try{flash('#md-msg','');$('#md-out').innerHTML=renderMyData(await loadMyData())}catch(e){flash('#md-msg',e.message)}};
$('#md-dl').onclick=async()=>{try{
  flash('#md-msg','');const d=await loadMyData(),url=URL.createObjectURL(new Blob([JSON.stringify(d,null,2)],{type:'application/json'}));
  const a=document.createElement('a');a.href=url;a.download='meus-dados-cuidados.json';document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
}catch(e){flash('#md-msg',e.message)}};
