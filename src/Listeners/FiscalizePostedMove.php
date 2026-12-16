<?php

declare(strict_types=1);

namespace Vanadi\Etims\Listeners;

use Vanadi\Account\Events\MovePosted;
use Vanadi\Etims\Services\FiscalizeMove;

final class FiscalizePostedMove
{
    public function __construct(
        private readonly FiscalizeMove $fiscalize,
    ) {}

    public function handle(MovePosted $event): void
    {
        if (! config('vanadi-etims.auto_fiscalize', false)) {
            return;
        }

        try {
            $this->fiscalize->queue($event->move);
        } catch (\Throwable) {
            // Soft-fail: posting already committed; outbox/retry handles later.
        }
    }
}
