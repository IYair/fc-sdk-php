<?php

declare(strict_types=1);

namespace FactuLink\Errors;

class ApiError extends FactuLinkError
{
    /**
     * @param array<int, mixed> $details
     */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    /**
     * Convenience accessor mirroring Node SDK `err.code`.
     */
    public function code(): string
    {
        return $this->errorCode;
    }
}
