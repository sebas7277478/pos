const monto_inicial = document.querySelector("#monto_inicial");
const btnAbrirCaja = document.querySelector("#btnAbrirCaja");

const formulario = document.querySelector("#formulario");
const monto = document.querySelector("#monto");
const descripcion = document.querySelector("#descripcion");
const btnRegistrarGasto = document.querySelector("#btnRegistrarGasto");

let tblGastos, myChart;

document.addEventListener("DOMContentLoaded", function () {
  //verficar estado
  if (btnAbrirCaja) {
    const modalCaja = document.querySelector("#modalCaja");
    if (modalCaja) modalCaja.addEventListener("shown.bs.modal", () => monto_inicial.focus());
    monto_inicial.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        btnAbrirCaja.click();
      }
    });
    btnAbrirCaja.addEventListener("click", async function () {
      const monto = aNumero(monto_inicial.value);
      if (monto_inicial.value == "" || isNaN(monto) || monto < 0) {
        alertaPersonalizada("warning", "INGRESE UN MONTO INICIAL VÁLIDO");
        monto_inicial.focus();
        return;
      }
      const res = await apiPost(base_url + "cajas/abrirCaja", { monto: monto }, { boton: btnAbrirCaja });
      if (!res) return;
      alertaPersonalizada(res.type, res.msg);
      if (res.type == "success") {
        // La página cambia de "abrir caja" a "caja abierta": aquí sí se recarga.
        botonCargando(btnAbrirCaja, true);
        setTimeout(() => window.location.reload(), 800);
      }
    });
  }
  if (formulario && document.querySelector("#reporteMovimiento")) {
    //cargar datos con el plugin datatables
    $("#tblAperturaCierre").DataTable({
      destroy: true,
      ajax: {
        url: base_url + "cajas/listar",
        dataSrc: "",
      },
      columns: [
        { data: "monto_inicial" },
        { data: "fecha_apertura" },
        { data: "fecha_cierre", type: "date" },
        { data: "monto_final" },
        { data: "total_ventas" },
        { data: "nombre" },
        { data: "accion" },
      ],
      language: {
        url: base_url + "assets/js/espanol.json",
      },
      dom,
      buttons,
      responsive: true,
      order: [[2, "desc"]],
      stateSave: false,
    });

    //Inicializar un Editor
    ClassicEditor.create(document.querySelector("#descripcion"), {
      toolbar: {
        items: [
          "selectAll",
          "|",
          "heading",
          "|",
          "bold",
          "italic",
          "outdent",
          "indent",
          "|",
          "undo",
          "redo",
          "alignment",
          "|",
          "link",
          "blockQuote",
          "insertTable",
          "mediaEmbed",
        ],
        shouldNotGroupWhenFull: true,
      },
    }).catch((error) => {
      console.error(error);
    });

    //registrar gasto
    formulario.addEventListener("submit", function (e) {
      e.preventDefault();
      if (monto.value == "") {
        alertaPersonalizada("warning", "EL MONTO ES REQUERIDO");
      } else if (descripcion.value == "") {
        alertaPersonalizada("warning", "LA DESCRIPCIÓN ES REQUERIDO");
      } else {
        const url = base_url + "cajas/registraGasto";
        insertarRegistros(url, this, tblGastos, btnRegistrarGasto, false);
      }
    });

    //cargar datos con el plugin datatables
    tblGastos = $("#tblGatos").DataTable({
      ajax: {
        url: base_url + "cajas/listarGastos",
        dataSrc: "",
      },
      columns: [
        { data: "fecha" },
        { data: "monto" },
        // La descripción viene del editor de texto: se muestra solo el texto.
        { data: "descripcion", render: (d, tipo) => (tipo === "display" ? escaparHtml(textoPlano(d)) : d) },
        { data: "foto" },
      ],
      language: {
        url: base_url + "assets/js/espanol.json",
      },
      dom,
      buttons,
      responsive: true,
      order: [[0, "desc"]],
    });

    movimientos();
  }
});

function movimientos() {
  const url = base_url + "cajas/movimientos";
  api(url).then((res) => {
    if (!res) return;
      var ctx = document.getElementById("reporteMovimiento").getContext("2d");
      if (myChart) myChart.destroy();

      myChart = new Chart(ctx, {
        type: "pie",
        data: {
          labels: ["Monto Inicial", "Ingresos", "Gastos", "Egresos", "Saldo"],
          datasets: [
            {
              backgroundColor: [
                "#0c62e0",
                "#515a62",
                "#128e0a",
                "#e4ad07",
                "#e20e22",
              ],

              hoverBackgroundColor: [
                "#0c62e0",
                "#515a62",
                "#128e0a",
                "#e4ad07",
                "#e20e22",
              ],

              data: [
                res.montoInicial,
                res.ingresos,
                res.gastos,
                res.egresos,
                res.saldo,
              ],
              borderWidth: [1, 1, 1, 1, 1],
            },
          ],
        },
        options: {
          maintainAspectRatio: false,
          cutoutPercentage: 0,
          legend: {
            position: "bottom",
            display: false,
            labels: {
              boxWidth: 8,
            },
          },
          tooltips: {
            displayColors: false,
          },
        },
      });

      let html = `<li class="list-group-item d-flex bg-transparent justify-content-between align-items-center">
                    <div><i class="fas fa-check-circle"></i> Monto Inicial</div> <span class="badge bg-primary rounded-pill">${res.moneda + " " + res.inicialDecimal}</span>
                </li>
                <li class="list-group-item d-flex bg-transparent justify-content-between align-items-center">
                    <div><i class="fas fa-check-circle"></i> Ingresos </div> <span class="badge bg-secondary rounded-pill">${res.moneda + " " + res.ingresosDecimal}</span>
                </li>
                <li class="list-group-item d-flex bg-transparent justify-content-between align-items-center">
                    <div><i class="fas fa-check-circle"></i> Gastos</div> <span class="badge bg-success rounded-pill">${res.moneda + " " + res.gastosDecimal}</span>
                </li>
                <li class="list-group-item d-flex bg-transparent justify-content-between align-items-center">
                    <div><i class="fas fa-check-circle"></i> Egresos </div> <span class="badge bg-warning rounded-pill">${res.moneda + " " + res.egresosDecimal}</span>
                </li>
                <li class="list-group-item d-flex bg-transparent justify-content-between align-items-center">
                    <div><i class="fas fa-check-circle"></i> Saldo </div> <span class="badge bg-danger rounded-pill">${res.moneda + " " + res.saldoDecimal}</span>
                </li>`;
      document.querySelector("#listaMovimientos").innerHTML = html;
      });;
}

async function cerrarCaja(boton) {
  const ok = await confirmar(
    "¿Está seguro de cerrar la caja?",
    "Los movimientos siguientes irán a una nueva caja.",
    "Sí, cerrar"
  );
  if (!ok) return;
  const res = await apiPost(base_url + "cajas/cerrarCaja", null, { boton: boton instanceof HTMLElement ? boton : null });
  if (!res) return;
  alertaPersonalizada(res.type, res.msg);
  if (res.type == "success") {
    setTimeout(() => window.location.reload(), 800);
  }
}
