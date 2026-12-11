$(document).ready(function () {
    // Inicializar DataTable para la tabla de personas
    initDataTable('#tablaPersonas', {
        titulo: 'Clientes Registrados',
        archivo: 'clientes_registrados',
        subtitulo: 'Listado de clientes del sistema',
        descripcionExcel: 'Registro de clientes del sistema',
        entidad: 'clientes',
        columnas: [0, 1, 2, 3, 4, 5],
        columnasImpresion: [0, 1, 2, 3],
        longitudPagina: 5,
        menuLongitud: [3, 5, 10, 25, 50]
    });
});
