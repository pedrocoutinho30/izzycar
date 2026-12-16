<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\LegalizationController;
use App\Http\Controllers\Frontend\LegalizationStatusController;
use App\Http\Controllers\Frontend\ImportController;
use App\Http\Controllers\Frontend\SellingController;
use App\Http\Controllers\Frontend\VehiclesController;
use App\Http\Controllers\Frontend\NewsController;
use App\Http\Controllers\Frontend\SitemapController;
use App\Http\Controllers\Frontend\CostSimulatorController;
use App\Http\Controllers\Frontend\TradeInController;
use App\Http\Controllers\Frontend\ConsignmentController;
use App\Http\Controllers\Api\ExtrasController;
use App\Http\Controllers\Api\BrandsModelsController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


// quero redirecionar todas estas rotas para uma rota

// Sem throttle nem antispam por decisão do Pedro (um cliente não conseguia submeter); reavaliar depois.
Route::post('/formulario-importacao', [ImportController::class, 'submitFormImport'])->name('frontend.import-submit');
Route::get('/formulario-importacao', [ContactController::class, 'importForm'])->name('frontend.form-import');
// Formulário incorporado em sites de parceiros (iframe + public/embed.js). O POST fica fora do CSRF (App\Http\Middleware\VerifyCsrfToken::$except)
// porque os browsers bloqueiam cookies de terceiros dentro do iframe; protege-o o honeypot e o throttle.
Route::middleware(\App\Http\Middleware\EmbedFrame::class)->prefix('embed')->group(function () {
    Route::get('/formulario-importacao', [ContactController::class, 'importForm'])->name('frontend.embed.import-form');
    Route::post('/formulario-importacao', [ImportController::class, 'submitFormImport'])
        ->middleware('throttle:20,1')
        ->name('frontend.embed.import-submit');
});
// Pedido de legalização (formulário próprio, ligado a partir da página de legalização)
Route::get('/formulario-legalizacao', [App\Http\Controllers\Frontend\LegalizationRequestController::class, 'create'])->name('frontend.legalization-form');
Route::post('/formulario-legalizacao', [App\Http\Controllers\Frontend\LegalizationRequestController::class, 'store'])->middleware(['throttle:10,1', 'antispam'])->name('frontend.legalization-form.submit');
Route::get('/simulador-custos', [CostSimulatorController::class, 'index'])->name('frontend.cost-simulator');

// Simulador de mobilidade elétrica
Route::controller(App\Http\Controllers\Frontend\EvSimulatorController::class)->group(function () {
    Route::get('/simulador-mobilidade-eletrica', 'index')->name('frontend.ev-simulator');
    Route::post('/simulador-mobilidade-eletrica', 'store')->middleware(['throttle:20,1', 'antispam'])->name('frontend.ev-simulator.store');
    Route::prefix('/simulador-mobilidade-eletrica/resultado/{simulation}')->name('frontend.ev-simulator.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/calcular', 'recalculate')->middleware('throttle:60,1')->name('recalculate');
        Route::post('/partilhar', 'share')->middleware('throttle:20,1')->name('share');
        Route::post('/pdf', 'pdf')->middleware('throttle:20,1')->name('pdf');
        Route::get('/cotacao', 'cta')->middleware('throttle:30,1')->name('cta');
    });
});
Route::post('/simulador-custos', [CostSimulatorController::class, 'calculate'])->middleware(['throttle:10,1', 'antispam'])->name('frontend.cost-simulator.calculate');
Route::get('/simulador-custos/resultado/{token}', [CostSimulatorController::class, 'result'])->name('frontend.cost-simulator.result');
Route::get('/simulador-custos/resultado/{token}/pdf', [CostSimulatorController::class, 'pdf'])->middleware('throttle:20,1')->name('frontend.cost-simulator.pdf');
Route::post('/simulador-custos/resultado/{token}/email', [CostSimulatorController::class, 'sendEmail'])->middleware(['throttle:5,1', 'antispam'])->name('frontend.cost-simulator.email');
Route::post('/simulador-custos/resultado/{token}/contacto-clique', [CostSimulatorController::class, 'contactClick'])->middleware('throttle:30,1')->name('frontend.cost-simulator.contact-click');
Route::post('/simulador-custos/resultado/{token}/pedido-contacto', [CostSimulatorController::class, 'requestContact'])->middleware(['throttle:5,1', 'antispam'])->name('frontend.cost-simulator.contact');

Route::get('/legalizacao/estado/{token}', [LegalizationStatusController::class, 'show'])->name('frontend.legalization.status');
Route::get('/legalizacao/estado/{token}/fatura', [LegalizationStatusController::class, 'downloadInvoice'])->name('frontend.legalization.status.invoice');

// Sitemap dinâmico (fora de blockInProd)
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('frontend.sitemap');

// API pública
Route::get('/extras', [ExtrasController::class, 'index'])->name('api.extras');
Route::get('/brands-models', [BrandsModelsController::class, 'index'])->name('api.brands-models');

Route::middleware(['blockInProd'])->group(function () {
    // /sobre-nos, /servicos e /parceiros apontavam para métodos inexistentes (500) e não há
    // páginas nem links para elas: removidas (passam a 404). As páginas reais do site são
    // legalização, importação, retomas, venda e consignação.
    // /contactos, /cookies e /brevemente mantêm o URL e o nome da rota, mas apontam para o que existe.
    // Permanentes (301): são URLs antigos com destino definitivo; o 302 por omissão não transfere o sinal para o destino.
    Route::permanentRedirect('/contactos', '/formulario-importacao')->name('frontend.contact');
    Route::permanentRedirect('/cookies', '/politica-privacidade')->name('frontend.cookies');
    // O registo público de angariadores foi removido (contas só criadas pela administração); a apresentação do programa está em /seja-angariador.
    Route::permanentRedirect('/registo-angariador', '/seja-angariador');
    Route::view('/brevemente', 'frontend.coming-soon')->name('frontend.coming-soon');

    Route::get('/', [VehiclesController::class, 'index'])->name('frontend.home');
    Route::get('/viaturas', [VehiclesController::class, 'vehicles'])->name('vehicles.list');
    Route::get('/viaturas-filtradas', [VehiclesController::class, 'filteredVehicles']);
    Route::get('/viaturas/{brand}/{model}/{id}', [VehiclesController::class, 'vehicleDetails'])->name('vehicles.details');
    // Route::get('/viaturas/{brand}/{model}/{id}/story', [VehiclesController::class, 'vehicleStory'])->name('vehicles.story');
    Route::post('/contact/vehicle', [ContactController::class, 'send'])->middleware(['throttle:5,1', 'antispam'])->name('contact.vehicle');





    // Oportunidades de Importação (viaturas do estrangeiro; desligável nas definições).
    Route::get('/oportunidades-importacao', [App\Http\Controllers\Frontend\ImportDealController::class, 'index'])->name('frontend.import-deals.index');
    Route::get('/oportunidades-importacao/{slug}', [App\Http\Controllers\Frontend\ImportDealController::class, 'show'])->name('frontend.import-deals.show');
    Route::get('/oportunidades-importacao/{slug}/pedir-cotacao', [App\Http\Controllers\Frontend\ImportDealController::class, 'cta'])->middleware('throttle:30,1')->name('frontend.import-deals.cta');
    Route::post('/oportunidades-importacao/{slug}/partilha', [App\Http\Controllers\Frontend\ImportDealController::class, 'share'])->middleware('throttle:30,1')->name('frontend.import-deals.share');

    Route::get('/legalizacao', [LegalizationController::class, 'getLegalizationPage'])->name('frontend.legalization');
    Route::get('/importacao', [ImportController::class, 'getImportPage'])->name('frontend.import');
    // Páginas de aterragem de SEO (config/seo_landings.php): 404 enquanto SEO_LANDINGS_ENABLED estiver desligado.
    Route::get('/importar-carro/marca/{marca}', [App\Http\Controllers\Frontend\LandingController::class, 'brand'])->name('frontend.landing.brand');
    Route::get('/importar-carro/{origem}', [App\Http\Controllers\Frontend\LandingController::class, 'origin'])->name('frontend.landing.origin');
    Route::get('/retomas', [TradeInController::class, 'getTradeInPage'])->name('frontend.trade-in');
    Route::post('/retomas', [TradeInController::class, 'submitTradeInForm'])->middleware(['throttle:5,1', 'antispam'])->name('frontend.trade-in-submit');

    Route::get('/venda', [SellingController::class, 'getSellingPage'])->name('frontend.selling');
    Route::get('/consignacao', [ConsignmentController::class, 'getConsignmentPage'])->name('frontend.consignment');
    Route::get('/consignacao/avaliacao', [ConsignmentController::class, 'evaluationForm'])->name('consignment.evaluation');
    Route::post('/consignacao/avaliacao', [ConsignmentController::class, 'submitEvaluation'])->middleware(['throttle:5,1', 'antispam'])->name('consignment.evaluation.submit');

    Route::get('/noticias', [NewsController::class, 'getNewsPage'])->name('frontend.news');

    Route::get('/noticias/{slug}', [NewsController::class, 'getNewsPageBySlug'])->name('frontend.news-details');

    Route::get('/politica-privacidade', function () {
        return view('frontend.privacy');
    })->name('frontend.privacy');
    Route::get('/termos-condicoes', function () {
        return view('frontend.terms');
    })->name('frontend.terms');

    Route::get('/load-service-cards/{id}', function ($id) {
        $serviceActive = \App\Models\Page::find($id)?->contents ?? collect();

        $subPages = $serviceActive->firstWhere('field_name', 'page_repeater')?->field_value ?? '[]';
        $subPages = json_decode($subPages, true);

        if (empty($subPages)) return response()->json([]);

        $pages = \App\Models\Page::whereIn('id', array_values($subPages))->get();

        $cards = $pages->map(function ($page) {
            $title = $page->contents->firstWhere('field_name', 'title')?->field_value ?? 'Sem título';
            $description = $page->contents->firstWhere('field_name', 'description')?->field_value ?? '';
            $image = $page->contents->firstWhere('field_name', 'image')?->field_value ?? 'img/logo-simples.png';
            return [
                'title' => $title,
                'description' => $description,
                'image' => $image
            ];
        });

        return response()->json($cards);
    });

    Route::get('/modelos-por-marca', [VehiclesController::class, 'modelsByBrand']);
    Route::get('/anos-por-marca', [VehiclesController::class, 'yearsByBrand']);
    Route::get('/anos-por-marca-modelo', [VehiclesController::class, 'yearsByBrandModel']);
    Route::get('/combustiveis-por-marca-modelo-ano', [VehiclesController::class, 'fuelsByBrandModelYear']);
    
    // Página para mockup redes sociais
    Route::get('/para-redes', [PageController::class, 'socialMediaMockup'])->name('frontend.social-mockup');
});
