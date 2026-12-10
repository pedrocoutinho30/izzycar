<?php

namespace Tests\Feature\Api\V1;

use App\Http\Requests\Api\V1\ImportCostSimulateRequest;
use App\Http\Requests\Api\V1\IsvCalculateRequest;
use App\Http\Requests\Api\V1\StoreQuoteRequest;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** A documentação Swagger não pode divergir das regras de validação reais. */
class ApiDocsContractTest extends TestCase
{
    private array $doc;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('l5-swagger:generate');
        $this->doc = json_decode(file_get_contents(storage_path('api-docs/api-docs.json')), true);
    }

    private function resolve(array $schema): array
    {
        if (isset($schema['$ref'])) {
            $node = $this->doc;
            foreach (explode('/', ltrim($schema['$ref'], '#/')) as $part) {
                $node = $node[$part];
            }

            return $this->resolve($node);
        }
        $out = ['required' => $schema['required'] ?? [], 'properties' => $schema['properties'] ?? []];
        foreach ($schema['allOf'] ?? [] as $part) {
            $r = $this->resolve($part);
            $out['required'] = array_merge($out['required'], $r['required']);
            $out['properties'] = array_merge($out['properties'], $r['properties']);
        }

        return $out;
    }

    public static function endpoints(): array
    {
        return [
            '/isv/calculate' => ['/isv/calculate', IsvCalculateRequest::class],
            '/import-costs/simulate' => ['/import-costs/simulate', ImportCostSimulateRequest::class],
            '/quotes' => ['/quotes', StoreQuoteRequest::class],
        ];
    }

    /** @dataProvider endpoints */
    public function test_documented_fields_and_required_match_form_request(string $path, string $requestClass): void
    {
        $post = $this->doc['paths'][$path]['post'];
        $this->assertSame([['bearerAuth' => []]], $post['security']);
        $this->assertSame('bearer', $this->doc['components']['securitySchemes']['bearerAuth']['scheme']);

        $schema = $this->resolve($post['requestBody']['content']['application/json']['schema']);
        $rules = (new $requestClass())->rules();
        $required = array_keys(array_filter($rules, fn ($r) => in_array('required', (array) $r, true)));

        $this->assertEqualsCanonicalizing($required, $schema['required'], "required de {$path}");
        $this->assertEqualsCanonicalizing(array_keys($rules), array_keys($schema['properties']), "campos de {$path}");
        foreach ($schema['properties'] as $name => $prop) {
            $this->assertArrayHasKey('type', $prop, "{$path}: {$name} sem type");
            $this->assertTrue(isset($prop['example']) || isset($prop['enum']) || isset($prop['description']), "{$path}: {$name} sem exemplo/enum/descrição");
        }
    }

    /** @dataProvider endpoints */
    public function test_documents_standard_error_responses(string $path): void
    {
        $responses = array_keys($this->doc['paths'][$path]['post']['responses']);
        foreach (['401', '422', '429', '500'] as $code) {
            $this->assertContains($code, array_map('strval', $responses), "{$path} sem resposta {$code}");
        }
        if ($path === '/quotes') {
            $this->assertContains('201', array_map('strval', $responses));
            $this->assertContains('403', array_map('strval', $responses));
        }
    }

    public function test_documentation_ui_is_served(): void
    {
        $this->get('/api/documentation')->assertOk();
    }
}
