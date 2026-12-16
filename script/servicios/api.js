(function () {
    'use strict';

    const paginas = new Map();
    const BASE = String(window.APP_BASE_URL || '').replace(/\/+$/, '');

    function construirUrl(ruta, parametros = {}) {
        const url = new URL(`${BASE}${ruta}`, window.location.origin);

        Object.entries(parametros || {}).forEach(([clave, valor]) => {
            if (valor !== undefined && valor !== null && valor !== '') {
                if (typeof valor === 'object') {
                    url.searchParams.set(clave, JSON.stringify(valor));
                } else {
                    url.searchParams.set(clave, String(valor));
                }
            }
        });

        return url.toString();
    }

    function encabezados(extra = {}) {
        const resultado = {
            Accept: 'application/json',
            ...extra
        };

        const csrf = window.Sesion?.obtenerTokenCsrf?.();

        if (csrf) {
            resultado['X-CSRF-Token'] = csrf;
        }

        return resultado;
    }

    async function procesarRespuesta(respuesta) {
        let resultado;

        try {
            resultado = await respuesta.json();
        } catch {
            throw new Error('El servidor devolvi� una respuesta no v�lida.');
        }

        if (!respuesta.ok || resultado?.success === false || resultado?.exito === false) {
            throw new Error(
                resultado?.message ||
                resultado?.mensaje ||
                resultado?.error ||
                `Error de comunicaci�n (${respuesta.status}).`
            );
        }

        mostrarPaginador(respuesta);

        if (resultado && Object.prototype.hasOwnProperty.call(resultado, 'data')) {
            return resultado.data;
        }

        if (resultado && Object.prototype.hasOwnProperty.call(resultado, 'datos')) {
            return resultado.datos;
        }

        return resultado;
    }

    async function solicitar(url, opciones = {}) {
        const respuesta = await fetch(url, {
            credentials: 'same-origin',
            cache: 'no-store',
            ...opciones
        });

        return procesarRespuesta(respuesta);
    }

    async function obtener(ruta, parametros = {}) {
        const clave = construirUrl(ruta, parametros);
        if (parametros.pagina === undefined) { parametros = { ...parametros, pagina: paginas.get(clave) || 1 }; }
        return solicitar(construirUrl(ruta, parametros), {
            method: 'GET',
            headers: encabezados()
        });
    }

    async function enviar(ruta, metodo, datos) {
        const esFormulario = datos instanceof FormData;

        const opciones = {
            method: metodo,
            headers: encabezados(
                esFormulario ? {} : { 'Content-Type': 'application/json' }
            )
        };

        if (datos !== undefined && datos !== null) {
            opciones.body = esFormulario ? datos : JSON.stringify(datos);
        }

        return solicitar(construirUrl(ruta), opciones);
    }

    async function crear(ruta, datos) {
        return enviar(ruta, 'POST', datos);
    }

    async function actualizar(ruta, datos) {
        return enviar(ruta, 'PUT', datos);
    }

    async function eliminar(ruta, datos) {
        return enviar(ruta, 'DELETE', datos);
    }

    function mostrarPaginador(respuesta) {
        const pagina = Number(respuesta.headers.get('X-Page'));
        if (!pagina) return;
        const url = new URL(respuesta.url);
        if (url.searchParams.has('selector')) return;
        const modulo = url.pathname.split('/').pop().replace('.php', '');
        const ids = { propiedades: 'tablaPropiedades', contratos: 'tablaContratos', inventario: 'tablaInventario', movimientos: 'tablaMovimientos' };
        const detalle = { contratos: 'tablaDetalleContratos', inventario: 'tablaDetalleInventario', movimientos: 'tablaDetalleMovimientos' };
        const cuerpo = document.getElementById(ids[modulo]) || document.getElementById(detalle[modulo]);
        if (!cuerpo) return;
        let nav = document.getElementById('paginas-' + modulo);
        if (!nav) {
            nav = document.createElement('nav'); nav.id = 'paginas-' + modulo;
            nav.className = 'paginador'; nav.setAttribute('aria-label', 'P�ginas de ' + modulo);
            cuerpo.closest('table').after(nav);
        }
        nav.replaceChildren();
        const total = Number(respuesta.headers.get('X-Total-Pages'));
        url.searchParams.delete('pagina');
        // Build the same stable URL key used by obtener (before pagination).
        const clave = url.toString();
        const boton = (texto, destino, disabled) => {
            const b = document.createElement('button'); b.type = 'button'; b.className = 'boton boton--secundario';
            b.textContent = texto; b.disabled = disabled;
            b.addEventListener('click', () => {
                paginas.set(clave, destino);
                window.dispatchEvent(new CustomEvent('sofi:paginacion', {detail: modulo}));
            });
            return b;
        };
        const estado = document.createElement('span'); estado.textContent = `P�gina ${pagina} de ${total} � ${respuesta.headers.get('X-Total-Count')} registros`;
        nav.append(boton('Anterior', pagina-1, pagina<=1), estado, boton('Siguiente', pagina+1, pagina>=total));
    }

    async function propiedadesParaSelector() {
        let lista = [], pagina = 1, total = 1;
        do {
            const response = await fetch(construirUrl('/server/api/propiedades.php', {pagina, tamano:100, selector:1}), {credentials:'same-origin', cache:'no-store'});
            const data = await procesarRespuesta(response);
            lista.push(...data);
            total = Number(response.headers.get('X-Total-Pages')) || 1;
            pagina++;
        } while (pagina <= total);
        return lista;
    }

    window.API = Object.freeze({
        propiedadesParaSelector,
        obtener,
        crear,
        actualizar,
        eliminar
    });
})();