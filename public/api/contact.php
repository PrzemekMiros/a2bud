<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'message' => 'Wewnętrzny błąd serwera formularza.']);
    }
});

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Niedozwolona metoda żądania.']);
    exit;
}

$honeypot = trim((string) ($_POST['website'] ?? ''));
if ($honeypot !== '') {
    echo json_encode(['ok' => true, 'message' => 'Dziękujemy za wiadomość.']);
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$service = trim((string) ($_POST['service'] ?? ''));
$location = trim((string) ($_POST['location'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));

if ($name === '' || text_length($name) > 120 || $phone === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $service === '' || $location === '' || text_length($location) > 180 || text_length($description) < 20 || text_length($description) > 2500) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Sprawdź wymagane pola formularza.']);
    exit;
}

$recipient = 'kontakt@przemekmiros.pl';
$subject = 'Zapytanie A2BUD - ' . $service;
$body = "Imię i nazwisko: {$name}\nTelefon: {$phone}\nE-mail: {$email}\nUsługa: {$service}\nLokalizacja: {$location}\n\nOpis prac:\n{$description}";
$headers = [
    'From: formularz@a2bud.pl',
    'Reply-To: ' . $email,
    'Content-Type: text/plain; charset=UTF-8',
];

// SEOHOST must have PHP mail delivery enabled. SMTP can replace this call after credentials are provided.
$sent = mail($recipient, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));

if (!$sent) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'message' => 'Nie udało się wysłać wiadomości. Spróbuj ponownie lub zadzwoń.']);
    exit;
}

echo json_encode(['ok' => true, 'message' => 'Dziękujemy. Wiadomość została wysłana.']);
