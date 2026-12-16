(function () {
    'use strict';

    const $ = (selector) => document.querySelector(selector);

    let propiedades = [];

    function mostrarMensaje(texto, tipo = 'exito') {
        const elemento = $('#mensaje');

        elemento.textContent = texto;
        elemento.className = `mensaje mensaje--${tipo}`;
        elemento.hidden = false;
    }

    function normalizar(valor) {
        return String(valor ?? '').toLocaleLowerCase('es');
    }

    function obtenerUbicacion(propiedad) {
        return [
            propiedad.direccion,
            propiedad.ciudad,
            propiedad.provincia
        ].filter(Boolean).join(', ');
    }

    function crearCelda(texto) {
        const celda = document.createElement('td');
        celda.textContent = texto || '-';
        return celda;
    }

    function crearAccion(propiedad) {
        const celda = document.createElement('td');
        const enlace = document.createElement('a');

        enlace.className = 'boton boton--pequeno boton--secundario';
        enlace.textContent = 'Ver detalle';
        enlace.href = `PANT-02_Detalle_Propiedad.html?id=${encodeURIComponent(propiedad.id)}`;

        celda.appendChild(enlace);

        return celda;
    }

    function mostrarTabla(lista) {
        const cuerpo = $('#tablaPropiedades');
        cuerpo.replaceChildren();

        if (lista.length === 0) {
            const fila = document.createElement('tr');
            const celda = document.createElement('td');

            celda.colSpan = 7;
            celda.className = 'tabla-vacia';
            celda.textContent = 'No se encontraron propiedades.';

            fila.appendChild(celda);
            cuerpo.appendChild(fila);
            return;
        }

        lista.forEach((propiedad) => {
            const fila = document.createElement('tr');

            fila.appendChild(crearCelda(propiedad.codigo));
            fila.appendChild(crearCelda(propiedad.nombre));
            fila.appendChild(crearCelda(propiedad.tipo));
            fila.appendChild(crearCelda(propiedad.modalidad));
            fila.appendChild(crearCelda(propiedad.estado));
            fila.appendChild(crearCelda(obtenerUbicacion(propiedad)));
            fila.appendChild(crearAccion(propiedad));

            cuerpo.appendChild(fila);
        });
    }

    function actualizarIndicadores(lista) {
        $('#cantidadPropiedades').textContent = lista.length;

        $('#cantidadAlquiler').textContent = lista.filter(
            (p) => String(p.modalidad).toUpperCase() === 'RENTA_TRADICIONAL'
        ).length;

        $('#cantidadVenta').textContent = lista.filter(
            (p) => String(p.modalidad).toUpperCase() === 'RENTA_TEMPORAL'
        ).length;

        $('#cantidadDisponibles').textContent = lista.filter(
            (p) => String(p.modalidad).toUpperCase() === 'ANTICRESIS'
        ).length;
    }

    function aplicarFiltros() { cargarPropiedades(); }

    async function cargarPropiedades() {
        try {
            const respuesta = await API.obtener('/server/api/propiedades.php', {buscar:$('#buscarPropiedad').value, modalidad:$('#filtroModalidad').value, estado:$('#filtroEstado').value});

            propiedades = Array.isArray(respuesta)
                ? respuesta
                : (respuesta.propiedades || []);

            mostrarTabla(propiedades);
            actualizarIndicadores(propiedades);
        } catch (error) {
            mostrarMensaje(error.message, 'error');
            mostrarTabla([]);
            actualizarIndicadores([]);
        }
    }

    function cerrarDialogo() {
        $('#dialogoPropiedad').close();
    }

    function configurarFormulario() {
        const dialogo = $('#dialogoPropiedad');
        const formulario = $('#formularioPropiedad');

        $('#abrirFormulario').addEventListener('click', () => dialogo.showModal());
        $('#cerrarFormulario').addEventListener('click', cerrarDialogo);
        $('#cancelarFormulario').addEventListener('click', cerrarDialogo);

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const datos = Object.fromEntries(new FormData(formulario).entries());

            try {
                await API.crear('/server/api/propiedades.php', datos);

                formulario.reset();
                cerrarDialogo();

                mostrarMensaje('La propiedad se registr� correctamente.');
                await cargarPropiedades();
            } catch (error) {
                mostrarMensaje(error.message, 'error');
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

            $('#buscarPropiedad').addEventListener('input', aplicarFiltros);
            $('#filtroModalidad').addEventListener('change', aplicarFiltros);
            $('#filtroEstado').addEventListener('change', aplicarFiltros);

            $('#limpiarFiltros').addEventListener('click', () => {
                $('#buscarPropiedad').value = '';
                $('#filtroModalidad').value = '';
                $('#filtroEstado').value = '';
                aplicarFiltros();
            });

            configurarFormulario();
            await cargarPropiedades();
        } catch (error) {
            mostrarMensaje(error.message, 'error');
        }
    }

    window.addEventListener('sofi:paginacion', (e) => { if (e.detail === 'propiedades') cargarPropiedades(); });
    document.addEventListener('DOMContentLoaded', iniciar);
})();