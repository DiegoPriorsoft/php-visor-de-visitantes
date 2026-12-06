<?php
$archivoVisitas = __DIR__ . '/data/visitas.json';
$visitas = [];

if (is_file($archivoVisitas)) {
    $contenido = file_get_contents($archivoVisitas);
    $datos = json_decode($contenido, true);

    if (is_array($datos)) {
        $visitas = $datos;
    }
}

function h($valor): string
{
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visor de Visitantes</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
            color: #222;
            background: #f5f7f6;
        }

        h1 {
            margin-bottom: 8px;
        }

        .resumen {
            padding: 16px;
            margin: 20px 0;
            background: #e8f1ec;
            border-radius: 8px;
        }

        .controles {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 20px 0 10px;
        }

        .controles input,
        .controles select,
        .paginacion button {
            padding: 8px;
            border: 1px solid #bbb;
            border-radius: 5px;
        }

        .tabla-contenedor {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        th,
        td {
            padding: 10px;
            border: 1px solid #d5dcd8;
            text-align: left;
        }

        th {
            background: #e8f1ec;
        }

        td:first-child {
            max-width: 220px;
            overflow-wrap: anywhere;
        }

        .boton-cookie,
        .paginacion button,
        .dialogo-cookie button {
            padding: 8px 12px;
            border: 0;
            border-radius: 5px;
            cursor: pointer;
        }

        .boton-cookie,
        .dialogo-cookie button {
            color: #fff;
            background: #26734d;
        }

        .paginacion {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 12px;
        }

        .paginacion button {
            border: 1px solid #bbb;
            background: #fff;
        }

        .paginacion button:disabled {
            cursor: not-allowed;
            opacity: 0.5;
        }

        .dialogo-cookie {
            width: min(450px, calc(100% - 32px));
            padding: 24px;
            border: 0;
            border-radius: 10px;
        }

        .dialogo-cookie::backdrop {
            background: rgb(0 0 0 / 50%);
        }

        .dialogo-cookie dl {
            display: grid;
            grid-template-columns: 130px 1fr;
            gap: 10px;
        }

        .dialogo-cookie dt {
            font-weight: bold;
        }

        .dialogo-cookie dd {
            margin: 0;
            overflow-wrap: anywhere;
        }

        @media (max-width: 600px) {
            .controles {
                align-items: stretch;
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <h1>Visor de Visitantes</h1>
    <p>Registro de visitas a esta página.</p>

    <div class="resumen">
        Total de visitas registradas:
        <strong><?= count($visitas) ?></strong>
    </div>

    <div class="controles">
        <label>
            Mostrar
            <select id="cantidad">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
            </select>
            registros
        </label>

        <label>
            Buscar:
            <input
                type="search"
                id="buscar"
                placeholder="Escribe para filtrar"
            >
        </label>
    </div>

    <div class="tabla-contenedor">
        <table>
            <thead>
                <tr>
                    <th>ID visitante</th>
                    <th>IP</th>
                    <th>Navegador</th>
                    <th>Sistema operativo</th>
                    <th>Fecha y hora</th>
                    <th>Página</th>
                    <th>Cookie</th>
                </tr>
            </thead>

            <tbody id="cuerpo-tabla">
                <?php foreach (array_reverse($visitas) as $visita): ?>
                    <tr class="fila-visita">
                        <td><?= h($visita['id'] ?? '') ?></td>
                        <td><?= h($visita['ip'] ?? '') ?></td>
                        <td><?= h($visita['navegador'] ?? '') ?></td>
                        <td><?= h($visita['sistema_operativo'] ?? '') ?></td>
                        <td><?= h($visita['fecha_hora'] ?? '') ?></td>
                        <td><?= h($visita['pagina'] ?? '') ?></td>
                        <td>
                            <button
                                type="button"
                                class="boton-cookie ver-cookie"
                                data-cookie-id="<?= h($visita['id'] ?? '') ?>"
                            >
                                Ver cookie
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <tr id="mensaje-tabla" hidden>
                    <td colspan="7"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="paginacion">
        <button type="button" id="anterior">Anterior</button>
        <span id="estado-pagina"></span>
        <button type="button" id="siguiente">Siguiente</button>
    </div>

    <dialog id="dialogo-cookie" class="dialogo-cookie">
        <h2>Cookie del proyecto</h2>
        <p>Detalles de la cookie identificadora creada por este sitio:</p>

        <dl>
            <dt>Nombre</dt>
            <dd>tracking_visitante</dd>

            <dt>Valor identificador</dt>
            <dd id="valor-cookie"></dd>

            <dt>Dominio</dt>
            <dd id="dominio-cookie"></dd>

            <dt>Ruta</dt>
            <dd>/</dd>

            <dt>Expiración</dt>
            <dd>Un año desde su creación</dd>

            <dt>HttpOnly</dt>
            <dd>Sí</dd>

            <dt>SameSite</dt>
            <dd>Lax</dd>

            <dt>Secure</dt>
            <dd id="secure-cookie"></dd>
        </dl>

        <button type="button" id="cerrar-dialogo">Cerrar</button>
    </dialog>

    <script>
        const filas = Array.from(
            document.querySelectorAll('.fila-visita')
        );

        const buscar = document.getElementById('buscar');
        const cantidad = document.getElementById('cantidad');
        const mensajeTabla = document.getElementById('mensaje-tabla');
        const estadoPagina = document.getElementById('estado-pagina');
        const botonAnterior = document.getElementById('anterior');
        const botonSiguiente = document.getElementById('siguiente');

        const dialogoCookie = document.getElementById('dialogo-cookie');
        const valorCookie = document.getElementById('valor-cookie');
        const dominioCookie = document.getElementById('dominio-cookie');
        const secureCookie = document.getElementById('secure-cookie');

        let paginaActual = 1;

        function mostrarRegistros() {
            const texto = buscar.value.trim().toLowerCase();
            const limite = Number(cantidad.value);

            const resultados = filas.filter(fila => {
                const celdas = Array.from(fila.cells).slice(0, 6);
                const contenido = celdas
                    .map(celda => celda.textContent)
                    .join(' ')
                    .toLowerCase();

                return contenido.includes(texto);
            });

            const totalPaginas = Math.max(
                1,
                Math.ceil(resultados.length / limite)
            );

            paginaActual = Math.min(paginaActual, totalPaginas);

            filas.forEach(fila => {
                fila.hidden = true;
            });

            const inicio = (paginaActual - 1) * limite;
            const filasPagina = resultados.slice(inicio, inicio + limite);

            filasPagina.forEach(fila => {
                fila.hidden = false;
            });

            if (resultados.length === 0) {
                mensajeTabla.hidden = false;
                mensajeTabla.querySelector('td').textContent =
                    filas.length === 0
                        ? 'Todavía no hay visitas registradas.'
                        : 'No se encontraron resultados.';
            } else {
                mensajeTabla.hidden = true;
            }

            estadoPagina.textContent = resultados.length === 0
                ? 'Sin resultados'
                : `Página ${paginaActual} de ${totalPaginas} · ${resultados.length} registros`;

            botonAnterior.disabled = paginaActual === 1;
            botonSiguiente.disabled = paginaActual === totalPaginas;
        }

        buscar.addEventListener('input', () => {
            paginaActual = 1;
            mostrarRegistros();
        });

        cantidad.addEventListener('change', () => {
            paginaActual = 1;
            mostrarRegistros();
        });

        botonAnterior.addEventListener('click', () => {
            if (paginaActual > 1) {
                paginaActual--;
                mostrarRegistros();
            }
        });

        botonSiguiente.addEventListener('click', () => {
            paginaActual++;
            mostrarRegistros();
        });

        document.getElementById('cuerpo-tabla')
            .addEventListener('click', evento => {
                const boton = evento.target.closest('.ver-cookie');

                if (!boton) {
                    return;
                }

                valorCookie.textContent = boton.dataset.cookieId;
                dominioCookie.textContent = window.location.hostname;
                secureCookie.textContent =
                    window.location.protocol === 'https:' ? 'Sí' : 'No';

                dialogoCookie.showModal();
            });

        document.getElementById('cerrar-dialogo')
            .addEventListener('click', () => {
                dialogoCookie.close();
            });

        mostrarRegistros();
    </script>
</body>
</html>