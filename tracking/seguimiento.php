<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Visitantes</title>

    <style>
        body {
            max-width: 800px;
            margin: 50px auto;
            padding: 0 20px;
            font-family: Arial, sans-serif;
            color: #25312b;
            background: #f5f7f6;
        }

        .aviso {
            padding: 20px;
            margin: 24px 0;
            border-radius: 8px;
            background: #e8f1ec;
        }

        a {
            color: #26734d;
        }
    </style>
</head>
<body>
    <h1>Seguimiento de Visitantes</h1>

    <div class="aviso">
        <p id="estado">Registrando esta visita...</p>
        <p>
            Esta página guarda datos básicos de la visita para la práctica:
            identificador del proyecto, IP local, navegador, sistema
            operativo, fecha y página.
        </p>
        <p>Los registros se guardan en un archivo JSON local.</p>
    </div>

    <p>
        <a href="index.php">Ir al visor de visitantes</a>
    </p>

    <script>
        fetch('registrar.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                pagina: window.location.pathname
            })
        })
        .then(respuesta => respuesta.json())
        .then(resultado => {
            document.getElementById('estado').textContent =
                resultado.ok
                    ? 'La visita quedó registrada.'
                    : 'No se pudo registrar la visita.';
        })
        .catch(() => {
            document.getElementById('estado').textContent =
                'No se pudo conectar con el registro.';
        });
    </script>
</body>
</html>