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

$recipient = 'biuro01.a2bud@gmail.com';
$subject = 'Zapytanie A2BUD - ' . $service;
$body = "Imię i nazwisko: {$name}\nTelefon: {$phone}\nE-mail: {$email}\nUsługa: {$service}\nLokalizacja: {$location}\n\nOpis prac:\n{$description}";
$files = $_FILES['attachments'] ?? null;
$attachments = [];
$maxFileSize = 8 * 1024 * 1024;
$allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if (is_array($files) && isset($files['name']) && is_array($files['name'])) {
    $fileCount = count($files['name']);
    if ($fileCount > 3) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Możesz dodać maksymalnie 3 załączniki.']);
        exit;
    }

    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    for ($i = 0; $i < $fileCount; $i++) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        if (($files['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($files['size'][$i] ?? 0) > $maxFileSize) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Załącznik jest zbyt duży albo nie został poprawnie przesłany.']);
            exit;
        }
        $tmpName = (string) $files['tmp_name'][$i];
        $mime = $finfo ? finfo_file($finfo, $tmpName) : (string) ($files['type'][$i] ?? '');
        if (!in_array($mime, $allowedTypes, true) || !is_uploaded_file($tmpName)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Dozwolone są wyłącznie pliki PDF oraz obrazy JPG, PNG, GIF lub WebP.']);
            exit;
        }
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) $files['name'][$i])) ?: ('zalacznik-' . ($i + 1));
        $attachments[] = ['name' => $filename, 'type' => $mime, 'data' => file_get_contents($tmpName)];
    }
    if ($finfo) finfo_close($finfo);
}

$boundary = '=_A2BUD_' . bin2hex(random_bytes(12));
$headers = [
    'From: formularz@a2bud.pl',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
];
$mailBody = '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n" . $body . "\r\n";
foreach ($attachments as $attachment) {
    $mailBody .= '--' . $boundary . "\r\nContent-Type: {$attachment['type']}; name=\"{$attachment['name']}\"\r\nContent-Disposition: attachment; filename=\"{$attachment['name']}\"\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode((string) $attachment['data'])) . "\r\n";
}
$mailBody .= '--' . $boundary . "--\r\n";

// SEOHOST must have PHP mail delivery enabled. SMTP can replace this call after credentials are provided.
$sent = mail($recipient, '=?UTF-8?B?' . base64_encode($subject) . '?=', $mailBody, implode("\r\n", $headers));

if (!$sent) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'message' => 'Nie udało się wysłać wiadomości. Spróbuj ponownie lub zadzwoń.']);
    exit;
}

echo json_encode(['ok' => true, 'message' => 'Dziękujemy. Wiadomość została wysłana.']);
