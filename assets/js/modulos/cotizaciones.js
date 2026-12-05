const tblNuevaCotizacion = document.querySelector('#tblNuevaCotizacion tbody');

const idCliente = document.querySelector('#idCliente');
const telefonoCliente = document.querySelector('#telefonoCliente');
const direccionCliente = document.querySelector('#direccionCliente');

const descuento = document.querySelector('#descuento');
const metodo = document.querySelector('#metodo');
const validez = document.querySelector('#validez');

const errorCliente = document.querySelector('#errorCliente');

document.addEventListener('DOMContentLoaded', function () {
    //autocomplete clientes
    $("#buscarCliente").autocomplete({
        source: function (request, response) {
            $.ajax({
                url: base_url + 'clientes/buscar',
                dataType: "json",
                data: {
                    term: request.term
                },
                success: function (data) {
                    response(data);
                    if (data.length > 0) {
                        errorCliente.textContent = '';
                    } else {
                        errorCliente.textContent = 'NO HAY CLIENTE CON ESE NOMBRE';
                    }
                }
            });
        },
        minLength: 2,
        select: function (event, ui) {
            telefonoCliente.value = ui.item.telefono;
            direccionCliente.textContent = textoPlano(ui.item.direccion);
            idCliente.value = ui.item.id;
        }
    });

    //completar cotizacion
    btnAccion.addEventListener('click', async function () {
        if (!listaCarrito.length) {
            alertaPersonalizada('warning', 'CARRITO VACIO');
            return;
        } else if (idCliente.value == ''
            && telefonoCliente.value == '') {
            alertaPersonalizada('warning', 'EL CLIENTE ES REQUERIDO');
            return;
        } else if (metodo.value == '') {
            alertaPersonalizada('warning', 'EL METODO ES REQUERIDO');
            return;
        } else if (validez.value == '') {
            alertaPersonalizada('warning', 'LA VALIDEZ ES REQUERIDO');
            return;
        }
        const res = await apiPost(base_url + 'cotizaciones/registrarCotizacion', {
            productos: listaCarrito.map((p) => ({ id: p.id, cantidad: p.cantidad, precio: p.precio })),
            idCliente: idCliente.value,
            metodo: metodo.value,
            descuento: descuento.value,
            validez: validez.value
        }, { boton: btnAccion });
        if (!res) return;
        alertaPersonalizada(res.type, res.msg);
        if (res.type == 'success') {
            vaciarCarrito();
            document.querySelector('#buscarCliente').value = '';
            idCliente.value = '';
            telefonoCliente.value = '';
            direccionCliente.innerHTML = '';
            descuento.value = '';
            if (tblHistorial) tblHistorial.ajax.reload(null, false);
            await verReporte(res.idCotizacion);
            inputBuscarCodigo.focus();
        }
    })

    //cargar datos con el plugin datatables
    tblHistorial = $('#tblHistorial').DataTable({
        ajax: {
            url: base_url + 'cotizaciones/listar',
            dataSrc: ''
        },
        columns: [
            { data: 'fecha' },
            { data: 'hora' },
            { data: 'total' },
            { data: 'nombre' },
            { data: 'validez' },
            { data: 'metodo' },
            { data: 'acciones' }
        ],
        language: {
            url: base_url + 'assets/js/espanol.json'
        },
        dom,
        buttons,
        responsive: true,
        order: [[0, 'desc']],
    });

})

//cargar productos (lo llama busqueda.js cada vez que cambia el carrito)
function mostrarProducto() {
    renderCarrito(tblNuevaCotizacion);
}

async function verReporte(idCotizacion) {
    const result = await Swal.fire({
        title: '¿Desea generar reporte?',
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: 'Ticket',
        denyButtonText: 'Factura',
        cancelButtonText: 'Cerrar',
    });
    if (result.isConfirmed) {
        window.open(base_url + 'cotizaciones/reporte/ticked/' + idCotizacion, '_blank');
    } else if (result.isDenied) {
        window.open(base_url + 'cotizaciones/reporte/factura/' + idCotizacion, '_blank');
    }
}
