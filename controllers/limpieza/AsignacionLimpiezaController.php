<?php

// Los dashboards llaman a accionesEstado() sin instanciar el controlador: el modelo debe cargarse con el archivo.
require_once __DIR__ . '/../../models/AsignacionLimpieza.php';

/**
 * Controlador de Asignaciones de Limpieza
 * 
 * Gestiona las operaciones relacionadas con las asignaciones de limpieza
 * 
 * @author Sistema de Alojamiento
 * @version 1.0
 */
class AsignacionLimpiezaController
{
    /**
     * Modelo de AsignacionLimpieza
     * @var AsignacionLimpieza
     */
    private $modelo;

    /**
     * Constructor de la clase
     */
    public function __construct()
    {
        $this->modelo = new AsignacionLimpieza();
    }

    /**
     * Presentación única de un estado de asignación de limpieza: etiqueta, color, badge e icono.
     * Fuente única para el listado, los dashboards y el historial de la habitación.
     * Vocabulario: amarillo=pendiente, azul=en progreso, verde=completada, gris=verificada.
     *
     * @param string $estado Estado almacenado en asignaciones_limpieza.estado
     * @return array{label:string,clase:string,badge:string,icono:string,orden:int}
     */
    public static function estadoAsignacion(string $estado): array
    {
        switch ($estado) {
            case 'pendiente':
                $ui = ['label' => 'Pendiente', 'clase' => 'warning', 'icono' => 'clock', 'orden' => 1];
                break;
            case 'enprogreso':
                $ui = ['label' => 'En progreso', 'clase' => 'primary', 'icono' => 'sync-alt fa-spin', 'orden' => 2];
                break;
            case 'completada':
                $ui = ['label' => 'Completada', 'clase' => 'success', 'icono' => 'check-circle', 'orden' => 3];
                break;
            case 'verificada':
                $ui = ['label' => 'Verificada', 'clase' => 'secondary', 'icono' => 'clipboard-check', 'orden' => 4];
                break;
            default:
                $ui = ['label' => ucfirst($estado), 'clase' => 'secondary', 'icono' => 'question-circle', 'orden' => 99];
                break;
        }

        $ui['badge'] = 'badge-' . $ui['clase'];
        return $ui;
    }

    /**
     * Botones de cambio de estado que el servidor aceptaría para este cargo. Limpieza solo
     * avanza sus propias asignaciones; el Administrador opera sobre cualquiera.
     *
     * @return array<int,array{estado:string,label:string,icono:string,clase:string,titulo:string}>
     */
    public static function accionesEstado(string $estado, string $cargo, bool $esDueno): array
    {
        if ($cargo === 'Limpieza' && !$esDueno) {
            return [];
        }

        $botones = [
            'enprogreso' => ['label' => 'Iniciar', 'icono' => 'fa-sync-alt', 'clase' => 'primary', 'titulo' => 'Marcar en progreso'],
            'completada' => ['label' => 'Completar', 'icono' => 'fa-check', 'clase' => 'success', 'titulo' => 'Marcar como completada'],
            'verificada' => ['label' => 'Verificar', 'icono' => 'fa-clipboard-check', 'clase' => 'secondary', 'titulo' => 'Verificar limpieza'],
        ];

        $acciones = [];
        foreach (AsignacionLimpieza::TRANSICIONES[$estado] ?? [] as $destino) {
            if (AsignacionLimpieza::transicionPermitida($estado, $destino, $cargo) && isset($botones[$destino])) {
                $acciones[] = ['estado' => $destino] + $botones[$destino];
            }
        }
        return $acciones;
    }

    /**
     * Crear y editar asignaciones es de Administrador y Recepcionista; Limpieza solo avanza las suyas.
     */
    public static function puedeGestionar(string $cargo): bool
    {
        return in_array($cargo, ['Administrador', 'Recepcionista'], true);
    }

    /**
     * Muestra la lista de asignaciones de limpieza
     * 
     * @return array Lista de asignaciones de limpieza
     */
    public function index()
    {
        return $this->modelo->getAll();
    }

    /**
     * Obtiene una asignación de limpieza por su ID
     * 
     * @param int $id ID de la asignación de limpieza
     * @return array|bool Datos de la asignación de limpieza o false si no existe
     */
    public function getById($id)
    {
        return $this->modelo->getById($id);
    }

    /**
     * Obtiene todas las habitaciones disponibles para asignaciones
     * 
     * @param int|null $id_asignacion ID de asignación actual (para edición)
     * @return array Lista de habitaciones
     */
    public function getHabitaciones($id_asignacion = null)
    {
        // Convertir a entero si no es null
        if ($id_asignacion !== null) {
            $id_asignacion = (int)$id_asignacion;

            // Verificar que exista la asignación
            $asignacion = $this->modelo->getById($id_asignacion);
            if (!$asignacion) {
                return [];
            }
        }

        // Obtener las habitaciones
        return $this->modelo->getHabitaciones($id_asignacion);
    }

    /**
     * Obtiene todos los usuarios de limpieza
     * 
     * @return array Lista de usuarios de limpieza
     */
    public function getUsuariosLimpieza()
    {
        return $this->modelo->getUsuariosLimpieza();
    }

    /**
     * Crea una asignación de limpieza vía AJAX
     * 
     * @return array Respuesta JSON con el resultado de la operación
     */
    public function crearAjax()
    {
        // Verificar método de solicitud
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => 'Método no permitido'
            ];
        }

        if (!self::puedeGestionar((string)($_SESSION['usuario_cargo'] ?? ''))) {
            return [
                'success' => false,
                'message' => 'No tiene permisos para gestionar asignaciones de limpieza'
            ];
        }

        // Preparar datos
        $datos = [
            'idusuario' => isset($_POST['idusuario']) ? (int)$_POST['idusuario'] : 0,
            'idhabitacion' => isset($_POST['idhabitacion']) ? (int)$_POST['idhabitacion'] : 0,
            'fecha' => isset($_POST['fecha']) ? trim($_POST['fecha']) : '',
            'hora' => isset($_POST['hora']) ? trim($_POST['hora']) : '',
            'observaciones' => isset($_POST['observaciones']) ? trim($_POST['observaciones']) : null
        ];

        // Sanitizar datos
        $datos = $this->modelo->sanitizarDatos($datos);

        // Crear asignación
        if ($this->modelo->crear($datos)) {
            $id = $this->modelo->getLastInsertId();
            $asignacion = $this->modelo->getById($id);
            return [
                'success' => true,
                'message' => 'Asignación de limpieza creada correctamente',
                'asignacion' => $asignacion
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al crear la asignación de limpieza: ' . $this->modelo->getLastError()
            ];
        }
    }

    /**
     * Actualiza una asignación de limpieza vía AJAX
     * 
     * @return array Respuesta JSON con el resultado de la operación
     */
    public function actualizarAjax()
    {
        // Verificar método de solicitud
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => 'Método no permitido'
            ];
        }

        if (!self::puedeGestionar((string)($_SESSION['usuario_cargo'] ?? ''))) {
            return [
                'success' => false,
                'message' => 'No tiene permisos para gestionar asignaciones de limpieza'
            ];
        }

        // Obtener ID de la asignación
        $id = isset($_POST['idasignacion']) ? (int)$_POST['idasignacion'] : 0;
        if (!$id) {
            return [
                'success' => false,
                'message' => 'ID de asignación no válido'
            ];
        }

        // Verificar que la asignación existe
        $asignacion = $this->modelo->getById($id);
        if (!$asignacion) {
            return [
                'success' => false,
                'message' => 'La asignación de limpieza no existe'
            ];
        }

        // Preparar datos
        $datos = [
            'idusuario' => isset($_POST['idusuario']) ? (int)$_POST['idusuario'] : $asignacion['idusuario'],
            'idhabitacion' => isset($_POST['idhabitacion']) ? (int)$_POST['idhabitacion'] : $asignacion['idhabitacion'],
            'fecha' => isset($_POST['fecha']) ? trim($_POST['fecha']) : $asignacion['fecha'],
            'hora' => isset($_POST['hora']) ? trim($_POST['hora']) : $asignacion['hora'],
            'observaciones' => isset($_POST['observaciones']) ? trim($_POST['observaciones']) : $asignacion['observaciones']
        ];

        // Sanitizar datos
        $datos = $this->modelo->sanitizarDatos($datos);

        // Actualizar asignación
        if ($this->modelo->actualizar($id, $datos)) {
            $asignacion = $this->modelo->getById($id);
            return [
                'success' => true,
                'message' => 'Asignación de limpieza actualizada correctamente',
                'asignacion' => $asignacion
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al actualizar la asignación de limpieza: ' . $this->modelo->getLastError()
            ];
        }
    }

    /**
     * Cambia el estado de una asignación de limpieza vía AJAX
     * 
     * @return array Respuesta JSON con el resultado de la operación
     */
    public function cambiarEstadoAjax()
    {
        // Verificar método de solicitud
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success' => false,
                'message' => 'Método no permitido'
            ];
        }

        // Obtener datos
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $estado = isset($_POST['estado']) ? trim($_POST['estado']) : '';

        if (!$id || !$estado) {
            return [
                'success' => false,
                'message' => 'Datos incompletos'
            ];
        }

        // Validar estado
        if (!in_array($estado, ['pendiente', 'enprogreso', 'completada', 'verificada'])) {
            return [
                'success' => false,
                'message' => 'Estado no válido'
            ];
        }

        $idSesion = (int)($_SESSION['usuario_id'] ?? 0);
        $cargo = (string)($_SESSION['usuario_cargo'] ?? '');

        if ($this->modelo->actualizarEstado($id, $estado, $idSesion, $cargo)) {
            // Texto para mensaje
            $mensajes = [
                'pendiente' => 'pendiente',
                'enprogreso' => 'en progreso',
                'completada' => 'completada',
                'verificada' => 'verificada'
            ];

            return [
                'success' => true,
                'message' => 'Asignación de limpieza marcada como ' . $mensajes[$estado],
                'nuevo_estado' => $estado
            ];
        } else {
            return [
                'success' => false,
                'message' => $this->modelo->getLastError()
            ];
        }
    }

    /**
     * Obtiene estadísticas de asignaciones de limpieza
     * 
     * @return array Estadísticas
     */
    public function getEstadisticas()
    {
        return $this->modelo->getEstadisticas();
    }
}
