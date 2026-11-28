/* CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
(async()=>{
  let h='home';try{h=sessionStorage.getItem('aba')||'home'}catch(e){}
  const keep=h==='conta';if(!$('#v-'+h)||keep)h='home';
  history.replaceState({v:h},'',location.pathname+location.search);go(h,false);
  try{const s=await api('session');csrf=s.csrf;user=s.user;alerts=s.alerts||[];panel();if(keep&&user)go('conta',false)}
  catch(e){panel();document.querySelector('main').insertAdjacentHTML('afterbegin',`<div class="msg er" role="alert">Falha ao iniciar o servidor: ${esc(e.message)}</div>`)}
})();
