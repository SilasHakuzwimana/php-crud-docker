<?php
declare(strict_types=1);

/**
 * @return array{0: array{name:string,email:string}, 1: array<string,string>} [clean data, errors]
 */
function validate_user(array $input): array
{
    $name   = trim((string) ($input['name'] ?? ''));
    $email  = trim((string) ($input['email'] ?? ''));
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($name) > NAME_MAX) {
        $errors['name'] = 'Name must be at most ' . NAME_MAX . ' characters.';
    } elseif (preg_match('/[\p{Cc}]/u', $name)) {
        $errors['name'] = 'Name contains invalid characters.';
    }

    if ($email === '') {
        $errors['email'] = 'Email is required.';
    } elseif (mb_strlen($email) > EMAIL_MAX) {
        $errors['email'] = 'Email must be at most ' . EMAIL_MAX . ' characters.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    return [['name' => $name, 'email' => strtolower($email)], $errors];
}
