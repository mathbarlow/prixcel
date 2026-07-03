$(document).ready(function() {
    $('.table').each(function() {
        var $tabla = $(this);
        var tableId = $tabla.attr('id');
        
        // 3) CONDICIÓN PARA EL CONTROLADOR "INDEX" / FACTURACIÓN
        // Validamos por el ID de la tabla o por la URL
        var esFacturacion = (tableId === 'tablaPOS') || window.location.href.includes('ventas/index') || window.location.href.endsWith('/index');

        if (esFacturacion) {
            return; 
        }
        // =========================================================
        // A PARTIR DE AQUÍ SE EJECUTA SOLO PARA LAS DEMÁS TABLAS
        // =========================================================

        // 1. Clonamos el encabezado ANTES de inicializar
        $tabla.find('thead tr').clone(true).appendTo($tabla.find('thead'));
        
        // 2. Colocamos los inputs en la fila clonada
        $tabla.find('thead tr:eq(1) th').each(function(i) {
            $(this).html('<input type="text" class="form-control form-control-sm" placeholder="Filtrar..." />');
        });

        // 3. Inicializamos DataTables
        var table = $tabla.DataTable({
            stateSave: true,
            orderCellsTop: true,
            fixedHeader: true,
            layout: {
                topStart: null,
                topEnd: null,
                bottomStart: 'info',
                bottomEnd: 'paging'
            },
            language: {
                url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
            }
        });

        // 4. RECUPERAR EL ESTADO GUARDADO Y CONFIGURAR EVENTOS
        var state = table.state.loaded();

        $tabla.find('thead tr:eq(1) th').each(function(i) {
            var input = $('input', this);

            if (state && state.columns && state.columns[i] && state.columns[i].search && state.columns[i].search.search) {
                input.val(state.columns[i].search.search);
            }

            input.on('keyup change', function() {
                if (table.column(i).search() !== this.value) {
                    table.column(i).search(this.value).draw();
                }
            });
        });
    });
});