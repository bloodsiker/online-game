<?php

declare(strict_types=1);

namespace App\Modules\Location\Application\Traps;

final readonly class TrapOutcome
{
    /**
     * @param  list<string>  $messages
     * @param  bool  $stopped  ловушка не пустила героя в цель перехода
     * @param  int|null  $redirectLocationId  куда вместо цели перенести героя (только вместе с $stopped)
     */
    public function __construct(
        public array $messages = [],
        public bool $died = false,
        public bool $stopped = false,
        public ?int $redirectLocationId = null,
    ) {}

    public static function nothing(): self
    {
        return new self;
    }

    public function message(): ?string
    {
        return $this->messages === [] ? null : implode(' ', $this->messages);
    }
}
