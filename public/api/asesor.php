<?php
// Verifica el código de asesor del QR (?c=CODIGO). Solo responde datos de asesores activos:
// así nadie puede hacer que el sitio muestre un nombre o celular que no dio de alta la empresa.
// Con &v=1 (cliente que llegó por el QR) cuenta la visita, una por IP y día.

require __DIR__ . '/comun.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header_remove('X-Powered-By');

function responder($codigo, $datos) {
  http_response_code($codigo);
  echo json_encode($datos, JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') responder(405, ['ok' => false]);

$config = cargarConfig();
if (!$config) responder(500, ['ok' => false]);

try {
  $db = conectarDb($config);
  // Quien prueba códigos al azar se frena: 20 códigos inválidos por IP cada 10 minutos
  if (demasiadosIntentos($db, 'codigo', 20, 10)) responder(429, ['ok' => false]);

  $asesor = buscarAsesor($db, $_GET['c'] ?? '');
  if (!$asesor) {
    registrarIntento($db, 'codigo');
    responder(404, ['ok' => false]);
  }

  if (($_GET['v'] ?? '') === '1') {
    $db->prepare('INSERT IGNORE INTO asesor_visitas (asesor_id, dia, ip) VALUES (?, CURDATE(), ?)')
      ->execute([$asesor['id'], ipCliente()]);
  }

  responder(200, [
    'ok' => true,
    'codigo' => $asesor['codigo'],
    'nombre' => $asesor['nombre'],
    'celular' => $asesor['celular'],
    // Número para llamadas; si no se capturó uno distinto es el mismo del WhatsApp
    'telefono' => $asesor['telefono'] !== '' ? $asesor['telefono'] : $asesor['celular'],
    'marcas' => $asesor['marcas'],
  ]);
} catch (Throwable $e) {
  error_log('[asesor.php] ' . $e->getMessage());
  responder(500, ['ok' => false]);
}
