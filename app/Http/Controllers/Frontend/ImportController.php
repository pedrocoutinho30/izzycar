<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use  \App\Models\Page;
use App\Models\Brand;
use App\Models\FormProposal;
use App\Models\Client;
use App\Services\ClientMatcher;
use App\Services\ImportQuoteSubmission;
use App\Services\Quote\ImportQuoteContext;
use App\Services\PrivateFiles;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\ImportFormConfirmationMail;
use App\Mail\FinancingDocumentsMail;
use App\Models\LeadActivity;
use App\Models\User;
use App\Http\Controllers\Frontend\PageController;
use App\Notifications\NewFormProposalNotification;
use App\Notifications\NewLeadNotification;
use App\Support\PushNotifier;

class ImportController extends Controller
{
    public function submitFormImport(Request $request)
    {
        $validated = $request->validate([
            'name'                    => 'required|string|max:255',
            'phone'                   => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    $digits = preg_replace('/[^0-9]/', '', $value);
                    if (strlen($digits) > 9) {
                        $digits = substr($digits, -9);
                    }
                    if (!preg_match('/^9[1236][0-9]{7}$/', $digits)) {
                        $fail('O telemóvel indicado não é válido. Utilize um número de telemóvel português (ex: 912 345 678).');
                    }
                },
            ],
            'email'                   => 'required|email:rfc',
            'source'                  => 'nullable|string|max:100',
            'message'                 => 'nullable|string|max:2000',
            'buyer_type'              => 'required|in:particular,empresa',
            'payment_type'            => 'required|in:pronto_pagamento,financiamento',
            'estimated_purchase_date' => 'required|in:imediato,1_3_meses,3_6_meses,pesquisar',
            'data_processing_consent' => 'accepted',
            'newsletter_consent'      => 'nullable|boolean',
            'angariador'              => 'nullable|string|max:100',
            'ad_option'               => 'nullable|in:sim,nao_sei,nao_nao',
            'ad_links'                => 'nullable|required_if:ad_option,sim|string|max:5000',
            'retoma_option'           => 'nullable|in:sim,nao',
            'retoma_brand'            => 'nullable|required_if:retoma_option,sim|string|max:100',
            'retoma_model'            => 'nullable|required_if:retoma_option,sim|string|max:100',
            'retoma_year'             => 'nullable|required_if:retoma_option,sim|integer|min:1950|max:' . (date('Y') + 1),
            'retoma_km'               => 'nullable|required_if:retoma_option,sim|integer|min:0|max:2000000',
            'retoma_fuel'             => 'nullable|required_if:retoma_option,sim|string|max:50',
            'retoma_info'             => 'nullable|string|max:2000',
            'retoma_photos'           => 'nullable|array|max:10',
            'retoma_photos.*'         => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            // Preferências da viatura (ad_option = nao_sei)
            'brand'                   => 'nullable|string|max:100',
            'model'                   => 'nullable|string|max:100',
            'submodel'                => 'nullable|string|max:100',
            'fuel'                    => 'nullable|string|max:50',
            'year_min'                => 'nullable|integer|min:1950|max:' . (date('Y') + 1),
            'km_max'                  => ['nullable', 'regex:/^\+?[0-9]{1,7}$/'],
            'color'                   => 'nullable|string|max:100',
            'budget'                  => 'nullable|string|max:50',
            'gearbox'                 => 'nullable|in:indiferente,automatica,manual',
            'extras'                  => 'nullable|string|max:2000',
        ]);

        // Oportunidade de Importação de origem (validada à parte: só existe quando o pedido vem de uma oportunidade).
        $dealInput = $request->validate([
            'import_deal' => 'nullable|string|max:255',
            'origin_channel' => 'nullable|in:instagram,facebook,whatsapp,organica,direto,angariador,outras',
        ]);

        // Só os campos validados e da lista abaixo chegam ao FormProposal: nada
        // de $request->all() (created_by, proposal_id, origin, status... não
        // podem vir do pedido; client_id, status, version e angariador_code são
        // definidos mais abaixo pelo servidor).
        $formPropposalData = collect($validated)->only([
            'name', 'phone', 'email', 'source', 'message', 'buyer_type', 'payment_type',
            'estimated_purchase_date', 'ad_option', 'ad_links',
            'brand', 'model', 'submodel', 'fuel', 'year_min', 'km_max', 'color', 'budget', 'gearbox', 'extras',
            'retoma_option', 'retoma_brand', 'retoma_model', 'retoma_year', 'retoma_km', 'retoma_fuel', 'retoma_info',
        ])->all();

        // Fotos da retoma são processadas à parte e substituídas por um array
        // de caminhos guardados (o array de UploadedFile não pode ir para o
        // FormProposal::create() diretamente).
        $retomaPhotoPaths = [];
        if ($request->hasFile('retoma_photos')) {
            $ref = 'RTM-' . strtoupper(substr(md5(microtime()), 0, 6));
            foreach ($request->file('retoma_photos') as $photo) {
                if (!$photo || !$photo->isValid()) {
                    continue;
                }
                try {
                    $retomaPhotoPaths[] = PrivateFiles::guardar($photo, 'retoma/' . $ref);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
        $formPropposalData['retoma_photos'] = $retomaPhotoPaths;

        $angariadorOwner = !empty($validated['angariador'])
            ? User::where('referral_code', $validated['angariador'])->first()
            : null;
        $deal = !empty($dealInput['import_deal']) ? \App\Models\ImportDeal::where('slug', $dealInput['import_deal'])->first() : null;

        // Lógica partilhada com a API de parceiros (App\Services\ImportQuoteSubmission).
        app(ImportQuoteSubmission::class)->submit(
            $formPropposalData + [
                'data_processing_consent' => $request->boolean('data_processing_consent'),
                'newsletter_consent' => $request->boolean('newsletter_consent'),
            ],
            new ImportQuoteContext(
                partner: $angariadorOwner,
                timelineChannel: 'Formulário preenchido em izzycar.pt.',
                deal: $deal,
                originChannel: $dealInput['origin_channel'] ?? null,
                retomaPhotoPaths: $retomaPhotoPaths,
            ),
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pedido enviado com sucesso!'
        ]);
    }

    public function getImportPage()
    {
        // Obtém a página de importação
        // Verifica se a página existe e carrega os conteúdos
        // Se não existir, retorna um erro 404

        $brands = Brand::with(['models' => function ($query) {
            $query->orderBy('name');
        }])->get();
        $data = Page::where('slug', 'importacoes')
            ->with('contents')
            ->firstOrFail();



        $data->process_import = $data->contents->mapWithKeys(function ($content) {
            //verifica se o campo é enum  e se for obtem o page com os valores do campo que será um array
            if ($content->field_name == 'process_import') {
                $content->field_name = 'process_import';

                $pageController = new PageController();
                $contentEnum = $pageController->getEnumValues($content->field_value);

                return [$content->field_name => $contentEnum];
            }
            return [$content->field_name => $content->field_value];
        });



        $why_import = $data->contents->mapWithKeys(function ($content) {
            //verifica se o campo é enum  e se for obtem o page com os valores do campo que será um array
            if ($content->field_name == 'why_import') {
                $content->field_name = 'enum_why_import';

                $pageController = new PageController();
                $contentEnum = $pageController->getEnumValues($content->field_value);

                return [$content->field_name => $contentEnum];
            }
            return [];
        });

        $faq = $data->contents->mapWithKeys(function ($content) {
            //verifica se o campo é enum  e se for obtem o page com os valores do campo que será um array
            if ($content->field_name == 'enum_faq') {
                $content->field_name = 'enum';

                $pageController = new PageController();
                $contentEnum = $pageController->getEnumValues($content->field_value);

                return [$content->field_name => $contentEnum];
            }
            return [];
        });

        $items = $faq['enum'] ?? [];
        usort($items, function ($a, $b) {
            return (int)$a['order'] <=> (int)$b['order'];
        });

        $faq['enum'] = $items;



        // $data_custos = Page::where('slug', 'custos-do-processo-de-importacao')
        //     ->with('contents')
        //     ->firstOrFail();

        // $data_custos->contents = $data_custos->contents->mapWithKeys(function ($content) {
        //     //verifica se o campo é enum  e se for obtem o page com os valores do campo que será um array
        //     if ($content->field_name == 'enum_custos_importação') {
        //         $content->field_name = 'enum';

        //         $pageController = new PageController();
        //         $contentEnum = $pageController->getEnumValues($content->field_value);

        //         return [$content->field_name => $contentEnum];
        //     }
        //     return [$content->field_name => $content->field_value];
        // });



        $data_custos = $data->contents->mapWithKeys(function ($content) {
            //verifica se o campo é enum  e se for obtem o page com os valores do campo que será um array
            if ($content->field_name == 'import_cost') {
                $content->field_name = 'enum';

                $pageController = new PageController();
                $contentEnum = $pageController->getEnumValues($content->field_value);

                return [$content->field_name => $contentEnum];
            }
            return [];
        });


        return view('frontend.import', compact('data', 'data_custos', 'faq', 'why_import', 'brands'));
    }
}
