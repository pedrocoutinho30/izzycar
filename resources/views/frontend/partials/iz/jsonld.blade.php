{{-- Incluído pelo layouts.iz: a empresa (AutoDealer, @id https://izzycar.pt/#autodealer, referida pelas outras páginas) e o
     site (WebSite). Construídos por App\Support\StructuredData com os contactos e as redes das definições (os do rodapé). --}}
    <!-- Schema.org — AutoDealer -->
    <x-iz.jsonld :data="App\Support\StructuredData::organization()" pretty />
    <x-iz.jsonld :data="App\Support\StructuredData::webSite()" />
