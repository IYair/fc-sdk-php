<?php

declare(strict_types=1);

namespace FactuLink\Errors;

class AuthError extends ApiError
{
    public function __construct(string $message = 'No autenticado')
    {
        parent::__construct(401, 'AUTH_ERROR', $message);
    }
}
