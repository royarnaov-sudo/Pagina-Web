<?php
// Formulario de contacto de MULTIEVENTOS LIMA.
// El destino Gmail ya estaba definido en el proyecto recibido.
$destino = 'roy.arnao.v@gmail.com';

function longitud_texto($texto) {
    return function_exists('mb_strlen')
        ? mb_strlen($texto, 'UTF-8')
        : strlen($texto);
}

function responder_error($mensaje, $codigo = 400) {
    http_response_code($codigo);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>No se pudo enviar | Multieventos Lima</title></head>';
    echo '<body style="font-family:Arial,sans-serif;max-width:650px;margin:60px auto;padding:20px;line-height:1.6">';
    echo '<h2>No se pudo enviar tu solicitud</h2><p>' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="contacto.html">Volver al formulario</a></p></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contacto.html', true, 303);
    exit;
}

// Campo trampa para reducir envíos automatizados.
if (!empty($_POST['website'] ?? '')) {
    header('Location: gracias.html', true, 303);
    exit;
}

$nombre   = trim((string)($_POST['nombre'] ?? ''));
$celular  = trim((string)($_POST['celular'] ?? ''));
$email    = trim((string)($_POST['email'] ?? ''));
$servicio = trim((string)($_POST['servicio'] ?? ''));
$mensaje  = trim((string)($_POST['mensaje'] ?? ''));

if ($nombre === '' || longitud_texto($nombre) > 100) {
    responder_error('Ingresa tu nombre (máximo 100 caracteres).');
}
if ($celular === '' || strlen($celular) > 20 || !preg_match('/^[0-9+() .-]{6,20}$/', $celular)) {
    responder_error('Ingresa un número de celular válido.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || preg_match('/[\r\n]/', $email)) {
    responder_error('Ingresa un correo electrónico válido.');
}

$servicios_permitidos = [
    'Rental de Equipos Audiovisuales',
    'Pantallas LED',
    'Proyectores',
    'TVs y Totem Led',
    'Streaming',
    'Cabinas de Traducción',
    'Audio e Iluminación'
];

if (!in_array($servicio, $servicios_permitidos, true)) {
    responder_error('Selecciona un servicio válido.');
}
if ($mensaje === '' || longitud_texto($mensaje) > 3000) {
    responder_error('Escribe tu mensaje (máximo 3000 caracteres).');
}

// Evita inyección de cabeceras y conserva el correo del visitante como Reply-To.
$nombre_limpio = str_replace(["\r", "\n"], ' ', $nombre);
$asunto = 'Nueva solicitud de cotización - Multieventos Lima';
$cuerpo  = "Nueva solicitud desde la página web\n\n";
$cuerpo .= "Nombre: {$nombre_limpio}\n";
$cuerpo .= "Celular: {$celular}\n";
$cuerpo .= "Correo: {$email}\n";
$cuerpo .= "Servicio: {$servicio}\n\n";
$cuerpo .= "Mensaje:\n{$mensaje}\n";

// El remitente debe ser una dirección del dominio y estar autorizada por el hosting.
// mail() no es SMTP autenticado: la entrega depende de la configuración del servidor.
$remitente = 'no-reply@multieventoslima.com';
$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: Multieventos Lima <' . $remitente . '>',
    'Reply-To: ' . $email,
    'X-Mailer: PHP/' . PHP_VERSION
];
$asunto_codificado = '=?UTF-8?B?' . base64_encode($asunto) . '?=';

$enviado = @mail($destino, $asunto_codificado, $cuerpo, implode("\r\n", $headers));

if (!$enviado) {
    error_log('Multieventos Lima: mail() no pudo procesar una solicitud de cotización.');
    responder_error(
        'El servidor no pudo enviar el correo. El hosting debe habilitar el envío de correo o configurar SMTP. También puedes comunicarte por WhatsApp.',
        500
    );
}

header('Location: gracias.html', true, 303);
exit;
?>
