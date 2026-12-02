<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
</head>
<body style="font-family: Arial, sans-serif; color: #3b2a25;">
    <h2>¡Hola, {{ $evento->nombreCliente }}!</h2>
    <p>Confirmamos tu pedido <strong>#{{ $evento->pedidoId }}</strong> y ya comenzamos a prepararlo.</p>
    <ul>
        @foreach ($evento->productos as $producto)
            <li>{{ $producto['cantidad'] }} x {{ $producto['producto'] }} ({{ $producto['presentacion'] }})</li>
        @endforeach
    </ul>
    <p><strong>Total:</strong> {{ $evento->moneda }} {{ $evento->total }}</p>
    <p><strong>Entrega:</strong> {{ $evento->fechaEntrega }} a las {{ $evento->horaEntrega }}</p>
    <p>Gracias por elegir Dulce Bocado.</p>
</body>
</html>
