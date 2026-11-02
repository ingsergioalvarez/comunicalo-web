<?php
// Panel de asesores (vendedores): alta, baja, código del QR, volante, visitas y leads.
// Contraseña: 'admin_clave' en comunicalo-config.php, generada con `node scripts/clave-admin.mjs`.

require __DIR__ . '/../api/comun.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:");
header_remove('X-Powered-By');

const INACTIVIDAD = 7200; // la sesión se cierra tras 2 horas sin uso
const MARCAS = ['hogar' => 'Comunícalo Hogar', 'maxvision' => 'MAXVISION', 'ambas' => 'Ambas'];

// PHP 7.2 no acepta SameSite en session_set_cookie_params: se agrega en la ruta
session_name('comu_admin');
session_set_cookie_params(0, rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/; samesite=Strict', '', true, true);
session_start();

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function ir($url, $aviso = '') {
  if ($aviso !== '') $_SESSION['aviso'] = $aviso;
  header('Location: ' . $url, true, 303);
  exit;
}

// Formato: pbkdf2$sha256$iteraciones$sal_base64$huella_base64
function claveCorrecta($clave, $guardada) {
  $p = explode('$', (string) $guardada);
  if (count($p) !== 5 || $p[0] !== 'pbkdf2' || !in_array($p[1], hash_algos(), true)) return false;
  $huella = base64_decode($p[4]);
  $calc = hash_pbkdf2($p[1], $clave, base64_decode($p[3]), (int) $p[2], strlen($huella), true);
  return hash_equals($huella, $calc);
}

function limpiarCelular($s) {
  $d = preg_replace('/\D/', '', (string) $s);
  $d = preg_replace('/^(52)?1?(\d{10})$/', '$2', $d);
  return preg_match('/^\d{10}$/', $d) ? $d : '';
}

$config = cargarConfig();
$error = '';
try {
  $db = $config ? conectarDb($config) : null;
} catch (Throwable $ex) {
  error_log('[admin] ' . $ex->getMessage());
  $db = null;
}
if (!$config || !$db) $error = 'No se pudo conectar con la base de datos.';
elseif (empty($config['admin_clave'])) $error = 'Falta configurar la contraseña del panel (admin_clave en comunicalo-config.php).';

$dentro = !empty($_SESSION['admin']) && (time() - ($_SESSION['ultimo'] ?? 0)) < INACTIVIDAD;
if ($dentro) $_SESSION['ultimo'] = time();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

// ---------- Acciones (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
  if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) ir('index.php', 'La sesión expiró, intenta de nuevo.');
  $accion = $_POST['accion'] ?? '';

  if ($accion === 'entrar') {
    if (demasiadosIntentos($db, 'login', 5, 15)) ir('index.php', 'Demasiados intentos. Espera 15 minutos.');
    if (claveCorrecta((string) ($_POST['clave'] ?? ''), $config['admin_clave'])) {
      session_regenerate_id(true);
      $_SESSION['admin'] = true;
      $_SESSION['ultimo'] = time();
      $_SESSION['csrf'] = bin2hex(random_bytes(32));
      ir('index.php');
    }
    registrarIntento($db, 'login');
    sleep(1);
    ir('index.php', 'Contraseña incorrecta.');
  }

  if (!$dentro) ir('index.php');

  if ($accion === 'salir') {
    $_SESSION = [];
    session_destroy();
    ir('index.php');
  }

  $id = (int) ($_POST['id'] ?? 0);

  if ($accion === 'guardar') {
    $nombre = preg_replace('/\s+/u', ' ', trim((string) ($_POST['nombre'] ?? '')));
    $celular = limpiarCelular($_POST['celular'] ?? '');
    $marcas = array_key_exists($_POST['marcas'] ?? '', MARCAS) ? $_POST['marcas'] : 'hogar';
    $notas = mb_substr(trim((string) ($_POST['notas'] ?? '')), 0, 255);
    $activo = !empty($_POST['activo']) ? 1 : 0;
    $destinoError = $id ? "index.php?editar=$id" : 'index.php?nuevo=1';
    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 80) ir($destinoError, 'Escribe el nombre del asesor (3 a 80 letras).');
    if ($celular === '') ir($destinoError, 'El celular debe tener 10 dígitos.');
    if ($id) {
      $db->prepare('UPDATE asesores SET nombre = ?, celular = ?, marcas = ?, notas = ?, activo = ? WHERE id = ?')
        ->execute([$nombre, $celular, $marcas, $notas, $activo, $id]);
      ir('index.php', "Se guardaron los cambios de $nombre.");
    }
    $db->prepare('INSERT INTO asesores (codigo, nombre, celular, marcas, notas, activo) VALUES (?, ?, ?, ?, ?, ?)')
      ->execute([codigoNuevo($db), $nombre, $celular, $marcas, $notas, $activo]);
    ir('index.php', "Se dio de alta a $nombre. Ya puedes generar su volante.");
  }

  if ($accion === 'alternar' && $id) {
    $db->prepare('UPDATE asesores SET activo = 1 - activo WHERE id = ?')->execute([$id]);
    ir('index.php', 'Se actualizó el estado del asesor.');
  }

  if ($accion === 'regenerar' && $id) {
    $db->prepare('UPDATE asesores SET codigo = ? WHERE id = ?')->execute([codigoNuevo($db), $id]);
    ir("index.php?editar=$id", 'Código nuevo generado: los volantes anteriores de este asesor ya no funcionan. Genera e imprime su volante nuevo.');
  }

  ir('index.php');
}

$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';

// ---------- Vistas ----------
function cabecera($titulo, $dentro, $csrf) { ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo) ?> · Panel Comunícalo</title>
<link rel="icon" href="/favicon.svg">
<style>
  :root { --brand:#1F4BA5; --navy:#0B1E38; --border:#D8E3F0; --muted:#5A6F89; --ok:#15803D; --mx:#D61F45; }
  * { box-sizing: border-box; }
  body { margin:0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background:#F5F8FC; color:#0B1B30; }
  header { background:var(--navy); color:#fff; }
  header .in, main { max-width:1100px; margin:0 auto; padding:14px 16px; }
  header .in { display:flex; align-items:center; justify-content:space-between; gap:12px; }
  header img { height:40px; background:#fff; border-radius:8px; padding:4px 8px; }
  h1 { font-size:1.4rem; margin:18px 0 12px; }
  a { color:var(--brand); }
  .btn { display:inline-flex; align-items:center; gap:6px; border:1px solid var(--border); background:#fff; color:#0B1B30; border-radius:10px; padding:8px 14px; font:inherit; font-weight:600; cursor:pointer; text-decoration:none; }
  .btn-p { background:var(--brand); border-color:var(--brand); color:#fff; }
  .btn-sm { padding:5px 10px; font-size:.85rem; }
  .btn-claro { background:transparent; color:#fff; border-color:rgba(255,255,255,.4); }
  .aviso { background:#E6EEFA; border:1px solid #BCD0F0; border-radius:10px; padding:10px 14px; margin:14px 0; }
  .error { background:#FDECEF; border-color:#F5B5C2; }
  .tabla { width:100%; border-collapse:collapse; background:#fff; border:1px solid var(--border); border-radius:12px; overflow:hidden; }
  .tabla th, .tabla td { padding:10px; border-bottom:1px solid var(--border); text-align:left; font-size:.92rem; vertical-align:middle; }
  .tabla th { background:#EAF1F9; font-size:.8rem; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); }
  .num { text-align:right; }
  code { font-size:1rem; font-weight:700; letter-spacing:.08em; }
  .etq { display:inline-block; border-radius:99px; padding:2px 10px; font-size:.78rem; font-weight:700; }
  .si { background:#DCFCE7; color:var(--ok); } .no { background:#F1F5F9; color:var(--muted); }
  .acciones { display:flex; gap:6px; flex-wrap:wrap; }
  form.linea { display:inline; }
  .tarjeta { background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px; max-width:560px; }
  label { display:block; font-weight:700; font-size:.88rem; margin:14px 0 6px; }
  input[type=text], input[type=tel], input[type=password], select { width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:10px; font:inherit; }
  .ayuda { color:var(--muted); font-size:.82rem; margin-top:4px; }
  .scroll { overflow-x:auto; }
  @media (max-width: 720px) { .ocultar-movil { display:none; } }
</style>
</head>
<body>
<header><div class="in">
  <a href="index.php"><img src="/img/logo-comunicalo.webp" alt="Comunícalo"></a>
  <strong>Panel de asesores</strong>
  <?php if ($dentro): ?>
    <form method="post" class="linea"><?= $csrf ?><input type="hidden" name="accion" value="salir"><button class="btn btn-sm btn-claro">Salir</button></form>
  <?php endif; ?>
</div></header>
<main>
<?php }

function pie() { echo "</main>\n</body>\n</html>\n"; }

if ($error !== '') {
  cabecera('Error', false, $csrf);
  echo '<div class="aviso error">' . e($error) . '</div>';
  pie();
  exit;
}

if (!$dentro) {
  cabecera('Entrar', false, $csrf); ?>
  <h1>Entrar al panel</h1>
  <?php if ($aviso): ?><div class="aviso error"><?= e($aviso) ?></div><?php endif; ?>
  <form method="post" class="tarjeta">
    <?= $csrf ?><input type="hidden" name="accion" value="entrar">
    <label for="clave">Contraseña</label>
    <input type="password" id="clave" name="clave" autocomplete="current-password" required autofocus>
    <p><button class="btn btn-p">Entrar</button></p>
  </form>
  <?php pie();
  exit;
}

// Formulario de alta / edición
if (isset($_GET['nuevo']) || isset($_GET['editar'])) {
  $a = ['id' => 0, 'codigo' => '', 'nombre' => '', 'celular' => '', 'marcas' => 'hogar', 'notas' => '', 'activo' => 1];
  if (isset($_GET['editar'])) {
    $q = $db->prepare('SELECT * FROM asesores WHERE id = ?');
    $q->execute([(int) $_GET['editar']]);
    $a = $q->fetch() ?: ir('index.php', 'Ese asesor no existe.');
  }
  cabecera($a['id'] ? 'Editar asesor' : 'Nuevo asesor', true, $csrf); ?>
  <p><a href="index.php">← Volver a la lista</a></p>
  <h1><?= $a['id'] ? 'Editar a ' . e($a['nombre']) : 'Dar de alta un asesor' ?></h1>
  <?php if ($aviso): ?><div class="aviso"><?= e($aviso) ?></div><?php endif; ?>
  <form method="post" class="tarjeta">
    <?= $csrf ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
    <label for="nombre">Nombre como aparecerá en el volante</label>
    <input type="text" id="nombre" name="nombre" value="<?= e($a['nombre']) ?>" maxlength="80" required>
    <label for="celular">Celular con WhatsApp</label>
    <input type="tel" id="celular" name="celular" value="<?= e(formatoCelular($a['celular'])) ?>" placeholder="55 1234 5678" maxlength="20" required>
    <p class="ayuda">Los clientes que escaneen su QR le escribirán a este número.</p>
    <label for="marcas">Vende</label>
    <select id="marcas" name="marcas">
      <?php foreach (MARCAS as $clave => $etiqueta): ?>
        <option value="<?= $clave ?>" <?= $a['marcas'] === $clave ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="notas">Notas internas (opcional)</label>
    <input type="text" id="notas" name="notas" value="<?= e($a['notas']) ?>" maxlength="255">
    <label><input type="checkbox" name="activo" value="1" <?= $a['activo'] ? 'checked' : '' ?>> Activo (su QR funciona)</label>
    <p><button class="btn btn-p">Guardar</button></p>
  </form>
  <?php if ($a['id']): ?>
    <div class="tarjeta" style="margin-top:16px">
      <p>Código actual: <code><?= e($a['codigo']) ?></code></p>
      <p class="ayuda">Si un volante se perdió o lo está usando alguien más, genera un código nuevo: los QR anteriores dejan de funcionar.</p>
      <form method="post">
        <?= $csrf ?><input type="hidden" name="accion" value="regenerar"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <label><input type="checkbox" required> Entiendo que sus volantes anteriores dejarán de funcionar</label>
        <button class="btn">Generar código nuevo</button>
      </form>
    </div>
  <?php endif;
  pie();
  exit;
}

// Leads de un asesor
if (isset($_GET['leads'])) {
  $q = $db->prepare('SELECT * FROM asesores WHERE id = ?');
  $q->execute([(int) $_GET['leads']]);
  $a = $q->fetch() ?: ir('index.php', 'Ese asesor no existe.');
  $q = $db->prepare('SELECT creado, estado, interes, nombre, telefono, zona FROM leads WHERE asesor_id = ? ORDER BY id DESC LIMIT 200');
  $q->execute([$a['id']]);
  $leads = $q->fetchAll();
  cabecera('Leads de ' . $a['nombre'], true, $csrf); ?>
  <p><a href="index.php">← Volver a la lista</a></p>
  <h1>Leads de <?= e($a['nombre']) ?> (<?= count($leads) ?>)</h1>
  <?php if (!$leads): ?>
    <p>Todavía no hay solicitudes de clientes que llegaron por su QR.</p>
  <?php else: ?>
    <div class="scroll"><table class="tabla">
      <tr><th>Fecha</th><th>Estado</th><th>Interés</th><th>Cliente</th><th>Teléfono</th><th class="ocultar-movil">Zona</th></tr>
      <?php foreach ($leads as $l): ?>
        <tr>
          <td><?= e(date('d/m/Y H:i', strtotime($l['creado']))) ?></td>
          <td><span class="etq <?= $l['estado'] === 'completo' ? 'si' : 'no' ?>"><?= e($l['estado']) ?></span></td>
          <td><?= e($l['interes']) ?></td>
          <td><?= e($l['nombre']) ?></td>
          <td><a href="tel:<?= e($l['telefono']) ?>"><?= e($l['telefono']) ?></a></td>
          <td class="ocultar-movil"><?= e($l['zona']) ?></td>
        </tr>
      <?php endforeach; ?>
    </table></div>
  <?php endif;
  pie();
  exit;
}

// Lista de asesores con visitas y leads
$asesores = $db->query('SELECT * FROM asesores ORDER BY activo DESC, nombre')->fetchAll();
$visitas = [];
foreach ($db->query('SELECT asesor_id, COUNT(*) n FROM asesor_visitas WHERE dia >= (CURDATE() - INTERVAL 30 DAY) GROUP BY asesor_id') as $f) $visitas[$f['asesor_id']] = $f['n'];
$leads30 = $leadsTotal = [];
foreach ($db->query('SELECT asesor_id, COUNT(*) n, SUM(creado >= (NOW() - INTERVAL 30 DAY)) n30 FROM leads WHERE asesor_id IS NOT NULL GROUP BY asesor_id') as $f) {
  $leadsTotal[$f['asesor_id']] = $f['n'];
  $leads30[$f['asesor_id']] = $f['n30'];
}

cabecera('Asesores', true, $csrf); ?>
<div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap">
  <h1>Asesores (<?= count($asesores) ?>)</h1>
  <a class="btn btn-p" href="index.php?nuevo=1">+ Dar de alta</a>
</div>
<?php if ($aviso): ?><div class="aviso"><?= e($aviso) ?></div><?php endif; ?>
<?php if (!$asesores): ?>
  <p>Aún no hay asesores. Da de alta al primero para generar su volante con QR.</p>
<?php else: ?>
  <div class="scroll"><table class="tabla">
    <tr><th>Asesor</th><th>Código</th><th class="ocultar-movil">Vende</th><th>Estado</th><th class="num">Visitas 30 d</th><th class="num">Leads 30 d / total</th><th></th></tr>
    <?php foreach ($asesores as $a): $id = (int) $a['id']; ?>
      <tr>
        <td><strong><?= e($a['nombre']) ?></strong><br><span class="ayuda"><?= e(formatoCelular($a['celular'])) ?></span></td>
        <td><code><?= e($a['codigo']) ?></code></td>
        <td class="ocultar-movil"><?= e(MARCAS[$a['marcas']] ?? $a['marcas']) ?></td>
        <td><span class="etq <?= $a['activo'] ? 'si' : 'no' ?>"><?= $a['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
        <td class="num"><?= (int) ($visitas[$id] ?? 0) ?></td>
        <td class="num"><a href="index.php?leads=<?= $id ?>"><?= (int) ($leads30[$id] ?? 0) ?> / <?= (int) ($leadsTotal[$id] ?? 0) ?></a></td>
        <td><div class="acciones">
          <?php if ($a['activo']): ?><a class="btn btn-sm btn-p" href="/volante?c=<?= e($a['codigo']) ?>" target="_blank" rel="noopener">Volante</a><?php endif; ?>
          <a class="btn btn-sm" href="index.php?editar=<?= $id ?>">Editar</a>
          <form method="post" class="linea"><?= $csrf ?><input type="hidden" name="accion" value="alternar"><input type="hidden" name="id" value="<?= $id ?>">
            <button class="btn btn-sm"><?= $a['activo'] ? 'Desactivar' : 'Activar' ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <p class="ayuda">Visitas: personas distintas que abrieron la página con el QR del asesor (una por día). Al desactivar a un asesor su QR deja de mostrarlo y el cliente ve el WhatsApp oficial de ventas.</p>
<?php endif;
pie();
