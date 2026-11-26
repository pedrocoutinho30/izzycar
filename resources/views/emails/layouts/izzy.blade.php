{{--
    Layout base dos emails para clientes (identidade do site público: public/css/izzy.css).
    HTML de email: tabelas, estilos inline, 600 px, sem webfonts (Montserrat só se instalada; cai para Segoe UI/Arial),
    tema claro forçado, imagens com URL absoluta. Accent bronze #92642D (AA sobre branco), texto #111, apoio #5f5f5f.

    Secções:
      title        (obrigatória) <title> e, por omissão, o h1
      preheader    texto de pré-visualização (opcional)
      eyebrow      linha pequena acima do título (opcional)
      heading      h1 (por omissão = title)
      subtitle     linha sob o título (opcional)
      content      corpo
      tagline      linha de marca no rodapé (omissão: "Izzycar — Importação de Automóveis")
      footer_note  aviso final (ex.: "Este é um email automático…", cancelar subscrição)
    Componentes: emails/partials/{button,rows,card,step,section-title}.
--}}
@php
    try {
        $__izs = \App\Models\Setting::cached();
    } catch (\Throwable $e) {
        $__izs = collect();
    }
    $__izv = fn (string $label, $default = '') => ($__izs->firstWhere('label', $label)?->value) ?: $default;

    // URL pública absoluta e fixa, como nos emails anteriores (o APP_URL em local/staging pode ser um túnel).
    $izBase = 'https://izzycar.pt';

    // Logótipo: o da definição `logo` se for PNG/JPG (webp não funciona no Outlook); senão o ficheiro habitual.
    $__logo = (string) $__izv('logo');
    $izLogo = $izBase.'/storage/'.(preg_match('/\.(png|jpe?g)$/i', $__logo) ? ltrim($__logo, '/') : 'settings/logo.png');

    $izPhone = $__izv('phone');
    $izMail = $__izv('email', 'geral@izzycar.pt');
    $izAddress = $__izv('address');
    $__wa = preg_replace('/\D+/', '', (string) $izPhone);
    $izSocials = array_filter([
        'Facebook' => $__izv('facebook', 'https://www.facebook.com/profile.php?id=61572831810539'),
        'Instagram' => $__izv('insta', 'https://www.instagram.com/izzycarpt/'),
        'WhatsApp' => $__wa ? 'https://wa.me/'.$__wa : null,
    ]);

    $__body = "'Segoe UI', Arial, Helvetica, sans-serif";
    $__title = "'Montserrat', 'Segoe UI', Arial, Helvetica, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('title')</title>
    <!--[if mso]>
    <noscript><xml><o:OfficeDocumentSettings><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript>
    <![endif]-->
    <style>
        body, table, td, p, a, li { font-family: {!! $__body !!}; }
        h1, h2, h3 { font-family: {!! $__title !!}; }
        body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table { border-collapse: separate; border-spacing: 0; mso-table-lspace: 0; mso-table-rspace: 0; }
        img { border: 0; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        a { color: #92642D; }
        @media only screen and (max-width: 620px) {
            .em-outer { padding: 0 !important; }
            .em-card { border-radius: 0 !important; border-left: 0 !important; border-right: 0 !important; }
            .em-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .em-h1 { font-size: 24px !important; }
            .em-stack { display: block !important; width: 100% !important; box-sizing: border-box !important; }
            .em-gap { display: none !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#faf8f5;color:#111111;">
@hasSection('preheader')
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#faf8f5;">@yield('preheader')&#8199;&zwnj;&#8199;&zwnj;&#8199;&zwnj;</div>
@endif
<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" bgcolor="#faf8f5" style="background-color:#faf8f5;">
<tr><td align="center" class="em-outer" style="padding:32px 16px;">

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="600" class="em-card" bgcolor="#ffffff" style="width:100%;max-width:600px;background-color:#ffffff;border:1px solid #e8e4dd;border-radius:8px;">

        {{-- Cabeçalho: logótipo sobre branco, filete bronze --}}
        <tr>
            <td align="center" bgcolor="#ffffff" style="padding:28px 40px 20px;border-top:4px solid #92642D;border-radius:8px 8px 0 0;" class="em-pad">
                <a href="{{ $izBase }}" style="text-decoration:none;"><img src="{{ $izLogo }}" alt="Izzycar" width="120" style="display:block;width:120px;max-width:120px;height:auto;margin:0 auto;"></a>
            </td>
        </tr>

        {{-- Título --}}
        <tr>
            <td class="em-pad" style="padding:8px 40px 0;font-family:{!! $__body !!};">
                @if(trim($__env->yieldContent('eyebrow')) !== '')
                <p style="margin:0 0 8px;font-size:12px;line-height:1.4;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:#92642D;">@yield('eyebrow')</p>
                @endif
                <h1 class="em-h1" style="margin:0;font-family:{!! $__title !!};font-size:28px;line-height:1.2;font-weight:700;color:#111111;">@hasSection('heading')@yield('heading')@else @yield('title')@endif</h1>
                @hasSection('subtitle')
                <p style="margin:10px 0 0;font-size:16px;line-height:1.6;color:#5f5f5f;">@yield('subtitle')</p>
                @endif
            </td>
        </tr>

        {{-- Corpo --}}
        <tr>
            <td class="em-pad" style="padding:24px 40px 36px;font-family:{!! $__body !!};font-size:16px;line-height:1.65;color:#333333;">
                @yield('content')
            </td>
        </tr>

        {{-- Rodapé: contactos e redes sociais (definições do site) --}}
        <tr>
            <td class="em-pad" bgcolor="#111111" align="center" style="background-color:#111111;padding:28px 40px;border-radius:0 0 8px 8px;font-family:{!! $__body !!};">
                <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#bdb6aa;">@hasSection('tagline')@yield('tagline')@else Izzycar — Importação de Automóveis @endif</p>
                <p style="margin:0 0 6px;font-size:14px;line-height:1.8;color:#bdb6aa;">
                    @if($izPhone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $izPhone) }}" style="color:#ffffff;text-decoration:underline;">{{ $izPhone }}</a> &nbsp;·&nbsp; @endif
                    <a href="mailto:{{ $izMail }}" style="color:#ffffff;text-decoration:underline;">{{ $izMail }}</a> &nbsp;·&nbsp;
                    <a href="{{ $izBase }}" style="color:#ffffff;text-decoration:underline;">{{ preg_replace('#^https?://#', '', $izBase) }}</a>
                </p>
                @if($izAddress)
                <p style="margin:0 0 6px;font-size:13px;line-height:1.6;color:#bdb6aa;">{{ $izAddress }}</p>
                @endif
                @if(count($izSocials))
                <p style="margin:12px 0 0;font-size:14px;line-height:1.8;color:#bdb6aa;">
                    @foreach($izSocials as $__name => $__href)<a href="{{ $__href }}" style="color:#ffffff;text-decoration:underline;">{{ $__name }}</a>@if(! $loop->last) &nbsp;·&nbsp; @endif @endforeach
                </p>
                @endif
                @hasSection('footer_note')
                <p style="margin:18px 0 0;padding-top:16px;border-top:1px solid #3a3a3a;font-size:12px;line-height:1.7;color:#bdb6aa;">@yield('footer_note')</p>
                @endif
                <p style="margin:14px 0 0;font-size:12px;line-height:1.6;color:#bdb6aa;">&copy; {{ date('Y') }} Izzycar</p>
            </td>
        </tr>
    </table>

</td></tr>
</table>
</body>
</html>
