const formulario = document.querySelector('#formulario');
const correo = document.querySelector('#correo');
const clave = document.querySelector('#clave');
const btnLogin = formulario.querySelector('button[type="submit"]');

const errorCorreo = document.querySelector('#errorCorreo');
const errorClave = document.querySelector('#errorClave');

document.addEventListener('DOMContentLoaded', function () {
    correo.focus();
    formulario.addEventListener('submit', async function (e) {
        e.preventDefault();
        errorCorreo.textContent = '';
        errorClave.textContent = '';
        if (correo.value.trim() == '') {
            errorCorreo.textContent = 'EL CORREO ES REQUERIDO';
            correo.focus();
            return;
        }
        if (clave.value == '') {
            errorClave.textContent = 'LA CONTRASEÑA ES REQUERIDO';
            clave.focus();
            return;
        }
        const res = await apiPost(base_url + 'principal/validar', new FormData(this), { boton: btnLogin });
        if (!res) return;
        if (res.type == 'success') {
            // Entra directo: sin esperas artificiales. El botón queda desactivado mientras carga.
            botonCargando(btnLogin, true);
            window.location = base_url + 'admin';
        } else {
            alertaPersonalizada(res.type, res.msg);
            clave.select();
        }
    });
})
