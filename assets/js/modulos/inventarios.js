let tblInventario;
const btnBuscar = document.querySelector('#btnBuscar');
const btnReporte = document.querySelector('#btnReporte');
const btnAjuste = document.querySelector('#btnAjuste');
const mes = document.querySelector('#mes');

const modalAjuste = new bootstrap.Modal('#modalAjuste');
const buscarCodigoAjuste = document.querySelector('#buscarCodigoAjuste');
const buscarNombreAjuste = document.querySelector('#buscarNombreAjuste');
const barcodeAjuste = document.querySelector('#barcodeAjuste');
const nombreAjuste = document.querySelector('#nombreAjuste');
const containerCodigoAjuste = document.querySelector('#containerCodigoAjuste');
const containerNombreAjuste = document.querySelector('#containerNombreAjuste');

const cantidadAjuste = document.querySelector('#cantidadAjuste');
const idProductoAjuste = document.querySelector('#idProductoAjuste');
const btnProcesar = document.querySelector('#btnProcesar');

//####### Kardex ######
const inputBuscarCodigo = document.querySelector('#buscarProductoCodigo');
const inputBuscarNombre = document.querySelector('#buscarProductoNombre');
const barcode = document.querySelector('#barcode');
const nombre = document.querySelector('#nombre');
const containerCodigo = document.querySelector('#containerCodigo');
const containerNombre = document.querySelector('#containerNombre');
const errorBusqueda = document.querySelector('#errorBusqueda');
const errorBusquedaAjuste = document.querySelector('#errorBusquedaAjuste');

document.addEventListener('DOMContentLoaded', function () {
    //cargar todo los datos
    cargarInventario(base_url + 'inventarios/listarMovimientos');

    //filtro
    btnBuscar.addEventListener('click', function () {
        if (mes.value == '') {
            alertaPersonalizada('warning', 'SELECCIONA EL MES');
        } else {
            const url = base_url + 'inventarios/listarMovimientos/' + mes.value;
            cargarInventario(url);
        }
    });
    //reporte de inventario
    btnReporte.addEventListener('click', function () {
        if (mes.value == '') {
            window.open(base_url + 'inventarios/reporte', '_blank')
        } else {
            const url = base_url + 'inventarios/reporte/' + mes.value;
            window.open(url, '_blank');
        }
    });
    //modal ajuste de inventario
    btnAjuste.addEventListener('click', function () {
        idProductoAjuste.value = '';
        buscarCodigoAjuste.value = '';
        buscarNombreAjuste.value = '';
        cantidadAjuste.value = '';
        modalAjuste.show();
    });

    //mostrar input para la busqueda por nombre
    nombreAjuste.addEventListener('click', function () {
        containerCodigoAjuste.classList.add('d-none');
        containerNombreAjuste.classList.remove('d-none');
        buscarNombreAjuste.value = '';
        idProductoAjuste.value = '';
        errorBusquedaAjuste.textContent = '';
        buscarNombreAjuste.focus();
    })
    //mostrar input para la busqueda por codigo
    barcodeAjuste.addEventListener('click', function () {
        containerNombreAjuste.classList.add('d-none');
        containerCodigoAjuste.classList.remove('d-none');
        buscarCodigoAjuste.value = '';
        idProductoAjuste.value = '';
        errorBusquedaAjuste.textContent = '';
        buscarCodigoAjuste.focus();
    })

    buscarCodigoAjuste.addEventListener('keyup', function (e) {
        if (e.keyCode === 13) {
            productoPorCodigo(e.target.value);
        }
        return;
    })

    //autocomplete productos
    $("#buscarNombreAjuste").autocomplete({
        source: function (request, response) {
            $.ajax({
                url: base_url + 'productos/buscarPorNombre',
                dataType: "json",
                data: {
                    term: request.term
                },
                success: function (data) {
                    response(data);
                    if (data.length > 0) {
                        errorBusquedaAjuste.textContent = '';
                    } else {
                        errorBusquedaAjuste.textContent = 'NO HAY PRODUCTO CON ESE NOMBRE';
                    }
                }
            });
        },
        minLength: 2,
        select: function (event, ui) {
            idProductoAjuste.value = ui.item.id;
            cantidadAjuste.focus();
        }
    });

    //procesar ajuste de inventario
    btnProcesar.addEventListener('click', async function () {
        const cantidad = aNumero(cantidadAjuste.value);
        if (idProductoAjuste.value == '') {
            alertaPersonalizada('warning', 'BUSQUE Y SELECCIONE EL PRODUCTO');
            return;
        }
        if (!Number.isInteger(cantidad) || cantidad === 0) {
            alertaPersonalizada('warning', 'LA CANTIDAD DEBE SER UN ENTERO DISTINTO DE 0 (EJ: 5 O -3)');
            cantidadAjuste.focus();
            return;
        }
        const res = await apiPost(base_url + 'inventarios/procesarAjuste', {
            idProducto: idProductoAjuste.value,
            cantidad: cantidad
        }, { boton: btnProcesar });
        if (!res) return;
        alertaPersonalizada(res.type, res.msg);
        if (res.type == 'success') {
            modalAjuste.hide();
            tblInventario.ajax.reload(null, false);
        }
    })

    //###### Kardex ######
    //mostrar input para la busqueda por nombre
    nombre.addEventListener('click', function () {
        containerCodigo.classList.add('d-none');
        containerNombre.classList.remove('d-none');
        inputBuscarNombre.value = '';
        errorBusqueda.textContent = '';
        inputBuscarNombre.focus();
    })
    //mostrar input para la busqueda por codigo
    barcode.addEventListener('click', function () {
        containerNombre.classList.add('d-none');
        containerCodigo.classList.remove('d-none');
        inputBuscarCodigo.value = '';
        errorBusqueda.textContent = '';
        inputBuscarCodigo.focus();
    })

    inputBuscarCodigo.addEventListener('keydown', async function (e) {
        if (e.key !== 'Enter' || e.target.value.trim() === '') return;
        e.preventDefault();
        errorBusqueda.textContent = '';
        const res = await api(base_url + 'productos/buscarPorCodigo/' + encodeURIComponent(e.target.value.trim()));
        if (!res) return;
        if (res.estado) {
            reporteKardex(res.datos.id);
        } else {
            errorBusqueda.textContent = 'CODIGO NO EXISTE';
        }
    })

    //autocomplete productos
    $("#buscarProductoNombre").autocomplete({
        source: function (request, response) {
            $.ajax({
                url: base_url + 'productos/buscarPorNombre',
                dataType: "json",
                data: {
                    term: request.term
                },
                success: function (data) {
                    response(data);
                    if (data.length > 0) {
                        errorBusqueda.textContent = '';
                    } else {
                        errorBusqueda.textContent = 'NO HAY PRODUCTO CON ESE NOMBRE';
                    }
                }
            });
        },
        minLength: 2,
        select: function (event, ui) {
            reporteKardex(ui.item.id);
        }
    });
})

function cargarInventario(ruta) {
    //cargar datos con el plugin datatables
    tblInventario = $('#tblInventario').DataTable({
        // Paginado y búsqueda en el servidor (hay más de 100 mil movimientos).
        processing: true,
        serverSide: true,
        searchDelay: 400,
        ajax: {
            url: ruta,
            type: 'POST'
        },
        columns: [
            { data: 'descripcion' },
            { data: 'movimiento' },
            { data: 'fecha' },
            { data: 'cantidad' }
        ],
        language: {
            url: base_url + 'assets/js/espanol.json'
        },
        dom,
        buttons,
        responsive: true,
        destroy: true,
        order: [[2, 'desc']],
    });
}

async function productoPorCodigo(valor) {
    errorBusquedaAjuste.textContent = '';
    idProductoAjuste.value = '';
    const res = await api(base_url + 'productos/buscarPorCodigo/' + encodeURIComponent(String(valor).trim()));
    if (!res) return;
    if (res.estado) {
        idProductoAjuste.value = res.datos.id;
        buscarCodigoAjuste.value = res.datos.descripcion;
        cantidadAjuste.focus();
    } else {
        errorBusquedaAjuste.textContent = 'CODIGO NO EXISTE';
    }
}

// Se abre directo (antes esperaba 2 segundos y el navegador bloqueaba la ventana emergente).
function reporteKardex(idProducto) {
    window.open(base_url + 'inventarios/kardex/' + idProducto, '_blank');
}
