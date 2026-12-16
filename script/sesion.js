(function () {
    'use strict';

    const base = String(window.APP_BASE_URL || '').replace(/\/+$/, '');
    const ENDPOINT_SESION = `${base}/server/auth/verificar_sesion.php`;

    let usuarioActual = null;
    let tokenCsrf = null;
    let sesionConsultada = false;

    async function consultar() {
        const respuesta = await fetch(ENDPOINT_SESION, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        let datos;

        try {
            datos = await respuesta.json();
        } catch {
            throw new Error('No fue posible verificar la sesi�n.');
        }

        if (!respuesta.ok) {
            throw new Error(datos?.message || datos?.mensaje || 'No fue posible verificar la sesi�n.');
        }

        const contenido = datos?.data ?? datos?.datos ?? datos;

        // El token CSRF se conserva tambi�n para sesiones an�nimas: el
        // endpoint de login lo exige antes de autenticar.
        tokenCsrf = contenido?.csrf_token ?? null;

        if (contenido?.autenticado === true) {
            usuarioActual = contenido.usuario ?? null;
        } else {
            usuarioActual = null;
        }

        sesionConsultada = true;

        return {
            autenticado: usuarioActual !== null,
            usuario: usuarioActual
        };
    }

    function obtenerUsuario() {
        return usuarioActual;
    }

    function obtenerTokenCsrf() {
        return tokenCsrf;
    }

    function estaAutenticado() {
        return usuarioActual !== null;
    }

    function tieneRol(roles) {
        if (!usuarioActual) {
            return false;
        }

        const lista = Array.isArray(roles) ? roles : [roles];

        return lista.includes(usuarioActual.rol);
    }

    function limpiar() {
        usuarioActual = null;
        tokenCsrf = null;
        sesionConsultada = false;
    }

    window.Sesion = Object.freeze({
        consultar,
        obtenerUsuario,
        obtenerTokenCsrf,
        estaAutenticado,
        tieneRol,
        limpiar,
        fueConsultada: () => sesionConsultada
    });
})();