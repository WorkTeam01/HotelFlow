$(document).ready(function () {
    // Inicializar DataTable
    initDataTable('#tablaTiposHabitacion', {
        titulo: 'Tipos de Habitación',
        archivo: 'tipos_habitacion',
        subtitulo: 'Tipos de habitación registrados en el sistema',
        descripcionExcel: 'Registro de tipos de habitación del sistema',
        entidad: 'Tipos',
        columnas: [0, 1, 2, 3, 4],
        columnasTexto: [4],
        longitudPagina: 5,
        menuLongitud: [3, 5, 10, 25, 50]
    });
});
