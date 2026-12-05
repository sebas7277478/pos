const nombre = document.querySelector('#nombrePerfil');
const apellido = document.querySelector('#apellidoPerfil');
const correo = document.querySelector('#correoPerfil');
const telefono = document.querySelector('#telefonoPerfil');
const direccion = document.querySelector('#direccionPerfil');
const btnAccion = document.querySelector('#btnGuardarCambios');
const formularioPerfil = document.querySelector('#formularioPerfil');

document.addEventListener('DOMContentLoaded', function () {
    formularioPerfil.addEventListener('submit', function (e) {
        e.preventDefault();
        if (nombre.value == '') {
            alertaPersonalizada('warning', 'EL NOMBRE ES REQUERIDO');
        } else if (apellido.value == '') {
            alertaPersonalizada('warning', 'EL APELLIDO ES REQUERIDO');
        } else if (correo.value == '') {
            alertaPersonalizada('warning', 'EL CORREO ES REQUERIDO');
        } else if (telefono.value == '') {
            alertaPersonalizada('warning', 'EL TELEFONO ES REQUERIDO');
        } else if (direccion.value == '') {
            alertaPersonalizada('warning', 'LA DIRECCION ES REQUERIDO');
        } else {
            apiPost(base_url + 'usuarios/modificarDatos', new FormData(this), { boton: btnAccion }).then((res) => {
                if (!res) return;
                alertaPersonalizada(res.type, res.msg);
                if (res.clave) {
                    setTimeout(() => {
                        window.location = base_url + 'usuarios/salir';
                    }, 2000);
                }
            });
        }
    })
})