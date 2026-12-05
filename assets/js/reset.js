const btnAccion = document.querySelector('#btnAccion');
const correo = document.querySelector('#correo');
document.addEventListener('DOMContentLoaded', function(){
    btnAccion.addEventListener('click', function(){
        if (correo.value == '') {
            Swal.fire({
                toast: true,
                position: 'top-right',
                icon: 'warning',
                title: 'EL CORREO ES REQUERIDO',
                showConfirmButton: false,
                timer: 2000
            })
        }else{
            apiPost(base_url + 'principal/enviarCorreo/' + encodeURIComponent(correo.value.trim()), null, { boton: btnAccion })
                .then((res) => {
                    if (res) alertaPersonalizada(res.type, res.msg);
                });
        }
    })
})
