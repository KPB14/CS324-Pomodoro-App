<?php
declare(strict_types=1);

function showFeedbackPage(int $status, string $title, string $message, string $destination, string $button): void
{
    http_response_code($status);
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=UTF-8');
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($title) ?></title>
    <link rel="stylesheet" href="../CSS/login.css">
</head>
<body>
    <main class="feedback-container">
        <h1><?= $escape($title) ?></h1>
        <p><?= $escape($message) ?></p>
        <form class="nav-action" method="get" action="<?= $escape($destination) ?>">
            <button type="submit"><?= $escape($button) ?></button>
        </form>
    </main>
</body>
</html>
    <?php
    exit;
}
