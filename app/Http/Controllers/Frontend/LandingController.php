<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\Landings;
use Illuminate\Support\Str;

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
        // URL com maiúsculas ou acentos (/marca/BMW) → 301 para o slug canónico, só se a marca existir.
        $slug = Str::slug($marca);
        if ($slug !== $marca) {
            abort_if($slug === '' || $landings->brand($slug) === null, 404);

            return redirect()->route('frontend.landing.brand', $slug, 301);
        }
        $brand = $landings->brand($marca);
        abort_if($brand === null, 404);

        return view('frontend.landings.brand', compact('brand'));
    }
}
