$(document).ready(function() {
    // Configuración de Toast para SweetAlert2
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    // Nota: mostrar/ocultar contraseña (.password-toggle) se maneja de
    // forma centralizada en common-utils.js.

    // Add subtle animation to login box
    $('.login-box').addClass('login-animation');

    // Marca un campo como inválido y asocia el mensaje de error via aria-describedby
    function marcarInvalido($input, mensaje) {
        $input.addClass('is-invalid').attr('aria-invalid', 'true');
        $('#' + $input.attr('aria-describedby')).text(mensaje);
    }

    function limpiarInvalido($input) {
        $input.removeClass('is-invalid').removeAttr('aria-invalid');
        $('#' + $input.attr('aria-describedby')).text('');
    }

    // Form submission with validation
    $('#login-form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission

        const $identifier = $('input[name="identifier"]');
        const $password = $('input[name="clave"]');
        const identifier = $identifier.val().trim();
        const password = $password.val().trim();
        let isValid = true;

        // Validar que los campos no estén vacíos
        if (!identifier) {
            marcarInvalido($identifier, 'Ingrese su email o número de documento');
            isValid = false;
        } else {
            limpiarInvalido($identifier);
        }

        if (!password) {
            marcarInvalido($password, 'Ingrese su contraseña');
            isValid = false;
        } else {
            limpiarInvalido($password);
        }

        if (!isValid) {
            Toast.fire({
                icon: 'error',
                title: 'Por favor revise los campos marcados'
            });
            // Después del toast: SweetAlert restaura el foco al abrirse
            $('#login-form .is-invalid').first().trigger('focus');
            return;
        }

        // Botón en estado de carga: evita el doble envío y comunica que la petición está en curso
        const $boton = $(this).find('button[type="submit"]');
        $boton.prop('disabled', true).attr('aria-busy', 'true')
            .html('<span class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></span> Iniciando sesión...');

        this.submit();
    });

    // Volver con «Atrás» (bfcache) restaura la página con el botón aún bloqueado
    window.addEventListener('pageshow', function(e) {
        if (!e.persisted) return;
        $('#login-form button[type="submit"]').prop('disabled', false).removeAttr('aria-busy')
            .html('<i class="fas fa-sign-in-alt mr-2" aria-hidden="true"></i> Iniciar Sesión');
    });

    // Remove invalid state on input
    $('input').on('input', function() {
        limpiarInvalido($(this));
    });
});
