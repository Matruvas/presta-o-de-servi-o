<?php

declare(strict_types=1);

function normalizeEmail(string $email): string
{
    return function_exists('mb_strtolower')
        ? mb_strtolower(trim($email), 'UTF-8')
        : strtolower(trim($email));
}

function normalizeBrazilianPhone(string $phone): ?string
{
    $digits = preg_replace('/\D+/', '', $phone);

    if (!is_string($digits)) {
        return null;
    }

    if (strlen($digits) === 10 || strlen($digits) === 11) {
        $digits = '55' . $digits;
    }

    return preg_match('/^55\d{10,11}$/', $digits) === 1 ? $digits : null;
}

function validateRegistration(array $input): array
{
    $name = trim((string) ($input['name'] ?? ''));
    $email = normalizeEmail((string) ($input['email'] ?? ''));
    $phone = normalizeBrazilianPhone((string) ($input['phone'] ?? ''));
    $role = (string) ($input['role'] ?? '');
    $password = (string) ($input['password'] ?? '');
    $passwordConfirmation = (string) ($input['password_confirmation'] ?? '');
    $errors = [];
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);

    if (
        $name === ''
        || $nameLength > 120
        || preg_match('//u', $name) !== 1
        || preg_match('/[\p{C}]/u', $name) === 1
    ) {
        $errors['name'] = 'Informe seu nome (até 120 caracteres).';
    }

    if (strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Informe um endereço de e-mail válido.';
    }

    if ($phone === null) {
        $errors['phone'] = 'Informe um telefone brasileiro válido com DDD.';
    }

    if (!in_array($role, ['resident', 'professional'], true)) {
        $errors['role'] = 'Selecione morador ou profissional.';
    }

    if (strlen($password) < 12 || strlen($password) > 72) {
        $errors['password'] = 'A senha deve ter entre 12 e 72 bytes.';
    }

    if ($password !== $passwordConfirmation) {
        $errors['password_confirmation'] = 'As senhas não coincidem.';
    }

    return [
        'errors' => $errors,
        'values' => [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'role' => $role,
        ],
        'password' => $password,
    ];
}

function validateNewPassword(string $password, string $confirmation): array
{
    $errors = [];

    if (strlen($password) < 12 || strlen($password) > 72) {
        $errors['password'] = 'A senha deve ter entre 12 e 72 bytes.';
    }

    if ($password !== $confirmation) {
        $errors['password_confirmation'] = 'As senhas não coincidem.';
    }

    return $errors;
}
