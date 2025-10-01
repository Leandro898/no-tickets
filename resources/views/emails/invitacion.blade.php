<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Invitación para {{ $invitacion->evento->nombre }}!</title>
    <style type="text/css">
        /* Reset básico y compatibilidad de Outlook */
        body {
            margin: 0;
            padding: 0;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }

        table {
            border-collapse: collapse;
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        img {
            border: 0;
            height: auto;
            line-height: 100%;
            outline: none;
            text-decoration: none;
            -ms-interpolation-mode: bicubic;
        }

        p,
        h1,
        h2,
        h3,
        h4 {
            margin: 0;
            padding: 0;
            display: block;
        }

        /* Fixes de iOS/Gmail para enlaces */
        a[x-apple-data-detectors] {
            color: inherit !important;
            text-decoration: none !important;
            font-size: inherit !important;
            font-family: inherit !important;
            font-weight: inherit !important;
            line-height: inherit !important;
        }
    </style>
</head>

<body style="margin:0;padding:0;background:#f5f0ff;font-family:Arial,sans-serif;color:#333;line-height:1.6;">

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; background-color:#f5f0ff;">
        <tr>
            <td align="center" style="padding:20px;">
                <div style="max-width:600px;margin:0 auto;text-align:center;">

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; background:#7f3fd2; border-radius:8px 8px 0 0;">
                        <tr>
                            <td align="center" style="padding:15px;">
                                <span style="font-size:24px;font-weight:bold;color:#ffffff;line-height:1.2;">
                                    {{ config('app.name') }}
                                </span>
                            </td>
                        </tr>
                    </table>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; background:#ffffff; border-radius:0 0 8px 8px; border:1px solid #e0dbf5; border-top:none; margin-bottom:20px;">
                        <tr>
                            <td style="padding:20px; text-align:center;">

                                <h3 style="margin:0 0 16px;font-size:18px;color:#7f3fd2;font-weight:bold;">
                                    ¡Hola, {{ $invitacion->buyer_name }}!
                                </h3>

                                <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#555;">
                                    Has sido registrado como **invitado** para el evento: **{{ $invitacion->evento->nombre }}**.
                                </p>

                                <div style="text-align:center;">
                                    <img src="{{ $message->embed(storage_path('app/public/' . $invitacion->qr_path)) }}"
                                        alt="Código QR de la invitación"
                                        width="250" height="250"
                                        style="display: block; width: 250px; height: 250px; max-width: 100%; margin: 0 auto; margin-bottom: 24px;" />
                                </div>

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; max-width:400px; margin:0 auto 24px; font-size:14px; line-height:1.6; color:#555; text-align:left;">
                                    <tr>
                                        <td width="100" style="padding:4px 0; vertical-align:top;">• <strong>Evento:</strong></td>
                                        <td style="padding:4px 0; vertical-align:top;">{{ $invitacion->evento->nombre }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:4px 0; vertical-align:top;">• <strong>Fecha:</strong></td>
                                        <td style="padding:4px 0; vertical-align:top;">{{ \Carbon\Carbon::parse($invitacion->evento->fecha)->format('d/m/Y H:i') }}</td>
                                    </tr>
                                    <tr>
                                        <td style="padding:4px 0; vertical-align:top;">• <strong>Ubicación:</strong></td>
                                        <td style="padding:4px 0; vertical-align:top;">{{ $invitacion->evento->direccion }}</td>
                                    </tr>
                                </table>

                                <div style="text-align:center;">
                                    <a href="{{ route('tickets.validate', ['code' => $invitacion->unique_code]) }}"
                                        style="display:inline-block;padding:12px 24px;background:#1dd570;color:#fff;
                                        text-decoration:none;font-weight:bold;border-radius:6px;font-size:14px;mso-padding-alt:0;text-underline:none;"
                                        target="_blank">
                                        <span style="mso-padding-alt:12px 24px;color:#fff;">Ver mi invitación</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    </table>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; background:#ffffff; border-radius:8px; border:1px solid #e0dbf5; margin-bottom:20px;">
                        <tr>
                            <td style="padding:20px; text-align:left;">
                                <h3 style="margin:0 0 12px;font-size:16px;color:#7f3fd2; font-weight:bold;">Algunos consejos</h3>
                                <ul style="font-size:14px;color:#555;line-height:1.6;margin:0;padding-left:20px;">
                                    <li style="margin-bottom:8px;">Presenta el **QR** de la invitación desde tu celular al llegar.</li>
                                    <li style="margin-bottom:8px;">Esta invitación es **personal e intransferible**.</li>
                                    <li>Mantén tu código QR con **buena iluminación** para facilitar el escaneo.</li>
                                </ul>
                            </td>
                        </tr>
                    </table>

                    <div style="text-align:center;font-size:12px;color:#777;padding-bottom:20px;">
                        <p style="margin:0 0 8px;">
                            © {{ date('Y') }} {{ config('app.name') ?? 'Mi App' }}. Todos los derechos reservados.
                        </p>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>

</html>