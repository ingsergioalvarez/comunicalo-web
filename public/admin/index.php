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
// Áreas de los leads (claves de AREAS en src/data/site.js)
const AREAS_LEAD = ['ventasEmpresas' => 'Empresas', 'ventasHogar' => 'Hogar', 'ventasMaxvision' => 'MAXVISION'];
const PERIODOS = ['7' => '7 días', '30' => '30 días', '90' => '90 días', '365' => '12 meses', '0' => 'Todo'];
const POR_PAGINA = 50;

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
    // Teléfono para llamadas: si se deja vacío se usa el mismo del WhatsApp
    $telefono = trim((string) ($_POST['telefono'] ?? '')) === '' ? $celular : limpiarCelular($_POST['telefono']);
    if ($telefono === '') ir($destinoError, 'El teléfono para llamadas debe tener 10 dígitos.');
    if ($id) {
      $db->prepare('UPDATE asesores SET nombre = ?, celular = ?, telefono = ?, marcas = ?, notas = ?, activo = ? WHERE id = ?')
        ->execute([$nombre, $celular, $telefono, $marcas, $notas, $activo, $id]);
      ir('index.php', "Se guardaron los cambios de $nombre.");
    }
    $db->prepare('INSERT INTO asesores (codigo, nombre, celular, telefono, marcas, notas, activo) VALUES (?, ?, ?, ?, ?, ?, ?)')
      ->execute([codigoNuevo($db), $nombre, $celular, $telefono, $marcas, $notas, $activo]);
    ir('index.php', "Se dio de alta a $nombre. Ya puedes generar su volante.");
  }

  if ($accion === 'alternar' && $id) {
    $db->prepare('UPDATE asesores SET activo = 1 - activo WHERE id = ?')->execute([$id]);
    ir('index.php', 'Se actualizó el estado del asesor.');
  }

  if ($accion === 'atendido' && $id) {
    $db->prepare('UPDATE leads SET atendido = 1 - atendido WHERE id = ?')->execute([$id]);
    // Vuelve al tablero con los mismos filtros
    $volver = (string) ($_POST['volver'] ?? '');
    ir(strpos($volver, 'index.php?tablero=') === 0 ? $volver : 'index.php?tablero=1');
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
  .btn-wa { background:#1E8E3E; border-color:#1E8E3E; color:#fff; }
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
  .menu { display:flex; gap:4px; }
  .menu a { color:#fff; text-decoration:none; font-weight:600; padding:7px 14px; border-radius:10px; }
  .menu a.sel, .menu a:hover { background:rgba(255,255,255,.14); }
  .filtros { display:flex; flex-wrap:wrap; gap:10px; align-items:end; background:#fff; border:1px solid var(--border); border-radius:12px; padding:12px; margin-bottom:14px; }
  .filtros label { margin:0 0 4px; font-size:.78rem; color:var(--muted); }
  .filtros select, .filtros input[type=text] { width:auto; min-width:130px; padding:7px 10px; }
  .kpis { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:10px; margin-bottom:14px; }
  .kpi { background:#fff; border:1px solid var(--border); border-radius:12px; padding:12px 14px; }
  .kpi b { display:block; font-size:1.7rem; line-height:1.1; }
  .kpi span { color:var(--muted); font-size:.82rem; }
  .paneles { display:grid; grid-template-columns:2fr 1fr 1fr; gap:10px; margin-bottom:14px; }
  @media (max-width: 900px) { .paneles { grid-template-columns:1fr; } }
  .panel { background:#fff; border:1px solid var(--border); border-radius:12px; padding:12px 14px; min-width:0; }
  .panel h2 { font-size:.95rem; margin:0 0 10px; }
  .columnas { display:flex; align-items:flex-end; gap:3px; height:140px; border-bottom:1px solid var(--border); }
  .columnas div { flex:1; min-width:4px; background:var(--brand); border-radius:3px 3px 0 0; }
  .columnas div.cero { background:var(--border); height:2px !important; }
  .eje { display:flex; justify-content:space-between; font-size:.72rem; color:var(--muted); margin-top:4px; }
  .barra { display:grid; grid-template-columns:minmax(0, 1fr) auto; gap:2px 8px; font-size:.85rem; margin-bottom:8px; }
  .barra i { grid-column:1 / -1; display:block; height:6px; border-radius:3px; background:var(--brand); }
  .barra span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  details summary { cursor:pointer; color:var(--brand); font-weight:600; }
  .detalle { margin-top:8px; font-size:.85rem; white-space:normal; }
  .detalle dt { font-weight:700; } .detalle dd { margin:0 0 6px; }
  .paginas { display:flex; gap:6px; align-items:center; margin:12px 0; }
  @media (max-width: 720px) { .ocultar-movil { display:none; } }
</style>
</head>
<body>
<header><div class="in">
  <a href="index.php"><img src="/img/logo-comunicalo.webp" alt="Comunícalo"></a>
  <?php if ($dentro): ?>
    <nav class="menu"><a href="index.php" <?= isset($_GET['tablero']) ? '' : 'class="sel"' ?>>Asesores</a><a href="index.php?tablero=1" <?= isset($_GET['tablero']) ? 'class="sel"' : '' ?>>Leads</a></nav>
  <?php else: ?>
    <strong>Panel de asesores</strong>
  <?php endif; ?>
  <?php if ($dentro): ?>
    <form method="post" class="linea"><?= $csrf ?><input type="hidden" name="accion" value="salir"><button class="btn btn-sm btn-claro">Salir</button></form>
  <?php endif; ?>
</div></header>
<main>
<?php }

function pie() { echo "</main>\n</body>\n</html>\n"; }

// Mensaje de WhatsApp para enviarle al asesor su volante y explicarle cómo usarlo
function whatsappAsesor($a) {
  $base = 'https://comunicalo.mx';
  $marcas = $a['marcas'] === 'ambas' ? ['hogar', 'maxvision'] : [$a['marcas']];
  $paginas = '';
  foreach ($marcas as $m) {
    $paginas .= (count($marcas) > 1 ? '• ' . MARCAS[$m] . ': ' : '') . $base . '/asesor?a=' . $a['codigo'] . '&m=' . $m . "\n";
  }
  $nombre = explode(' ', trim($a['nombre']))[0];
  $msg = "¡Hola, {$nombre}! 👋\n\n"
    . "Ya tienes tu *volante oficial de Comunícalo* con tu *código QR personal* (código *{$a['codigo']}*).\n\n"
    . "📥 *Descarga o imprime tu volante aquí:*\n{$base}/volante?c={$a['codigo']}\n\n"
    . "🔗 *Tu página personal* (es a donde lleva tu QR; también puedes compartirla directo por WhatsApp o redes):\n{$paginas}\n"
    . "📲 *¿Cómo funciona?*\n"
    . "Cuando el cliente escanea tu QR ve tu nombre como *Asesor verificado por Comunícalo*, los paquetes y precios oficiales y un formulario. "
    . "Si llena el formulario o da clic en WhatsApp, *te escribe directo a ti* y la solicitud queda registrada a tu nombre, así ningún cliente se pierde.\n\n"
    . "🚀 *Tips*\n"
    . "1️⃣ Pide al cliente que escanee el QR frente a ti: así comprueba que eres asesor verificado.\n"
    . "2️⃣ Responde rápido los mensajes que te lleguen. ⏱️\n\n"
    . "⚠️ *Importante*\n"
    . "• No modifiques el volante ni el QR; es personal.\n"
    . "• Si cambias de celular avísanos: tu volante se actualiza solo, sin imprimir otro.\n"
    . "• Los pagos se hacen solo por los canales oficiales de comunicalo.mx.\n\n"
    . "¿Dudas? Escríbenos por aquí. ¡Mucho éxito! 💪\n*Equipo Comunícalo*";
  return 'https://wa.me/52' . $a['celular'] . '?text=' . rawurlencode($msg);
}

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
  $a = ['id' => 0, 'codigo' => '', 'nombre' => '', 'celular' => '', 'telefono' => '', 'marcas' => 'hogar', 'notas' => '', 'activo' => 1];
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
    <label for="telefono">Teléfono para llamadas</label>
    <input type="tel" id="telefono" name="telefono" value="<?= e(formatoCelular($a['telefono'])) ?>" placeholder="Vacío = el mismo del WhatsApp" maxlength="20">
    <p class="ayuda">Al que marca el botón "Llamar" de su página. Déjalo vacío si recibe llamadas en el mismo número del WhatsApp.</p>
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

// Los enlaces anteriores "leads de un asesor" abren el tablero filtrado por ese asesor
if (isset($_GET['leads'])) ir('index.php?tablero=1&dias=0&asesor=' . (int) $_GET['leads']);

// ---------- Tablero de leads ----------
if (isset($_GET['tablero'])) {
  $f = [
    'dias'     => array_key_exists($_GET['dias'] ?? '30', PERIODOS) ? (string) ($_GET['dias'] ?? '30') : '30',
    'area'     => array_key_exists($_GET['area'] ?? '', AREAS_LEAD) ? $_GET['area'] : '',
    'estado'   => in_array($_GET['estado'] ?? '', ['completo', 'incompleto'], true) ? $_GET['estado'] : '',
    'asesor'   => preg_match('/^(\d+|con|sin)$/', (string) ($_GET['asesor'] ?? '')) ? $_GET['asesor'] : '',
    'atendido' => in_array($_GET['atendido'] ?? '', ['0', '1'], true) ? $_GET['atendido'] : '',
    'q'        => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80),
  ];
  $pag = max(1, (int) ($_GET['pag'] ?? 1));

  // Filtros comunes (l = tabla leads)
  $donde = ['1 = 1'];
  $p = [];
  if ($f['dias'] !== '0') $donde[] = 'l.creado >= (NOW() - INTERVAL ' . (int) $f['dias'] . ' DAY)';
  if ($f['area'] !== '') { $donde[] = 'l.area = ?'; $p[] = $f['area']; }
  if ($f['estado'] !== '') { $donde[] = 'l.estado = ?'; $p[] = $f['estado']; }
  if ($f['asesor'] === 'con') $donde[] = 'l.asesor_id IS NOT NULL';
  elseif ($f['asesor'] === 'sin') $donde[] = 'l.asesor_id IS NULL';
  elseif ($f['asesor'] !== '') { $donde[] = 'l.asesor_id = ?'; $p[] = (int) $f['asesor']; }
  if ($f['atendido'] !== '') { $donde[] = 'l.atendido = ?'; $p[] = (int) $f['atendido']; }
  if ($f['q'] !== '') {
    $donde[] = '(l.nombre LIKE ? OR l.telefono LIKE ? OR l.correo LIKE ? OR l.empresa LIKE ? OR l.zona LIKE ? OR l.interes LIKE ?)';
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    array_push($p, $like, $like, $like, $like, $like, $like);
  }
  $where = implode(' AND ', $donde);
  $consulta = function ($sql) use ($db, $p) { $q = $db->prepare($sql); $q->execute($p); return $q; };

  // Descarga en CSV (se abre en Excel) con los mismos filtros
  if (isset($_GET['csv'])) {
    $q = $consulta("SELECT l.*, a.nombre AS asesor FROM leads l LEFT JOIN asesores a ON a.id = l.asesor_id WHERE $where ORDER BY l.id DESC");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="leads-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM: así Excel respeta los acentos
    fputcsv($out, ['Fecha', 'Estado', 'Área', 'Formulario', 'Interés', 'Nombre', 'Empresa', 'Teléfono', 'Correo', 'Zona', 'Asesor', 'Atendido', 'Mensaje', 'Detalle', 'Página']);
    foreach ($q as $l) {
      $det = [];
      foreach ((array) json_decode((string) $l['atributos'], true) as $k => $v) $det[] = "$k: " . (is_array($v) ? implode(', ', $v) : $v);
      fputcsv($out, [
        date('d/m/Y H:i', strtotime($l['creado'])), $l['estado'], AREAS_LEAD[$l['area']] ?? $l['area'], $l['origen'], $l['interes'],
        $l['nombre'], $l['empresa'], $l['telefono'], $l['correo'], $l['zona'], $l['asesor'] ?? '', $l['atendido'] ? 'Sí' : 'No',
        $l['mensaje'], implode(' | ', $det), $l['pagina'],
      ]);
    }
    fclose($out);
    exit;
  }

  $tot = $consulta("SELECT COUNT(*) total, SUM(l.estado = 'completo') completos, SUM(l.estado = 'incompleto') incompletos,
    SUM(l.asesor_id IS NOT NULL) con_asesor, SUM(l.estado = 'completo' AND l.atendido = 0) pendientes FROM leads l WHERE $where")->fetch();

  // Gráfica: por día hasta 30 días, por semana en 90 días y por mes en periodos más largos
  $dias = (int) $f['dias'];
  if ($dias && $dias <= 30) { $grupo = "DATE_FORMAT(l.creado, '%Y-%m-%d')"; $unidad = 'día'; }
  elseif ($dias === 90) { $grupo = "DATE_FORMAT(l.creado - INTERVAL WEEKDAY(l.creado) DAY, '%Y-%m-%d')"; $unidad = 'semana'; }
  else { $grupo = "DATE_FORMAT(l.creado, '%Y-%m')"; $unidad = 'mes'; }
  $serie = [];
  foreach ($consulta("SELECT $grupo k, COUNT(*) n FROM leads l WHERE $where GROUP BY k") as $r) $serie[$r['k']] = (int) $r['n'];
  // Rellena los huecos para que se vean también los días, semanas o meses sin leads
  $puntos = [];
  if ($unidad === 'día') {
    for ($i = $dias - 1; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i day")); $puntos[$k] = $serie[$k] ?? 0; }
  } elseif ($unidad === 'semana') {
    $lunes = strtotime('monday this week');
    for ($i = 12; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i week", $lunes)); $puntos[$k] = $serie[$k] ?? 0; }
  } else {
    $meses = 12;
    if (!$dias && $serie) $meses = (int) round((time() - strtotime(min(array_keys($serie)) . '-01')) / 2629800) + 1;
    for ($i = max(1, min($meses, 24)) - 1; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i month")); $puntos[$k] = $serie[$k] ?? 0; }
  }
  $maxSerie = max(1, max($puntos));
  $etiqueta = function ($k) use ($unidad) {
    $mes = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $t = strtotime(strlen($k) === 7 ? "$k-01" : $k);
    return $unidad === 'mes' ? $mes[(int) date('n', $t)] . ' ' . date('y', $t) : date('j', $t) . ' ' . $mes[(int) date('n', $t)];
  };

  $porArea = $consulta("SELECT l.area k, COUNT(*) n FROM leads l WHERE $where GROUP BY l.area ORDER BY n DESC")->fetchAll();
  $porAsesor = $consulta("SELECT COALESCE(a.nombre, 'Sin asesor (sitio)') k, COUNT(*) n FROM leads l LEFT JOIN asesores a ON a.id = l.asesor_id WHERE $where GROUP BY k ORDER BY n DESC LIMIT 8")->fetchAll();
  $porInteres = $consulta("SELECT IF(l.interes = '', l.origen, l.interes) k, COUNT(*) n FROM leads l WHERE $where GROUP BY k ORDER BY n DESC LIMIT 8")->fetchAll();

  $total = (int) $tot['total'];
  $paginas = max(1, (int) ceil($total / POR_PAGINA));
  $pag = min($pag, $paginas);
  $leads = $consulta("SELECT l.*, a.nombre AS asesor FROM leads l LEFT JOIN asesores a ON a.id = l.asesor_id WHERE $where ORDER BY l.id DESC LIMIT "
    . POR_PAGINA . ' OFFSET ' . (($pag - 1) * POR_PAGINA))->fetchAll();
  $asesoresLista = $db->query('SELECT id, nombre FROM asesores ORDER BY nombre')->fetchAll();

  $url = function ($cambios = []) use ($f) {
    return 'index.php?' . http_build_query(array_merge(['tablero' => 1], array_filter($f, 'strlen'), $cambios));
  };
  $aqui = $url(['pag' => $pag]);
  $barras = function ($filas, $nombres = []) {
    if (!$filas) { echo '<p class="ayuda">Sin datos.</p>'; return; }
    $max = 1;
    foreach ($filas as $r) $max = max($max, (int) $r['n']);
    foreach ($filas as $r) {
      $nombre = $nombres[$r['k']] ?? ($r['k'] !== '' ? $r['k'] : 'Sin área');
      echo '<div class="barra"><span title="' . e($nombre) . '">' . e($nombre) . '</span><b>' . (int) $r['n'] . '</b><i style="width:' . round($r['n'] / $max * 100) . '%"></i></div>';
    }
  };

  cabecera('Leads', true, $csrf); ?>
  <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap">
    <h1>Leads</h1>
    <a class="btn" href="<?= e($url(['csv' => 1])) ?>">Descargar Excel (CSV)</a>
  </div>
  <?php if ($aviso): ?><div class="aviso"><?= e($aviso) ?></div><?php endif; ?>

  <form class="filtros" method="get">
    <input type="hidden" name="tablero" value="1">
    <div><label for="f-dias">Periodo</label><select id="f-dias" name="dias">
      <?php foreach (PERIODOS as $k => $v): ?><option value="<?= $k ?>" <?= $f['dias'] === (string) $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></div>
    <div><label for="f-area">Área</label><select id="f-area" name="area"><option value="">Todas</option>
      <?php foreach (AREAS_LEAD as $k => $v): ?><option value="<?= $k ?>" <?= $f['area'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></div>
    <div><label for="f-estado">Estado</label><select id="f-estado" name="estado"><option value="">Todos</option>
      <option value="completo" <?= $f['estado'] === 'completo' ? 'selected' : '' ?>>Completos</option>
      <option value="incompleto" <?= $f['estado'] === 'incompleto' ? 'selected' : '' ?>>Incompletos</option>
    </select></div>
    <div><label for="f-asesor">Asesor</label><select id="f-asesor" name="asesor"><option value="">Todos</option>
      <option value="con" <?= $f['asesor'] === 'con' ? 'selected' : '' ?>>Con asesor (QR)</option>
      <option value="sin" <?= $f['asesor'] === 'sin' ? 'selected' : '' ?>>Sin asesor (sitio)</option>
      <?php foreach ($asesoresLista as $a): ?><option value="<?= (int) $a['id'] ?>" <?= $f['asesor'] === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['nombre']) ?></option><?php endforeach; ?>
    </select></div>
    <div><label for="f-atendido">Seguimiento</label><select id="f-atendido" name="atendido"><option value="">Todos</option>
      <option value="0" <?= $f['atendido'] === '0' ? 'selected' : '' ?>>Pendientes</option>
      <option value="1" <?= $f['atendido'] === '1' ? 'selected' : '' ?>>Atendidos</option>
    </select></div>
    <div><label for="f-q">Buscar</label><input type="text" id="f-q" name="q" value="<?= e($f['q']) ?>" placeholder="Nombre, teléfono, correo…"></div>
    <div><button class="btn btn-p">Filtrar</button> <a class="btn" href="index.php?tablero=1">Limpiar</a></div>
  </form>

  <div class="kpis">
    <div class="kpi"><b><?= $total ?></b><span>Leads en el periodo</span></div>
    <div class="kpi"><b><?= (int) $tot['completos'] ?></b><span>Completos (enviaron el formulario)</span></div>
    <div class="kpi"><b><?= (int) $tot['incompletos'] ?></b><span>Incompletos (se quedaron a medias)</span></div>
    <div class="kpi"><b><?= (int) $tot['con_asesor'] ?></b><span>Llegaron por QR de asesor</span></div>
    <div class="kpi"><b><?= (int) $tot['pendientes'] ?></b><span>Completos sin atender</span></div>
  </div>

  <div class="paneles">
    <div class="panel">
      <h2>Leads por <?= $unidad ?></h2>
      <div class="columnas">
        <?php foreach ($puntos as $k => $n): ?><div class="<?= $n ? '' : 'cero' ?>" style="height:<?= round($n / $maxSerie * 100) ?>%" title="<?= e($etiqueta($k)) ?>: <?= $n ?>"></div><?php endforeach; ?>
      </div>
      <?php $claves = array_keys($puntos); ?>
      <div class="eje"><span><?= e($etiqueta($claves[0])) ?></span><span>máx. <?= $maxSerie ?> por <?= $unidad ?></span><span><?= e($etiqueta(end($claves))) ?></span></div>
    </div>
    <div class="panel"><h2>Por área</h2><?php $barras($porArea, AREAS_LEAD); ?></div>
    <div class="panel"><h2>Por asesor</h2><?php $barras($porAsesor); ?><h2 style="margin-top:14px">Por interés</h2><?php $barras($porInteres); ?></div>
  </div>

  <?php if (!$leads): ?>
    <p>No hay leads con estos filtros.</p>
  <?php else: ?>
    <div class="scroll"><table class="tabla">
      <tr><th>Fecha</th><th>Cliente</th><th>Contacto</th><th class="ocultar-movil">Área / interés</th><th class="ocultar-movil">Asesor</th><th>Estado</th><th>Seguimiento</th></tr>
      <?php foreach ($leads as $l):
        $tel = preg_replace('/\D/', '', $l['telefono']);
        $det = (array) json_decode((string) $l['atributos'], true); ?>
        <tr>
          <td><?= e(date('d/m/Y', strtotime($l['creado']))) ?><br><span class="ayuda"><?= e(date('H:i', strtotime($l['creado']))) ?></span></td>
          <td><strong><?= e($l['nombre']) ?></strong><?php if ($l['empresa'] !== ''): ?><br><span class="ayuda"><?= e($l['empresa']) ?></span><?php endif; ?>
            <details><summary>Ver detalle</summary><dl class="detalle">
              <?php if ($l['zona'] !== ''): ?><dt>Zona</dt><dd><?= e($l['zona']) ?></dd><?php endif; ?>
              <?php foreach ($det as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e(is_array($v) ? implode(', ', $v) : $v) ?></dd><?php endforeach; ?>
              <?php if (trim((string) $l['mensaje']) !== ''): ?><dt>Mensaje</dt><dd><?= nl2br(e($l['mensaje'])) ?></dd><?php endif; ?>
              <dt>Formulario</dt><dd><?= e($l['origen']) ?><?= $l['pagina'] !== '' ? ' · ' . e($l['pagina']) : '' ?></dd>
            </dl></details>
          </td>
          <td><a href="tel:<?= e($tel) ?>"><?= e($l['telefono']) ?></a>
            <?php if (strlen($tel) >= 10): ?><br><a href="https://wa.me/52<?= e(substr($tel, -10)) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
            <?php if ($l['correo'] !== ''): ?><br><a href="mailto:<?= e($l['correo']) ?>"><?= e($l['correo']) ?></a><?php endif; ?></td>
          <td class="ocultar-movil"><?= e(AREAS_LEAD[$l['area']] ?? ($l['area'] !== '' ? $l['area'] : '—')) ?><br><span class="ayuda"><?= e($l['interes']) ?></span></td>
          <td class="ocultar-movil"><?= e($l['asesor'] ?? '—') ?></td>
          <td><span class="etq <?= $l['estado'] === 'completo' ? 'si' : 'no' ?>"><?= e($l['estado']) ?></span></td>
          <td><form method="post" class="linea"><?= $csrf ?><input type="hidden" name="accion" value="atendido"><input type="hidden" name="id" value="<?= (int) $l['id'] ?>"><input type="hidden" name="volver" value="<?= e($aqui) ?>">
            <button class="btn btn-sm <?= $l['atendido'] ? '' : 'btn-p' ?>" title="<?= $l['atendido'] ? 'Volver a marcar como pendiente' : 'Marcar como atendido' ?>"><?= $l['atendido'] ? '✓ Atendido' : 'Marcar atendido' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
    </table></div>
    <?php if ($paginas > 1): ?>
      <div class="paginas">
        <?php if ($pag > 1): ?><a class="btn btn-sm" href="<?= e($url(['pag' => $pag - 1])) ?>">← Anteriores</a><?php endif; ?>
        <span class="ayuda">Página <?= $pag ?> de <?= $paginas ?></span>
        <?php if ($pag < $paginas): ?><a class="btn btn-sm" href="<?= e($url(['pag' => $pag + 1])) ?>">Siguientes →</a><?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
  <p class="ayuda">Completos: el cliente envió el formulario. Incompletos: dejó sus datos en un paso pero no terminó (vale la pena llamarle).
    "Llegaron por QR": el cliente entró con el QR de un asesor en los últimos 30 días.</p>
  <?php pie();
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
        <td><strong><?= e($a['nombre']) ?></strong><br><span class="ayuda">WhatsApp <?= e(formatoCelular($a['celular'])) ?><?php if ($a['telefono'] !== '' && $a['telefono'] !== $a['celular']): ?><br>Llamadas <?= e(formatoCelular($a['telefono'])) ?><?php endif; ?></span></td>
        <td><code><?= e($a['codigo']) ?></code></td>
        <td class="ocultar-movil"><?= e(MARCAS[$a['marcas']] ?? $a['marcas']) ?></td>
        <td><span class="etq <?= $a['activo'] ? 'si' : 'no' ?>"><?= $a['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
        <td class="num"><?= (int) ($visitas[$id] ?? 0) ?></td>
        <td class="num"><a href="index.php?tablero=1&amp;dias=0&amp;asesor=<?= $id ?>" title="Ver sus leads"><?= (int) ($leads30[$id] ?? 0) ?> / <?= (int) ($leadsTotal[$id] ?? 0) ?></a></td>
        <td><div class="acciones">
          <?php if ($a['activo']): ?><a class="btn btn-sm btn-p" href="/volante?c=<?= e($a['codigo']) ?>" target="_blank" rel="noopener">Volante</a>
            <a class="btn btn-sm btn-wa" href="<?= e(whatsappAsesor($a)) ?>" target="_blank" rel="noopener" title="Enviarle por WhatsApp su volante y cómo usarlo">WhatsApp</a><?php endif; ?>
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
