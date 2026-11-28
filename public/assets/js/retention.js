/* Retenção e eliminação · CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
const rDays=()=>{const d=Math.min(3650,Math.max(30,parseInt($('#r-days').value,10)||365));$('#r-days').value=d;return d};
async function loadRet(){flash('#r-msg','');try{const r=await api('retention',null,'&days='+rDays());$('#r-count').textContent=r.eligible;$('#r-go').disabled=!r.eligible}catch(e){flash('#r-msg',e.message)}}
$('#r-days').onchange=loadRet;
$('#r-go').onclick=async()=>{const d=rDays();
  if(!await ask({title:'Eliminar denúncias encerradas',text:`Serão eliminadas em definitivo as denúncias concluídas ou arquivadas sem movimentação há mais de ${d} dias, junto com suas mensagens. Não é possível desfazer.`,ok:'Eliminar'}))return;
  try{const r=await api('purge',{days:d});await loadRet();flash('#r-msg',r.deleted+' denúncia(s) eliminada(s).','ok')}catch(e){flash('#r-msg',e.message)}};
