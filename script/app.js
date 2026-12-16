(function () {
    'use strict';

    const $ = (selector) => document.querySelector(selector);

    function moneda(valor) {
        return new Intl.NumberFormat('es-EC', {
            style: 'currency',
            currency: 'USD'
        }).format(Number(valor || 0));
    }

    function mostrarMensaje(texto, tipo = 'error') {
        const elemento = $('#mensajeDashboard');
        elemento.textContent = texto;
        elemento.className = `mensaje mensaje--${tipo}`;
        elemento.hidden = false;
    }

    function crearCelda(texto) {
        const elemento = document.createElement('td');
        elemento.textContent = texto ?? '-';
        return elemento;
    }

    function fechaLegible(fecha) {
        if (!fecha) {
            return '-';
        }

        const valor = new Date(`${String(fecha).slice(0, 10)}T00:00:00`);

        if (Number.isNaN(valor.getTime())) {
            return fecha;
        }

        return valor.toLocaleDateString('es-EC');
    }

    async function cargarDashboard() {
        const respuesta = await API.obtener('/server/api/dashboard.php');

        const datos = respuesta.dashboard || respuesta;
        const indicadores = datos.indicadores || datos;

        $('#kpiPropiedades').textContent = indicadores.total_propiedades ?? 0;
        $('#kpiContratos').textContent = indicadores.total_contratos ?? 0;
        $('#kpiIngresos').textContent = moneda(indicadores.total_ingresos);
        $('#kpiEgresos').textContent = moneda(indicadores.total_egresos);

        const propiedades = datos.propiedades_recientes || [];
        const cuerpo = $('#tablaPropiedadesRecientes');

        cuerpo.replaceChildren();

        if (propiedades.length === 0) {
            const fila = document.createElement('tr');
            const celda = crearCelda('No existen propiedades registradas.');
            celda.colSpan = 5;
            celda.className = 'tabla-vacia';
            fila.appendChild(celda);
            cuerpo.appendChild(fila);
        } else {
            propiedades.forEach((propiedad) => {
                const fila = document.createElement('tr');

                fila.append(
                    crearCelda(propiedad.codigo),
                    crearCelda(propiedad.nombre || propiedad.direccion),
                    crearCelda(propiedad.modalidad),
                    crearCelda(propiedad.estado)
                );

                const accion = document.createElement('td');
                const enlace = document.createElement('a');

                enlace.className = 'boton boton--pequeno boton--secundario';
                enlace.href =
                    `paginas/PANT-02_Detalle_Propiedad.html?id=${encodeURIComponent(propiedad.id)}`;
                enlace.textContent = 'Ver detalle';

                accion.appendChild(enlace);
                fila.appendChild(accion);
                cuerpo.appendChild(fila);
            });
        }

        mostrarAlertas(datos.alertas_vencimiento || datos.alertas || []);
    }

    function mostrarAlertas(alertas) {
        const contenedor = $('#alertasDashboard');
        contenedor.replaceChildren();

        if (!alertas.length) {
            const texto = document.createElement('p');
            texto.className = 'estado-vacio';
            texto.textContent = 'No existen contratos pr�ximos a vencer.';
            contenedor.appendChild(texto);
            return;
        }

        alertas.forEach((alerta) => {
            const item = document.createElement('article');
            item.className = 'alerta-item';

            const titulo = document.createElement('strong');
            titulo.textContent = `Contrato ${alerta.numero || ''}`;

            const detalle = document.createElement('span');
            detalle.textContent =
                `${alerta.propiedad_nombre || 'Propiedad'} � Vence: ${fechaLegible(alerta.fecha_fin)}`;

            const dias = document.createElement('span');
            dias.className = 'alerta-item__dias';
            dias.textContent = `${alerta.dias_restantes ?? '-'} d�as`;

            item.append(titulo, detalle, dias);
            contenedor.appendChild(item);
        });
    }

    async function iniciar() {
        try {
            const sesion = await Sesion.consultar();

            if (!sesion.autenticado) {
                window.location.replace('paginas/login.html');
                return;
            }

            $('#nombreUsuario').textContent = sesion.usuario?.nombre || 'Usuario';

            $('#fechaActual').textContent = new Date().toLocaleDateString('es-EC', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });

            $('#botonCerrarSesion').addEventListener('click', async () => {
                try {
                    await Autenticacion.cerrarSesion();
                } catch (error) {
                    mostrarMensaje(error.message);
                }
            });

            $('#botonMenu').addEventListener('click', () => {
                $('#sidebar').classList.toggle('sidebar--abierto');
            });

            await cargarDashboard();
        } catch (error) {
            mostrarMensaje(error.message || 'No fue posible cargar el dashboard.');
        }
    }

    document.addEventListener('DOMContentLoaded', iniciar);
})();