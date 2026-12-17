const tblNuevaVenta = document.querySelector("#tblNuevaVenta tbody");

const idCliente = document.querySelector("#idCliente");
const buscarCliente = document.querySelector("#buscarCliente");
const telefonoCliente = document.querySelector("#telefonoCliente");
const direccionCliente = document.querySelector("#direccionCliente");
const errorCliente = document.querySelector("#errorCliente");

const descuento = document.querySelector("#descuento");
const metodo = document.querySelector("#metodo");
const impresion_directa = document.querySelector("#impresion_directa");
const impresion_navegador = document.querySelector("#impresion_navegador");

const pagar_con = document.querySelector("#pagar_con");
const totalPagarHidden = document.querySelector("#totalPagarHidden");
const cambio = document.querySelector("#cambio");
const serieVenta = document.querySelector("#serieVenta");

const btnExcel = document.querySelector("#btnExcel");
const pagoRapido = document.querySelector("#pagoRapido");

const ID_CLIENTE_GENERICO = "";

document.addEventListener("DOMContentLoaded", function () {
  // "Imprimir en este PC": se recuerda en este navegador (cada computador de caja tiene su propia preferencia).
  // Es excluyente con "Impresión Directa" (la del servidor) para no imprimir el ticket dos veces.
  try {
    if (impresion_navegador && localStorage.getItem("pos_imprimir_en_este_pc") === "1") impresion_navegador.checked = true;
  } catch (e) {}
  if (impresion_navegador) {
    impresion_navegador.addEventListener("change", () => {
      if (impresion_navegador.checked && impresion_directa) impresion_directa.checked = false;
      try { localStorage.setItem("pos_imprimir_en_este_pc", impresion_navegador.checked ? "1" : "0"); } catch (e) {}
    });
  }
  if (impresion_directa) {
    impresion_directa.addEventListener("change", () => {
      if (impresion_directa.checked && impresion_navegador) {
        impresion_navegador.checked = false;
        try { localStorage.setItem("pos_imprimir_en_este_pc", "0"); } catch (e) {}
      }
    });
  }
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
      direccionCliente.innerHTML = '<i class="fas fa-home"></i> ' + escaparHtml(textoPlano(ui.item.direccion));
      idCliente.value = ui.item.id;
    },
  });
  buscarCliente.addEventListener("input", function () {
    idCliente.value = ID_CLIENTE_GENERICO;
    telefonoCliente.value = "";
    direccionCliente.innerHTML = '<i class="fas fa-home"></i>';
    if (this.value.trim() === "") errorCliente.textContent = "";
  });

  btnAccion.addEventListener("click", completarVenta);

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

  pagoRapido.addEventListener("click", function (e) {
    const btn = e.target.closest("button[data-monto]");
    if (!btn) return;
    pagar_con.value = btn.dataset.monto;
    calcularCambio();
    pagar_con.focus();
  });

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

  pagar_con.addEventListener("input", calcularCambio);
  descuento.addEventListener("input", calcularCambio);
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

function mostrarProducto() {
  renderCarrito(tblNuevaVenta, { precioEditable: true });
}

function alCambiarCarrito(total) {
  totalPagarHidden.value = total ? total.toFixed(2) : "";
  calcularCambio();
}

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
  const insuficiente = metodo.value === "CONTADO" && valorCambio < 0;
  cambio.classList.toggle("is-invalid", insuficiente);
  cambio.classList.toggle("text-success", !insuficiente);
  cambio.classList.toggle("text-danger", insuficiente);
}

function sugerenciasPago(total) {
  if (!(total > 0)) return [];
  const billetes = [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000, 200000, 500000];
  const montos = [];
  billetes.forEach((b) => {
    if (b < total / 10) return;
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
    impresion: impresion_directa.checked && !(impresion_navegador && impresion_navegador.checked),
  };

  const res = await apiPost(base_url + "ventas/registrarVenta", datos, { boton: btnAccion });
  if (!res) return;
  if (res.type !== "success" && /CAJA/i.test(res.msg || "")) {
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

  vaciarCarrito();
  limpiarCamposVenta();
  if (res.siguienteSerie && serieVenta) serieVenta.value = res.siguienteSerie;
  if (tblHistorial) tblHistorial.ajax.reload(null, false);

  if (impresion_navegador && impresion_navegador.checked) {
    imprimirEnEstePC(res.idVenta);
  } else if (!impresion_directa.checked) {
    await verReporte(res.idVenta);
  }
  setTimeout(() => inputBuscarCodigo.focus(), 50);
}

// Carga el ticket en un marco oculto; el propio ticket llama a window.print() al cargar.
function imprimirEnEstePC(idVenta) {
  let marco = document.getElementById("marcoTicket");
  if (!marco) {
    marco = document.createElement("iframe");
    marco.id = "marcoTicket";
    marco.style.cssText = "position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden";
    document.body.appendChild(marco);
  }
  marco.src = base_url + "ventas/ticketNavegador/" + idVenta + "?t=" + Date.now();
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
    window.open(base_url + "ventas/reporte/factura/" + idVenta, "_blank");
  } else if (result.dismiss === Swal.DismissReason.cancel) {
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
  idCliente.value = ID_CLIENTE_GENERICO;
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

