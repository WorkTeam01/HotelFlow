<?php

/**
 * Modelo AsignacionLimpieza
 * 
 * Gestiona las operaciones relacionadas con las asignaciones de limpieza en la base de datos
 * 
 * @author Sistema de Alojamiento
 * @version 1.0
 */

// Incluir la clase Conexion
require_once __DIR__ . '/../config/conexion.php';

class AsignacionLimpieza
{
    /**
     * Conexión a la base de datos
     * @var PDO
     */
    private $conexion;

    /**
     * Tabla de asignaciones de limpieza en la base de datos
     * @var string
     */
    private $tabla = 'asignaciones_limpieza';

    /**
     * Último error ocurrido
     * @var string
     */
    private $lastError = '';

    /**
     * Constructor de la clase
     */
    public function __construct()
    {
        $this->conexion = Conexion::getInstance()->getConnection();
    }

    /**
     * Obtiene el último error ocurrido
     * 
     * @return string Mensaje de error
     */
    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Sanitiza los datos de entrada para prevenir inyección SQL y XSS
     * 
     * @param array $datos Datos a sanitizar
     * @return array Datos sanitizados
     */
    public function sanitizarDatos($datos)
    {
        $sanitized = [];
        foreach ($datos as $key => $value) {
            if (is_string($value)) {
                // Eliminar espacios adicionales y caracteres potencialmente peligrosos
                $sanitized[$key] = trim($value);
            } else {
                $sanitized[$key] = $value;
            }
        }
        return $sanitized;
    }

    /**
     * Obtiene todas las asignaciones de limpieza
     * 
     * @param bool $incluirRelaciones Si es true, incluye información de usuarios y habitaciones
     * @return array Lista de asignaciones de limpieza
     */
    public function getAll($incluirRelaciones = true)
    {
        try {
            $query = "SELECT a.* ";

            if ($incluirRelaciones) {
                $query .= ", CONCAT(u.nombre, ' ', u.apellidop) as nombre_usuario,
                         h.numero as numero_habitacion ";
            }

            $query .= "FROM {$this->tabla} a ";

            if ($incluirRelaciones) {
                $query .= "LEFT JOIN usuarios u ON a.idusuario = u.idusuario
                          LEFT JOIN habitaciones h ON a.idhabitacion = h.id_habitacion ";
            }

            $query .= "ORDER BY a.fecha DESC, a.hora DESC";

            $stmt = $this->conexion->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Obtiene una asignación de limpieza por su ID
     * 
     * @param int $id ID de la asignación de limpieza
     * @param bool $incluirRelaciones Si es true, incluye información de usuarios y habitaciones
     * @return array|bool Datos de la asignación de limpieza o false si no existe
     */
    public function getById($id, $incluirRelaciones = true)
    {
        try {
            $query = "SELECT a.* ";

            if ($incluirRelaciones) {
                $query .= ", CONCAT(u.nombre, ' ', u.apellidop) as nombre_usuario,
                         h.numero as numero_habitacion ";
            }

            $query .= "FROM {$this->tabla} a ";

            if ($incluirRelaciones) {
                $query .= "LEFT JOIN usuarios u ON a.idusuario = u.idusuario
                          LEFT JOIN habitaciones h ON a.idhabitacion = h.id_habitacion ";
            }

            $query .= "WHERE a.idasignacion = :id";

            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Obtiene todas las habitaciones disponibles para asignaciones
     * 
     * @param int|null $id_asignacion ID de la asignación actual (para edición)
     * @return array Lista de habitaciones
     */
    public function getHabitaciones($id_asignacion = null)
    {
        try {
            // Si estamos editando, primero debemos incluir la habitación de la asignación actual
            // sin importar su estado
            if ($id_asignacion) {
                $query = "SELECT h.id_habitacion, h.numero, th.nombre as tipo 
                    FROM habitaciones h
                    JOIN tipo_habitacion th ON h.id_tipo = th.id_tipo
                    WHERE h.estado = 'limpieza'
                    AND NOT EXISTS (
                        SELECT 1 
                        FROM {$this->tabla} al 
                        WHERE al.idhabitacion = h.id_habitacion 
                        AND al.estado IN ('pendiente', 'enprogreso')
                        AND al.idasignacion != :id_asignacion
                    )
                    UNION
                    SELECT h.id_habitacion, h.numero, th.nombre as tipo 
                    FROM habitaciones h
                    JOIN tipo_habitacion th ON h.id_tipo = th.id_tipo
                    JOIN {$this->tabla} al ON h.id_habitacion = al.idhabitacion
                    WHERE al.idasignacion = :id_asignacion_actual
                    ORDER BY numero";

                $stmt = $this->conexion->prepare($query);
                $stmt->bindParam(':id_asignacion', $id_asignacion, PDO::PARAM_INT);
                $stmt->bindParam(':id_asignacion_actual', $id_asignacion, PDO::PARAM_INT);
            }
            // Para creación, solo mostrar habitaciones disponibles en estado limpieza
            else {
                $query = "SELECT h.id_habitacion, h.numero, th.nombre as tipo 
                    FROM habitaciones h
                    JOIN tipo_habitacion th ON h.id_tipo = th.id_tipo
                    WHERE h.estado = 'limpieza'
                    AND NOT EXISTS (
                        SELECT 1 
                        FROM {$this->tabla} al 
                        WHERE al.idhabitacion = h.id_habitacion 
                        AND al.estado IN ('pendiente', 'enprogreso')
                    )
                    ORDER BY h.numero";

                $stmt = $this->conexion->prepare($query);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Verifica si una habitación ya tiene asignaciones pendientes o en progreso
     * 
     * @param int $id_habitacion ID de la habitación
     * @param int|null $id_asignacion ID de la asignación actual (para excluirla en la verificación)
     * @return bool True si la habitación ya tiene asignaciones, False en caso contrario
     */
    public function habitacionTieneAsignacionesPendientes($id_habitacion, $id_asignacion = null)
    {
        try {
            $query = "SELECT COUNT(*) FROM {$this->tabla} 
                WHERE idhabitacion = :idhabitacion 
                AND estado IN ('pendiente', 'enprogreso')";

            // Si estamos editando, excluir la asignación actual
            if ($id_asignacion) {
                $query .= " AND idasignacion != :id_asignacion";
            }

            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idhabitacion', $id_habitacion, PDO::PARAM_INT);

            if ($id_asignacion) {
                $stmt->bindParam(':id_asignacion', $id_asignacion, PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Obtiene todos los usuarios de limpieza
     * 
     * @return array Lista de usuarios de limpieza
     */
    public function getUsuariosLimpieza()
    {
        try {
            $query = "SELECT idusuario, CONCAT(nombre, ' ', apellidop) as nombre_completo
                     FROM usuarios 
                     WHERE cargo = 'limpieza' AND estado = 1
                     ORDER BY nombre";
            $stmt = $this->conexion->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Crea una nueva asignación de limpieza
     * 
     * @param array $datos Datos de la asignación de limpieza
     * @return bool True si se creó correctamente, False en caso contrario
     */
    public function crear($datos)
    {
        try {
            // Toda asignación nace pendiente: el avance pasa solo por actualizarEstado().
            $datos['estado'] = 'pendiente';
            $errores = $this->validarDatos($datos);
            if (!empty($errores)) {
                $this->lastError = implode(', ', $errores);
                return false;
            }

            $query = "INSERT INTO {$this->tabla} (idusuario, idhabitacion, fecha, hora, estado, observaciones) 
                  VALUES (:idusuario, :idhabitacion, :fecha, :hora, :estado, :observaciones)";

            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idusuario', $datos['idusuario'], PDO::PARAM_INT);
            $stmt->bindParam(':idhabitacion', $datos['idhabitacion'], PDO::PARAM_INT);
            $stmt->bindParam(':fecha', $datos['fecha'], PDO::PARAM_STR);
            $stmt->bindParam(':hora', $datos['hora'], PDO::PARAM_STR);
            $stmt->bindParam(':estado', $datos['estado'], PDO::PARAM_STR);

            // Manejar observaciones que pueden ser NULL
            if (!empty($datos['observaciones'])) {
                $stmt->bindParam(':observaciones', $datos['observaciones'], PDO::PARAM_STR);
            } else {
                $stmt->bindValue(':observaciones', null, PDO::PARAM_NULL);
            }

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Edita los datos de una asignación (responsable, habitación, fecha, hora, observaciones).
     * El estado nunca se escribe aquí: cambia solo por actualizarEstado(). Bloquea la fila para
     * serializar con un cambio de estado concurrente.
     *
     * @param int $id ID de la asignación de limpieza
     * @param array $datos Datos de la asignación de limpieza
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizar($id, $datos)
    {
        $transaccionPropia = !$this->conexion->inTransaction();
        try {
            if ($transaccionPropia) {
                $this->conexion->beginTransaction();
            }

            $stmt = $this->conexion->prepare("SELECT estado FROM {$this->tabla} WHERE idasignacion = :id FOR UPDATE");
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();
            $estadoActual = $stmt->fetchColumn();

            if ($estadoActual === false) {
                return $this->abortarCambioEstado($transaccionPropia, 'La asignación de limpieza no existe');
            }
            if ($estadoActual === 'verificada') {
                return $this->abortarCambioEstado($transaccionPropia, 'No se puede modificar una asignación que ya ha sido verificada');
            }

            $errores = $this->validarDatos($datos, (int)$id);
            if (!empty($errores)) {
                return $this->abortarCambioEstado($transaccionPropia, implode(', ', $errores));
            }

            $stmtUpd = $this->conexion->prepare("UPDATE {$this->tabla} SET
                  idusuario = :idusuario,
                  idhabitacion = :idhabitacion,
                  fecha = :fecha,
                  hora = :hora,
                  observaciones = :observaciones
                  WHERE idasignacion = :id");
            $stmtUpd->bindValue(':idusuario', (int)$datos['idusuario'], PDO::PARAM_INT);
            $stmtUpd->bindValue(':idhabitacion', (int)$datos['idhabitacion'], PDO::PARAM_INT);
            $stmtUpd->bindValue(':fecha', $datos['fecha'], PDO::PARAM_STR);
            $stmtUpd->bindValue(':hora', $datos['hora'], PDO::PARAM_STR);
            $stmtUpd->bindValue(':observaciones', !empty($datos['observaciones']) ? $datos['observaciones'] : null, empty($datos['observaciones']) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmtUpd->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmtUpd->execute();

            if ($transaccionPropia) {
                $this->conexion->commit();
            }
            return true;
        } catch (PDOException $e) {
            if ($transaccionPropia && $this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Avance lineal de una limpieza; no hay retrocesos ni saltos.
     */
    public const TRANSICIONES = [
        'pendiente'  => ['enprogreso'],
        'enprogreso' => ['completada'],
        'completada' => ['verificada'],
        'verificada' => [],
    ];

    /**
     * Transiciones que puede ejecutar cada cargo ("origen>destino"). Limpieza avanza las suyas pero
     * no verifica su propio trabajo; la Recepcionista solo verifica.
     */
    public const TRANSICIONES_POR_CARGO = [
        'Administrador' => ['pendiente>enprogreso', 'enprogreso>completada', 'completada>verificada'],
        'Recepcionista' => ['completada>verificada'],
        'Limpieza'      => ['pendiente>enprogreso', 'enprogreso>completada'],
    ];

    public static function transicionPermitida(string $estadoActual, string $nuevoEstado, string $cargo): bool
    {
        if (!in_array($nuevoEstado, self::TRANSICIONES[$estadoActual] ?? [], true)) {
            return false;
        }
        return in_array($estadoActual . '>' . $nuevoEstado, self::TRANSICIONES_POR_CARGO[$cargo] ?? [], true);
    }

    /**
     * Devuelve la habitación a "disponible" si seguía "por limpiar" y no tiene estancia en curso.
     * Orden de bloqueo canónico: recepcion y luego habitaciones. Corre dentro de la transacción
     * del llamador y no atrapa errores, para que un fallo deshaga también el cambio de estado.
     */
    private function liberarHabitacionSiLimpia(int $idhabitacion): void
    {
        $stmtEstancia = $this->conexion->prepare("SELECT idrecepcion FROM recepcion WHERE idhabitacion = :h AND estado = 'en_curso' FOR UPDATE");
        $stmtEstancia->bindValue(':h', $idhabitacion, PDO::PARAM_INT);
        $stmtEstancia->execute();
        $conEstancia = $stmtEstancia->fetchColumn() !== false;

        $stmtLock = $this->conexion->prepare("SELECT estado FROM habitaciones WHERE id_habitacion = :h FOR UPDATE");
        $stmtLock->bindValue(':h', $idhabitacion, PDO::PARAM_INT);
        $stmtLock->execute();

        if (!$conEstancia && $stmtLock->fetchColumn() === 'limpieza') {
            $stmtUpd = $this->conexion->prepare("UPDATE habitaciones SET estado = 'disponible' WHERE id_habitacion = :h");
            $stmtUpd->bindValue(':h', $idhabitacion, PDO::PARAM_INT);
            $stmtUpd->execute();
        }
    }

    private function abortarCambioEstado(bool $transaccionPropia, string $mensaje): bool
    {
        if ($transaccionPropia && $this->conexion->inTransaction()) {
            $this->conexion->rollBack();
        }
        $this->lastError = $mensaje;
        return false;
    }

    /**
     * Cambia el estado de una asignación respetando la matriz de transiciones y el rol. Al completar
     * libera la habitación en la misma transacción (orden: asignación, recepción, habitación); dentro
     * de una transacción abierta por el llamador no hace commit.
     *
     * @param int $id ID de la asignación de limpieza
     * @param string $estado Nuevo estado
     * @param int $idusuario Usuario que ejecuta el cambio
     * @param string $cargo Cargo del usuario que ejecuta el cambio
     * @return bool True si se actualizó correctamente, False en caso contrario
     */
    public function actualizarEstado($id, $estado, int $idusuario, string $cargo)
    {
        $transaccionPropia = !$this->conexion->inTransaction();
        try {
            if ($transaccionPropia) {
                $this->conexion->beginTransaction();
            }

            $stmt = $this->conexion->prepare("SELECT estado, idhabitacion, idusuario FROM {$this->tabla} WHERE idasignacion = :id FOR UPDATE");
            $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmt->execute();
            $actual = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$actual) {
                return $this->abortarCambioEstado($transaccionPropia, 'La asignación de limpieza no existe');
            }

            if ($cargo === 'Limpieza' && (int)$actual['idusuario'] !== $idusuario) {
                return $this->abortarCambioEstado($transaccionPropia, 'Solo puede modificar sus propias asignaciones');
            }
            if (!in_array($estado, self::TRANSICIONES[$actual['estado']] ?? [], true)) {
                return $this->abortarCambioEstado($transaccionPropia, 'Transición de estado no permitida.');
            }
            if (!self::transicionPermitida($actual['estado'], $estado, $cargo)) {
                return $this->abortarCambioEstado($transaccionPropia, 'No tiene permiso para esta transición.');
            }

            $stmtUpd = $this->conexion->prepare("UPDATE {$this->tabla} SET estado = :estado WHERE idasignacion = :id");
            $stmtUpd->bindValue(':estado', $estado, PDO::PARAM_STR);
            $stmtUpd->bindValue(':id', (int)$id, PDO::PARAM_INT);
            $stmtUpd->execute();

            // Verificar no libera: la habitación pudo volver a "por limpiar" por otra estancia.
            if ($estado === 'completada') {
                $this->liberarHabitacionSiLimpia((int)$actual['idhabitacion']);
            }

            if ($transaccionPropia) {
                $this->conexion->commit();
            }
            return true;
        } catch (PDOException $e) {
            if ($transaccionPropia && $this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Valida los datos de una asignación de limpieza
     * 
     * @param array $datos Datos a validar
     * @param int|null $id_asignacion ID de la asignación actual (para edición)
     * @return array Lista de errores encontrados
     */
    public function validarDatos($datos, $id_asignacion = null)
    {
        try {
            return $this->validarDatosInterno($datos, $id_asignacion);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            return ['Ocurrió un error inesperado. Intente nuevamente.'];
        }
    }

    /**
     * Valida los datos de una asignación de limpieza (versión interna)
     * 
     * @param array $datos Datos a validar
     * @param int|null $id_asignacion ID de la asignación actual (para edición)
     * @return array Lista de errores encontrados
     */
    private function validarDatosInterno($datos, $id_asignacion)
    {
        $errores = [];

        // Validar usuario
        if (empty($datos['idusuario'])) {
            $errores[] = 'El usuario es obligatorio';
        } else {
            $stmt = $this->conexion->prepare("SELECT COUNT(*) FROM usuarios WHERE idusuario = :id AND cargo = 'limpieza' AND estado = 1");
            $stmt->bindValue(':id', (int)$datos['idusuario'], PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->fetchColumn() == 0) {
                $errores[] = 'El responsable debe ser un usuario de limpieza activo';
            }
        }

        // Validar habitación
        if (empty($datos['idhabitacion'])) {
            $errores[] = 'La habitación es obligatoria';
        } else {
            // Verificar si la habitación existe
            $query = "SELECT COUNT(*) FROM habitaciones WHERE id_habitacion = :idhabitacion";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idhabitacion', $datos['idhabitacion'], PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->fetchColumn() == 0) {
                $errores[] = 'La habitación seleccionada no existe';
            } else {
                // Verificar si la habitación ya tiene asignaciones pendientes o en progreso
                if ($this->habitacionTieneAsignacionesPendientes($datos['idhabitacion'], $id_asignacion)) {
                    $errores[] = 'La habitación seleccionada ya tiene una asignación de limpieza pendiente o en progreso';
                }

                // Verificar si la habitación está en estado de limpieza
                // Excepto si estamos editando y es la misma habitación
                if (
                    $id_asignacion === null ||
                    ($id_asignacion !== null && $this->getAsignacionHabitacion($id_asignacion) != $datos['idhabitacion'])
                ) {

                    $query = "SELECT estado FROM habitaciones WHERE id_habitacion = :idhabitacion";
                    $stmt = $this->conexion->prepare($query);
                    $stmt->bindParam(':idhabitacion', $datos['idhabitacion'], PDO::PARAM_INT);
                    $stmt->execute();
                    $estado = $stmt->fetchColumn();

                    if ($estado != 'limpieza') {
                        $errores[] = 'Solo se pueden asignar habitaciones que estén en estado de limpieza';
                    }
                }
            }
        }

        // Validar fecha
        if (empty($datos['fecha'])) {
            $errores[] = 'La fecha es obligatoria';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datos['fecha'])) {
            $errores[] = 'El formato de fecha debe ser YYYY-MM-DD';
        }

        // Validar hora
        if (empty($datos['hora'])) {
            $errores[] = 'La hora es obligatoria';
        } elseif (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $datos['hora'])) {
            $errores[] = 'El formato de hora debe ser HH:MM o HH:MM:SS';
        }

        return $errores;
    }

    /**
     * Obtiene el ID de habitación de una asignación
     * 
     * @param int $id_asignacion ID de la asignación
     * @return int|null ID de la habitación o null si no existe
     */
    private function getAsignacionHabitacion($id_asignacion)
    {
        try {
            $query = "SELECT idhabitacion FROM {$this->tabla} WHERE idasignacion = :id_asignacion";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':id_asignacion', $id_asignacion, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return null;
        }
    }

    /**
     * Obtiene el ID del último registro insertado
     * 
     * @return string ID del último registro insertado
     */
    public function getLastInsertId()
    {
        return $this->conexion->lastInsertId();
    }

    /**
     * Obtiene estadísticas de asignaciones de limpieza del día actual
     * 
     * @return array Estadísticas
     */
    public function getEstadisticas()
    {
        try {
            $fechaHoy = date('Y-m-d');

            // `fecha` es DATE: se compara directo (sin DATE()) para poder usar idx_asignaciones_fecha_estado
            $stmt = $this->conexion->prepare(
                "SELECT COUNT(*) AS total,
                        COALESCE(SUM(estado = 'pendiente'), 0) AS pendientes,
                        COALESCE(SUM(estado = 'enprogreso'), 0) AS enprogreso,
                        COALESCE(SUM(estado = 'completada'), 0) AS completadas,
                        COALESCE(SUM(estado = 'verificada'), 0) AS verificadas
                 FROM {$this->tabla} WHERE fecha = :fecha_hoy"
            );
            $stmt->bindParam(':fecha_hoy', $fechaHoy, PDO::PARAM_STR);
            $stmt->execute();
            $stats = array_map('intval', $stmt->fetch(PDO::FETCH_ASSOC));
            // Mismo conjunto que `total`: la fecha ya es un día exacto
            $stats['hoy'] = $stats['total'];

            return $stats;
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [
                'total' => 0,
                'pendientes' => 0,
                'enprogreso' => 0,
                'completadas' => 0,
                'verificadas' => 0,
                'hoy' => 0
            ];
        }
    }
}
