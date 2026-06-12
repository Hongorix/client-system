<?php

declare(strict_types=1);

namespace App\Domain\Customer;

use App\Domain\Shared\ValidationException;

final class CustomerService
{
    public function __construct(private readonly CustomerRepository $customers)
    {
    }

    public function add(array $input): array
    {
        $errors = [];
        $firstName = $this->text($input['first_name'] ?? null, 80, 'first_name', $errors);
        $lastName = $this->text($input['last_name'] ?? null, 80, 'last_name', $errors);
        $nickname = $this->text($input['nickname'] ?? null, 120, 'nickname', $errors);
        $email = $this->email($input['email'] ?? null, $errors);
        $active = $this->active($input['active'] ?? null, $errors);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $this->customers->add($firstName, $lastName, $nickname, $email, $active);
    }

    private function text(mixed $value, int $maxLength, string $field, array &$errors): string
    {
        if (!is_string($value) && !is_numeric($value)) {
            $errors[$field] = 'Invalid value';
            return '';
        }

        $clean = trim((string) $value);
        if ($clean === '') {
            $errors[$field] = 'Required';
            return '';
        }

        if (mb_strlen($clean) > $maxLength) {
            $errors[$field] = 'Too long';
            return '';
        }

        return $clean;
    }

    private function email(mixed $value, array &$errors): string
    {
        $email = mb_strtolower($this->text($value, 255, 'email', $errors));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Invalid email';
        }

        return $email;
    }

    private function active(mixed $value, array &$errors): bool
    {
        if ($value === '1' || $value === 1 || $value === true) {
            return true;
        }

        if ($value === '0' || $value === 0 || $value === false) {
            return false;
        }

        $errors['active'] = 'Invalid status';
        return true;
    }
}
