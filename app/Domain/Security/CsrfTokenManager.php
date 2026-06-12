<?php

declare(strict_types=1);

namespace App\Domain\Security;

use Nette\Http\Session;

final class CsrfTokenManager
{
    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $section = $this->session->getSection('csrf');
        $token = $section->get('token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $section->set('token', $token);
        }

        return $token;
    }

    public function isValid(?string $token): bool
    {
        return is_string($token) && hash_equals($this->token(), $token);
    }
}

