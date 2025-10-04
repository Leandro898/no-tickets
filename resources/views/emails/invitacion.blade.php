<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>¡Invitación para {{ $invitacion->evento->nombre }}!</title>
    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background-color: #f5f0ff;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
        }

        .header {
            background: #7f3fd2;
            color: #fff;
            padding: 20px;
            border-radius: 12px 12px 0 0;
            font-size: 24px;
            font-weight: bold;
        }

        .card {
            background: #fff;
            border: 1px solid #e0dbf5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            border-radius: 0 0 12px 12px;
            padding: 30px 20px;
        }

        .button {
            display: inline-block;
            background: #1dd570;
            color: #fff;
            text-decoration: none;
            font-weight: bold;
            border-radius: 8px;
            padding: 14px 30px;
            margin-top: 20px;
        }

        .footer {
            font-size: 12px;
            color: #777;
            padding: 15px 0;
        }
    </style>
</head>

<body>
    <div class="container">

        <!-- Encabezado -->
        <div class="header">
            {{ config('app.name') }}
        </div>

        <!-- Contenido principal -->
        <div class="card">
            <h3 style="color:#7f3fd2;margin:0 0 12px;">¡Hola, {{ $invitacion->buyer_name }}!</h3>
            <p style="font-size:15px;color:#555;margin-bottom:24px;">
                Tu invitación para el evento <strong>{{ $invitacion->evento->nombre }}</strong> ya está lista.
            </p>

            <!-- QR -->
            <div style="margin:40px 0;">
                <img src="{{ $message->embedData($qrCodeData, 'qr-code.png', 'image/png') }}"
                    alt="Código QR de tu invitación"
                    width="250" height="250"
                    style="border-radius:6px; display:block; margin:0 auto;" />
            </div>

            <!-- Botón -->
            <a href="{{ route('tickets.validate', ['code' => $invitacion->unique_code]) }}"
                style="display:inline-block;background:#7f3fd2;color:#fff;
              text-decoration:none;font-weight:bold;border-radius:8px;
              padding:14px 30px;margin-top:20px;font-size:15px;"
                target="_blank">
                Ver mi invitación
            </a>
        </div>


        <!-- Footer -->
        <div class="footer">
            © {{ date('Y') }} {{ config('app.name') ?? 'Tickets Pro' }}. Todos los derechos reservados.
        </div>
    </div>
</body>

</html>