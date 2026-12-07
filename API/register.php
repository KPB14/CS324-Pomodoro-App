<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
header('Cache-Control: no-store');

function registrationError(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><title>Create account</title><main><h1>Create account</h1><p>',
        htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
        '</p><a href="../Pages/create.html">Return to registration</a></main></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    registrationError(405, 'Submit the registration form to create an account.');
}

$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    registrationError(422, 'Enter a valid email address of up to 100 characters.');
}
$first = is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '';
$last = is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '';
$displayName = $first . ' ' . $last;
if ($first === '' || $last === '' || !preg_match('/\A.{1,50}\z/u', $displayName)) {
    registrationError(422, 'Enter a first and last name totaling at most 50 characters, including the space.');
}
$password = $_POST['password'] ?? null;
if (!is_string($password) || !preg_match('/\A.{8}/us', $password)) {
    registrationError(422, 'Enter a password of at least 8 characters.');
}

$algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
if ($algorithm === PASSWORD_BCRYPT && (strlen($password) > 72 || strpos($password, "\0") !== false)) {
    registrationError(422, 'Use a password of at most 72 bytes with no null characters.');
}

try {
    $db = databaseConnection();
    $hash = password_hash($password, $algorithm);
    if ($hash === false) {
        throw new RuntimeException('Password hashing failed');
    }
    $insert = $db->prepare('INSERT INTO Users (email, display_name, password_hash) VALUES (?, ?, ?)');
    $insert->execute([$email, $displayName, $hash]);
} catch (Throwable $error) {
    if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
        registrationError(409, 'That email is already registered.');
    }
    registrationError(503, 'Registration is temporarily unavailable. Please try again later.');
}

header('Location: ../Pages/login.html', true, 303);
exit;
