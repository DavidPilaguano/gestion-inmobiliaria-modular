(function () {
    'use strict';

    const base = String(window.APP_BASE_URL || '').replace(/\/+$/, '');

    const ENDPOINT_LOGIN = `${base}/server/auth/login.php`;
    const ENDPOINT_LOGOUT = `${base}/server/auth/logout.php`;
    const RUTA_LOGIN = `${base}/paginas/login.html`;
    const RUTA_INICIO = `${base}/index.html`;

    async function iniciarSesion(correo, contrasena) {
        let token = window.Sesion?.obtenerTokenCsrf?.();

        if (!token && window.Sesion?.consultar) {
            await window.Sesion.consultar();
            token = window.Sesion.obtenerTokenCsrf();
        }

        const encabezados = {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };

        if (token) {
            encabezados['X-CSRF-Token'] = token;
        }

        const respuesta = await fetch(ENDPOINT_LOGIN, {
            method: 'POST',
            credentials: 'same-origin',
            headers: encabezados,
            body: JSON.stringify({
                email: correo,
                password: contrasena,
                correo,
                contrasena
            })
        });

        let resultado;

        try {
            resultado = await respuesta.json();
        } catch {
            throw new Error('El servidor devolvi� una respuesta no v�lida.');
        }

        if (!respuesta.ok) {
            throw new Error(
                resultado?.message || resultado?.mensaje || 'No fue posible iniciar sesi�n.'
            );
        }

        const datos = resultado?.data ?? resultado?.datos ?? resultado;

        if (datos?.csrf_token && window.Sesion) {
            await window.Sesion.consultar();
        }

        window.location.replace(RUTA_INICIO);
    }

    async function cerrarSesion() {
        const token = window.Sesion?.obtenerTokenCsrf?.();

        const respuesta = await fetch(ENDPOINT_LOGOUT, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-Token': token || ''
            }
        });

        let resultado = {};

        try {
            resultado = await respuesta.json();
        } catch {
            // La redirecci�n se realiza igualmente para evitar mantener
            // la interfaz autenticada despu�s de un error de respuesta.
        }

        if (!respuesta.ok) {
            throw new Error(
                resultado?.message || resultado?.mensaje || 'No fue posible cerrar la sesi�n.'
            );
        }

        window.Sesion?.limpiar?.();
        window.location.replace(RUTA_LOGIN);
    }

    window.Autenticacion = Object.freeze({
        iniciarSesion,
        cerrarSesion
    });
})();