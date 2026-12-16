(function () {
    'use strict';

    const $ = (selector) => document.querySelector(selector);

    let propiedadSeleccionada = null;
    let inventario = [];

    function mostrarMensaje(texto, tipo = 'exito') {
        const elemento = $('#mensajeInventario');
        elemento.textContent = texto;
        elemento.className = `mensaje mensaje--${tipo}`;
        elemento.hidden = false;
    }

    function moneda(valor) {
        return new Intl.NumberFormat('es-EC', {
            style: 'currency',
            currency: 'USD'
        }).format(Number(valor || 0));
    }

    function crearCelda(texto) {
        const elemento = document.createElement('td');
        elemento.textContent = texto ?? '-';
        return elemento;
    }

    async function cargarPropiedades() {
        const respuesta = await API.propiedadesParaSelector();
        const propiedades = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.propiedades || []);

        const select = $('#seleccionarPropiedad');

        propiedades.forEach((propiedad) => {
            const opcion = document.createElement('option');
            opcion.value = propiedad.id;
            opcion.textContent =
                `${propiedad.codigo || ''} - ${propiedad.nombre || propiedad.direccion || ''}`;

            select.appendChild(opcion);
        });
    }

    async function cargarInventario() {
        if (!propiedadSeleccionada) {
            inventario = [];
            mostrarTabla();
            return;
        }

        const respuesta = await API.obtener('/server/api/inventario.php', {
            propiedad_id: propiedadSeleccionada
        });

        inventario = Array.isArray(respuesta)
            ? respuesta
            : (respuesta.items || []);

        mostrarTabla();
        $('#totalElementos').textContent = respuesta.cantidad_total || 0;
        $('#valorInventario').textContent = moneda(respuesta.total_valorizado || 0);
    }

    function mostrarTabla() {
        const cuerpo = $('#tablaInventario');
        cuerpo.replaceChildren();

        if (!propiedadSeleccionada) {
            const fila = document.createElement('tr');
            const celda = crearCelda('Seleccione una propiedad.');
            celda.colSpan = 7;
            celda.className = 'tabla-vacia';
            fila.appendChild(celda);
            cuerpo.appendChild(fila);

            $('#totalElementos').textContent = '0';
            $('#valorInventario').textContent = moneda(0);
            return;
        }

        if (inventario.length === 0) {
            const fila = document.createElement('tr');
            const celda = crearCelda('No existen elementos registrados.');
            celda.colSpan = 7;
            celda.className = 'tabla-vacia';
            fila.appendChild(celda);
            cuerpo.appendChild(fila);
        }

        let totalValorizado = 0;
        let cantidadElementos = 0;

        inventario.forEach((elemento) => {
            const cantidad = Number(elemento.cantidad || 0);
            const valorUnitario = Number(elemento.precio_unitario || 0);
            const valorTotal = cantidad * valorUnitario;

            totalValorizado += valorTotal;
            cantidadElementos += cantidad;

            const fila = document.createElement('tr');

            fila.appendChild(crearCelda(elemento.nombre));
            fila.appendChild(crearCelda(elemento.descripcion));
            fila.appendChild(crearCelda(cantidad));
            fila.appendChild(crearCelda(elemento.estado));
            fila.appendChild(crearCelda(moneda(valorUnitario)));
            fila.appendChild(crearCelda(moneda(valorTotal)));

            const acciones = document.createElement('td');
            const boton = document.createElement('button');

            boton.type = 'button';
            boton.className = 'boton boton--pequeno boton--secundario';
            boton.textContent = 'Editar';
            boton.addEventListener('click', () => editarElemento(elemento));

            acciones.appendChild(boton);
            fila.appendChild(acciones);

            cuerpo.appendChild(fila);
        });

        $('#totalElementos').textContent = cantidadElementos;
        $('#valorInventario').textContent = moneda(totalValorizado);
    }

    function crearFilaElemento() {
        const contenedor = document.createElement('div');
        contenedor.className = 'elemento-inventario formulario-grid';

        const campos = [
            {
                nombre: 'nombre',
                etiqueta: 'Elemento *',
                tipo: 'text',
                requerido: true,
                maximo: '120'
            },
            {
                nombre: 'descripcion',
                etiqueta: 'Descripci�n',
                tipo: 'text',
                requerido: false,
                maximo: '255'
            },
            {
                nombre: 'cantidad',
                etiqueta: 'Cantidad *',
                tipo: 'number',
                requerido: true,
                minimo: '1',
                valor: '1'
            },
            {
                nombre: 'precio_unitario',
                etiqueta: 'Valor unitario *',
                tipo: 'number',
                requerido: true,
                minimo: '0',
                paso: '0.01'
            }
        ];

        campos.forEach((configuracion) => {
            const etiqueta = document.createElement('label');
            etiqueta.className = 'campo';

            const texto = document.createElement('span');
            texto.textContent = configuracion.etiqueta;

            const entrada = document.createElement('input');
            entrada.type = configuracion.tipo;
            entrada.name = configuracion.nombre;
            entrada.required = configuracion.requerido;

            if (configuracion.maximo) {
                entrada.maxLength = Number(configuracion.maximo);
            }

            if (configuracion.minimo) {
                entrada.min = configuracion.minimo;
            }

            if (configuracion.paso) {
                entrada.step = configuracion.paso;
            }

            if (configuracion.valor) {
                entrada.value = configuracion.valor;
            }

            etiqueta.append(texto, entrada);
            contenedor.appendChild(etiqueta);
        });

        const etiquetaEstado = document.createElement('label');
        etiquetaEstado.className = 'campo';

        const textoEstado = document.createElement('span');
        textoEstado.textContent = 'Estado *';

        const select = document.createElement('select');
        select.name = 'estado';
        select.required = true;

        [
            ['BUENO', 'Bueno'],
            ['REGULAR', 'Regular'],
            ['MALO', 'Malo']
        ].forEach(([valor, texto]) => {
            const opcion = document.createElement('option');
            opcion.value = valor;
            opcion.textContent = texto;
            select.appendChild(opcion);
        });

        etiquetaEstado.append(textoEstado, select);
        contenedor.appendChild(etiquetaEstado);

        const eliminar = document.createElement('button');
        eliminar.type = 'button';
        eliminar.className = 'boton boton--secundario';
        eliminar.textContent = 'Quitar elemento';
        eliminar.addEventListener('click', () => {
            if ($('#elementosInventario').children.length > 1) {
                contenedor.remove();
            }
        });

        contenedor.appendChild(eliminar);

        return contenedor;
    }

    function configurarDialogo() {
        const dialogo = $('#dialogoInventario');
        const formulario = $('#formularioInventario');

        $('#abrirFormularioInventario').addEventListener('click', () => {
            if (!propiedadSeleccionada) {
                mostrarMensaje('Seleccione una propiedad antes de registrar el inventario.', 'error');
                return;
            }

            $('#elementosInventario').replaceChildren(crearFilaElemento());
            dialogo.showModal();
        });

        $('#cerrarDialogoInventario').addEventListener('click', () => dialogo.close());
        $('#cancelarInventario').addEventListener('click', () => dialogo.close());

        $('#agregarFilaInventario').addEventListener('click', () => {
            $('#elementosInventario').appendChild(crearFilaElemento());
        });

        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();

            if (!formulario.reportValidity()) {
                return;
            }

            const elementos = Array.from(
                $('#elementosInventario').querySelectorAll('.elemento-inventario')
            ).map((fila) => {
                const datos = Object.fromEntries(new FormData(
                    (() => {
                        const formTemporal = document.createElement('form');
                        fila.querySelectorAll('input, select').forEach((campo) => {
                            formTemporal.appendChild(campo.cloneNode(true));
                        });
                        return formTemporal;
                    })()
                ).entries());

                return datos;
            });

            try {
                $('#guardarInventario').disabled = true;

                await API.crear('/server/api/inventario.php', {
                    propiedad_id: propiedadSeleccionada,
                    elementos
                });

                dialogo.close();
                formulario.reset();

                mostrarMensaje('Los elementos se registraron correctamente.');
                await cargarInventario();
            } catch (error) {
                mostrarMensaje(error.message, 'error');
            } finally {
                $('#guardarInventario').disabled = false;
            }
        });
    }

    async function editarElemento(elemento) {
        const cantidad = window.prompt('Nueva cantidad:', elemento.cantidad);

        if (cantidad === null) {
            return;
        }

        const valor = window.prompt('Nuevo valor unitario:', elemento.precio_unitario);

        if (valor === null) {
            return;
        }

        const estado = window.prompt(
            'Estado (BUENO, REGULAR o MALO):',
            elemento.estado
        );

        if (estado === null) {
            return;
        }

        try {
            await API.actualizar('/server/api/inventario.php', {
                id: elemento.id,
                propiedad_id: propiedadSeleccionada,
                cantidad: Number(cantidad),
                precio_unitario: Number(valor),
                estado: estado.toUpperCase()
            });

            mostrarMensaje('El elemento se actualiz� correctamente.');
            await cargarInventario();
        } catch (error) {
            mostrarMensaje(error.message, 'error');
        }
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
                    await cargarInventario();
                } catch (error) {
                    mostrarMensaje(error.message, 'error');
                }
            });

            configurarDialogo();
            await cargarPropiedades();
        } catch (error) {
            mostrarMensaje(error.message, 'error');
        }
    }

    window.addEventListener('sofi:paginacion', (e) => { if (e.detail === 'inventario') cargarInventario().catch(error => console.error(error)); });
    document.addEventListener('DOMContentLoaded', iniciar);
})();