// Prueba de carga simple: N "usuarios" piden la pagina sin parar durante D segundos.
const http = require('http');
// Uso: node tests/carga_test.js [URL del sitio]   ej. node tests/carga_test.js http://localhost/DeportivosMicel
const BASE = (process.argv[2] || 'http://localhost/DeportivosMicel').replace(/\/?$/, '/');
const pedir = (agente, ruta) => new Promise(ok => { const t = process.hrtime.bigint();
  http.get(BASE + ruta, { agent: agente }, res => { res.resume(); res.on('end', () => ok({ ms: Number(process.hrtime.bigint() - t) / 1e6, code: res.statusCode })); })
    .on('error', () => ok({ ms: 0, code: 0 })); });
async function carga(ruta, usuarios, segundos) {
  const agente = new http.Agent({ keepAlive: true, maxSockets: usuarios }); const fin = Date.now() + segundos * 1000; const tiempos = []; let errores = 0;
  await Promise.all(Array.from({ length: usuarios }, async () => { while (Date.now() < fin) { const r = await pedir(agente, ruta); if (r.code === 200) tiempos.push(r.ms); else errores++; } }));
  agente.destroy(); tiempos.sort((a, b) => a - b); const p = q => Math.round(tiempos[Math.min(tiempos.length - 1, Math.floor(q * tiempos.length))]);
  return { ruta, usuarios, porSeg: Math.round(tiempos.length / segundos), p50: p(.5), p95: p(.95), max: Math.round(tiempos[tiempos.length - 1]), errores, total: tiempos.length };
}
(async () => {
  for (const usuarios of [10, 50]) for (const ruta of ['cliente/catalogo.php', 'cliente/catalogo.php?buscar=balon', 'cliente/inicio.php', 'cliente/producto.php?id=12', 'login.php']) {
    const r = await carga(ruta, usuarios, 15);
    console.log(`${String(usuarios).padStart(2)} usuarios  ${ruta.padEnd(34)} ${String(r.porSeg).padStart(4)} pág/s  mediana ${String(r.p50).padStart(4)} ms  p95 ${String(r.p95).padStart(5)} ms  máx ${String(r.max).padStart(5)} ms  errores ${r.errores}/${r.total + r.errores}`);
  }
})();
