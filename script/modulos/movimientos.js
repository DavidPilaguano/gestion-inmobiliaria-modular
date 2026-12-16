(function () {
    'use strict';

    const $ = (selector) => document.querySelector(selector);

    let propiedadSeleccionada = null;
    let movimientos = [];
    let totales = {ingresos:0,egresos:0,balance:0};

    const CATEGORIAS = {
        INGRESO: [
            ['CANON', 'Canon de alquiler'],
            ['GARANTIA', 'Garant�a'],
            ['VENTA', 'Venta de propiedad'],
            ['OTRO', 'Otro ingreso']
        ],
        EGRESO: [
            ['MANTENIMIENTO', 'Mantenimiento'],
            ['REPARACION', 'Reparaci�n'],
            ['SERVICIOS', 'Servicios b�sicos'],
            ['IMPUESTOS', 'Impuestos'],
            ['ADMINISTRACION', 'Administraci�n'],
            ['OTRO', 'Otro egreso']
        ]
    };

    function mostrarMensaje(texto, tipo = 'exito') {
        const elemento = $('#mensajeMovimiento');
        elemento.textContent = texto;
        elemento.className = `mensaje mensaje--${tipo}`;
        elemento.hidden = false;
    }

    function formatoMoneda(valor) {
        return new Intl.NumberFormat('es-EC', {
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(Number(valor || 0));
    }

    function crearCelda(texto) {
        const celda = document.createElement('td');
        celda.textContent = texto ?? '-';
        return celda;
    }

    async function cargarPropiedades() {
        const respuesta = await API.propiedadesParaSelector();

        const propiedades = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.propiedades || []);

        propiedades.forEach((propiedad) => {
            const opcion = document.createElement('option');

            opcion.value = propiedad.id;
            opcion.textContent =
                `${propiedad.codigo || ''} - ${propiedad.nombre || propiedad.direccion || ''}`;

            $('#seleccionarPropiedad').appendChild(opcion);
        });
    }

    function parametrosFiltro() {
        return {
            desde: $('#filtroDesde').value,
            hasta: $('#filtroHasta').value,
            tipo: $('#filtroTipo').value
        };
    }

    async function cargarMovimientos() {
        if (!propiedadSeleccionada) {
            movimientos = [];
            mostrarTabla([]);
            actualizarIndicadores([]);
            return;
        }

        const respuesta = await API.obtener('/server/api/movimientos.php', {
            propiedad_id: propiedadSeleccionada, ...parametrosFiltro()
        });

        movimientos = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.movimientos || []);

        totales = respuesta.totales || {ingresos:0,egresos:0,balance:0};
        mostrarTabla(movimientos);
        actualizarIndicadores(movimientos);
    }

    function aplicarFiltros() { cargarMovimientos().catch(error => mostrarMensaje(error.message,'error')); }

    function mostrarTabla(lista) {
        const cuerpo = $('#tablaMovimientos');
        cuerpo.replaceChildren();

        if (!propiedadSeleccionada || lista.length === 0) {
            const fila = document.createElement('tr');
            const celda = crearCelda(
                propiedadSeleccionada
                    ? 'No existen movimientos para los filtros seleccionados.'
                    : 'Seleccione una propiedad.'
            );

            celda.colSpan = 6;
            celda.className = 'tabla-vacia';
            fila.appendChild(celda);
            cuerpo.appendChild(fila);
            return;
        }

        lista.forEach((movimiento) => {
            const fila = document.createElement('tr');

            fila.appendChild(crearCelda(movimiento.fecha));
            fila.appendChild(crearCelda(movimiento.tipo));
            fila.appendChild(crearCelda(movimiento.categoria));
            fila.appendChild(crearCelda(movimiento.descripcion));
            fila.appendChild(crearCelda(formatoMoneda(movimiento.monto)));

            const comprobante = document.createElement('td');

            if (movimiento.comprobante) {
                const descarga = document.createElement('a'); descarga.textContent = 'Descargar';
                descarga.href = `../server/api/movimientos.php?descargar=${encodeURIComponent(movimiento.id)}`;
                comprobante.append(descarga);
            } else {
                comprobante.textContent = 'Sin comprobante';
            }

            fila.appendChild(comprobante);
            cuerpo.appendChild(fila);
        });
    }

    function actualizarIndicadores(lista) {
        $('#indicadorIngresos').textContent = formatoMoneda(propiedadSeleccionada ? totales.ingresos : 0);
        $('#indicadorEgresos').textContent = formatoMoneda(propiedadSeleccionada ? totales.egresos : 0);
        $('#indicadorBalance').textContent = formatoMoneda(propiedadSeleccionada ? totales.balance : 0);
    }

    function actualizarCategorias() {
        const tipo = $('#tipoMovimiento').value;
        const select = $('#categoriaMovimiento');

        select.replaceChildren();

        const inicial = document.createElement('option');
        inicial.value = '';
        inicial.textContent = tipo ? 'Seleccione una categor�a' : 'Seleccione primero el tipo';

        select.appendChild(inicial);

        (CATEGORIAS[tipo] || []).forEach(([valor, texto]) => {
            const opcion = document.createElement('option');
            opcion.value = valor;
            opcion.textContent = texto;
            select.appendChild(opcion);
        });
    }

    function configurarDialogo() {
        const dialogo = $('#dialogoMovimiento');
        const formulario = $('#formularioMovimiento');

        $('#abrirFormularioMovimiento').addEventListener('click', () => {
            if (!propiedadSeleccionada) {
                mostrarMensaje('Seleccione una propiedad antes de registrar un movimiento.', 'error');
                return;
            }

            formulario.reset();
            actualizarCategorias();
            dialogo.showModal();
        });

        $('#cerrarDialogoMovimiento').addEventListener('click', () => dialogo.close());
        $('#cancelarMovimiento').addEventListener('click', () => dialogo.close());

        $('#tipoMovimiento').addEventListener('change', actualizarCategorias);

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const archivo = formulario.elements.comprobante.files[0];

            if (archivo && archivo.size > 10 * 1024 * 1024) {
                mostrarMensaje('El comprobante supera el tama�o m�ximo de 10 MB.', 'error');
                return;
            }

            const datos = new FormData(formulario);
            datos.set('propiedad_id', propiedadSeleccionada);

            try {
                $('#guardarMovimiento').disabled = true;

                await API.crear('/server/api/movimientos.php', datos);

                formulario.reset();
                actualizarCategorias();
                dialogo.close();

                mostrarMensaje('El movimiento se registr� correctamente.');
                await cargarMovimientos();
            } catch (error) {
                mostrarMensaje(error.message, 'error');
            } finally {
                $('#guardarMovimiento').disabled = false;
            }
        });
    }

    async function iniciar() {
        try {
            const sesion = await Sesion.consultar();

            if (!sesion.autenticado) {
                window.location.replace('../paginas/login.html');
                return;
            }

            $('#nombreUsuario').textContent = sesion.usuario?.nombre || 'Usuario';

            $('#botonCerrarSesion')?.addEventListener('click', () => {
                window.Autenticacion?.cerrarSesion?.();
            });

            $('#botonMenu')?.addEventListener('click', () => {
                $('#sidebar')?.classList.toggle('sidebar--abierto');
            });

            $('#seleccionarPropiedad').addEventListener('change', async (evento) => {
                propiedadSeleccionada = evento.target.value || null;

                try {
                    await cargarMovimientos();
                } catch (error) {
                    mostrarMensaje(error.message, 'error');
                }
            });

            ['filtroDesde', 'filtroHasta', 'filtroTipo'].forEach((id) => {
                $(`#${id}`).addEventListener('change', aplicarFiltros);
            });

            $('#limpiarFiltros').addEventListener('click', () => {
                $('#filtroDesde').value = '';
                $('#filtroHasta').value = '';
                $('#filtroTipo').value = '';
                aplicarFiltros();
            });

            configurarDialogo();
            await cargarPropiedades();
        } catch (error) {
            mostrarMensaje(error.message, 'error');
        }
    }

    window.addEventListener('sofi:paginacion', (e) => { if (e.detail === 'movimientos') cargarMovimientos().catch(error => console.error(error)); });
    document.addEventListener('DOMContentLoaded', iniciar);
})();