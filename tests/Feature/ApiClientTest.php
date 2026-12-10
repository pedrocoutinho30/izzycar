<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

class ApiClientTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    private function partner()
    {
        return $this->backofficeUser('angariador', ['name' => 'Rui', 'last_name' => 'Silva', 'referral_code' => 'PARC01']);
    }

    public function test_issue_returns_plain_key_and_stores_only_hash(): void
    {
        [$c, $key] = ApiClient::issue('Site X', $this->partner());

        $this->assertStringStartsWith('izzy_', $key);
        $this->assertSame(hash('sha256', $key), $c->key_hash);
        $this->assertSame(substr($key, 0, 8), $c->key_prefix);
        $this->assertDatabaseMissing('api_clients', ['key_hash' => $key]);
    }

    public function test_find_by_key_ignores_revoked_and_unknown(): void
    {
        [$c, $key] = ApiClient::issue('Site X', $this->partner());

        $this->assertSame($c->id, ApiClient::findByKey($key)?->id);
        $this->assertNull(ApiClient::findByKey('izzy_errada'));
        $this->assertNull(ApiClient::findByKey(''));
        $c->revoke();
        $this->assertNull(ApiClient::findByKey($key));
    }

    public function test_create_command_prints_key_and_rejects_unknown_partner(): void
    {
        $this->partner();
        $this->artisan('api-clients:create', ['name' => 'Site X', 'partner' => 'PARC01'])
            ->expectsOutputToContain('izzy_')->assertExitCode(0);
        $this->artisan('api-clients:create', ['name' => 'Site Y', 'partner' => 'NAOEXISTE'])->assertExitCode(1);
        $this->assertSame(1, ApiClient::count());
    }

    public function test_revoke_command(): void
    {
        [$c] = ApiClient::issue('Site X', $this->partner());
        $this->artisan('api-clients:revoke', ['id' => $c->id])->assertExitCode(0);
        $this->assertNotNull($c->fresh()->revoked_at);
        $this->artisan('api-clients:revoke', ['id' => 9999])->assertExitCode(1);
    }

    public function test_origin_label_format(): void
    {
        [$c] = ApiClient::issue('Site X', $this->partner());
        $this->assertSame('API · Site X (Rui Silva)', $c->originLabel());
    }
}
