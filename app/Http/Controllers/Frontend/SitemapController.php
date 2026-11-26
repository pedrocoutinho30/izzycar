<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Support\Sitemap\SitemapBuilder;

/** Sitemap dinâmico (/sitemap.xml): a lista vem do SitemapBuilder, partilhado com o comando sitemap:generate. */
class SitemapController extends Controller
{
    public function index(SitemapBuilder $builder)
    {
        return response($builder->cached(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
