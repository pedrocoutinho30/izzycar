{{-- Partilhado por layouts.iz e frontend.partials.layout. Usa $iz_phone, $iz_email, $iz_address, $iz_fb, $iz_ig do layout. --}}
    <!-- Schema.org — AutoDealer -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "AutoDealer",
        "@@id": "https://izzycar.pt/#autodealer",
        "name": "Izzycar",
        "url": "https://izzycar.pt",
        "logo": {
            "@@type": "ImageObject",
            "url": "https://izzycar.pt/storage/settings/logo_redondo.png",
            "width": 192,
            "height": 192
        },
        "image": "https://izzycar.pt/storage/settings/logo_redondo.png",
        "description": "Izzycar é especialista em importação automóvel chave na mão, venda de carros nacionais e previamente importados preparados para entrega imediata. Ajudamos clientes a trazer carros da Alemanha e outros países para Portugal, cuidando de todo o processo de importação, inspeção e registo.",
        "telephone": "{{ $iz_phone }}",
        "email": "{{ $iz_email }}",
        "priceRange": "€€",
        "currenciesAccepted": "EUR",
        "paymentAccepted": "Transferência Bancária, Multibanco",
        "areaServed": {
            "@@type": "Country",
            "name": "Portugal"
        },
        "address": {
            "@@type": "PostalAddress",
            "addressCountry": "PT"@if($iz_address),
            "streetAddress": "{{ $iz_address }}"@endif
        },
        "hasOfferCatalog": {
            "@@type": "OfferCatalog",
            "name": "Serviços Izzycar",
            "itemListElement": [
                {
                    "@@type": "Offer",
                    "itemOffered": {
                        "@@type": "Service",
                        "name": "Importação de carros da Alemanha",
                        "description": "Serviço completo de importação de veículos da Alemanha, incluindo transporte, inspeção e registo em Portugal.",
                        "url": "https://izzycar.pt/importacao"
                    }
                },
                {
                    "@@type": "Offer",
                    "itemOffered": {
                        "@@type": "Service",
                        "name": "Importação de carros da Europa",
                        "description": "Serviço de importação automóvel de qualquer país da União Europeia, com acompanhamento total do processo.",
                        "url": "https://izzycar.pt/importacao"
                    }
                },
                {
                    "@@type": "Offer",
                    "itemOffered": {
                        "@@type": "Service",
                        "name": "Legalização automóvel",
                        "description": "Serviço completo de legalização de veículos importados em Portugal, incluindo ISV, IPO e matrícula.",
                        "url": "https://izzycar.pt/legalizacao"
                    }
                },
                {
                    "@@type": "Offer",
                    "itemOffered": {
                        "@@type": "Service",
                        "name": "Venda de carros em consignação",
                        "description": "Gerimos a venda do seu carro em consignação, cuidando de todo o processo.",
                        "url": "https://izzycar.pt/consignacao"
                    }
                },
                {
                    "@@type": "Offer",
                    "itemOffered": {
                        "@@type": "Service",
                        "name": "Simulador de custos de importação",
                        "description": "Calcule gratuitamente os custos de importar o seu carro para Portugal, incluindo ISV e todos os encargos.",
                        "url": "https://izzycar.pt/simulador-custos"
                    }
                }
            ]
        },
        "sameAs": [
            "{{ $iz_fb }}",
            "{{ $iz_ig }}"
        ]
    }
    </script>
