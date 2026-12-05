const btnLimpiar = document.querySelector('#btnLimpiar');
let tbl;
document.addEventListener('DOMContentLoaded', function(){
    //cargar datos con el plugin datatables
    tbl = $('#tblLogs').DataTable({
        ajax: {
            url: base_url + 'admin/listarLogs',
            dataSrc: ''
        },
        columns: [
            { data: 'evento' },
            { data: 'ip' },
            { data: 'detalle' },
            { data: 'fecha' }
        ],
        language: {
            url: base_url + 'assets/js/espanol.json'
        },
        dom,
        buttons,
        responsive: true,
        order: [[0, 'asc']],
    });

    btnLimpiar.addEventListener('click', async function(){
        const ok = await confirmar('¿Está seguro de limpiar?', 'Se eliminarán de forma permanente todos los registros de acceso.', 'Sí, eliminar');
        if (!ok) return;
        const res = await apiPost(base_url + 'admin/limpiraDatos', null, { boton: btnLimpiar });
        if (!res) return;
        alertaPersonalizada(res.type, res.msg);
        if (res.type == 'success') {
            tbl.ajax.reload();
        }
    })
})