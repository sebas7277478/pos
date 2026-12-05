const tblNuevaCompra = document.querySelector('#tblNuevaCompra tbody');
const serie = document.querySelector('#serie');
//provedores
const idProveedor = document.querySelector('#idProveedor');
const telefonoProveedor = document.querySelector('#telefonoProveedor');
const direccionProveedor = document.querySelector('#proveedorDireccion');
const errorProveedor = document.querySelector('#errorProveedor');

const metodo = document.querySelector('#metodo');

const idProveedorPagos = document.querySelector('#buscarProveedorPagos');
const idCreditoCompra = document.querySelector('#idCreditoCompra');
const telefono = document.querySelector('#telProveedor');
const direccion = document.querySelector('#dirProveedor');
const abonado = document.querySelector('#abonoCompra');
const restante = document.querySelector('#restanteCompra');
const fecha = document.querySelector('#fecha');
const monto = document.querySelector('#monto_total');
const monto_abonar = document.querySelector('#monto_abonar');
const errorProveedorPagos = document.querySelector('#errorProveedorPagos');

const btnAccionAbonar = document.querySelector('#btnAccionAbonar');
const nuevoPago = document.querySelector('#nuevoPago');

const modalPagos = new bootstrap.Modal('#modalPagos');

document.addEventListener('DOMContentLoaded', function () {
    //autocomplete proveedores
    $("#buscarProveedor").autocomplete({
        source: function (request, response) {
            $.ajax({
                url: base_url + 'proveedor/buscar',
                dataType: "json",
                data: {
                    term: request.term
                },
                success: function (data) {
                    response(data);
                    if (data.length > 0) {
                        errorProveedor.textContent = '';
                    } else {
                        errorProveedor.textContent = 'NO HAY PROVEEDOR CON ESE NOMBRE';
                    }
                }
            });
        },
        minLength: 2,
        select: function (event, ui) {
            idProveedor.value = ui.item.id;
            telefonoProveedor.value = ui.item.telefono;
            direccionProveedor.textContent = textoPlano(ui.item.direccion);
            serie.focus();
        }
    });

     //autocomplete proveedores para pagos
     $("#buscarProveedorPagos").autocomplete({
        source: function (request, response) {
            $.ajax({
                url: base_url + 'compras/buscarCreditoActivo',
                dataType: "json",
                data: {
                    term: request.term
                },
                success: function (data) {
                    response(data);
                    if (data.length > 0) {
                        errorProveedorPagos.textContent = '';
                    } else {
                        errorProveedorPagos.textContent = 'NO HAY CREDITOS CON EL PROVEEDOR';
                    }
                }
            });
        },
        minLength: 2,
        select: function (event, ui) {
            telefono.value = ui.item.telefono;
            direccion.textContent = textoPlano(ui.item.direccion);
            idCreditoCompra.value = ui.item.id;
            idProveedorPagos.value = ui.item.id;
            abonado.value = ui.item.abonado;
            restante.value = ui.item.restante;
            fecha.value = ui.item.fecha;
            monto.value = ui.item.monto;          
            monto_abonar.focus();
        }
    });

    //completar compra
    btnAccion.addEventListener('click', async function () {
        if (!listaCarrito.length) {
            alertaPersonalizada('warning', 'CARRITO VACIO');
            return;
        } else if (idProveedor.value == ''
            && telefonoProveedor.value == '') {
            alertaPersonalizada('warning', 'EL PROVEEDOR ES REQUERIDO');
            return;
        } else if (serie.value == '') {
            alertaPersonalizada('warning', 'LA SERIE ES REQUERIDO');
            return;
        } else if (metodo.value == '') {
            alertaPersonalizada('warning', 'EL METODO ES REQUERIDO');
            return;
        }
        const res = await apiPost(base_url + 'compras/registrarCompra', {
            productos: listaCarrito.map((p) => ({ id: p.id, cantidad: p.cantidad, precio: p.precio })),
            idProveedor: idProveedor.value,
            metodo: metodo.value,
            serie: serie.value,
        }, { boton: btnAccion });
        if (!res) return;
        alertaPersonalizada(res.type, res.msg);
        if (res.type == 'success') {
            vaciarCarrito();
            limpiarProveedor();
            serie.value = '';
            if (tblHistorial) tblHistorial.ajax.reload(null, false);
            await verReporte(res.idCompra);
            inputBuscarCodigo.focus();
        }
    })

    //mostrar historial
    //cargar datos con el plugin datatables
    tblHistorial = $('#tblHistorial').DataTable({
        ajax: {
            url: base_url + 'compras/listar',
            dataSrc: ''
        },
        columns: [
            { data: 'fecha' },
            { data: 'hora' },
            { data: 'total' },
            { data: 'nombre' },
            { data: 'serie' },
            { data: 'metodo' },
            { data: 'acciones' },
        ],
        language: {
            url: base_url + 'assets/js/espanol.json'
        },
        dom,
        buttons,
        responsive: true,
        order: [[0, 'desc']],
    });

    //levantar modal pagos

    nuevoPago.addEventListener('click', function() {
        idProveedorPagos.value = '';
        telefono.value = '';
        idCreditoCompra.value = '';
        direccion.innerHTML = '';
        abonado.value = '';
        restante.value = '';
        fecha.value = '';
        monto.value = '';
        monto_abonar.value = '';
        modalPagos.show();
    })

    
    btnAccionAbonar.addEventListener('click', async function () {

        if(idCreditoCompra.value == '' && telefono.value == ''){
            alertaPersonalizada('warning', 'BUSCA Y SELECCIONA UN PROVEEDOR');
        }else if(monto_abonar.value == '' || isNaN(aNumero(monto_abonar.value)) || aNumero(monto_abonar.value) <= 0){
            alertaPersonalizada('warning', 'INGRESE UN MONTO VÁLIDO');
        } else if(parseFloat(restante.value) < aNumero(monto_abonar.value)) {
            alertaPersonalizada('warning', 'INGRESE MENOR A RESTANTE');
        } else {
            const res = await apiPost(base_url + 'compras/registrarAbonoCompras', {
                idCreditoCompra: idCreditoCompra.value,
                monto_abonar: monto_abonar.value,
            }, { boton: btnAccionAbonar });
            if (!res) return;
            alertaPersonalizada(res.type, res.msg);
            if (res.type == 'success') {
                modalPagos.hide();
                tblHistorial.ajax.reload(null, false);
            }
        }
    })

})

//cargar productos (lo llama busqueda.js cada vez que cambia el carrito)
function mostrarProducto() {
    renderCarrito(tblNuevaCompra);
}

function limpiarProveedor() {
    document.querySelector('#buscarProveedor').value = '';
    idProveedor.value = '';
    telefonoProveedor.value = '';
    direccionProveedor.innerHTML = '';
}

async function verReporte(idCompra) {
    const result = await Swal.fire({
        title: '¿Desea generar reporte?',
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: 'Ticket',
        denyButtonText: 'Factura',
        cancelButtonText: 'Cerrar',
    });
    if (result.isConfirmed) {
        window.open(base_url + 'compras/reporte/ticked/' + idCompra, '_blank');
    } else if (result.isDenied) {
        window.open(base_url + 'compras/reporte/factura/' + idCompra, '_blank');
    }
}

async function anularCompra(idCompra) {
    const ok = await confirmar('¿Está seguro de anular la compra?', 'El stock de los productos cambiará.', 'Sí, anular');
    if (!ok) return;
    const res = await apiPost(base_url + 'compras/anular/' + idCompra);
    if (!res) return;
    alertaPersonalizada(res.type, res.msg);
    if (res.type == 'success') {
        tblHistorial.ajax.reload(null, false);
    }
}
