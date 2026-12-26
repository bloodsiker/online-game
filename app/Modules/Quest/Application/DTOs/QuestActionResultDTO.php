<?php

declare(strict_types=1);

namespace App\Modules\Quest\Application\DTOs;

/** Итог действия с квестом: ошибка для игрока (с HTTP-статусом) или успех. */
final readonly class QuestActionResultDTO
{
    private function __construct(
        public ?string $error,
        public int $status = 200,
        /** Репутация, чьё сохранённое в сессии предложение задания нужно сбросить. */
        public ?int $resetReputationOfferId = null,
    ) {}

    public static function ok(?int $resetReputationOfferId = null): self
    {
        return new self(null, resetReputationOfferId: $resetReputationOfferId);
    }

    public static function fail(string $error, int $status = 422): self
    {
        return new self($error, $status);
    }

    public function failed(): bool
    {
        return $this->error !== null;
    }
}
