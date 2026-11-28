/* Painel da equipe · CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
const ROLES={admin:'Administrador',analista:'Analista',dpo:'Encarregado (DPO)'};
const ini=n=>(n||'?').trim().split(/\s+/).slice(0,2).map(x=>x[0]).join('').toUpperCase();
let alerts=[],allRows=[];

/* Avisos de segurança da conta */
function setAlerts(a){alerts=a||[];renderAlerts()}
function renderAlerts(){
  const t=[];
  if(alerts.includes('troque_senha'))t.push('Esta conta ainda usa a senha gerada automaticamente. <a href="#" data-go="conta">Troque a senha agora</a>.');
  if(alerts.includes('apague_arquivo'))t.push('O arquivo <b>data/primeiro_acesso.txt</b> ainda existe no servidor e guarda a senha inicial em texto puro. Apague-o.');
  const h=t.length?`<div class="msg warn" role="alert"><b>Ação necessária para proteger o sistema</b><ul>${t.map(x=>`<li>${x}</li>`).join('')}</ul></div>`:'';
  $('#p-alerts').innerHTML=$('#c-alerts').innerHTML=h;
  $('#acct').classList.toggle('dot',!!t.length);$('#m-acc').classList.toggle('dot',!!t.length);
}
async function refreshAlerts(){try{const s=await api('session');if(!s.user){user=null;panel();return}setAlerts(s.alerts)}catch(e){}}

/* Estado de login e navegação interna */
function panel(){
  const on=!!user;
  $('#p-login').classList.toggle('hid',on);$('#p-app').classList.toggle('hid',!on);$('#acct-w').classList.toggle('hid',!on);$('#login-btn').classList.toggle('hid',on);$('#nav-painel').classList.toggle('hid',!on);
  if(!on){alerts=[];closeMenu();if(!$('#v-conta').classList.contains('hid'))go('home');return}
  $('#acct-av').textContent=$('#p-av').textContent=ini(user.name);$('#acct-n').textContent=user.name.split(' ')[0];
  $('#p-who').textContent=user.name+' · '+ROLES[user.role];
  $('#m-name').textContent=user.name;$('#m-mail').textContent=user.email;$('#m-role').textContent=ROLES[user.role];
  $('#t-aud').classList.toggle('hid',!['admin','dpo'].includes(user.role));$('#t-ret').classList.toggle('hid',!['admin','dpo'].includes(user.role));$('#t-usr').classList.toggle('hid',user.role!=='admin');
  renderAlerts();showP('list');
}
function showP(w){
  ['list','det','aud','ret','usr'].forEach(x=>$('#p-'+x).classList.toggle('hid',x!==w));
  $('#p-stats').classList.toggle('hid',w!=='list');
  $$('#p-tabs [data-p]').forEach(b=>b.dataset.p===(w==='det'?'list':w)?b.setAttribute('aria-current','page'):b.removeAttribute('aria-current'));
  if(w==='list'){loadList();refreshAlerts()}if(w==='aud')loadAudit();if(w==='usr')loadUsers();if(w==='ret')loadRet();
}
document.addEventListener('click',e=>{const t=e.target.closest('[data-p]');if(!t||!user)return;e.preventDefault();go('painel');showP(t.dataset.p)});
/* Menu da conta (cabeçalho) e tela "Minha conta" */
function closeMenu(){$('#acct-menu').classList.add('hid');$('#acct').setAttribute('aria-expanded','false')}
$('#acct').onclick=()=>{setNav(false);const abrir=$('#acct-menu').classList.contains('hid');$('#acct-menu').classList.toggle('hid',!abrir);$('#acct').setAttribute('aria-expanded',String(abrir))};
document.addEventListener('click',e=>{if(!e.target.closest('.acct-w'))closeMenu()});
addEventListener('keydown',e=>{if(e.key==='Escape')closeMenu()});
$('#m-acc').onclick=()=>{closeMenu();go('conta')};
$('#m-out').onclick=()=>{closeMenu();logout()};
function onView(v){if(v==='conta'){if(!user){go('painel');return}renderAcc();refreshAlerts()}}   // chamado por go()
$('#l-go').onclick=async()=>{try{const r=await api('login',{email:$('#l-e').value,password:$('#l-p').value});user=r.user;alerts=r.alerts;$('#l-p').value='';flash('#l-msg','');panel()}catch(e){flash('#l-msg',e.message)}};
$('#l-p').onkeydown=e=>{if(e.key==='Enter')$('#l-go').click()};
async function logout(){try{await api('logout',{})}catch(e){}user=null;panel();go('home')}

/* Diálogo de confirmação / entrada */
function ask({title,text,label,ok='Confirmar'}){return new Promise(res=>{
  const d=$('#dlg');$('#dlg-t').textContent=title;$('#dlg-p').textContent=text||'';$('#dlg-ok').textContent=ok;
  $('#dlg-f').innerHTML=label?`<label for="dlg-i">${esc(label)}</label><input id="dlg-i" type="password" autocomplete="new-password">`:'';
  let done=false;const end=v=>{if(done)return;done=true;if(d.open)d.close();res(v)};
  $('#dlg-ok').onclick=()=>end(label?$('#dlg-i').value:true);$('#dlg-c').onclick=()=>end(null);d.oncancel=()=>end(null);
  d.showModal();const i=$('#dlg-i');if(i)i.focus()})}

/* Denúncias */
async function loadList(){allRows=await api('reports');renderStats();renderTable()}
function renderStats(){
  const c=s=>allRows.filter(r=>s.includes(r.status)).length;
  const card=(n,l,h)=>`<div class="card stat${h?' hot':''}"><b>${n}</b><span class="mu sm">${l}</span></div>`;
  $('#p-stats').innerHTML=card(allRows.length,'Total')+card(c(['Recebida']),'Novas',c(['Recebida'])>0)+card(c(['Em análise','Em apuração']),'Em andamento')+card(c(['Concluída','Arquivada']),'Encerradas');
}
function renderTable(){
  const q=$('#q').value.trim().toLowerCase(),fs=$('#fs').value;
  const rows=allRows.filter(r=>(!fs||r.status===fs)&&(!q||(r.protocol+' '+r.category).toLowerCase().includes(q)));
  $('#p-table').innerHTML=rows.length?`<table><thead><tr><th>Protocolo</th><th>Data</th><th>Tipo</th><th>Origem</th><th>Gravidade</th><th>Status</th></tr></thead><tbody>${rows.map(r=>`<tr data-id="${r.id}" tabindex="0"><td><b>${esc(r.protocol)}</b></td><td>${fmt(r.created)}</td><td>${esc(r.category)}</td><td>${esc(r.rtype)}${r.anonymous?' (anôn.)':''}</td><td><span class="tag${r.severity==='Alta'?' ac':''}">${esc(r.severity)}</span></td><td><span class="tag">${esc(r.status)}</span></td></tr>`).join('')}</tbody></table>`:'<p class="mu">Nenhuma denúncia encontrada.</p>';
}
$('#q').oninput=renderTable;$('#fs').onchange=renderTable;
$('#p-table').onclick=e=>{const tr=e.target.closest('tr[data-id]');if(tr)open_(tr.dataset.id)};
$('#p-table').onkeydown=e=>{if(e.key==='Enter'){const tr=e.target.closest('tr[data-id]');if(tr)open_(tr.dataset.id)}};
async function open_(id){const r=await api('report_get',null,'&id='+id);showP('det');
  $('#p-det').innerHTML=`<button class="btn s" id="d-back">Voltar às denúncias</button><div class="card mt12"><span class="tag ac">${esc(r.status)}</span> <span class="tag">${esc(r.protocol)}</span> <span class="tag">Gravidade ${esc(r.severity)}</span>
  <h2 class="mt12">${esc(r.category)}</h2><p class="sm mu">${fmt(r.created)} · ${esc(r.rtype)} · ${r.anonymous?'anônima':'identificada'} · Fato em ${esc(r.occurred)||'—'}</p>
  <p class="sm"><b>Organização:</b> ${esc(r.company)||'—'}<br><b>Dados envolvidos:</b> ${esc((r.data_types||[]).join(', '))||'—'}<br><b>Identidade:</b> ${r.contact?esc(r.contact):(r.has_contact?'protegida (somente DPO)':'não informada')}</p><pre>${esc(r.body)}</pre></div>
  <div class="card mt16"><h3>Andamento</h3>${r.notes.map(n=>`<div class="tl"><b>${n.author==='denunciante'?'Denunciante':esc(n.author)}</b> <span class="tag">${n.visibility}</span> <span class="mu sm">${fmt(n.created)}</span><pre>${esc(n.text)}</pre></div>`).join('')||'<p class="mu sm">Sem registros.</p>'}
  <label for="d-st">Status</label><select id="d-st">${['Recebida','Em análise','Em apuração','Concluída','Arquivada'].map(s=>`<option ${s===r.status?'selected':''}>${s}</option>`).join('')}</select>
  <label for="d-t">Nova nota</label><textarea id="d-t" class="h90"></textarea><label class="chk"><input type="checkbox" id="d-pub"> Visível ao denunciante</label>
  <div id="d-msg"></div><p><button class="btn p" id="d-save">Salvar</button></p></div>`;
  $('#d-back').onclick=()=>showP('list');
  $('#d-save').onclick=async()=>{try{await api('status',{id,status:$('#d-st').value});if($('#d-t').value.trim())await api('note',{id,text:$('#d-t').value,visibility:$('#d-pub').checked?'publica':'interna'});open_(id)}catch(e){flash('#d-msg',e.message)}}}

/* Auditoria */
async function loadAudit(){const a=await api('audit');$('#p-aud').innerHTML=`<p class="msg ${a.integra?'ok':'er'}">Cadeia de integridade: ${a.integra?'íntegra':'ADULTERADA'}</p><table><thead><tr><th>Quando</th><th>Quem</th><th>Ação</th><th>Alvo</th><th>IP</th></tr></thead><tbody>${a.rows.map(r=>`<tr><td>${fmt(r.ts)}</td><td>${esc(r.actor)}</td><td>${esc(r.action)}</td><td>${esc(r.target)}</td><td>${esc(r.ip)}</td></tr>`).join('')}</tbody></table>`}

/* Usuários (administrador) */
async function loadUsers(){const rows=await api('users');
  $('#u-list').innerHTML=`<table class="st"><thead><tr><th>Usuário</th><th>Função</th><th>Senha alterada em</th><th></th></tr></thead><tbody>${rows.map(r=>`<tr><td><div class="uc"><span class="av">${esc(ini(r.name))}</span><div><b>${esc(r.name)}</b><br><span class="mu sm">${esc(r.email)}</span></div></div></td><td><span class="tag">${ROLES[r.role]||esc(r.role)}</span></td><td class="sm">${r.pw_changed_at?fmt(r.pw_changed_at):'nunca (senha inicial)'}</td><td>${r.id===user.id?'<span class="mu sm">você</span>':`<button class="btn s sm-b" data-reset="${r.id}">Redefinir senha</button> <button class="btn s sm-b" data-del="${r.id}">Remover</button>`}</td></tr>`).join('')}</tbody></table>`}
$('#u-list').onclick=async e=>{const b=e.target.closest('button');if(!b)return;
  try{
    if(b.dataset.reset){const pw=await ask({title:'Redefinir senha',text:'Defina uma nova senha (10+ caracteres) e passe-a ao usuário por um canal seguro.',label:'Nova senha',ok:'Redefinir'});if(pw===null)return;await api('user_reset',{id:+b.dataset.reset,password:pw});flash('#u-flash','Senha redefinida.','ok');loadUsers()}
    if(b.dataset.del){if(!await ask({title:'Remover usuário',text:'O acesso é encerrado imediatamente. O que ele já fez continua na auditoria.',ok:'Remover'}))return;await api('user_del',{id:+b.dataset.del});flash('#u-flash','Usuário removido.','ok');loadUsers()}
  }catch(err){flash('#u-flash',err.message)}};
$('#u-go').onclick=async()=>{try{await api('user_add',{name:$('#u-n').value,email:$('#u-e').value,password:$('#u-p').value,role:$('#u-r').value});['#u-n','#u-e','#u-p'].forEach(i=>$(i).value='');flash('#u-msg','Usuário cadastrado.','ok');loadUsers()}catch(e){flash('#u-msg',e.message)}};

/* Minha conta */
function renderAcc(){
  $('#a-av').textContent=ini(user.name);$('#a-name').textContent=user.name;$('#a-mail').textContent=user.email;$('#a-role').textContent=ROLES[user.role];
  $('#a-pw').textContent=alerts.includes('troque_senha')?'A senha desta conta ainda é a gerada automaticamente.':'Sua sessão é protegida; troque a senha sempre que suspeitar de exposição.';
  flash('#pw-msg','');$('#md-out').innerHTML='';flash('#md-msg','');['#pw-c','#pw-n','#pw-r'].forEach(i=>$(i).value='');
}
$('#pw-go').onclick=async()=>{
  if($('#pw-n').value!==$('#pw-r').value)return flash('#pw-msg','A confirmação não confere com a nova senha.');
  try{const r=await api('password',{current:$('#pw-c').value,new:$('#pw-n').value});setAlerts(r.alerts);renderAcc();flash('#pw-msg','Senha alterada com sucesso.','ok')}catch(e){flash('#pw-msg',e.message)}};
