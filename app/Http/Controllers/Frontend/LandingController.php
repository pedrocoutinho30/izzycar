<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\Landings;

/**
 * Páginas de aterragem de SEO (fase B): por país de origem e por marca. Só lê a configuração e o stock
 * (App\Support\Landings); com config('seo_landings.enabled') desligado responde 404.
 */
class LandingController extends Controller
{
    public function origin(string $origem, Landings $landings)
    {
        abort_unless($landings->enabled(), 404);
        $origin = $landings->origin($origem);
        abort_if($origin === null, 404);

        return view('frontend.landings.origin', compact('origin'));
    }

    public function brand(string $marca, Landings $landings)
    {
        abort_unless($landings->enabled(), 404);
        $brand = $landings->brand($marca);
        abort_if($brand === null, 404);

        return view('frontend.landings.brand', compact('brand'));
    }
}
