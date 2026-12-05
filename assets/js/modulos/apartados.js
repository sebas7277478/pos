const modalApartado = new bootstrap.Modal('#modalApartado');
const modalEntrega = new bootstrap.Modal('#modalEntrega');
const fecha_retiro = document.querySelector('#fecha_retiro');
const fecha_apartado = document.querySelector('#fecha_apartado');
const abono = document.querySelector('#abono');
const color = document.querySelector('#color');

const tblNuevaApartado = document.querySelector('#tblNuevoApartado tbody');

const idCliente = document.querySelector('#idCliente');
const telefonoCliente = document.querySelector('#telefonoCliente');
const direccionCliente = document.querySelector('#direccionCliente');
const errorCliente = document.querySelector('#errorCliente');

const idApartado = document.querySelector('#idApartado');
const clienteApartado = document.querySelector('#clienteApartado');
const monto_abonado = document.querySelector('#monto_abonado');
const monto_total = document.querySelector('#monto_total');
const monto_pendiente = document.querySelector('#monto_pendiente');
const btnProcesar = document.querySelector('#btnProcesar');

document.addEventListener('DOMContentLoaded', function () {
  var calendarEl = document.getElementById('calendar');
  var calendar = new FullCalendar.Calendar(calendarEl, {
    headerToolbar: {
      left: 'prev,next today',
      center: 'title',
      right: 'dayGridMonth,timeGridWeek,timeGridDay'
    },
    locale: 'es',
    events: base_url + 'apartados/listar',
    dateClick: function (info) {
      const fechaActual = document.querySelector('#fechaActual').value;
      if (fechaActual > info.dateStr) {
        alertaPersonalizada('warning', 'FECHA PASADA');
        return;
      } else {
        fecha_apartado.value = info.dateStr;
        fecha_retiro.setAttribute('min', fecha_apartado.value);
        modalApartado.show();
      }

    },
    eventClick: async function (info) {
      const res = await api(base_url + 'apartados/verDatos/' + info.event.id);
      if (!res) return;
      const totalPendiente = parseFloat(res.total) - parseFloat(res.abono);
      idApartado.value = res.id;
      clienteApartado.value = res.nombre;
      monto_abonado.value = res.abono;
      monto_total.value = res.total;
      monto_pendiente.value = totalPendiente.toFixed(2);
      modalEntrega.show();
    }
  });
  calendar.render();

  btnProcesar.addEventListener('click', async function () {
    const ok = await confirmar('¿Está seguro de procesar la entrega?', 'Se cobrará el saldo pendiente en su caja.', 'Sí, procesar');
    if (!ok) return;
    const id = idApartado.value;
    const res = await apiPost(base_url + 'apartados/procesarEntrega/' + id, null, { boton: btnProcesar });
    if (!res) return;
    alertaPersonalizada(res.type, res.msg);
    if (res.type == 'success') {
      idApartado.value = '';
      modalEntrega.hide();
      calendar.refetchEvents();
      if (tblHistorial) tblHistorial.ajax.reload(null, false);
      await verReporte(id);
    }
  })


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
            errorCliente.textContent = 'NO HAY CLIENTE';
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

  //completar apartado
  btnAccion.addEventListener('click', async function () {
    if (!listaCarrito.length) {
      alertaPersonalizada('warning', 'CARRITO VACIO');
      return;
    } else if (idCliente.value == ''
      && telefonoCliente.value == '') {
      alertaPersonalizada('warning', 'EL CLIENTE ES REQUERIDO');
      return;
    } else if (fecha_apartado.value == '') {
      alertaPersonalizada('warning', 'FECHA APARTADO ES REQUERIDO');
      return;
    } else if (fecha_retiro.value == '') {
      alertaPersonalizada('warning', 'FECHA RETIRO ES REQUERIDO');
      return;
    } else if (abono.value == '' || isNaN(aNumero(abono.value)) || aNumero(abono.value) < 0) {
      alertaPersonalizada('warning', 'INGRESE UN ABONO VÁLIDO');
      return;
    } else if (aNumero(abono.value) > totalCarrito()) {
      alertaPersonalizada('warning', 'EL ABONO NO PUEDE SER MAYOR AL TOTAL');
      return;
    } else if (fecha_retiro.value < fecha_apartado.value) {
      alertaPersonalizada('warning', 'LA FECHA DE RETIRO DEBE SER POSTERIOR AL APARTADO');
      return;
    } else {
      const res = await apiPost(base_url + 'apartados/registrarApartado', {
        productos: listaCarrito.map((p) => ({ id: p.id, cantidad: p.cantidad, precio: p.precio })),
        idCliente: idCliente.value,
        fecha_apartado: fecha_apartado.value,
        fecha_retiro: fecha_retiro.value,
        abono: abono.value,
        color: color.value
      }, { boton: btnAccion });
      if (!res) return;
      alertaPersonalizada(res.type, res.msg);
      if (res.type == 'success') {
        vaciarCarrito();
        modalApartado.hide();
        document.querySelector('#buscarCliente').value = '';
        idCliente.value = '';
        telefonoCliente.value = '';
        direccionCliente.innerHTML = '';
        abono.value = '';
        fecha_retiro.value = '';
        calendar.refetchEvents();
        if (tblHistorial) tblHistorial.ajax.reload(null, false);
        await verReporte(res.idApartado);
      }
    }

  })

  //cargar datos con el plugin datatables
  tblHistorial = $('#tblHistorial').DataTable({
    ajax: {
      url: base_url + 'apartados/listarHistorial',
      dataSrc: ''
    },
    columns: [
      { data: 'fecha_create' },
      { data: 'cliente' },
      { data: 'abono' },
      { data: 'total' },
      { data: 'fecha_apartado' },
      { data: 'fecha_retiro' },
      { data: 'estado' },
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
});

//cargar productos (lo llama busqueda.js cada vez que cambia el carrito)
function mostrarProducto() {
  renderCarrito(tblNuevaApartado);
}

async function verReporte(idApartado) {
  const result = await Swal.fire({
    title: '¿Desea generar reporte?',
    showDenyButton: true,
    showCancelButton: true,
    confirmButtonText: 'Ticket',
    denyButtonText: 'Factura',
    cancelButtonText: 'Cerrar',
  });
  if (result.isConfirmed) {
    window.open(base_url + 'apartados/reporte/ticked/' + idApartado, '_blank');
  } else if (result.isDenied) {
    window.open(base_url + 'apartados/reporte/factura/' + idApartado, '_blank');
  }
}
