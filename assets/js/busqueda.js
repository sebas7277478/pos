/**
 * busqueda.js - Búsqueda de productos y carrito (ventas, compras, cotizaciones, apartados).
 *
 * El carrito vive en localStorage (no se pierde al recargar) y se calcula en el navegador:
 * agregar, cambiar cantidad o precio NO hace peticiones al servidor. El servidor vuelve a
 * validar stock y precios al cobrar (la venta se rechaza si ya no hay stock).
 *
 * Cada módulo define mostrarProducto() con renderCarrito(...) y, si quiere, alCambiarCarrito(total).
 */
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

//para filtro por rango de fechas
const desde = document.querySelector('#desde');
const hasta = document.querySelector('#hasta');

// En ventas y apartados se controla el stock; en compras se usa el precio de compra.
const carritoControlaStock = nombreKey === 'posVenta' || nombreKey === 'posApartados';
const carritoUsaPrecioCompra = nombreKey === 'posCompra';

let listaCarrito = [], tblHistorial;

// ---------------------------------------------------------------------------
// Utilidades numéricas
// ---------------------------------------------------------------------------
function totalCarrito() {
    return redondear2(listaCarrito.reduce((t, p) => t + (aNumero(p.precio) || 0) * (parseInt(p.cantidad) || 0), 0));
}

// ---------------------------------------------------------------------------
// Persistencia
// ---------------------------------------------------------------------------
/**
 * Lee el carrito guardado y descarta lo que no sirva (JSON dañado, elementos vacíos,
 * filas sin id, cantidades o precios no numéricos). Un dato malo guardado en el
 * navegador ya no puede bloquear la pantalla de venta.
 */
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
            // Precio inválido: se marca y se toma el del producto al sincronizar.
            precio: !isNaN(precio) && precio > 0 ? precio : undefined,
        });
        if (vistos[clave]) {
            vistos[clave].cantidad += item.cantidad; // el mismo producto dos veces: se suma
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
        // Almacenamiento lleno o bloqueado (modo privado): el carrito sigue funcionando en memoria.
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

/**
 * Al abrir la página se completan nombre/stock de lo que ya estaba en el carrito
 * (una sola petición) y se avisa si algún producto ya no tiene stock suficiente.
 */
async function sincronizarCarrito() {
    if (!listaCarrito.length) return;
    const res = await apiPost(base_url + 'productos/mostrarDatos', listaCarrito, { silencioso: true });
    if (!res || !Array.isArray(res.productos)) return;
    const avisos = [];
    // Productos que ya no existen en la base: se quitan del carrito.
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

// ---------------------------------------------------------------------------
// Dibujar el carrito (lo usan todos los módulos)
// ---------------------------------------------------------------------------
/**
 * @param {HTMLElement} tbody
 * @param {object} op
 * @param {boolean} [op.precioEditable=false] muestra el precio como campo editable (ventas)
 */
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
    // Eventos por delegación: se registran una sola vez por tabla.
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

/** Actualiza solo el subtotal de una fila y el total (no redibuja la tabla, no se pierde el foco). */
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

// ---------------------------------------------------------------------------
// Operaciones del carrito
// ---------------------------------------------------------------------------
//agregar productos a localStorage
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

//eliminar productos del carrito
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

// ---------------------------------------------------------------------------
// Búsqueda de productos
// ---------------------------------------------------------------------------
/**
 * Busca por código y agrega al carrito. Acepta "cantidad*código" (ej. 3*7751234) para
 * agregar varias unidades de una vez: se escribe "3*" y luego se escanea.
 */
async function buscarProducto(valor) {
    valor = valor.trim();
    if (valor === '') return;
    errorBusqueda.textContent = '';
    let cantidad = 1;
    const conCantidad = valor.match(/^(\d{1,5})\s*\*\s*(.+)$/);
    if (conCantidad) {
        cantidad = parseInt(conCantidad[1], 10);
        valor = conCantidad[2].trim();
        if (cantidad < 1) {
            errorBusqueda.textContent = 'LA CANTIDAD DEBE SER MAYOR A 0';
            inputBuscarCodigo.select();
            return;
        }
    }
    const res = await api(base_url + 'productos/buscarPorCodigo/' + encodeURIComponent(valor));
    inputBuscarCodigo.value = '';
    inputBuscarCodigo.focus();
    if (!res) return;
    if (res.estado) {
        const d = res.datos;
        const precio = carritoUsaPrecioCompra ? d.precio_compra : d.precio_venta;
        agregarProducto(d.id, cantidad, d.cantidad, precio, d.descripcion, d.precio_compra);
    } else {
        errorBusqueda.textContent = 'CODIGO NO EXISTE: ' + valor;
    }
}

/** Cambia a búsqueda por código (F3) o por nombre (F4) y deja el cursor listo. */
function modoBusqueda(porNombre) {
    const radio = porNombre ? nombre : barcode;
    radio.checked = true;
    radio.click();
}

/** ¿Hay una ventana (SweetAlert o modal de Bootstrap) abierta? Entonces los atajos no actúan. */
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

    //mostrar input para la busqueda por nombre
    nombre.addEventListener('click', function () {
        containerCodigo.classList.add('d-none');
        containerNombre.classList.remove('d-none');
        const input = inputBuscarNombre || inputBuscarNombreVentas;
        input.value = '';
        errorBusqueda.textContent = '';
        input.focus();
    })
    //mostrar input para la busqueda por codigo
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

    // Atajos comunes a todas las pantallas con carrito.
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

    //autocomplete productos
    configurarAutocompletar('#buscarProductoNombre', 'productos/buscarPorNombre');
    configurarAutocompletar('#buscarProductoNombreVentas', 'productos/buscarPorNombreVentas');

    //filtro rango de fechas (tablas que cargan todo en el navegador)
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

    // Se dibuja lo guardado y luego se completa con datos frescos del servidor.
    mostrarProducto();
    sincronizarCarrito();
})
