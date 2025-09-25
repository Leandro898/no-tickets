<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title>¡Gracias por tu compra!</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    /* Estilos en línea para compatibilidad con clientes de correo */
    body {
      margin: 0;
      padding: 0;
      background: #f5f0ff;
      font-family: Arial, sans-serif;
      color: #333;
    }

    .container {
      max-width: 600px;
      margin: 0 auto;
      padding: 20px;
      text-align: center;
    }

    .header {
      background: #7f3fd2;
      padding: 15px;
      text-align: center;
      border-radius: 8px 8px 0 0;
    }

    .main-box {
      background: #ffffff;
      border-radius: 8px;
      border: 1px solid #e0dbf5;
      overflow: hidden;
    }

    .event-image {
      display: block;
      width: 100%;
      max-width: 160px;
      height: auto;
      border-radius: 4px;
      margin: 0 auto;
    }

    .ticket-box {
      background: #ffffff;
      border-radius: 8px;
      margin: 20px 0;
    }

    .ticket-qr {
      display: block;
      width: 100%;
      max-width: 450px;
      height: auto;
      margin: 0 auto;
    }

    .validation-code {
      font-size: 1.5em;
      font-weight: bold;
      letter-spacing: 2px;
      text-align: center;
      color: #555;
      margin-top: 10px;
    }

    .details-table {
      width: 100%;
      max-width: 400px;
      margin: 0 auto;
      padding: 0 20px;
    }

    .button {
      display: inline-block;
      padding: 12px 24px;
      background: #1dd570;
      color: #fff;
      text-decoration: none;
      font-weight: bold;
      border-radius: 6px;
      font-size: 14px;
    }

    .footer {
      text-align: center;
      font-size: 12px;
      color: #777;
      padding: 0 20px;
      margin-top: 20px;
    }
  </style>
</head>

<body style="margin:0;padding:0;background:#f5f0ff;font-family:Arial,sans-serif;color:#333;">
  <div class="container">

    {{-- HEADER --}}
    <div class="header">
      <span style="font-size:24px;font-weight:bold;color:#ffffff;line-height:1.2;">
        {{ config('app.name') }}
      </span>
    </div>

    {{-- CUADRO PRINCIPAL --}}
    <div class="main-box">

      {{-- IMAGEN DEL EVENTO --}}
      <div style="text-align:center;padding:20px 20px 0;">
        <img src="{{ url('storage/' . $order->event->imagen) }}"
          alt="Poster {{ $order->event->nombre }}"
          class="event-image" />
      </div>

      {{-- TÍTULO CON ESPACIO --}}
      <div style="text-align:center; padding: 0 20px; margin-top:30px; margin-bottom: 20px;">
        <h1 style="margin:0;font-size:22px;color:#7f3fd2;">
          ¡Tu entrada está lista!
        </h1>
      </div>

      {{-- CÓDIGO QR Y TEXTO --}}
      @foreach($tickets as $ticket)
      <div class="ticket-box">
        <h3 style="margin:0; font-size:16px; color:#7f3fd2; text-align:center; margin-bottom: 20px;">Tu eTicket QR</h3>
        <img src="{{ $ticket['qr_url'] }}"
          alt="Código QR de la entrada"
          class="ticket-qr">

        {{-- ✅ CAMBIO CLAVE: Muestra el código de validación alfanumérico debajo del QR --}}
        <p class="validation-code">
          Código: {{ $ticket['unique_code'] }}
        </p>
      </div>
      @endforeach

      {{-- DETALLES DEL PEDIDO --}}
      <table cellpadding="0" cellspacing="0" border="0" class="details-table">
        <tr>
          <td style="font-size:14px;color:#555;line-height:1.6; padding:0; text-align:left;">
            <h3 style="margin-top:0;margin-bottom:16px;font-size:18px;color:#7f3fd2; text-align:center;">
              Detalles de tu pedido
            </h3>
            <ul style="list-style:none;padding:0;margin:0 0 20px 0;font-size:14px;line-height:1.6;color:#555;">
              <li>• <strong>Evento:</strong> {{ $order->event->nombre }}</li>
              <li>• <strong>Fecha:</strong> {{ \Carbon\Carbon::parse($order->event->fecha)->format('d/m/Y H:i') }}</li>
              <li>• <strong>Total pagado:</strong> {{ number_format($order->total_amount, 2, ',', '.') }} ARS</li>
            </ul>
            <div style="text-align:center;">
              <a href="{{ route('mis-entradas') }}"
                class="button"
                target="_blank">
                Ver mis entradas
              </a>
            </div>
          </td>
        </tr>
      </table>

      {{-- CONSEJOS --}}
      <div style="background:#ffffff;border-radius:8px;border:1px solid #e0dbf5;padding:20px;margin-top:20px;text-align:left;">
        <h3 style="margin-top:0;margin-bottom:12px;font-size:16px;color:#7f3fd2;">Algunos consejos</h3>
        <ul style="font-size:14px;color:#555;line-height:1.6;margin:0 0 0 20px;padding:0;">
          <li style="margin-bottom:8px;">Presenta tu eTicket desde tu celular en la entrada.</li>
          <li style="margin-bottom:8px;">Puedes ver tus compras en cualquier momento en nuestra web.</li>
          <li style="margin-bottom:8px;">Mantén tus QR a mano y con buena iluminación.</li>
        </ul>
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
  </div>
</body>

</html>