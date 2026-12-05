/**
 * api.js - Comunicación con el servidor (AJAX) para todo el sistema.
 *
 * Todas las pantallas usan api() en lugar de XMLHttpRequest / fetch sueltos, así:
 *  - Si falla la red, el servidor responde con error o la sesión expiró, el usuario SIEMPRE ve un mensaje.
 *  - El botón que lanzó la acción se desactiva y muestra "procesando" hasta que llega la respuesta
 *    (evita dobles clics: ventas dobles, cierres dobles, etc.).
 *  - Las peticiones que modifican datos (POST) llevan el token CSRF.
 *
 * Requiere: SweetAlert2 (Swal) y las constantes globales base_url y CSRF_TOKEN.
 */

/** Escapa texto para insertarlo dentro de HTML (evita que un nombre con <script> se ejecute). */
function escaparHtml(valor) {
  if (valor === null || valor === undefined) return "";
  return String(valor)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");
}

/** Convierte un texto a número; acepta coma decimal. Devuelve NaN si no es un número. */
function aNumero(valor) {
    if (valor === null || valor === undefined) return NaN;
    const texto = String(valor).trim().replace(/\s/g, '').replace(',', '.');
    if (texto === '' || !/^-?\d*\.?\d+$/.test(texto)) return NaN;
    return parseFloat(texto);
}
/** Igual que number_format($n, 2) de PHP: 1,234.50 */
function formatoMoneda(n) {
    return (isFinite(n) ? n : 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function redondear2(n) {
    return Math.round((n + Number.EPSILON) * 100) / 100;
}

/** Quita etiquetas HTML y devuelve solo el texto (sin ejecutar nada: se usa DOMParser). */
function textoPlano(html) {
  if (!html) return "";
  const doc = new DOMParser().parseFromString(String(html), "text/html");
  return (doc.body.textContent || "").trim();
}

/** Toast en la esquina. Los errores y advertencias duran más para que se alcancen a leer. */
function alertaPersonalizada(type, msg) {
  const tipo = ["success", "error", "warning", "info", "question"].includes(type) ? type : "info";
  const duracion = tipo === "success" || tipo === "info" ? 2000 : 4500;
  Swal.fire({
    toast: true,
    position: "top-right",
    icon: tipo,
    title: msg,
    showConfirmButton: false,
    timer: duracion,
    timerProgressBar: duracion > 2000,
  });
}

/** Ventana de confirmación. Devuelve true si el usuario aceptó. */
async function confirmar(titulo, texto = "", textoBoton = "Sí, continuar") {
  const r = await Swal.fire({
    title: titulo,
    text: texto,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#3085d6",
    cancelButtonColor: "#d33",
    confirmButtonText: textoBoton,
    cancelButtonText: "Cancelar",
    focusCancel: true,
  });
  return r.isConfirmed;
}

let _avisoSesionMostrado = false;
/** La sesión expiró: se avisa una sola vez y se lleva al login (el carrito queda guardado). */
function sesionExpirada(msg) {
  if (_avisoSesionMostrado) return;
  _avisoSesionMostrado = true;
  Swal.fire({
    icon: "warning",
    title: "Sesión expirada",
    text: msg || "Su sesión terminó. Inicie sesión de nuevo; lo que tenía en el carrito no se pierde.",
    confirmButtonText: "Ir al inicio de sesión",
    allowOutsideClick: false,
    allowEscapeKey: false,
  }).then(() => {
    window.location = base_url;
  });
}

/** Desactiva un botón mostrando un spinner, y lo restaura después. */
function botonCargando(boton, cargando) {
  if (!boton) return;
  if (cargando) {
    if (boton.dataset.cargando === "1") return;
    boton.dataset.cargando = "1";
    boton.dataset.htmlOriginal = boton.innerHTML;
    boton.disabled = true;
    boton.setAttribute("aria-busy", "true");
    boton.innerHTML =
      '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Procesando...';
  } else {
    if (boton.dataset.cargando !== "1") return;
    boton.disabled = false;
    boton.removeAttribute("aria-busy");
    boton.innerHTML = boton.dataset.htmlOriginal;
    delete boton.dataset.cargando;
    delete boton.dataset.htmlOriginal;
  }
}

/** Interpreta la respuesta como JSON. Si PHP imprimió avisos antes del JSON, intenta recuperarlo. */
function _leerJson(texto) {
  if (!texto) return null;
  try {
    return JSON.parse(texto);
  } catch (e) {
    const inicio = texto.search(/[\[{]/);
    if (inicio > 0) {
      try {
        const datos = JSON.parse(texto.slice(inicio));
        console.warn("El servidor envió texto antes del JSON:", texto.slice(0, inicio));
        return datos;
      } catch (e2) {
        /* sigue abajo */
      }
    }
    return undefined;
  }
}

/**
 * Petición al servidor.
 * @param {string} url
 * @param {object} [op]
 * @param {string} [op.method='GET']  'POST' para todo lo que modifica datos.
 * @param {FormData|object|string} [op.body]  FormData se envía tal cual; un objeto se envía como JSON.
 * @param {HTMLElement} [op.boton]  botón a desactivar mientras se espera.
 * @param {boolean} [op.silencioso=false]  no mostrar alertas de error (el llamador las maneja).
 * @returns {Promise<any|null>} los datos JSON, o null si hubo un error (ya se avisó al usuario).
 */
async function api(url, op = {}) {
  const method = (op.method || "GET").toUpperCase();
  const boton = op.boton || null;
  const avisar = (tipo, msg) => {
    if (!op.silencioso) alertaPersonalizada(tipo, msg);
  };

  // Evita el doble clic: si el botón ya está procesando, no se envía otra vez.
  if (boton && boton.dataset.cargando === "1") return null;

  const headers = { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" };
  if (method !== "GET") headers["X-CSRF-Token"] = typeof CSRF_TOKEN !== "undefined" ? CSRF_TOKEN : "";

  let body = op.body === undefined ? null : op.body;
  if (body !== null && !(body instanceof FormData) && typeof body !== "string") {
    body = JSON.stringify(body);
    headers["Content-Type"] = "application/json";
  }

  botonCargando(boton, true);
  try {
    let resp;
    try {
      resp = await fetch(url, { method, headers, body, credentials: "same-origin" });
    } catch (e) {
      avisar("error", "Sin conexión con el servidor. Revise la red e intente de nuevo.");
      return null;
    }

    const texto = await resp.text();
    const datos = _leerJson(texto);

    if (resp.status === 401 || (datos && datos.sesion === false)) {
      sesionExpirada(datos && datos.msg);
      return null;
    }
    // Si la sesión expiró y el servidor redirigió al login, llega HTML en lugar de JSON.
    if (datos === undefined && resp.redirected) {
      if (resp.url.includes("admin/permisos")) {
        avisar("warning", "No tiene permiso para esta acción.");
      } else {
        sesionExpirada();
      }
      return null;
    }
    if (datos === undefined || datos === null) {
      console.error("Respuesta no válida de " + url + " (HTTP " + resp.status + "):", texto.slice(0, 2000));
      avisar("error", "Error en el servidor (" + resp.status + "). Si se repite, avise al administrador.");
      return null;
    }
    if (!resp.ok) {
      avisar(datos.type || "error", datos.msg || "Error en el servidor (" + resp.status + ").");
      return null;
    }
    return datos;
  } finally {
    botonCargando(boton, false);
  }
}

/** Atajo para POST. */
function apiPost(url, body, op = {}) {
  return api(url, Object.assign({}, op, { method: "POST", body: body === undefined ? null : body }));
}

// --- jQuery (autocompletar, DataTables): mismos encabezados y mismo manejo de sesión/errores ---
if (window.jQuery) {
  jQuery.ajaxSetup({
    headers: {
      "X-Requested-With": "XMLHttpRequest",
      "X-CSRF-Token": typeof CSRF_TOKEN !== "undefined" ? CSRF_TOKEN : "",
    },
  });
  jQuery(document).ajaxError(function (evento, xhr, ajustes, error) {
    if (xhr.status === 401) {
      sesionExpirada(xhr.responseJSON && xhr.responseJSON.msg);
    } else if (xhr.status === 0 && error !== "abort") {
      alertaPersonalizada("error", "Sin conexión con el servidor.");
    }
  });
  if (jQuery.fn.dataTable) {
    // Seguridad: los datos de las tablas se muestran como TEXTO (un producto o cliente llamado
    // "<script>..." no se ejecuta). Solo estas columnas, que arma el propio servidor, llevan HTML.
    const COLUMNAS_HTML = ["acciones", "accion", "imagen", "foto", "estado"];
    jQuery.extend(true, jQuery.fn.dataTable.defaults, {
      columnDefs: [
        {
          targets: "_all",
          render: function (dato, tipo, fila, meta) {
            if (tipo !== "display" || dato === null || dato === undefined) return dato;
            const columna = meta.settings.aoColumns[meta.col].mData;
            if (COLUMNAS_HTML.includes(columna)) return dato;
            // La dirección se guarda con formato (editor): se muestra solo su texto.
            if (columna === "direccion") return escaparHtml(textoPlano(dato));
            return escaparHtml(dato);
          },
        },
      ],
    });
    // En lugar del alert() nativo de DataTables, un aviso normal.
    jQuery.fn.dataTable.ext.errMode = "none";
    jQuery(document).on("error.dt", function (e, settings, techNote, message) {
      console.error("DataTables:", message);
      if (!_avisoSesionMostrado) alertaPersonalizada("error", "No se pudieron cargar los datos de la tabla.");
    });
  }
}
