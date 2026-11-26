{{-- Dados estruturados (JSON-LD). data: um bloco, uma lista de blocos ou null (não imprime nada); pretty: JSON indentado.
     O JSON sai de App\Support\StructuredData::json (com <, > e & escapados), por isso pode ir sem escape de HTML. --}}
@props(['data' => null, 'pretty' => false])
@foreach(\App\Support\StructuredData::blocks($data) as $ldBlock)
<script type="application/ld+json">{!! \App\Support\StructuredData::json($ldBlock, (bool) $pretty) !!}</script>
@endforeach
