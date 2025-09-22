<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Entrada Digital</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Arial', sans-serif;
      background: #f9f9f9;
    }
    .page-container {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
      box-sizing: border-box;
    }
    .ticket {
      background: #fff;
      border: 2px solid #c2c2c2;
      border-left: 6px solid #7f3fd2;
      border-radius: 12px;
      width: 100%;
      max-width: 600px;
      padding: 20px;
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
      box-sizing: border-box;
    }
    .ticket-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid #eee;
      padding-bottom: 15px;
      margin-bottom: 15px;
    }
    .ticket-title {
      color: #7f3fd2;
      font-size: 20px;
      font-weight: bold;
    }
    .ticket-event {
      font-size: 18px;
      color: #4b5563;
      font-weight: bold;
      letter-spacing: 2px;
    }
    .ticket-body {
      margin-top: 10px;
    }
    .ticket-info {
      font-size: 14px;
      line-height: 1.8; /* Aumentado para más espacio */
    }
    .ticket-info strong {
        color: #333;
    }
    .qr-container {
      margin-top: 20px;
      text-align: center; /* Centrado de QR */
    }
    .qr-container img {
      width: 100%;
      max-width: 180px; /* El QR no se estirará más de esto */
      height: auto;
      border: 3px solid #7f3fd2;
      border-radius: 8px;
      background: #fff;
      padding: 4px;
    }
    .ticket-footer {
      margin-top: 20px;
      font-size: 12px;
      text-align: center;
      color: #888;
    }
    .btn-purple {
      display: block; /* Ocupa todo el ancho */
      width: 100%;
      max-width: 280px; /* Ancho máximo del botón */
      margin: 25px auto 0 auto; /* Centrado y con margen superior */
      padding: 12px 16px;
      background: #7f3fd2;
      color: #fff;
      border-radius: 6px;
      text-decoration: none;
      text-align: center;
      font-weight: bold;
      box-sizing: border-box;
    }

    /* --- ESTILOS PARA MÓVILES --- */
    @media (max-width: 480px) {
      .page-container {
        padding: 10px; /* Menos padding en pantallas pequeñas */
      }
      .ticket-header {
        flex-direction: column; /* Apila el header */
        align-items: center;   /* Centra los items */
        gap: 8px; /* Espacio entre título y código */
      }
      .ticket-title {
        font-size: 22px; /* Título más grande */
      }
      .ticket-event {
        font-size: 16px;
      }
      .ticket-info {
        font-size: 15px; /* Texto de info un poco más grande */
      }
      .qr-container img {
        max-width: 160px; /* QR un poco más pequeño */
      }
    }
  </style>
</head>
<body>
  <div class="page-container">
    <div class="ticket">
      <div class="ticket-header">
        <div class="ticket-title">Tickets Pro</div>
        <div class="ticket-event">#{{ $ticket->short_code }}</div>
      </div>
      <div class="ticket-body">
        <div class="ticket-info">
          <strong>Evento:</strong> {{ $ticket->order->event->nombre }}<br />
          <strong>Tipo:</strong> {{ $ticket->ticket_type }}<br />
          <strong>Fecha:</strong>
            {{ \Carbon\Carbon::parse($ticket->order->event->fecha)->format('d/m/Y H:i') }}<br />
          <strong>Lugar:</strong> {{ $ticket->order->event->ubicacion }}<br />
          <strong>Comprador:</strong> {{ $ticket->order->buyer_full_name }}
        </div>
        <div class="qr-container">
          <img src="{{ route('ticket.qr', $ticket->id) }}" alt="QR Code" />
        </div>
        <a href="{{ route('ticket.descargar', $ticket->id) }}" class="btn-purple">
          Descargar entrada (PDF)
        </a>
        <div class="ticket-footer">
          Presenta esta entrada en la puerta del evento.<br />
          No es necesario imprimirla.
        </div>
      </div>
    </div>
  </div>
</body>
</html>
