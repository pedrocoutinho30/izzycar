<?php

namespace Tests\Feature;

use App\Mail\LegalizationRequestMail;
use App\Models\Client;
use App\Models\LegalizationRequest;
use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\RefreshesDatabaseWithoutMysqlOnlyMigrations;
use Tests\TestCase;

/** Formulário público de pedido de legalização, email à administração e área "Formulários de Legalização" do BO. */
class LegalizationRequestFormTest extends TestCase
{
    use RefreshesDatabaseWithoutMysqlOnlyMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('local');
        Mail::fake();
        foreach (['phone' => '+351 928 459 346', 'email' => 'geral@exemplo.pt', 'address' => 'Porto', 'facebook' => 'x', 'insta' => 'x'] as $label => $value) {
            Setting::create(['title' => $label, 'label' => $label, 'type' => 'text', 'value' => $value]);
        }
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Ana Silva',
            'email' => 'ana@exemplo.pt',
            'phone' => '912 345 678',
            'brand' => 'BMW',
            'model' => 'Série 3',
            'first_registration_date' => '2019-05-10',
            'origin_country' => 'Alemanha',
            'fuel' => 'diesel',
            'in_portugal' => 'sim',
            'entry_date' => '2026-10-01',
            'has_coc' => 'sim',
            'inspection_done' => 'nao',
            'isv_regime' => 'nao',
            'message' => 'Preciso com urgência.',
            'data_processing_consent' => '1',
            // Anti-spam: hora de abertura do formulário há mais de 3 segundos
            \App\Http\Middleware\BlockSpamSubmissions::TIME_FIELD => time() - 30,
        ], $over);
    }

    public function test_form_page_renders_with_all_fields_and_seo(): void
    {
        $html = $this->get('/formulario-legalizacao')->assertOk()->getContent();

        foreach (['name="name"', 'name="email"', 'name="phone"', 'name="brand"', 'name="model"', 'name="first_registration_date"',
            'name="origin_country"', 'name="fuel"', 'name="in_portugal"', 'name="entry_date"', 'name="has_coc"',
            'name="inspection_done"', 'name="isv_regime"', 'name="documents[]"', 'name="message"'] as $campo) {
            $this->assertStringContainsString($campo, $html);
        }
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<link rel="canonical" href="'.route('frontend.legalization-form').'">', $html);
        $this->assertStringContainsString('"@type":"ContactPage"', $html);
        $this->assertStringContainsString('enctype="multipart/form-data"', $html);
    }

    public function test_legalization_page_links_to_the_new_form(): void
    {
        $page = \App\Models\Page::create(['title' => 'Legalização', 'slug' => 'legalizacao-automovel', 'page_type_id' => \App\Models\PageType::create(['name' => 'Serviço'])->id]);
        $html = $this->get(route('frontend.legalization'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('frontend.legalization-form').'"', $html);
    }

    public function test_valid_submission_saves_request_creates_lead_and_emails_admin_with_attachment(): void
    {
        $response = $this->post('/formulario-legalizacao', $this->payload([
            'documents' => [UploadedFile::fake()->create('coc.pdf', 200, 'application/pdf')],
        ]));

        $response->assertRedirect(route('frontend.legalization-form'));
        $pedido = LegalizationRequest::first();
        $this->assertNotNull($pedido);
        $this->assertStringStartsWith('LEG-', $pedido->reference);
        $this->assertSame('novo', $pedido->status);
        $this->assertSame('9123456'.'78', $pedido->phone);
        $this->assertTrue($pedido->in_portugal);
        $this->assertSame('2026-10-01', $pedido->entry_date->toDateString());
        $this->assertCount(1, $pedido->documents);
        Storage::disk('local')->assertExists($pedido->documents[0]);

        $client = Client::where('email', 'ana@exemplo.pt')->first();
        $this->assertNotNull($client);
        $this->assertTrue((bool) $client->is_lead);
        $this->assertSame('legalizacao', $client->lead_source);
        $this->assertSame($client->id, $pedido->client_id);

        Mail::assertSent(LegalizationRequestMail::class, fn ($m) => $m->hasTo('geral@izzycar.pt')
            && $m->hasReplyTo('ana@exemplo.pt')
            && str_contains($m->render(), 'BMW Série 3')
            && count($m->attachments()) === 1);

        // Depois do redirect, a página mostra a confirmação com a referência
        $this->followRedirects($response)->assertSee($pedido->reference);
    }

    public function test_entry_date_is_required_only_when_vehicle_is_in_portugal(): void
    {
        $this->post('/formulario-legalizacao', $this->payload(['entry_date' => '']))->assertSessionHasErrors('entry_date');

        $this->post('/formulario-legalizacao', $this->payload(['in_portugal' => 'nao', 'entry_date' => '']))->assertSessionHasNoErrors();
        $pedido = LegalizationRequest::first();
        $this->assertFalse($pedido->in_portugal);
        $this->assertNull($pedido->entry_date);
    }

    public function test_invalid_data_is_rejected_without_saving(): void
    {
        $this->post('/formulario-legalizacao', $this->payload(['email' => 'nao-e-email', 'phone' => '12', 'fuel' => 'vapor', 'has_coc' => 'talvez', 'isv_regime' => 'x', 'data_processing_consent' => '']))
            ->assertSessionHasErrors(['email', 'phone', 'fuel', 'has_coc', 'isv_regime', 'data_processing_consent']);
        $this->assertSame(0, LegalizationRequest::count());
        Mail::assertNothingSent();
    }

    public function test_only_pdf_or_images_are_accepted_as_attachments(): void
    {
        $this->post('/formulario-legalizacao', $this->payload(['documents' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')]]))
            ->assertSessionHasErrors('documents.0');
        $this->assertSame(0, LegalizationRequest::count());
    }

    public function test_existing_client_is_reused_instead_of_duplicated(): void
    {
        $existing = Client::create(['name' => 'Ana', 'email' => 'ana@exemplo.pt', 'phone' => '912345678', 'is_lead' => true, 'lead_source' => 'importacao']);

        $this->post('/formulario-legalizacao', $this->payload());

        $this->assertSame(1, Client::count());
        $this->assertSame($existing->id, LegalizationRequest::first()->client_id);
    }

    public function test_mail_failure_does_not_lose_the_request(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp em baixo'));

        $this->post('/formulario-legalizacao', $this->payload())->assertRedirect(route('frontend.legalization-form'));
        $this->assertSame(1, LegalizationRequest::count());
    }

    public function test_backoffice_lists_shows_updates_and_deletes_requests(): void
    {
        $this->post('/formulario-legalizacao', $this->payload(['documents' => [UploadedFile::fake()->create('coc.pdf', 20, 'application/pdf')]]));
        $pedido = LegalizationRequest::first();
        $this->actingAs($this->backofficeUser('admin'));

        $this->get(route('admin.v2.legalization-requests.index'))->assertOk()->assertSee('BMW Série 3')->assertSee($pedido->reference);
        $this->get(route('admin.v2.legalization-requests.index', ['search' => 'inexistente']))->assertOk()->assertDontSee($pedido->reference);
        $this->get(route('admin.v2.legalization-requests.show', $pedido))->assertOk()->assertSee('Alemanha')->assertSee('-coc.pdf');

        $this->patch(route('admin.v2.legalization-requests.update-status', $pedido), ['status' => 'contactado'])->assertSessionHasNoErrors();
        $this->patch(route('admin.v2.legalization-requests.update-status', $pedido), ['status' => 'invalido'])->assertSessionHasErrors('status');
        $this->patch(route('admin.v2.legalization-requests.update-notes', $pedido), ['notes' => 'Ligar amanhã'])->assertSessionHasNoErrors();
        $pedido->refresh();
        $this->assertSame('contactado', $pedido->status);
        $this->assertSame('Ligar amanhã', $pedido->notes);

        $path = $pedido->documents[0];
        $this->delete(route('admin.v2.legalization-requests.destroy', $pedido))->assertRedirect(route('admin.v2.legalization-requests.index'));
        $this->assertSame(0, LegalizationRequest::count());
        Storage::disk('local')->assertMissing($path);
    }
}
