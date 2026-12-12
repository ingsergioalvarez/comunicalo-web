<?php
// Funciones compartidas por lead.php, asesor.php y el panel (/admin). No se abre directo (ver .htaccess).

// Configuración con credenciales: vive FUERA de la carpeta pública (ver deploy/comunicalo-config.example.php)
function cargarConfig() {
  // El tercer nivel es para las copias de prueba en /api-prueba/api/
  foreach ([__DIR__ . '/../../comunicalo-config.php', __DIR__ . '/../comunicalo-config.php', __DIR__ . '/../../../comunicalo-config.php'] as $ruta) {
    if (is_file($ruta)) return require $ruta;
  }
  return null;
}

function conectarDb($config) {
  return new PDO(
    "mysql:host={$config['db_host']};dbname={$config['db_nombre']};charset=utf8mb4",
    $config['db_usuario'],
    $config['db_clave'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
  );
}

function ipCliente() {
  return mb_substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
}

// Códigos de asesor: 6 caracteres sin letras/números que se confunden (0/O, 1/I/L)
const ALFABETO_CODIGO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

function normalizarCodigo($codigo) {
  $codigo = strtoupper(trim((string) $codigo));
  return preg_match('/^[' . ALFABETO_CODIGO . ']{6}$/', $codigo) ? $codigo : '';
}

function codigoNuevo($db) {
  do {
    $codigo = '';
    for ($i = 0; $i < 6; $i++) $codigo .= ALFABETO_CODIGO[random_int(0, strlen(ALFABETO_CODIGO) - 1)];
    $q = $db->prepare('SELECT 1 FROM asesores WHERE codigo = ?');
    $q->execute([$codigo]);
  } while ($q->fetchColumn());
  return $codigo;
}

// Asesor ACTIVO con ese código, o null
function buscarAsesor($db, $codigo) {
  $codigo = normalizarCodigo($codigo);
  if ($codigo === '') return null;
  $q = $db->prepare('SELECT id, codigo, nombre, celular, telefono, marcas FROM asesores WHERE codigo = ? AND activo = 1 LIMIT 1');
  $q->execute([$codigo]);
  return $q->fetch() ?: null;
}

function formatoCelular($cel) {
  return preg_replace('/^(\d{2})(\d{4})(\d{4})$/', '$1 $2 $3', $cel);
}

// Límite de intentos por IP: true si ya pasó de $max en los últimos $minutos
function demasiadosIntentos($db, $tipo, $max, $minutos) {
  $q = $db->prepare('SELECT COUNT(*) FROM intentos WHERE tipo = ? AND ip = ? AND creado > (NOW() - INTERVAL ' . (int) $minutos . ' MINUTE)');
  $q->execute([$tipo, ipCliente()]);
  return $q->fetchColumn() >= $max;
}

function registrarIntento($db, $tipo) {
  $db->prepare('INSERT INTO intentos (tipo, ip) VALUES (?, ?)')->execute([$tipo, ipCliente()]);
  // Limpieza ocasional de registros viejos
  if (random_int(1, 50) === 1) $db->exec('DELETE FROM intentos WHERE creado < (NOW() - INTERVAL 1 DAY)');
}
