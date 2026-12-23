// Reproduce las pruebas en un navegador y guarda capturas de la aplicación y de MySQL.
// Requiere Node con Playwright. Borra y recarga la base "mantenimiento".
// Uso: node pruebas/capturas.js   (MYSQL="mysql -uroot -pCLAVE" si tu administrador tiene contraseña)
const { chromium } = require('playwright');
const { execSync, spawn } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const raiz = path.resolve(__dirname, '..');
const dir = path.join(__dirname, 'capturas');
const MYSQL = process.env.MYSQL || 'mysql -uroot';
const URL = 'http://127.0.0.1:8099';
const clave = (c) => c.repeat(32);
const sh = (c) => execSync(c, { cwd: raiz, encoding: 'utf8', env: { ...process.env, MYSQL } });
const restaurar = (e) => sh(`bash sql/restaurar.sh ${e}`);
const sql = (q) => sh(`${MYSQL} --default-character-set=utf8mb4 --table mantenimiento -e ${JSON.stringify(q)}`);
const pausa = (ms) => new Promise((r) => setTimeout(r, ms));

const ESTADO = 'SELECT id, estado, version, tipo, TIME(inicio) inicio, TIME(fin) fin FROM paradas ORDER BY id';
const ORDENES = 'SELECT codigo, TIME(inicio) inicio, TIME(fin) fin, estado FROM ordenes_trabajo WHERE equipo_id=1';
const AFECT = 'SELECT a.parada_id, o.codigo, a.minutos FROM afectaciones a JOIN ordenes_trabajo o ON o.id=a.orden_id';
const MOV = 'SELECT parada_id, minutos_reservados, minutos_perdidos, cuenta_id FROM movimientos_control';
const CLAVES = 'SELECT accion, parada_id, version, cuenta_id, LEFT(clave,8) clave FROM confirmaciones';

(async () => {
  fs.mkdirSync(dir, { recursive: true });
  const cfg = path.join(os.tmpdir(), 'config_capturas.php');
  fs.writeFileSync(cfg, `<?php return ['reloj' => '2026-12-22 07:30:00'] + require '${raiz}/config/ejemplo.php';`);
  const servidor = spawn('php', ['-S', '127.0.0.1:8099', '-t', 'public', 'public/index.php'],
    { cwd: raiz, env: { ...process.env, APP_CONFIG: cfg, PHP_CLI_SERVER_WORKERS: '4' }, stdio: 'ignore', detached: true });
  await pausa(800);
  const navegador = await chromium.launch();
  const nueva = async () => (await navegador.newContext({ viewport: { width: 1100, height: 700 }, deviceScaleFactor: 2 })).newPage();
  const foto = (p, nombre, completa = true) => p.screenshot({ path: path.join(dir, nombre + '.png'), fullPage: completa });
  const entrar = async (usuario) => {
    const p = await nueva();
    await p.goto(URL + '/login');
    await p.fill('[name=usuario]', usuario);
    await p.fill('[name=password]', 'Taller2026');
    await p.click('text=Entrar');
    await p.waitForURL(URL + '/');
    return p;
  };
  // Imagen con la salida real del cliente mysql.
  const fotoSql = async (nombre, titulo, consultas, texto) => {
    const salida = texto ?? consultas.map((q) => `mysql> ${q};\n${sql(q) || 'Empty set\n'}`).join('\n');
    const p = await nueva();
    await p.setContent('<body style="margin:0;background:#101820;color:#d7f5e6;font:14px monospace;padding:18px"><h3 style="margin-top:0;color:#fff"></h3><pre style="white-space:pre-wrap"></pre></body>');
    await p.evaluate(([t, s]) => { document.querySelector('h3').textContent = t; document.querySelector('pre').textContent = s; }, [titulo, salida]);
    await p.setViewportSize({ width: 1100, height: 100 });
    await foto(p, nombre);
    await p.context().close();
  };
  // Envía un POST con la sesión de la página y la clave indicada.
  const enviarPost = async (p, ruta, campos) => {
    const csrf = await p.locator('[name=csrf]').first().getAttribute('value');
    await Promise.all([
      p.waitForNavigation(),
      p.evaluate(([r, d]) => {
        const f = document.createElement('form');
        f.method = 'post'; f.action = r;
        for (const [k, v] of Object.entries(d)) {
          const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i);
        }
        document.body.appendChild(f); f.submit();
      }, [ruta, { ...campos, csrf }]),
    ]);
  };
  const confirmar = (c, observacion = '') => ({ parada_id: 10, version: 1, clave: clave(c), observacion });
  const programar = async (p) => { await p.click('button:has-text("Programar parada")'); await p.waitForLoadState(); };

  try {
    // Entorno y base de datos
    restaurar('correctiva_0910');
    await fotoSql('00_entorno', 'Entorno y base de datos', null,
      sh('php -v | head -1') + sh('composer --version 2>/dev/null | head -1') + '\n' +
      ['SELECT VERSION()', 'SHOW TABLES', "SHOW PROCEDURE STATUS WHERE Db='mantenimiento'"]
        .map((q) => q.startsWith('SHOW PRO')
          ? "mysql> SELECT routine_name FROM information_schema.routines;\n" + sql("SELECT routine_name, routine_type FROM information_schema.routines WHERE routine_schema='mantenimiento'")
          : `mysql> ${q};\n${sql(q)}`).join('\n'));
    let p = await nueva();
    await p.goto(URL + '/login');
    await foto(p, '01_login', false);

    // P01
    let plan = await entrar('plan_centro');
    await foto(plan, '02_lista', false);
    await plan.goto(URL + '/parada?id=10');
    await foto(plan, 'P01_a_expediente');
    await programar(plan);
    await foto(plan, 'P01_b_comprobante', false);
    await fotoSql('P01_c_mysql', 'P01: resultado en MySQL', [ESTADO, MOV, AFECT, ORDENES]);
    const aud = await entrar('aud_centro');
    await aud.goto(URL + '/resumen?desde=2026-12-22&hasta=2026-12-22');
    await foto(aud, 'P01_d_resumen', false);
    const csv = await (await aud.context().request.get(URL + '/resumen.csv?desde=2026-12-22&hasta=2026-12-22')).text();
    await fotoSql('P01_e_csv', 'P01: contenido del CSV descargado', null, csv);

    // P05 (sobre el estado de P01)
    const sur = await entrar('plan_sur');
    await sur.goto(URL + '/parada?id=10');
    await foto(sur, 'P05_a_detalle_403', false);
    await sur.goto(URL + '/');
    await enviarPost(sur, '/parada/confirmar', confirmar('b'));
    await foto(sur, 'P05_b_post_403', false);
    const audSur = await entrar('aud_sur');
    await audSur.goto(URL + '/resumen?desde=2026-12-22&hasta=2026-12-22');
    await foto(audSur, 'P05_c_resumen_sur', false);
    await audSur.goto(URL + '/resumen.csv?sede=1&desde=2026-12-22').catch(() => {});
    await foto(audSur, 'P05_d_csv_ajeno_403', false);

    // P02, P03, P04 y variación
    const casos = [
      ['P02', 'preventiva_1100', 'preventiva en agenda libre'],
      ['P03', 'preventiva_0910', 'preventiva que cruza producción'],
      ['P04', 'correctiva_1130', 'cruce con otra parada'],
      ['VAR', 'variacion_0930', 'variación 09:30-09:45'],
    ];
    for (const [id, escenario, titulo] of casos) {
      restaurar(escenario);
      plan = await entrar('plan_centro');
      await plan.goto(URL + '/parada?id=10');
      await programar(plan);
      await foto(plan, `${id}_a_pantalla`, false);
      await fotoSql(`${id}_b_mysql`, `${id}: ${titulo}`, [ESTADO, ORDENES, AFECT, MOV]);
    }

    // P06
    restaurar('correctiva_0910');
    sql("CREATE TRIGGER falla_prueba BEFORE INSERT ON afectaciones FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='fallo forzado'");
    plan = await entrar('plan_centro');
    await enviarPost(plan, '/parada/confirmar', confirmar('a'));
    await foto(plan, 'P06_a_error_500', false);
    await fotoSql('P06_b_mysql_sin_cambios', 'P06: tras el fallo no queda nada', [ESTADO, ORDENES, MOV, CLAVES]);
    sql('DROP TRIGGER falla_prueba');
    await plan.goto(URL + '/');
    await enviarPost(plan, '/parada/confirmar', confirmar('a'));
    await foto(plan, 'P06_c_reenvio_ok', false);
    await fotoSql('P06_d_mysql_guardado', 'P06: reenvío sin el fallo', [ESTADO, ORDENES, MOV, CLAVES]);

    // P07 (sobre el estado de P06, ya confirmado con la clave "a")
    await plan.goto(URL + '/');
    await enviarPost(plan, '/parada/confirmar', confirmar('a'));
    await foto(plan, 'P07_a_reintento', false);
    await plan.goto(URL + '/');
    await enviarPost(plan, '/parada/confirmar', confirmar('a', 'contenido cambiado'));
    await foto(plan, 'P07_b_clave_cambiada_409', false);
    await fotoSql('P07_c_mysql', 'P07: sigue habiendo un solo movimiento nuevo', [MOV, CLAVES]);

    // P08
    restaurar('correctiva_0910');
    const uno = await entrar('plan_centro');
    const dos = await entrar('plan_centro2');
    await uno.goto(URL + '/parada?id=10');
    await dos.goto(URL + '/parada?id=10');
    const candado = spawn('sh', ['-c', `${MYSQL} mantenimiento`], { stdio: ['pipe', 'ignore', 'inherit'] });
    candado.stdin.write('BEGIN; SELECT id FROM equipos WHERE id=1 FOR UPDATE;\n');
    await pausa(800);
    const espera = [uno, dos].map((pg) => Promise.all([pg.waitForNavigation(), pg.click('button:has-text("Programar parada")', { noWaitAfter: true })]));
    await pausa(1500);
    await fotoSql('P08_a_bloqueo', 'P08: las dos sesiones esperan el bloqueo de la fila del equipo',
      ["SELECT id, user, command, time, info FROM information_schema.processlist WHERE info LIKE '%FOR UPDATE%' AND user='app_mant'"]);
    candado.stdin.end('COMMIT;\n');
    await Promise.all(espera);
    await foto(uno, 'P08_b_sesion_1', false);
    await foto(dos, 'P08_c_sesion_2', false);
    await fotoSql('P08_d_mysql', 'P08: una sola versión 2 y un solo movimiento', [ESTADO, MOV, CLAVES]);

    // RF02 y RF04: devolver, corregir y reenviar
    restaurar('correctiva_0910');
    plan = await entrar('plan_centro');
    await plan.goto(URL + '/parada?id=10');
    await plan.fill('form[action="/parada/devolver"] [name=motivo]', 'Precisar las tareas');
    await plan.click('button:has-text("Devolver")');
    await plan.waitForLoadState();
    await foto(plan, 'RF04_a_devuelta', false);
    const tec = await entrar('tec_centro');
    await tec.goto(URL + '/parada?id=10');
    await tec.fill('[name=tareas]', 'Desmontar mordaza\nCambiar resistencia y teflón');
    await foto(tec, 'RF04_b_correccion');
    await tec.click('button:has-text("Enviar a revisión")');
    await tec.waitForLoadState();
    await tec.goto(URL + '/parada?id=10');
    await foto(tec, 'RF04_c_versiones');
    await tec.goto(URL + '/parada/nueva');
    await foto(tec, 'RF02_nueva_solicitud');
    restaurar('correctiva_0910');
    console.log(fs.readdirSync(dir).length + ' capturas en ' + dir);
  } finally {
    await navegador.close();
    process.kill(-servidor.pid);
    fs.unlinkSync(cfg);
  }
})().catch((e) => { console.error(e.message); process.exit(1); });
