let tblUsuarios;
const formulario = document.querySelector('#formulario');
const nombres = document.querySelector('#nombres');
const apellidos = document.querySelector('#apellidos');
const correo = document.querySelector('#correo');
const telefono = document.querySelector('#telefono');
const direccion = document.querySelector('#direccion');
const clave = document.querySelector('#clave');
const rol = document.querySelector('#rol');
const id = document.querySelector('#id');

const errorNombre = document.querySelector('#errorNombre');
const errorApellido = document.querySelector('#errorApellido');
const errorCorreo = document.querySelector('#errorCorreo');
const errorTelefono = document.querySelector('#errorTelefono');
const errorDireccion = document.querySelector('#errorDireccion');
const errorClave = document.querySelector('#errorClave');
const errorRol = document.querySelector('#errorRol');

const btnAccion = document.querySelector('#btnAccion');
const btnNuevo = document.querySelector('#btnNuevo');

document.addEventListener('DOMContentLoaded', function () {
    tblUsuarios = $('#tblUsuarios').DataTable({
        ajax: {
            url: base_url + 'usuarios/listar',
            dataSrc: ''
        },
        columns: [
            { data: 'nombres' },
            { data: 'correo' },
            { data: 'telefono' },
            { data: 'direccion' },
            { data: 'rol' },
            { data: 'acciones' }
        ],
        language: {
            url: base_url + 'assets/js/espanol.json'
        },
        dom,
        buttons,
        responsive: true,
        order: [[0, 'asc']],
    });
    btnNuevo.addEventListener('click', function () {
        id.value = '';
        btnAccion.textContent = 'Registrar';
        clave.removeAttribute('readonly');
        formulario.reset();
        nombres.focus();
        limpiarCampos();
    })
    formulario.addEventListener('submit', function (e) {
        e.preventDefault();
        limpiarCampos();
        if (nombres.value == '') {
            errorNombre.textContent = 'EL NOMBRE ES REQUERIDO';
        } else if (apellidos.value == '') {
            errorApellido.textContent = 'EL APELLIDO ES REQUERIDO';
        } else if (correo.value == '') {
            errorCorreo.textContent = 'EL CORREO ES REQUERIDO';
        } else if (telefono.value == '') {
            errorTelefono.textContent = 'EL TELEFONO ES REQUERIDO';
        } else if (direccion.value == '') {
            errorDireccion.textContent = 'LA DIRECCION ES REQUERIDO';
        } else if (clave.value == '') {
            errorClave.textContent = 'LA CONTRASEÑA ES REQUERIDO';
        } else if (rol.value == '') {
            errorRol.textContent = 'EL ROL ES REQUERIDO';
        } else {
            const url = base_url + 'usuarios/registrar';
            insertarRegistros(url, this, tblUsuarios, btnAccion, true);
        }
    })

})
function eliminarUsuario(idUsuario) {
    const url = base_url + 'usuarios/eliminar/' + idUsuario;
    eliminarRegistros(url, tblUsuarios);
}
async function editarUsuario(idUsuario) {
    limpiarCampos();
    const res = await api(base_url + 'usuarios/editar/' + idUsuario);
    if (!res) return;
    id.value = res.id;
    nombres.value = res.nombre;
    apellidos.value = res.apellido;
    correo.value = res.correo;
    telefono.value = res.telefono;
    direccion.value = res.direccion;
    rol.value = res.rol;
    clave.value = '0000000';
    clave.setAttribute('readonly', 'readonly');
    btnAccion.textContent = 'Actualizar';
    firstTab.show()
}
function limpiarCampos() {
    errorNombre.textContent = '';
    errorApellido.textContent = '';
    errorCorreo.textContent = '';
    errorTelefono.textContent = '';
    errorDireccion.textContent = '';
    errorClave.textContent = '';
    errorRol.textContent = '';
}