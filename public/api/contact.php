�<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Niedozwolona metoda 9=�&dania.']);
    exit;
}

$honeypot = trim((string) ($_POST['website'] ?? ''));
if ($honeypot !== '') {
    echo json_encode(['ok' => true, 'message' => 'Dzi�"kujemy za wiadomo9:�!.']);
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$service = trim((string) ($_POST['service'] ?? ''));
$location = trim((string) ($_POST['location'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));

if ($name === '' || mb_strlen($name) > 120 || $phone === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $service === '' || $location === '' || mb_strlen($location) > 180 || mb_strlen($description) < 20 || mb_strlen($description) > 2500) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'message' => 'Sprawd9_ wymagane pola formularza.']);
    exit;
}

$recipient = 'kontakt@przemekmiros.pl';
$subject = 'Zapytanie A2BUD - ' . $service;
$body = "Imi�" i nazwisko: {$name}\nTelefon: {$phone}\nE-mail: {$email}\nUs9uga: {$service}\nLokalizacja: {$location}\n\nOpis prac:\n{$description}";
$headers = [
    'From: formularz@a2bud.pl',
    'Reply-To: ' . $email,
    'Content-Type: text/plain; charset=UTF-8',
];

// SEOHOST must have PHP mail delivery enabled. SMTP can replace this call after credentials are provided.
$sent = mail($recipient, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));

if (!$sent) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'message' => 'Nie uda9o si�" wys9a�! wiadomo9:ci. SprBbuj ponownie lub zadzwo9.']);
    exit;
}

echo json_encode(['ok' => true, 'message' => 'Dzi�"kujemy. Wiadomo9:�! zosta9a wys9ana.']);
