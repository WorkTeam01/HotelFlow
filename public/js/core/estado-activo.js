/**
 * Flujo único de activación / desactivación de un registro (clientes, tarifas, tipos de
 * habitación). Un botón con la clase `.cambiar-estado-activo` expone por data-*:
 *   data-id, data-estado (1 activo / 0 inactivo), data-nombre, data-endpoint (ruta relativa
 *   a BASE_URL), data-entidad ("Cliente"), data-aviso-desactivar y data-aviso-activar.
 * Confirma con SweetAlert, hace POST con el token CSRF en el cuerpo y recarga la vista.
 * El servidor recalcula el nuevo estado desde la BD: solo se le envía el id.
 */
(function ($) {
    'use strict';

    $(document).on('click', '.cambiar-estado-activo', function (e) {
        e.preventDefault();

        var d = this.dataset;
        var activo = parseInt(d.estado, 10) === 1;
        var entidad = d.entidad || 'registro';
        var nombre = d.nombre ? ' "' + escapeHtml(d.nombre) + '"' : '';

        Swal.fire({
            title: (activo ? '¿Desactivar ' : '¿Activar ') + escapeHtml(entidad) + nombre + '?',
            text: activo ? d.avisoDesactivar : d.avisoActivar,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: activo ? themeColor('danger') : themeColor('success'),
            cancelButtonColor: themeColor('secondary'),
            confirmButtonText: activo ? 'Sí, desactivar' : 'Sí, activar',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            mostrarCarga('Procesando...', 'Espere un momento mientras se actualiza el estado.');

            $.ajax({
                url: BASE_URL + d.endpoint,
                type: 'POST',
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: { id: d.id, csrf_token: CSRF_TOKEN },
                success: function (response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Estado actualizado',
                            text: response.message,
                            timer: 1600,
                            showConfirmButton: false
                        }).then(function () {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({ icon: 'error', confirmButtonColor: themeColor('danger'), title: 'Error', text: response.message });
                    }
                },
                error: function () {
                    Swal.fire({
                        icon: 'error',
                        confirmButtonColor: themeColor('danger'),
                        title: 'Error',
                        text: 'Ocurrió un error en la comunicación con el servidor'
                    });
                }
            });
        });
    });
})(jQuery);
