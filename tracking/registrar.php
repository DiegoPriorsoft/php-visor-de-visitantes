<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido']);
    exit;
}

// Cada navegador recibe un identificador aleatorio para este proyecto.
$nombreCookie = 'tracking_visitante';
$idVisitante = $_COOKIE[$nombreCookie] ?? '';

if (!preg_match('/^[a-f0-9]{32}$/', $idVisitante)) {
    $idVisitante = bin2hex(random_bytes(16));

    setcookie($nombreCookie, $idVisitante, [
        'expires' => time() + (365 * 24 * 60 * 60),
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$entrada = json_decode(file_get_contents('php://input'), true);

if (!is_array($entrada)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Solicitud inválida']);
    exit;
}

$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

// Identificar el navegador a partir del User-Agent.
if (strpos($userAgent, 'Edg/') !== false) {
    $navegador = 'Microsoft Edge';
} elseif (strpos($userAgent, 'OPR/') !== false) {
    $navegador = 'Opera';
} elseif (strpos($userAgent, 'Firefox/') !== false) {
    $navegador = 'Mozilla Firefox';
} elseif (strpos($userAgent, 'Chrome/') !== false) {
    $navegador = 'Google Chrome';
} elseif (strpos($userAgent, 'Safari/') !== false) {
    $navegador = 'Safari';
} else {
    $navegador = 'Desconocido';
}

// Identificar el sistema operativo de forma general.
if (stripos($userAgent, 'Windows') !== false) {
    $sistemaOperativo = 'Windows';
} elseif (stripos($userAgent, 'Android') !== false) {
    $sistemaOperativo = 'Android';
} elseif (stripos($userAgent, 'iPhone') !== false || stripos($userAgent, 'iPad') !== false) {
    $sistemaOperativo = 'iOS';
} elseif (stripos($userAgent, 'Mac OS') !== false) {
    $sistemaOperativo = 'macOS';
} elseif (stripos($userAgent, 'Linux') !== false) {
    $sistemaOperativo = 'Linux';
} else {
    $sistemaOperativo = 'Desconocido';
}

// Guardamos solo la ruta de la página, sin parámetros de la URL.
$rutaPagina = parse_url((string)($entrada['pagina'] ?? '/'), PHP_URL_PATH);
if (!is_string($rutaPagina) || $rutaPagina === '') {
    $rutaPagina = '/';
}
$rutaPagina = substr($rutaPagina, 0, 255);

$visita = [
    'id' => $idVisitante,
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'Desconocida',
    'navegador' => $navegador,
    'sistema_operativo' => $sistemaOperativo,
    'fecha_hora' => date('Y-m-d H:i:s'),
    'pagina' => $rutaPagina,
];

$carpetaDatos = __DIR__ . DIRECTORY_SEPARATOR . 'data';
$archivoDatos = $carpetaDatos . DIRECTORY_SEPARATOR . 'visitas.json';

if (!is_dir($carpetaDatos) && !mkdir($carpetaDatos, 0775, true)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo crear la carpeta de datos']);
    exit;
}

$archivo = fopen($archivoDatos, 'c+');

if ($archivo === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'No se pudo abrir el archivo de visitas']);
    exit;
}

flock($archivo, LOCK_EX);

$contenido = stream_get_contents($archivo);
$visitas = json_decode($contenido ?: '[]', true);

if (!is_array($visitas)) {
    $visitas = [];
}

$visitas[] = $visita;

rewind($archivo);
ftruncate($archivo, 0);
fwrite($archivo, json_encode($visitas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
fflush($archivo);
flock($archivo, LOCK_UN);
fclose($archivo);

echo json_encode(['ok' => true, 'mensaje' => 'Visita registrada']);