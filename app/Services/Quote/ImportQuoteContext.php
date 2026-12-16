<?php

namespace App\Services\Quote;

use App\Models\ImportDeal;
use App\Models\User;

final readonly class ImportQuoteContext
{
    /**
     * @param string|null $originLabel se definido, sobrepõe `source` do pedido e `Client.origin`
     */
    public function __construct(
        public ?User $partner,
        public string $timelineChannel,
        public ?string $originLabel = null,
        public ?ImportDeal $deal = null,
        public ?string $originChannel = null,
        public array $retomaPhotoPaths = [],
    ) {
    }
}
