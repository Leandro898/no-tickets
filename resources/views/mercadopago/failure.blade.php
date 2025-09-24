<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error en el Pago</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            text-align: center;
        }

        .container {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 40px;
            max-width: 500px;
        }

        h1 {
            color: #dc3545;
            margin-bottom: 20px;
        }

        p {
            font-size: 1.1em;
            line-height: 1.6;
        }

        .icon {
            font-size: 3rem;
            color: #dc3545;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="icon">&#10060;</div>
        <h1>¡Ha ocurrido un error con tu pago!</h1>
        <p>No pudimos procesar tu pago en este momento. Por favor, intenta de nuevo o contacta a soporte si el problema persiste.</p>
        <p>Te recomendamos verificar tu información de pago y el estado de tu cuenta.</p>
    </div>
    <a href="{{ url('/') }}">Volver al inicio</a>
</body>

</html>