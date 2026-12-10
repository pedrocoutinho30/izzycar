<?php

namespace App\Services\Quote;

use App\Models\Client;
use App\Models\FormProposal;

final readonly class ImportQuoteResult
{
    public function __construct(
        public FormProposal $proposal,
        public Client $client,
        public bool $clientCreated,
    ) {
    }
}
