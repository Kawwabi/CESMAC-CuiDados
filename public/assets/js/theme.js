/* CuiDados · Projeto Integrador VI-B · CESMAC · Vinícius Stanley */
document.documentElement.dataset.theme=localStorage.getItem('tema')||(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light');
