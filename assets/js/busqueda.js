const inputBuscarCodigo = document.querySelector('#buscarProductoCodigo');
const inputBuscarNombre = document.querySelector('#buscarProductoNombre');
const inputBuscarNombreVentas = document.querySelector('#buscarProductoNombreVentas');
const barcode = document.querySelector('#barcode');
const nombre = document.querySelector('#nombre');
const containerCodigo = document.querySelector('#containerCodigo');
const containerNombre = document.querySelector('#containerNombre');

const errorBusqueda = document.querySelector('#errorBusqueda');

const btnAccion = document.querySelector('#btnAccion');
const totalPagar = document.querySelector('#totalPagar');

const desde = document.querySelector('#desde');
const hasta = document.querySelector('#hasta');

const carritoControlaStock = nombreKey === 'posVenta' || nombreKey === 'posApartados';
const carritoUsaPrecioCompra = nombreKey === 'posCompra';

let listaCarrito = [], tblHistorial;

function totalCarrito() {
    return redondear2(listaCarrito.reduce((t, p) => t + (aNumero(p.precio) || 0) * (parseInt(p.cantidad) || 0), 0));
}

function cargarCarrito() {
    let guardado = [];
    try {
        guardado = JSON.parse(localStorage.getItem(nombreKey) || '[]');
    } catch (e) {
        guardado = [];
    }
    if (!Array.isArray(guardado)) guardado = [];
    const vistos = {};
    listaCarrito = [];
    guardado.forEach((p) => {
        if (!p || typeof p !== 'object' || p.id === undefined || p.id === null || p.id === '') return;
        const clave = String(p.id);
        const cantidad = parseInt(p.cantidad);
        const precio = aNumero(p.precio);
        const item = Object.assign({}, p, {
            cantidad: Number.isInteger(cantidad) && cantidad > 0 ? cantidad : 1,
            precio: !isNaN(precio) && precio > 0 ? precio : undefined,
        });
        if (vistos[clave]) {
            vistos[clave].cantidad += item.cantidad;
        } else {
            vistos[clave] = item;
            listaCarrito.push(item);
        }
    });
    guardarCarrito();
}
function guardarCarrito() {
    try {
        if (listaCarrito.length) {
            localStorage.setItem(nombreKey, JSON.stringify(listaCarrito));
        } else {
            localStorage.removeItem(nombreKey);
        }
    } catch (e) {
        console.warn('No se pudo guardar el carrito en el navegador', e);
    }
}
function vaciarCarrito() {
    listaCarrito = [];
    guardarCarrito();
    mostrarProducto();
}
function buscarEnCarrito(idProducto) {
    return listaCarrito.find((p) => p.id == idProducto);
}

async function sincronizarCarrito() {
    if (!listaCarrito.length) return;
    const res = await apiPost(base_url + 'productos/mostrarDatos', listaCarrito, { silencioso: true });
    if (!res || !Array.isArray(res.productos)) return;
    const avisos = [];
    const existentes = res.productos.map((p) => String(p.id));
    const quitados = listaCarrito.length - listaCarrito.filter((p) => existentes.includes(String(p.id))).length;
    listaCarrito = listaCarrito.filter((p) => existentes.includes(String(p.id)));
    res.productos.forEach((p) => {
        const item = buscarEnCarrito(p.id);
        if (!item) return;
        item.nombre = p.nombre;
        if (p.stock !== undefined) item.stock = parseInt(p.stock);
        if (p.costo !== undefined) item.costo = p.costo;
        if (item.precio === undefined) {
            item.precio = aNumero(carritoUsaPrecioCompra ? p.costo : p.precio_actual) || 0;
        }
        if (carritoControlaStock && item.stock !== undefined && parseInt(item.cantidad) > item.stock) {
            avisos.push(p.nombre + ' (stock: ' + item.stock + ')');
        }
    });
    guardarCarrito();
    mostrarProducto();
    const mensajes = [];
    if (quitados) mensajes.push('SE QUITARON ' + quitados + ' PRODUCTO(S) QUE YA NO EXISTEN');
    if (avisos.length) mensajes.push('STOCK INSUFICIENTE: ' + avisos.join(', '));
    if (mensajes.length) {
        alertaPersonalizada('warning', mensajes.join('. '));
    }
}

function renderCarrito(tbody, op = {}) {
    if (!listaCarrito.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">CARRITO VACIO</td></tr>';
        if (totalPagar) totalPagar.value = '';
        if (typeof alCambiarCarrito === 'function') alCambiarCarrito(0);
        return;
    }
    let html = '';
    listaCarrito.forEach((p) => {
        const id = escaparHtml(p.id);
        const precio = aNumero(p.precio) || 0;
        const subtotal = precio * (parseInt(p.cantidad) || 0);
        const stockInfo = carritoControlaStock && p.stock !== undefined
            ? `<small class="text-muted d-block">Stock: ${escaparHtml(p.stock)}</small>` : '';
        const celdaPrecio = op.precioEditable
            ? `<input type="number" class="form-control inputPrecio" data-id="${id}" value="${precio.toFixed(2)}" min="0" step="0.01" aria-label="Precio">`
            : formatoMoneda(precio);
        html += `<tr data-id="${id}">
            <td>${escaparHtml(p.nombre || ('Producto #' + p.id))}${stockInfo}</td>
            <td width="150">${celdaPrecio}</td>
            <td width="110"><input type="number" class="form-control inputCantidad" data-id="${id}" value="${escaparHtml(p.cantidad)}" min="1" step="1" aria-label="Cantidad"></td>
            <td class="celdaSubtotal">${formatoMoneda(subtotal)}</td>
            <td><button class="btn btn-sm btn-danger btnEliminar" data-id="${id}" type="button" title="Quitar"><i class="fas fa-trash"></i></button></td>
        </tr>`;
    });
    tbody.innerHTML = html;
    actualizarTotales();
    if (!tbody.dataset.eventosCarrito) {
        tbody.dataset.eventosCarrito = '1';
        tbody.addEventListener('change', function (e) {
            if (e.target.classList.contains('inputCantidad')) {
                cambiarCantidad(e.target.dataset.id, e.target.value, e.target);
            } else if (e.target.classList.contains('inputPrecio')) {
                cambiarPrecio(e.target.dataset.id, e.target.value, e.target);
            }
        });
        tbody.addEventListener('click', function (e) {
            const btn = e.target.closest('.btnEliminar');
            if (btn) eliminarProducto(btn.dataset.id);
        });
    }
}

function actualizarFila(idProducto) {
    const item = buscarEnCarrito(idProducto);
    const fila = document.querySelector(`tr[data-id="${CSS.escape(String(idProducto))}"]`);
    if (item && fila) {
        const celda = fila.querySelector('.celdaSubtotal');
        if (celda) celda.textContent = formatoMoneda((aNumero(item.precio) || 0) * (parseInt(item.cantidad) || 0));
    }
    actualizarTotales();
}

function actualizarTotales() {
    const total = totalCarrito();
    if (totalPagar) totalPagar.value = formatoMoneda(total);
    if (typeof alCambiarCarrito === 'function') alCambiarCarrito(total);
}

function agregarProducto(idProducto, cantidad, stockActual, precio, nombreProducto, costo) {
    const stock = parseInt(stockActual);
    const item = buscarEnCarrito(idProducto);
    const nuevaCantidad = (item ? parseInt(item.cantidad) : 0) + parseInt(cantidad);

    if (carritoControlaStock && (isNaN(stock) || stock <= 0 || nuevaCantidad > stock)) {
        alertaPersonalizada('warning', 'STOCK NO DISPONIBLE' + (stock > 0 ? ' (máximo ' + stock + ')' : ''));
        return;
    }
    if (item) {
        item.cantidad = nuevaCantidad;
        item.stock = isNaN(stock) ? item.stock : stock;
    } else {
        listaCarrito.push({
            id: idProducto,
            cantidad: parseInt(cantidad),
            precio: precio,
            nombre: nombreProducto,
            stock: isNaN(stock) ? undefined : stock,
            costo: costo,
        });
    }
    guardarCarrito();
    mostrarProducto();
    alertaPersonalizada('success', 'PRODUCTO AGREGADO');
}

function eliminarProducto(idProducto) {
    listaCarrito = listaCarrito.filter((p) => p.id != idProducto);
    guardarCarrito();
    mostrarProducto();
}

function cambiarCantidad(idProducto, valor, input) {
    const item = buscarEnCarrito(idProducto);
    if (!item) return;
    const cantidad = aNumero(valor);
    if (!Number.isInteger(cantidad) || cantidad < 1) {
        alertaPersonalizada('warning', 'LA CANTIDAD DEBE SER UN NÚMERO ENTERO MAYOR A 0');
        if (input) input.value = item.cantidad;
        return;
    }
    if (carritoControlaStock && item.stock !== undefined && cantidad > item.stock) {
        alertaPersonalizada('warning', 'STOCK NO DISPONIBLE (máximo ' + item.stock + ')');
        if (input) input.value = item.cantidad;
        return;
    }
    item.cantidad = cantidad;
    guardarCarrito();
    actualizarFila(idProducto);
}

function cambiarPrecio(idProducto, valor, input) {
    const item = buscarEnCarrito(idProducto);
    if (!item) return;
    const precio = aNumero(valor);
    if (isNaN(precio) || precio <= 0) {
        alertaPersonalizada('warning', 'EL PRECIO DEBE SER MAYOR A 0');
        if (input) input.value = (aNumero(item.precio) || 0).toFixed(2);
        return;
    }
    const costo = aNumero(item.costo);
    if (!carritoUsaPrecioCompra && !isNaN(costo) && precio < costo) {
        alertaPersonalizada('warning', 'ATENCIÓN: PRECIO POR DEBAJO DEL COSTO (' + formatoMoneda(costo) + ')');
    }
    item.precio = redondear2(precio);
    guardarCarrito();
    actualizarFila(idProducto);
}

async function buscarProducto(valor) {
    valor = valor.trim();
    if (valor === '') return;
    errorBusqueda.textContent = '';
    const res = await api(base_url + 'productos/buscarPorCodigo/' + encodeURIComponent(valor));
    inputBuscarCodigo.value = '';
    inputBuscarCodigo.focus();
    if (!res) return;
    if (res.estado) {
        const d = res.datos;
        const precio = carritoUsaPrecioCompra ? d.precio_compra : d.precio_venta;
        agregarProducto(d.id, 1, d.cantidad, precio, d.descripcion, d.precio_compra);
    } else {
        errorBusqueda.textContent = 'CODIGO NO EXISTE: ' + valor;
    }
}

function modoBusqueda(porNombre) {
    const radio = porNombre ? nombre : barcode;
    radio.checked = true;
    radio.click();
}

function hayVentanaAbierta() {
    return !!document.querySelector('.swal2-popup.swal2-show:not(.swal2-toast), .modal.show');
}

async function confirmarVaciarCarrito() {
    if (!listaCarrito.length) {
        inputBuscarCodigo.focus();
        return;
    }
    const ok = await confirmar('¿Vaciar el carrito?', 'Se quitarán todos los productos.', 'Sí, vaciar');
    if (ok) {
        vaciarCarrito();
        alertaPersonalizada('success', 'CARRITO VACÍO');
    }
    setTimeout(() => inputBuscarCodigo.focus(), 50);
}

function configurarAutocompletar(selector, ruta) {
    if (!document.querySelector(selector)) return;
    $(selector).autocomplete({
        delay: 300,
        source: function (request, response) {
            $.ajax({
                url: base_url + ruta,
                dataType: "json",
                data: { term: request.term },
                success: function (data) {
                    response(data);
                    errorBusqueda.textContent = data.length > 0 ? '' : 'NO HAY PRODUCTO CON ESE NOMBRE';
                },
                error: function () {
                    response([]);
                }
            });
        },
        minLength: 2,
        select: function (event, ui) {
            const precio = carritoUsaPrecioCompra ? ui.item.precio_compra : ui.item.precio_venta;
            agregarProducto(ui.item.id, 1, ui.item.stock, precio, ui.item.nombre || ui.item.label, ui.item.precio_compra);
            this.value = '';
            this.focus();
            return false;
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    cargarCarrito();

    nombre.addEventListener('click', function () {
        containerCodigo.classList.add('d-none');
        containerNombre.classList.remove('d-none');
        const input = inputBuscarNombre || inputBuscarNombreVentas;
        input.value = '';
        errorBusqueda.textContent = '';
        input.focus();
    })
    barcode.addEventListener('click', function () {
        containerNombre.classList.add('d-none');
        containerCodigo.classList.remove('d-none');
        inputBuscarCodigo.value = '';
        errorBusqueda.textContent = '';
        inputBuscarCodigo.focus();
    })

    inputBuscarCodigo.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscarProducto(e.target.value);
        } else if (e.key === 'Escape') {
            this.value = '';
            errorBusqueda.textContent = '';
        }
    })
    inputBuscarCodigo.focus();

    document.addEventListener('keydown', function (e) {
        if (hayVentanaAbierta()) return;
        if (e.key === 'F3') {
            e.preventDefault();
            modoBusqueda(false);
        } else if (e.key === 'F4') {
            e.preventDefault();
            modoBusqueda(true);
        }
    });
    const btnVaciarCarrito = document.querySelector('#btnVaciarCarrito');
    if (btnVaciarCarrito) btnVaciarCarrito.addEventListener('click', confirmarVaciarCarrito);

    configurarAutocompletar('#buscarProductoNombre', 'productos/buscarPorNombre');
    configurarAutocompletar('#buscarProductoNombreVentas', 'productos/buscarPorNombreVentas');

    if (desde && hasta) {
        const redibujar = function () {
            if (tblHistorial) tblHistorial.draw();
        };
        desde.addEventListener('change', redibujar);
        hasta.addEventListener('change', redibujar);

        $.fn.dataTable.ext.search.push(
            function (settings, data, dataIndex) {
                const FilterStart = desde.value;
                const FilterEnd = hasta.value;
                const fechaFila = (data[0] || '').trim();
                if (FilterStart == '' || FilterEnd == '') {
                    return true;
                }
                return fechaFila >= FilterStart && fechaFila <= FilterEnd;
            });
    }

    mostrarProducto();
    sincronizarCarrito();
})
