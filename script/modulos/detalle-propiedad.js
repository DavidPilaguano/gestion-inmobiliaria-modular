(function () {
    'use strict';

    const $ = (selector) => document.querySelector(selector);
    let propiedad = null;

    const parametros = new URLSearchParams(window.location.search);
    const propiedadId = parametros.get('id');

    function moneda(valor) {
        return new Intl.NumberFormat('es-EC', {
            style: 'currency',
            currency: 'USD'
        }).format(Number(valor || 0));
    }

    function mostrarMensaje(texto, tipo = 'error') {
        const elemento = $('#mensajeDetalle');
        elemento.textContent = texto;
        elemento.className = `mensaje mensaje--${tipo}`;
        elemento.hidden = false;
    }

    function celda(texto) {
        const elemento = document.createElement('td');
        elemento.textContent = texto ?? '-';
        return elemento;
    }

    function mostrarVacio(selector, columnas, texto) {
        const cuerpo = $(selector);
        cuerpo.replaceChildren();

        const fila = document.createElement('tr');
        const columna = celda(texto);
        columna.colSpan = columnas;
        columna.className = 'tabla-vacia';

        fila.appendChild(columna);
        cuerpo.appendChild(fila);
    }

    async function cargarPropiedad() {
        const respuesta = await API.obtener(
            '/server/api/propiedades.php',
            { id: propiedadId }
        );

        propiedad = respuesta.propiedad || respuesta.datos || respuesta;

        if (!propiedad || !propiedad.id) {
            throw new Error('No se encontr� la propiedad solicitada.');
        }

        $('#tituloPropiedad').textContent =
            propiedad.nombre || propiedad.codigo || 'Detalle de propiedad';

        $('#subtituloPropiedad').textContent =
            propiedad.direccion || 'Informaci�n general de la propiedad';

        const campos = {
            datoCodigo: propiedad.codigo,
            datoNombre: propiedad.nombre,
            datoTipo: propiedad.tipo,
            datoModalidad: propiedad.modalidad,
            datoEstado: propiedad.estado,
            datoCiudad: propiedad.ciudad,
            datoDireccion: propiedad.direccion,
            datoProvincia: propiedad.provincia,
            datoFechaRegistro: propiedad.created_at
        };

        Object.entries(campos).forEach(([id, valor]) => {
            $(`#${id}`).textContent = valor || '-';
        });

        cargarFormularioEdicion();
    }

    async function cargarContratos() {
        const respuesta = await API.obtener('/server/api/contratos.php', {
            propiedad_id: propiedadId
        });

        const lista = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.contratos || []);
        const cuerpo = $('#tablaDetalleContratos');

        cuerpo.replaceChildren();

        if (!Array.isArray(lista) || lista.length === 0) {
            mostrarVacio('#tablaDetalleContratos', 5, 'No existen contratos registrados.');
            $('#totalContratos').textContent = '0';
            return;
        }

        $('#totalContratos').textContent = lista.length + ' en esta p�gina';

        lista.forEach((item) => {
            const fila = document.createElement('tr');

            fila.append(
                celda(item.numero_contrato),
                celda(item.tipo),
                celda(item.fecha_inicio),
                celda(item.fecha_fin),
                celda(item.estado)
            );

            cuerpo.appendChild(fila);
        });
    }

    async function cargarInventario() {
        const respuesta = await API.obtener('/server/api/inventario.php', {
            propiedad_id: propiedadId
        });

        const lista = respuesta.items || [];
        const cuerpo = $('#tablaDetalleInventario');

        cuerpo.replaceChildren();

        if (!Array.isArray(lista) || lista.length === 0) {
            mostrarVacio('#tablaDetalleInventario', 4, 'No existen elementos registrados.');
            $('#totalInventario').textContent = '0';
            return;
        }

        $('#totalInventario').textContent = respuesta.cantidad_total || 0;

        lista.forEach((item) => {
            const fila = document.createElement('tr');
            const total = Number(item.cantidad || 0) * Number(item.precio_unitario || 0);

            fila.append(
                celda(item.nombre),
                celda(item.cantidad),
                celda(item.estado),
                celda(moneda(total))
            );

            cuerpo.appendChild(fila);
        });
    }

    async function cargarMovimientos() {
        const respuesta = await API.obtener('/server/api/movimientos.php', {
            propiedad_id: propiedadId
        });

        const lista = respuesta.movimientos || respuesta;
        const cuerpo = $('#tablaDetalleMovimientos');

        cuerpo.replaceChildren();

        if (!Array.isArray(lista) || lista.length === 0) {
            mostrarVacio('#tablaDetalleMovimientos', 5, 'No existen movimientos registrados.');
            $('#totalIngresos').textContent = moneda(0);
            $('#totalEgresos').textContent = moneda(0);
            return;
        }

        let ingresos = 0;
        let egresos = 0;

        lista.forEach((item) => {
            const monto = Number(item.monto || 0);

            if (String(item.tipo).toUpperCase() === 'INGRESO') {
                ingresos += monto;
            } else if (String(item.tipo).toUpperCase() === 'EGRESO') {
                egresos += monto;
            }

            const fila = document.createElement('tr');

            fila.append(
                celda(item.fecha),
                celda(item.tipo),
                celda(item.categoria),
                celda(item.descripcion),
                celda(moneda(monto))
            );

            cuerpo.appendChild(fila);
        });

        $('#totalIngresos').textContent = moneda(respuesta.totales?.ingresos || 0);
        $('#totalEgresos').textContent = moneda(respuesta.totales?.egresos || 0);
    }

    async function cargarHistorial() {
        const respuesta = await API.obtener(
            '/server/api/propiedades.php',
            {
                accion: 'historial_modalidad',
                propiedad_id: propiedadId
            }
        );

        const lista = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.historial || []);
        const cuerpo = $('#tablaHistorialModalidad');

        cuerpo.replaceChildren();

        if (lista.length === 0) {
            mostrarVacio(
                '#tablaHistorialModalidad',
                3,
                'No existen cambios de modalidad registrados.'
            );
            return;
        }

        lista.forEach((item) => {
            const fila = document.createElement('tr');

            fila.append(
                celda(item.modalidad),
                celda(item.fecha_desde),
                celda(item.fecha_hasta || 'Vigente')
            );

            cuerpo.appendChild(fila);
        });
    }

    function cargarFormularioEdicion() {
        const formulario = $('#formularioEditarPropiedad');

        Object.entries(propiedad).forEach(([campo, valor]) => {
            if (formulario.elements[campo]) {
                formulario.elements[campo].value = valor ?? '';
            }
        });
    }

    function configurarEdicion() {
        const dialogo = $('#dialogoEditarPropiedad');
        const formulario = $('#formularioEditarPropiedad');

        $('#editarPropiedad').addEventListener('click', () => {
            cargarFormularioEdicion();
            dialogo.showModal();
        });

        $('#cerrarDialogoEdicion').addEventListener('click', () => dialogo.close());
        $('#cancelarEdicion').addEventListener('click', () => dialogo.close());

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const datos = Object.fromEntries(new FormData(formulario).entries());

            try {
                $('#guardarEdicion').disabled = true;

                await API.actualizar('/server/api/propiedades.php', {
                    id: propiedadId,
                    ...datos
                });

                dialogo.close();
                mostrarMensaje('La propiedad se actualiz� correctamente.', 'exito');

                await cargarPropiedad();
            } catch (error) {
                mostrarMensaje(error.message);
            } finally {
                $('#guardarEdicion').disabled = false;
            }
        });
    }

    function configurarPestanas() {
        document.querySelectorAll('[data-tab]').forEach((boton) => {
            boton.addEventListener('click', () => {
                const nombre = boton.dataset.tab;

                document.querySelectorAll('[data-tab]').forEach((elemento) => {
                    const activo = elemento === boton;
                    elemento.classList.toggle('activa', activo);
                    elemento.setAttribute('aria-selected', String(activo));
                });

                document.querySelectorAll('.contenido-pestana').forEach((panel) => {
                    const activo = panel.id === `tab-${nombre}`;
                    panel.classList.toggle('activa', activo);
                    panel.hidden = !activo;
                });
            });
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
                window.Autenticacion.cerrarSesion();
            });

            $('#botonMenu')?.addEventListener('click', () => {
                $('#sidebar').classList.toggle('sidebar--abierto');
            });

            if (!propiedadId) {
                window.location.replace('PANT-01_Propiedades.html');
                return;
            }

            configurarPestanas();
            configurarEdicion();

            await cargarPropiedad();

            await Promise.all([
                cargarContratos(),
                cargarInventario(),
                cargarMovimientos(),
                cargarHistorial()
            ]);
        } catch (error) {
            mostrarMensaje(error.message);
        }
    }

    window.addEventListener('sofi:paginacion', (e) => { const loaders = {contratos:cargarContratos,inventario:cargarInventario,movimientos:cargarMovimientos}; loaders[e.detail]?.().catch(error => console.error(error)); });
    document.addEventListener('DOMContentLoaded', iniciar);
})();