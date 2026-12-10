<?php

namespace Tests\Feature\Api\V1;

use App\Models\ApiClient;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

abstract class ApiV1TestCase extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected ApiClient $apiClient;
    protected string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->apiClient, $this->apiKey] = ApiClient::issue('Site X', $this->backofficeUser('angariador', ['name' => 'Rui', 'last_name' => 'Silva', 'referral_code' => 'PARC01']));
    }

    protected function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->apiKey];
    }
}
