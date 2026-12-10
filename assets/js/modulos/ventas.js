const tblNuevaVenta = document.querySelector("#tblNuevaVenta tbody");

const idCliente = document.querySelector("#idCliente");
const buscarCliente = document.querySelector("#buscarCliente");
const telefonoCliente = document.querySelector("#telefonoCliente");
const direccionCliente = document.querySelector("#direccionCliente");
const errorCliente = document.querySelector("#errorCliente");

const descuento = document.querySelector("#descuento");
const metodo = document.querySelector("#metodo");
const impresion_directa = document.querySelector("#impresion_directa");

const pagar_con = document.querySelector("#pagar_con");
const totalPagarHidden = document.querySelector("#totalPagarHidden");
const cambio = document.querySelector("#cambio");
const serieVenta = document.querySelector("#serieVenta");

const btnExcel = document.querySelector("#btnExcel");
const pagoRapido = document.querySelector("#pagoRapido");

// Sin cliente elegido el id va vacío y el servidor vende al "Consumidor final" (DIAN 222222222222).
const ID_CLIENTE_GENERICO = "";

document.addEventListener("DOMContentLoaded", function () {
  //autocomplete clientes
  $("#buscarCliente").autocomplete({
    delay: 300,
    source: function (request, response) {
      $.ajax({
        url: base_url + "clientes/buscar",
        dataType: "json",
        data: { term: request.term },
        success: function (data) {
          response(data);
          errorCliente.textContent = data.length > 0 ? "" : "NO HAY CLIENTE";
        },
        error: function () {
          response([]);
        },
      });
    },
    minLength: 2,
    select: function (event, ui) {
      telefonoCliente.value = ui.item.telefono;
      // La dirección se muestra como texto (no se interpreta como HTML).
      direccionCliente.innerHTML = '<i class="fas fa-home"></i> ' + escaparHtml(textoPlano(ui.item.direccion));
      idCliente.value = ui.item.id;
    },
  });
  // Si se edita o se borra el nombre, se descarta el cliente elegido y se vuelve al
  // consumidor final (así el texto del buscador nunca queda con el id de otro cliente).
  buscarCliente.addEventListener("input", function () {
    idCliente.value = ID_CLIENTE_GENERICO;
    telefonoCliente.value = "";
    direccionCliente.innerHTML = '<i class="fas fa-home"></i>';
    if (this.value.trim() === "") errorCliente.textContent = "";
  });

  //completar venta
  btnAccion.addEventListener("click", completarVenta);

  // Atajos de la venta (con el foco en cualquier campo): F2 cobrar, F8 pagar con, F9 cliente.
  // F3/F4 (buscar por código/nombre) están en busqueda.js.
  document.addEventListener("keydown", function (e) {
    if (hayVentanaAbierta()) return;
    if (e.key === "F2") {
      e.preventDefault();
      completarVenta();
    } else if (e.key === "F8") {
      e.preventDefault();
      pagar_con.focus();
      pagar_con.select();
    } else if (e.key === "F9") {
      e.preventDefault();
      buscarCliente.focus();
      buscarCliente.select();
    }
  });
  metodo.addEventListener("change", calcularCambio);

  // Pago rápido: un clic pone el monto en "Pagar con"; Enter o F2 cobra.
  pagoRapido.addEventListener("click", function (e) {
    const btn = e.target.closest("button[data-monto]");
    if (!btn) return;
    pagar_con.value = btn.dataset.monto;
    calcularCambio();
    pagar_con.focus();
  });

  //cargar datos con el plugin datatables
  tblHistorial = $("#tblHistorial").DataTable({
    processing: true,
    serverSide: true,
    searchDelay: 400,
    pageLength: 10,
    deferRender: true,
    ajax: {
      url: base_url + "ventas/listarServerSide",
      type: "POST",
    },
    columns: [
      { data: "fecha" },
      { data: "hora" },
      { data: "total" },
      { data: "nombre" },
      { data: "serie" },
      { data: "metodo" },
      { data: "ganancia", orderable: false },
      { data: "acciones", orderable: false, searchable: false },
    ],
    language: { url: base_url + "assets/js/espanol.json" },
    dom,
    buttons,
    responsive: true,
    order: [[0, "desc"]],
  });

  //calcular cambio y descuento
  pagar_con.addEventListener("input", calcularCambio);
  descuento.addEventListener("input", calcularCambio);
  // Enter en "Pagar con" cobra la venta.
  pagar_con.addEventListener("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      completarVenta();
    }
  });

  if (btnExcel) {
    btnExcel.addEventListener("click", () => {
      const desde = document.querySelector("#desde").value;
      const hasta = document.querySelector("#hasta").value;

      if (!desde || !hasta) {
        alertaPersonalizada("warning", "Seleccione un rango de fechas");
        return;
      }
      if (desde > hasta) {
        alertaPersonalizada("warning", "La fecha 'Desde' no puede ser mayor que 'Hasta'");
        return;
      }

      const url = `${base_url}ventas/exportarExcel?desde=${encodeURIComponent(desde)}&hasta=${encodeURIComponent(hasta)}`;
      window.open(url, "_blank");
    });
  }
});

//cargar productos (lo llama busqueda.js cada vez que cambia el carrito)
function mostrarProducto() {
  renderCarrito(tblNuevaVenta, { precioEditable: true });
}

// busqueda.js avisa cada vez que cambia el total del carrito.
function alCambiarCarrito(total) {
  totalPagarHidden.value = total ? total.toFixed(2) : "";
  calcularCambio();
}

/** Total con descuento, cambio y validaciones en vivo. */
function calcularCambio() {
  const subtotal = parseFloat(totalPagarHidden.value) || 0;
  const valorDescuento = descuento.value.trim() === "" ? 0 : aNumero(descuento.value);
  const descuentoValido = !isNaN(valorDescuento) && valorDescuento >= 0 && valorDescuento <= subtotal;
  descuento.classList.toggle("is-invalid", !descuentoValido);

  const total = descuentoValido ? redondear2(subtotal - valorDescuento) : subtotal;
  totalPagar.value = subtotal ? formatoMoneda(total) : "";
  dibujarPagoRapido(total);

  const pago = aNumero(pagar_con.value);
  if (pagar_con.value.trim() === "" || isNaN(pago)) {
    cambio.value = "";
    pagar_con.classList.toggle("is-invalid", pagar_con.value.trim() !== "");
    cambio.classList.remove("is-invalid");
    return;
  }
  pagar_con.classList.remove("is-invalid");
  const valorCambio = redondear2(pago - total);
  cambio.value = valorCambio.toFixed(2);
  // Pago insuficiente en contado: se marca en rojo.
  const insuficiente = metodo.value === "CONTADO" && valorCambio < 0;
  cambio.classList.toggle("is-invalid", insuficiente);
  cambio.classList.toggle("text-success", !insuficiente);
  cambio.classList.toggle("text-danger", insuficiente);
}

/**
 * Montos sugeridos para pagar: el exacto y los billetes "redondos" más cercanos por encima
 * del total. Se calculan con la escala del total, así sirven para cualquier moneda
 * (26.50 -> 30, 40, 50, 100; 18,700 -> 20,000, 50,000, 100,000).
 */
function sugerenciasPago(total) {
  if (!(total > 0)) return [];
  const billetes = [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000, 200000, 500000];
  const montos = [];
  billetes.forEach((b) => {
    if (b < total / 10) return; // billetes demasiado chicos para este total
    const monto = Math.ceil(total / b) * b;
    if (monto > total && !montos.includes(monto)) montos.push(monto);
  });
  return montos.sort((a, b) => a - b).slice(0, 4);
}

function dibujarPagoRapido(total) {
  if (!pagoRapido) return;
  if (metodo.value !== "CONTADO" || !(total > 0)) {
    pagoRapido.innerHTML = "";
    return;
  }
  const etiqueta = (n) => (Number.isInteger(n) ? n.toLocaleString("en-US") : formatoMoneda(n));
  let html = `<button type="button" class="btn btn-sm btn-success" data-monto="${total.toFixed(2)}" title="Paga justo el total">Exacto</button>`;
  sugerenciasPago(total).forEach((m) => {
    html += `<button type="button" class="btn btn-sm btn-outline-secondary" data-monto="${m}">${etiqueta(m)}</button>`;
  });
  pagoRapido.innerHTML = html;
}

async function completarVenta() {
  if (btnAccion.disabled) return;
  if (!listaCarrito.length) {
    alertaPersonalizada("warning", "CARRITO VACIO");
    inputBuscarCodigo.focus();
    return;
  }
  if (metodo.value == "") {
    alertaPersonalizada("warning", "EL METODO ES REQUERIDO");
    return;
  }
  const subtotal = totalCarrito();
  const valorDescuento = descuento.value.trim() === "" ? 0 : aNumero(descuento.value);
  if (isNaN(valorDescuento) || valorDescuento < 0 || valorDescuento > subtotal) {
    alertaPersonalizada("warning", "EL DESCUENTO NO ES VÁLIDO");
    descuento.focus();
    return;
  }
  const pago = pagar_con.value.trim() === "" ? 0 : aNumero(pagar_con.value);
  if (isNaN(pago) || pago < 0) {
    alertaPersonalizada("warning", "EL MONTO 'PAGAR CON' NO ES VÁLIDO");
    pagar_con.focus();
    return;
  }
  const total = redondear2(subtotal - valorDescuento);
  if (metodo.value === "CONTADO" && pagar_con.value.trim() !== "" && pago < total) {
    alertaPersonalizada("warning", "EL PAGO ES MENOR AL TOTAL (" + formatoMoneda(total) + ")");
    pagar_con.focus();
    return;
  }
  if (metodo.value === "CREDITO" && idCliente.value === ID_CLIENTE_GENERICO) {
    alertaPersonalizada("warning", "PARA VENDER A CRÉDITO SELECCIONE EL CLIENTE");
    buscarCliente.focus();
    return;
  }

  const datos = {
    productos: listaCarrito.map((p) => ({ id: p.id, cantidad: p.cantidad, precio: p.precio })),
    idCliente: idCliente.value,
    metodo: metodo.value,
    descuento: valorDescuento,
    pago: pago,
    impresion: impresion_directa.checked,
  };

  const res = await apiPost(base_url + "ventas/registrarVenta", datos, { boton: btnAccion });
  if (!res) return;
  if (res.type !== "success" && /CAJA/i.test(res.msg || "")) {
    // Sin caja abierta: se ofrece ir directo a abrirla (el carrito queda guardado).
    const ir = await Swal.fire({
      icon: "warning",
      title: res.msg,
      text: "Debe abrir su caja para registrar ventas. El carrito queda guardado.",
      showCancelButton: true,
      confirmButtonText: "Ir a Cajas",
      cancelButtonText: "Cerrar",
    });
    if (ir.isConfirmed) window.location = base_url + "cajas";
    return;
  }
  alertaPersonalizada(res.type, res.msg);
  if (res.type !== "success") return;

  // Venta guardada: se deja la pantalla lista para la siguiente, sin recargar.
  vaciarCarrito();
  limpiarCamposVenta();
  if (res.siguienteSerie && serieVenta) serieVenta.value = res.siguienteSerie;
  if (tblHistorial) tblHistorial.ajax.reload(null, false);

  // Si ya se imprimió directo, no se pregunta de nuevo.
  if (!impresion_directa.checked) {
    await verReporte(res.idVenta);
  }
  // Listo para escanear el siguiente producto.
  setTimeout(() => inputBuscarCodigo.focus(), 50);
}

async function verReporte(idVenta) {
  const result = await Swal.fire({
    title: "¿Qué acción desea realizar?",
    showDenyButton: true,
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-receipt"></i> Ticket',
    denyButtonText: '<i class="fas fa-file-pdf"></i> Factura',
    cancelButtonText: '<i class="fas fa-envelope"></i> Enviar correo',
    cancelButtonColor: "#3085d6",
    confirmButtonColor: "#28a745",
    denyButtonColor: "#ffc107",
    returnFocus: false,
    footer: '<button id="btnCerrar" type="button" class="swal2-styled" style="background-color: #d33;">Cerrar (Esc)</button>',
    didOpen: () => {
      document.getElementById("btnCerrar").addEventListener("click", () => Swal.close());
    },
  });

  if (result.isConfirmed) {
    // Opción 1: Ticket (impresión directa en el servidor)
    try {
      const response = await fetch(base_url + "ventas/reporte/ticked/" + idVenta, { credentials: "same-origin" });
      alertaPersonalizada(
        response.ok ? "success" : "error",
        response.ok ? "Orden de impresión enviada" : "Error al conectar con la impresora"
      );
    } catch (e) {
      alertaPersonalizada("error", "Error al conectar con la impresora");
    }
  } else if (result.isDenied) {
    // Opción 2: Factura
    window.open(base_url + "ventas/reporte/factura/" + idVenta, "_blank");
  } else if (result.dismiss === Swal.DismissReason.cancel) {
    // Opción 3: Enviar correo
    const ok = await confirmar("¿Enviar ticket de venta al correo?", "Asegúrese de que el cliente tiene correo registrado.", "Sí, enviar");
    if (ok) {
      Swal.fire({ title: "Enviando correo...", allowOutsideClick: false, didOpen: () => Swal.showLoading() });
      const res = await apiPost(base_url + "ventas/enviarCorreo/" + idVenta);
      Swal.close();
      if (res) alertaPersonalizada(res.type, res.msg);
    }
  }
}

async function anularVenta(idVenta) {
  const ok = await confirmar("¿Está seguro de anular la venta?", "El stock de los productos cambiará.", "Sí, anular");
  if (!ok) return;
  const res = await apiPost(base_url + "ventas/anular/" + idVenta);
  if (!res) return;
  alertaPersonalizada(res.type, res.msg);
  if (res.type == "success") {
    tblHistorial.ajax.reload(null, false);
  }
}

function limpiarCliente() {
  buscarCliente.value = "";
  telefonoCliente.value = "";
  idCliente.value = ID_CLIENTE_GENERICO; // cliente genérico por defecto
  direccionCliente.innerHTML = '<i class="fas fa-home"></i>';
  errorCliente.textContent = "";
}

function limpiarCamposVenta() {
  if (inputBuscarCodigo) inputBuscarCodigo.value = "";
  if (inputBuscarNombreVentas) inputBuscarNombreVentas.value = "";
  limpiarCliente();
  descuento.value = "";
  pagar_con.value = "";
  cambio.value = "";
  totalPagar.value = "";
  totalPagarHidden.value = "";
  descuento.classList.remove("is-invalid");
  pagar_con.classList.remove("is-invalid");
  cambio.classList.remove("is-invalid");
}
