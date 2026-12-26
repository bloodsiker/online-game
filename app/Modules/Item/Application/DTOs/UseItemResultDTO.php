<?php

declare(strict_types=1);

namespace App\Modules\Item\Application\DTOs;

/** Ответ на использование предмета: JSON для клиента и HTTP-статус. */
final readonly class UseItemResultDTO
{
    /** @param  array<string, mixed>  $payload */
    public function __construct(
        public array $payload,
        public int $status = 200,
    ) {}

    public static function error(string $message, int $status = 422): self
    {
        return new self(['status' => 'error', 'message' => $message], $status);
    }
}
