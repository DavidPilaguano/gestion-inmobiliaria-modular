(function () {
    'use strict';
    const $ = (id) => document.getElementById(id);
    const ruta = '/server/api/finanzas.php';
    let usuario;
    const datos = () => ({propiedad_id:$('propiedadFinanzas').value, periodo:$('periodoFinanzas').value});
    function mensaje(texto) { $('mensajeFinanzas').textContent = texto; }
    async function consultar() {
        // Hide previous results until the selected property's report is available.
        $('reporteFinanzas').hidden = true;
        const reporte = await API.obtener(ruta, datos());
        $('estadoFinanzas').textContent = `${reporte.periodo} � ${reporte.estado}`;
        $('totalesFinanzas').replaceChildren();
        for (const [campo, valor] of Object.entries(reporte.totales)) {
            const fila = document.createElement('tr');
            const etiqueta = document.createElement('td'); etiqueta.textContent = campo.replaceAll('_',' ');
            const importe = document.createElement('td');
            importe.textContent = campo === 'movimientos' ? valor : new Intl.NumberFormat('es-EC',{style:'currency',currency:'USD'}).format(Number(valor));
            fila.append(etiqueta, importe); $('totalesFinanzas').append(fila);
        }
        const cerrado = reporte.estado === 'CERRADO';
        $('contenidoInforme').value = reporte.informe?.contenido || '';
        $('contenidoInforme').disabled = cerrado;
        $('guardarInforme').disabled = cerrado;
        $('cerrarPeriodo').disabled = cerrado || !['PROPIETARIO','ADMIN_SISTEMA'].includes(usuario.rol);
        for (const [id,formato] of [['exportarPdf','pdf'],['exportarXlsx','xlsx'],['exportarCsv','csv']]) {
            $(id).href = `../server/api/finanzas.php?${new URLSearchParams({...datos(),formato})}`;
        }
        $('reporteFinanzas').hidden = false;
        mensaje(cerrado ? 'Cierre confirmado: los importes son hist�ricos.' : 'Reporte del per�odo abierto.');
    }
    async function ejecutar(boton, accion) {
        boton.disabled = true;
        try { await accion(); } catch (error) { mensaje(error.message); }
        finally { boton.disabled = false; }
    }
    document.addEventListener('DOMContentLoaded', async () => {
        try {
            const sesion = await Sesion.consultar();
            if (!sesion.autenticado) { window.location.replace('login.html'); return; }
            usuario = sesion.usuario;
            $('nombreUsuario').textContent = usuario.nombre;
            $('botonCerrarSesion').addEventListener('click', () => Autenticacion.cerrarSesion());
            $('botonMenu').addEventListener('click', () => $('sidebar').classList.toggle('sidebar--abierto'));
            for (const propiedad of await API.propiedadesParaSelector()) {
                const opcion = document.createElement('option'); opcion.value = propiedad.id;
                opcion.textContent = `${propiedad.codigo} - ${propiedad.nombre || propiedad.direccion}`;
                $('propiedadFinanzas').append(opcion);
            }
            const anterior = new Date(); anterior.setDate(1); anterior.setMonth(anterior.getMonth()-1);
            $('periodoFinanzas').value = `${anterior.getFullYear()}-${String(anterior.getMonth()+1).padStart(2,'0')}`;
            for (const id of ['propiedadFinanzas','periodoFinanzas']) $(id).addEventListener('change', () => { $('reporteFinanzas').hidden = true; });
            $('formularioFinanzas').addEventListener('submit', (e) => { e.preventDefault(); ejecutar(e.submitter, consultar); });
            $('guardarInforme').addEventListener('click', (e) => ejecutar(e.currentTarget, async () => {
                await API.crear(ruta,{...datos(),accion:'informe',contenido:$('contenidoInforme').value});
                await consultar(); mensaje('Informe guardado.');
            }));
            $('cerrarPeriodo').addEventListener('click', () => $('confirmarCierre').showModal());
            $('confirmarCierre').addEventListener('close', async () => {
                if ($('confirmarCierre').returnValue !== 'confirmar') return;
                const boton = $('cerrarPeriodo'); boton.disabled = true;
                try { await API.crear(ruta,{...datos(),accion:'cerrar'}); await consultar(); }
                catch (error) { mensaje(error.message); boton.disabled = false; }
            });
        } catch (error) { mensaje(error.message); }
    });
})();
