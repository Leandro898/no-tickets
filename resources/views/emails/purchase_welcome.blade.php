<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title>¡Te damos la Bienvenida a Tickets Pro!</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body style="margin:0;padding:0;background:#f5f0ff;font-family:Arial,sans-serif;color:#333;">
  <div style="max-width:600px;margin:0 auto;padding:20px;text-align:center;">

    {{-- HEADER --}}
    <div style="background:#7f3fd2;padding:15px;text-align:center;border-radius:8px 8px 0 0;">
      <span style="font-size:24px;font-weight:bold;color:#ffffff;line-height:1.2;">
        {{ config('app.name') }}
      </span>
    </div>

    {{-- CUADRO PRINCIPAL --}}
    <div style="background:#ffffff;border-radius:8px;border:1px solid #e0dbf5;overflow:hidden;padding:20px;">
      <h1 style="margin:0;font-size:22px;color:#7f3fd2; text-align:center;">
        ¡Hola, {{ $order->buyer_full_name }}!
      </h1>
      <p style="font-size:16px;line-height:1.6;color:#555; text-align:center;">
        ¡Gracias por tu compra en **{{ config('app.name') }}**! Hemos creado una cuenta para que puedas gestionar tus entradas.
      </p>

      <p style="color:#666;margin:26px 0 16px 0; font-size:14px; text-align:center;">
        Por seguridad, te asignamos una contraseña temporal.<br>Para acceder, es necesario que configures tu propia contraseña:
      </p>
      <a href="{{ $resetUrl }}"
        style="display:inline-block;background:#7f3fd2;color:#fff;font-weight:600;font-size:1.13em;
                      padding:15px 38px;border-radius:9px;text-decoration:none;box-shadow:0 2px 10px rgba(127,63,210,0.1);margin-bottom:34px;">
        Establecer mi contraseña
      </a>

      <hr style="border:none;border-top:1px solid #ede9fe;margin:34px 0 22px 0;">

      <p style="color:#555;font-size:14px;margin-bottom:5px; text-align:center;">
        Adjuntamos las entradas que acabas de comprar como archivos **PDF** en este correo.
      </p>
      <p style="color:#555;font-size:14px;margin:16px 0 0 0; text-align:center;">
        ¡Nos vemos en el evento!
      </p>
      <p style="color:#a3a3a3;font-size:.98em;margin-top:20px; text-align:center;">
        Saludos,<br>
        **El equipo de {{ config('app.name') }}**
      </p>
    </div>

    {{-- FOOTER --}}
    <div style="text-align:center;font-size:12px;color:#777;padding:0 20px; margin-top:20px;">
      <p style="margin:0 0 8px;">
        © Tickets Pro. Todos los derechos reservados.
      </p>
      <p style="margin:0;">
        <a href="{{ url('/') }}" style="color:#7f3fd2;text-decoration:none;margin:0 6px;">Inicio</a>
        ·
        <a href="https://wa.me/5492944900107" target="_blank" rel="noopener noreferrer" style="color:#7f3fd2;text-decoration:none;margin:0 6px;">
          Contacto
        </a>
      </p>
    </div>

  </div>
</body>

</html>