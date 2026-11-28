/* CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmt=d=>d?new Date(d).toLocaleString('pt-BR'):'';
let csrf='',user=null;
async function api(r,body,q=''){
  const o=body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},body:JSON.stringify(body)}:{};
  const res=await fetch('?r='+r+q,o);const j=await res.json();if(res.status===401&&user&&r!=='login'){user=null;if(typeof panel==='function')panel();go('painel');flash('#l-msg',j.erro,'er')}if(!res.ok)throw new Error(j.erro||'Erro inesperado.');return j;
}
const flash=(id,t,k='er')=>$(id).innerHTML=t?`<div class="msg ${k}" role="alert">${esc(t)}</div>`:'';
/* Tema */
$('#tg').onclick=()=>{const t=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=t;localStorage.setItem('tema',t)};
/* Navegação */
/* Navegação: a URL permanece limpa (sem #aba); a aba atual é lembrada na sessão e o botão Voltar funciona */
if('scrollRestoration' in history)history.scrollRestoration='manual';   // a página sempre abre no topo
function go(v,push=true){
  $$('main>section').forEach(s=>s.classList.toggle('hid',s.id!=='v-'+v));
  $$('nav button,#login-btn,.logo').forEach(b=>b.dataset.v===v?b.setAttribute('aria-current','page'):b.removeAttribute('aria-current'));
  setNav(false);
  try{sessionStorage.setItem('aba',v)}catch(e){}
  if(push&&history.state?.v!==v)history.pushState({v},'',location.pathname+location.search);
  scrollTo({top:0,behavior:push?'smooth':'instant'});   // suave só quando a pessoa troca de aba; instantâneo ao carregar/voltar
  if(typeof onView==='function')onView(v);
}
/* Menu hambúrguer (mobile) */
const burger=$('#burger'),navEl=$('#nav');
function setNav(o){navEl.classList.toggle('open',o);burger.classList.toggle('on',o);burger.setAttribute('aria-expanded',String(o));burger.setAttribute('aria-label',o?'Fechar menu':'Abrir menu')}
burger.onclick=()=>{if(typeof closeMenu==='function')closeMenu();setNav(!navEl.classList.contains('open'))};
document.addEventListener('click',e=>{if(!e.target.closest('header'))setNav(false)});
addEventListener('keydown',e=>{if(e.key==='Escape')setNav(false)});
addEventListener('popstate',e=>go(e.state?.v||'home',false));
$$('[data-v]').forEach(b=>b.onclick=()=>go(b.dataset.v));document.addEventListener('click',e=>{const g=e.target.closest('[data-go]');if(g){e.preventDefault();go(g.dataset.go)}});

/* FAQ: o estado e a animação mudam juntos, então o fade roda uma única vez a cada abertura (cai de cima para baixo) */
$$('.faq summary').forEach(sm=>sm.addEventListener('click',e=>{
  e.preventDefault();const d=sm.parentElement,p=d.querySelector('p');
  if(d.open){d.open=false;p.classList.remove('in')}else{p.classList.add('in');d.open=true}
}));
