<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Headers: Content-Type, Accept');
header('Access-Control-Allow-Methods: POST');

function respond(int $code, string $status, string $message): void
{
    http_response_code($code);
    echo json_encode([
        'status' => $status,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, 'error', 'Metodo no permitido.');
}

function field(string $key): string
{
    $value = $_POST[$key] ?? '';
    return trim(str_replace(["\r", "\n"], ' ', (string) $value));
}

$name = field('name');
$company = field('company');
$email = filter_var(field('email'), FILTER_SANITIZE_EMAIL);
$interest = field('interest');
$message = trim((string) ($_POST['message'] ?? ''));

if ($name === '' || $email === '' || $interest === '' || $message === '') {
    respond(400, 'error', 'Faltan datos requeridos.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(400, 'error', 'El correo electronico no es valido.');
}

$to = 'ventas@btic.mx';
$subject = 'Nueva solicitud desde el sitio web B&TIC';

$body = "Se recibio una nueva solicitud desde el formulario web.\n\n";
$body .= "Nombre: {$name}\n";
$body .= "Empresa: " . ($company !== '' ? $company : 'No indicada') . "\n";
$body .= "Correo: {$email}\n";
$body .= "Interes: {$interest}\n\n";
$body .= "Mensaje:\n{$message}\n";

$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: B&TIC Web <ventas@btic.mx>',
    'Reply-To: ' . $name . ' <' . $email . '>',
    'X-Mailer: PHP/' . phpversion(),
];

if (@mail($to, $subject, $body, implode("\r\n", $headers))) {
    respond(200, 'success', 'Solicitud enviada correctamente.');
}

respond(500, 'error', 'No se pudo enviar el correo. Verifica que el hosting tenga habilitada la funcion mail().');
