(function () {
    'use strict';

    const $ = (selector) => document.querySelector(selector);

    let contratos = [];
    let propiedades = [];

    function mensaje(texto, tipo = 'exito') {
        const elemento = $('#mensajeContrato');
        elemento.textContent = texto;
        elemento.className = `mensaje mensaje--${tipo}`;
        elemento.hidden = false;
    }

    function agregarOpcion(select, valor, texto) {
        const opcion = document.createElement('option');
        opcion.value = valor;
        opcion.textContent = texto;
        select.appendChild(opcion);
    }

    async function cargarPropiedades() {
        const respuesta = await API.propiedadesParaSelector();

        propiedades = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.propiedades || []);

        const selects = [$('#propiedadContrato'), $('#filtroPropiedad')];

        selects.forEach((select) => {
            propiedades.forEach((propiedad) => {
                agregarOpcion(
                    select,
                    propiedad.id,
                    `${propiedad.codigo || ''} - ${propiedad.nombre || propiedad.direccion || ''}`
                );
            });
        });
    }

    async function cargarContratos() {
        const respuesta = await API.obtener('/server/api/contratos.php', {filtro_propiedad:$('#filtroPropiedad').value, estado:$('#filtroEstadoContrato').value});

        contratos = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.contratos || []);

        mostrarContratos();
        mostrarAlertas();
    }

    function nombrePropiedad(id) {
        const propiedad = propiedades.find((item) => String(item.id) === String(id));

        return propiedad
            ? (propiedad.nombre || propiedad.codigo || propiedad.direccion)
            : 'Propiedad no disponible';
    }

    function celda(texto) {
        const elemento = document.createElement('td');
        elemento.textContent = texto ?? '-';
        return elemento;
    }

    function mostrarContratos() {
        const cuerpo = $('#tablaContratos');
        cuerpo.replaceChildren();

        const propiedadFiltro = $('#filtroPropiedad').value;
        const estadoFiltro = $('#filtroEstadoContrato').value;

        const filtrados = contratos.filter((contrato) => {
            return (!propiedadFiltro || String(contrato.propiedad_id) === propiedadFiltro)
                && (!estadoFiltro || String(contrato.estado).toUpperCase() === estadoFiltro);
        });

        if (filtrados.length === 0) {
            const fila = document.createElement('tr');
            const columna = celda('No existen contratos para los filtros seleccionados.');
            columna.colSpan = 7;
            columna.className = 'tabla-vacia';
            fila.appendChild(columna);
            cuerpo.appendChild(fila);
            return;
        }

        filtrados.forEach((contrato) => {
            const fila = document.createElement('tr');

            const numero = celda(contrato.numero_contrato);
            if (contrato.documento) {
                const descarga = document.createElement('a'); descarga.textContent = ' Descargar PDF';
                descarga.href = `../server/api/contratos.php?descargar=${encodeURIComponent(contrato.id)}`;
                numero.append(descarga);
            }
            fila.appendChild(numero);
            fila.appendChild(celda(nombrePropiedad(contrato.propiedad_id)));
            fila.appendChild(celda(contrato.tipo));
            fila.appendChild(celda(contrato.fecha_inicio));
            fila.appendChild(celda(contrato.fecha_fin));
            fila.appendChild(celda(formatoMoneda(contrato.canon)));
            fila.appendChild(celda(contrato.estado));

            cuerpo.appendChild(fila);
        });
    }

    function formatoMoneda(valor) {
        return new Intl.NumberFormat('es-EC', {
            style: 'currency',
            currency: 'USD'
        }).format(Number(valor || 0));
    }

    function mostrarAlertas() {
        const contenedor = $('#alertasContratos');
        contenedor.replaceChildren();

        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);

        const alertas = contratos.map((contrato) => {
            if (!contrato.fecha_fin || contrato.estado !== 'VIGENTE') {
                return null;
            }

            const fecha = new Date(`${contrato.fecha_fin}T00:00:00`);

            if (Number.isNaN(fecha.getTime())) {
                return null;
            }

            const dias = Math.ceil((fecha - hoy) / 86400000);

            if (dias < 0 || dias > Number(contrato.dias_aviso || 30)) {
                return null;
            }

            return { contrato, dias };
        }).filter(Boolean);

        if (alertas.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'estado-vacio';
            vacio.textContent = 'No existen contratos pr�ximos a vencer.';
            contenedor.appendChild(vacio);
            return;
        }

        alertas.sort((a, b) => a.dias - b.dias);

        alertas.forEach(({ contrato, dias }) => {
            const elemento = document.createElement('article');
            elemento.className = 'alerta-item';

            const titulo = document.createElement('strong');
            titulo.textContent = `Contrato ${contrato.numero_contrato || ''}`;

            const detalle = document.createElement('span');
            detalle.textContent =
                `${nombrePropiedad(contrato.propiedad_id)} � Vence: ${contrato.fecha_fin}`;

            const plazo = document.createElement('span');
            plazo.className = 'alerta-item__dias';
            plazo.textContent = `${dias} d�as restantes`;

            elemento.append(titulo, detalle, plazo);
            contenedor.appendChild(elemento);
        });
    }

    function configurarDialogo() {
        const dialogo = $('#dialogoContrato');
        const formulario = $('#formularioContrato');

        $('#abrirFormularioContrato').addEventListener('click', () => {
            dialogo.showModal();
        });

        $('#cerrarDialogoContrato').addEventListener('click', () => dialogo.close());
        $('#cancelarContrato').addEventListener('click', () => dialogo.close());

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const archivo = formulario.elements.documento.files[0];

            if (!archivo || archivo.type !== 'application/pdf') {
                mensaje('Debe seleccionar un documento PDF v�lido.', 'error');
                return;
            }

            if (archivo.size > 10 * 1024 * 1024) {
                mensaje('El documento supera el tama�o m�ximo de 10 MB.', 'error');
                return;
            }

            const datos = new FormData(formulario);

            try {
                $('#guardarContrato').disabled = true;

                await API.crear('/server/api/contratos.php', datos);

                formulario.reset();
                dialogo.close();

                mensaje('El contrato se registr� correctamente.');
                await cargarContratos();
            } catch (error) {
                mensaje(error.message, 'error');
            } finally {
                $('#guardarContrato').disabled = false;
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

            $('#filtroPropiedad').addEventListener('change', () => cargarContratos().catch(error => mensaje(error.message, 'error')));
            $('#filtroEstadoContrato').addEventListener('change', () => cargarContratos().catch(error => mensaje(error.message, 'error')));

            configurarDialogo();

            await cargarPropiedades();
            await cargarContratos();
        } catch (error) {
            mensaje(error.message, 'error');
        }
    }

    window.addEventListener('sofi:paginacion', (e) => { if (e.detail === 'contratos') cargarContratos().catch(error => console.error(error)); });
    document.addEventListener('DOMContentLoaded', iniciar);
})();