// Funciones comunes de los módulos CRUD. La comunicación con el servidor está en api.js.

const firstTabEl = document.querySelector("#nav-tab button:last-child");
const firstTab = firstTabEl ? new bootstrap.Tab(firstTabEl) : null;

const primerTabEl = document.querySelector("#nav-tab button:first-child");
const primerTab = primerTabEl ? new bootstrap.Tab(primerTabEl) : null;

/**
 * Envía un formulario de registro/edición.
 * Devuelve la respuesta del servidor (o null si hubo error) para que el módulo pueda continuar.
 */
async function insertarRegistros(url, idFormulario, tbl, idButton, accion) {
  const res = await apiPost(url, new FormData(idFormulario), { boton: idButton });
  if (!res) return null;

  alertaPersonalizada(res.type, res.msg);

  if (res.type == "success") {
    // Manejo de clave (para usuarios)
    if (accion && typeof clave !== "undefined") {
      clave.removeAttribute("readonly");
    }
    idFormulario.reset();
    const idField = document.querySelector("#id");
    if (idField) idField.value = "";
    if (idButton) idButton.textContent = "Registrar";
    if (tbl != null) {
      tbl.ajax.reload(null, false);
    }
    // En cajas se actualiza la gráfica; en los demás módulos se vuelve a la lista.
    if (typeof movimientos === "function") {
      movimientos();
    } else if (primerTab) {
      primerTab.show();
    }
  }
  return res;
}

async function eliminarRegistros(url, tbl) {
  const ok = await confirmar(
    "¿Está seguro de eliminar?",
    "El registro no se eliminará de forma permanente, solo cambiará el estado.",
    "Sí, eliminar"
  );
  if (!ok) return;
  const res = await apiPost(url);
  if (!res) return;
  alertaPersonalizada(res.type, res.msg);
  if (res.type == "success") tbl.ajax.reload(null, false);
}

async function restaurarRegistros(url, tbl) {
  const ok = await confirmar("¿Está seguro de restaurar?", "", "Sí, restaurar");
  if (!ok) return;
  const res = await apiPost(url);
  if (!res) return;
  alertaPersonalizada(res.type, res.msg);
  if (res.type == "success") tbl.ajax.reload(null, false);
}
