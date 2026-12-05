const btnAccion = document.querySelector('#btnAccion');
const nueva_clave = document.querySelector('#nueva_clave');
const confirmar_clave = document.querySelector('#confirmar_clave');
const token = document.querySelector('#token');

document.addEventListener('DOMContentLoaded', function () {
    if (!btnAccion) return; // enlace no válido: la página solo muestra el aviso
    btnAccion.addEventListener('click', function () {
        if (nueva_clave.value == '' || confirmar_clave.value == '') {
            Swal.fire({
                toast: true,
                position: 'top-right',
                icon: 'warning',
                title: 'TODO LOS CAMPOS CON * SON REQUERIDOS',
                showConfirmButton: false,
                timer: 2000
            })
        } else {
            if (nueva_clave.value != confirmar_clave.value) {
                Swal.fire({
                    toast: true,
                    position: 'top-right',
                    icon: 'warning',
                    title: 'LAS CONTRASEÑAS NO COINCIDEN',
                    showConfirmButton: false,
                    timer: 2000
                })
            } else {
                apiPost(base_url + 'principal/cambiarClave', {
                    nueva: nueva_clave.value,
                    confirmar: confirmar_clave.value,
                    token: token.value,
                }, { boton: btnAccion }).then((res) => {
                    if (!res) return;
                    alertaPersonalizada(res.type, res.msg);
                    if (res.type == 'success') {
                        setTimeout(() => {
                            window.location = base_url;
                        }, 2500);
                    }
                });
            }
        }
    })
})