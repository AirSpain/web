@php
    // Variables del tema definidas en config/mail-theme.php
    extract(config('mail-theme'));
@endphp
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
</head>
<body style="display: flex; justify-content: center; align-items: center; height: 100vh" >
    <table role="presentation" width="576" cellpadding="0" cellspacing="0" border="0"
       style="width:100%; max-width:576px; background-color:#ffffff; border-radius:16px; overflow:hidden;">

    <!-- Cabecera -->
    <tr>
        <td align="center" bgcolor="{{ $primary }}" style="background-color:{{ $primary }}; padding:32px;">
            <div style="font-size:36px; line-height:44px; margin:0 0 12px 0;">✉️</div>
            <h1 style="margin:0; font-family:{!! $font !!}; font-size:24px; line-height:32px; font-weight:700; color:{{ $primaryText }};">
                {{ $app }}
            </h1>
            <p style="margin:8px 0 0 0; font-family:{!! $font !!}; font-size:14px; line-height:20px; color:{{ $headerSub }};">
                {{ __('Verificación de cuenta') }}
            </p>
        </td>
    </tr>

    <!-- Contenido -->
    <tr>
        <td style="padding:40px;">

            <h2 style="margin:0 0 20px 0; font-family:{!! $font !!}; font-size:24px; line-height:32px; font-weight:700; color:{{ $title }};">
                {{ __('Verifiy your email') }}
            </h2>

            <p style="margin:0 0 16px 0; font-family:{!! $font !!}; font-size:16px; line-height:28px; color:{{ $text }};">
                {{ __('Hi') }} <strong>{{ $user }}</strong>,
            </p>

            <p style="margin:0 0 32px 0; font-family:{!! $font !!}; font-size:16px; line-height:28px; color:{{ $muted }};">
                {{ __('plase confirm your email message') }}
            </p>

            <!-- Botón (compatible con Outlook) -->
            <table role="presentation" align="center" cellpadding="0" cellspacing="0" border="0" style="margin:0 auto 32px auto;">
                <tr>
                    <td align="center" bgcolor="{{ $primary }}" style="background-color:{{ $primary }}; border-radius:8px;">
                        <a href="{{ $verificationUrl }}" target="_blank"
                           style="display:inline-block; padding:16px 32px; font-family:{!! $font !!}; font-size:14px; line-height:20px; font-weight:600; color:{{ $primaryText }}; text-decoration:none; border-radius:8px;">
                            {{ __('Verify link') }}
                        </a>
                    </td>
                </tr>
            </table>

            <!-- Aviso -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 32px 0;">
                <tr>
                    <td bgcolor="{{ $noticeBg }}"
                        style="background-color:{{ $noticeBg }}; border:1px solid {{ $noticeBorder }}; border-radius:8px; padding:16px;">
                        <p style="margin:0; font-family:{!! $font !!}; font-size:14px; line-height:24px; color:{{ $noticeText }};">
                            {{ __('Only one use link disclaimer') }}
                        </p>
                    </td>
                </tr>
            </table>

            <!-- Enlace alternativo -->
            <p style="margin:0 0 12px 0; font-family:{!! $font !!}; font-size:14px; line-height:24px; color:{{ $muted }};">
                {{ __('Button not working question') }}
            </p>

            <p style="margin:0; font-family:{!! $font !!}; font-size:14px; line-height:22px; word-break:break-all;">
                <a href="{{ $verificationUrl }}" target="_blank" style="color:{{ $primary }}; text-decoration:underline; word-break:break-all;">
                    {{ $verificationUrl }}
                </a>
            </p>

            <!-- Separador -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:32px 0;">
                <tr>
                    <td height="1" style="height:1px; line-height:1px; font-size:1px; background-color:{{ $line }};">&nbsp;</td>
                </tr>
            </table>

            <p style="margin:0; font-family:{!! $font !!}; font-size:14px; line-height:24px; color:{{ $muted }};">
                {{ __('Ignore email disclaimer') }}
            </p>

        </td>
    </tr>

    <!-- Pie -->
    <tr>
        <td align="center" bgcolor="{{ $footerBg }}" style="background-color:{{ $footerBg }}; padding:24px 32px;">
            <p style="margin:0; font-family:{!! $font !!}; font-size:12px; line-height:24px; color:{{ $faint }};">
                {{ __('Copyright disclaimer', ['year' => date('Y'), 'app' => $app]) }}
            </p>
            <p style="margin:4px 0 0 0; font-family:{!! $font !!}; font-size:12px; line-height:20px; color:{{ $faint }};">
                {{ __('Feel free to reply to this email if you have any issue with the verification') }}
            </p>
        </td>
    </tr>
    </table>
</body>
