<?php
declare(strict_types=1);

function passwordAlgorithm() {
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
}

function passwordProblem($password): ?string
{
    if (!is_string($password) || !preg_match('/\A.{8}/us', $password)) {
        return 'Enter a password of at least 8 characters.';
    }
    if (passwordAlgorithm() === PASSWORD_BCRYPT && (strlen($password) > 72 || strpos($password, "\0") !== false)) {
        return 'Use a password of at most 72 bytes with no null characters.';
    }
    return null;
}
