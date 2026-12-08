<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/password.php';
header('Cache-Control: no-store');

function registrationError(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><title>Create account</title><link rel="stylesheet" href="../CSS/buttons.css"><main><h1>Create account</h1><p>',
        htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
        '</p><form class="nav-action" method="get" action="../Pages/create.html"><button type="submit">Return to registration</button></form></main></html>';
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
if ($problem = passwordProblem($password)) {
    registrationError(422, $problem);
}

try {
    $db = databaseConnection();
    $hash = password_hash($password, passwordAlgorithm());
    if ($hash === false) {
        throw new RuntimeException('Password hashing failed');
    }
    $insert = $db->prepare('INSERT INTO Users (email, display_name, password_hash) VALUES (?, ?, ?)');
    $insert->execute([$email, $displayName, $hash]);
} catch (Throwable $error) {
    if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
        registrationError(409, 'That email is already registered.');
    }
    logAccountFailure('registration', $error);
    registrationError(503, 'Registration is temporarily unavailable. Please try again later.');
}

header('Location: ../Pages/login.html', true, 303);
exit;
