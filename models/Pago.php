<?php

/**
 * Modelo Pago
 *
 * Folio de huésped: cada fila de `pagos` es una línea de cargo, pago o reverso
 * contra una recepción. Es append-only (nunca se hace UPDATE sobre un monto ya
 * escrito); anular una línea se hace insertando un reverso que la referencia.
 *
 * `recepcion.montototal`/`montopagado` son un cache calculado a partir de esta
 * tabla (ver Recepcion::recalcularFolioDesde()) y solo deben escribirse desde
 * aquí, nunca directamente.
 */

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/EstadoRecepcion.php';

class Pago
{
    private $conexion;
    private $tabla = 'pagos';
    private $lastError = '';

    public function __construct()
    {
        $this->conexion = Conexion::getInstance()->getConnection();
    }

    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Líneas del folio de una recepción, en orden cronológico.
     *
     * @param int $idrecepcion
     * @return array
     */
    public function getByRecepcion($idrecepcion)
    {
        try {
            $query = "SELECT p.*, u.nombre as nombre_usuario
                      FROM {$this->tabla} p
                      LEFT JOIN usuarios u ON p.idusuario = u.idusuario
                      WHERE p.idrecepcion = :idrecepcion
                      ORDER BY p.fechacreacion ASC, p.id_pago ASC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idrecepcion', $idrecepcion, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Líneas del folio de un equipaje, en orden cronológico.
     *
     * @param int $idequipaje
     * @return array
     */
    public function getByEquipaje($idequipaje)
    {
        try {
            $query = "SELECT p.*, u.nombre as nombre_usuario
                      FROM {$this->tabla} p
                      LEFT JOIN usuarios u ON p.idusuario = u.idusuario
                      WHERE p.idequipaje = :idequipaje
                      ORDER BY p.fechacreacion ASC, p.id_pago ASC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idequipaje', $idequipaje, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Registra una línea de folio para equipaje (cargo + pago simultáneos).
     * Se llama desde AlmacenamientoEquipaje::crear() dentro de su propia transacción.
     *
     * @param int $idequipaje
     * @param string $tipo 'cargo'|'pago'
     * @param string $concepto
     * @param float $monto Siempre positivo
     * @param string $metodopago 'Efectivo'|'QR'|'OTROS'
     * @param int $idusuario
     * @return bool|int ID de la línea creada o false si falló
     */
    public function registrarLineaEquipaje($idequipaje, $tipo, $concepto, $monto, $metodopago, $idusuario)
    {
        if (!in_array($tipo, ['cargo', 'pago'], true)) {
            $this->lastError = 'Tipo de línea de folio no válido.';
            return false;
        }

        if ($monto <= 0) {
            $this->lastError = 'El monto debe ser mayor que cero.';
            return false;
        }

        try {
            $query = "INSERT INTO {$this->tabla}
                      (idequipaje, tipo, concepto, montototal, metodopago, idusuario)
                      VALUES (:idequipaje, :tipo, :concepto, :monto, :metodopago, :idusuario)";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idequipaje', $idequipaje, PDO::PARAM_INT);
            $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
            $stmt->bindParam(':concepto', $concepto, PDO::PARAM_STR);
            $stmt->bindParam(':monto', $monto, PDO::PARAM_STR);
            $stmt->bindParam(':metodopago', $metodopago, PDO::PARAM_STR);
            $stmt->bindParam(':idusuario', $idusuario, PDO::PARAM_INT);

            if (!$stmt->execute()) {
                error_log('[' . static::class . '] ' . implode(' ', $stmt->errorInfo()));
                $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
                return false;
            }

            return $this->conexion->lastInsertId();
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Líneas del ledger de un servicio de baño, en orden cronológico.
     *
     * @param int $idservicio
     * @return array
     */
    public function getByServicioBano($idservicio)
    {
        try {
            $query = "SELECT p.*, u.nombre as nombre_usuario
                      FROM {$this->tabla} p
                      LEFT JOIN usuarios u ON p.idusuario = u.idusuario
                      WHERE p.idservicio_bano = :idservicio
                      ORDER BY p.fechacreacion ASC, p.id_pago ASC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idservicio', $idservicio, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Registra una línea del ledger de un servicio de baño.
     * Se llama desde ServicioBano dentro de su transacción; no toca `recepcion`.
     * Un reverso copia el monto y el método de la línea que anula, y esa línea debe
     * pertenecer al mismo servicio (se bloquea para que no se reverse dos veces).
     *
     * @param int $idservicio
     * @param string $tipo 'cargo'|'pago'|'reverso'
     * @param string $concepto
     * @param float|null $monto Positivo; en un reverso se toma de la línea original
     * @param string|null $metodopago 'Efectivo'|'QR'|'OTROS'; en un reverso se toma de la original
     * @param int $idusuario
     * @param int|null $idPagoReversado Línea que anula (solo para 'reverso')
     * @return bool|int ID de la línea creada o false si falló
     */
    public function registrarLineaServicio($idservicio, $tipo, $concepto, $monto, $metodopago, $idusuario, $idPagoReversado = null)
    {
        if (!in_array($tipo, ['cargo', 'pago', 'reverso'], true)) {
            $this->lastError = 'Tipo de línea de folio no válido.';
            return false;
        }

        try {
            if ($tipo === 'reverso') {
                $stmt = $this->conexion->prepare("SELECT montototal, metodopago, tipo FROM {$this->tabla}
                    WHERE id_pago = :id AND idservicio_bano = :idservicio FOR UPDATE");
                $stmt->bindValue(':id', (int)$idPagoReversado, PDO::PARAM_INT);
                $stmt->bindValue(':idservicio', (int)$idservicio, PDO::PARAM_INT);
                $stmt->execute();
                $original = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$original || $original['tipo'] === 'reverso') {
                    $this->lastError = 'La línea a reversar no pertenece a este servicio.';
                    return false;
                }
                $monto = $original['montototal'];
                $metodopago = $original['metodopago'];
            } elseif ($monto <= 0) {
                $this->lastError = 'El monto debe ser mayor que cero.';
                return false;
            }

            $query = "INSERT INTO {$this->tabla}
                      (idservicio_bano, tipo, concepto, montototal, metodopago, idusuario, id_pago_reversado)
                      VALUES (:idservicio, :tipo, :concepto, :monto, :metodopago, :idusuario, :reversado)";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindValue(':idservicio', (int)$idservicio, PDO::PARAM_INT);
            $stmt->bindValue(':tipo', $tipo, PDO::PARAM_STR);
            $stmt->bindValue(':concepto', $concepto, PDO::PARAM_STR);
            $stmt->bindValue(':monto', $monto);
            $stmt->bindValue(':metodopago', $metodopago, PDO::PARAM_STR);
            $stmt->bindValue(':idusuario', (int)$idusuario, PDO::PARAM_INT);
            $stmt->bindValue(':reversado', $tipo === 'reverso' ? (int)$idPagoReversado : null, PDO::PARAM_INT);

            if (!$stmt->execute()) {
                error_log('[' . static::class . '] ' . implode(' ', $stmt->errorInfo()));
                $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
                return false;
            }

            return $this->conexion->lastInsertId();
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * Líneas de un servicio de baño que aún no tienen reverso (primero los pagos, luego los cargos).
     *
     * @param int $idservicio
     * @return array
     */
    public function getLineasVivasServicio($idservicio)
    {
        try {
            $stmt = $this->conexion->prepare("SELECT p.id_pago, p.tipo, p.montototal, p.metodopago, p.idrecepcion FROM {$this->tabla} p
                LEFT JOIN {$this->tabla} r ON r.id_pago_reversado = p.id_pago
                WHERE p.idservicio_bano = :idservicio AND p.tipo IN ('cargo', 'pago') AND r.id_pago IS NULL
                ORDER BY FIELD(p.tipo, 'pago', 'cargo'), p.id_pago");
            $stmt->bindValue(':idservicio', (int)$idservicio, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return [];
        }
    }

    /**
     * Calcula cargos/pagos/saldo reales a partir de las líneas del folio.
     * Los reversos restan del tipo de línea que reversan (join contra sí misma).
     *
     * @param int $idrecepcion
     * @param bool $paraUpdate Si true, bloquea las filas (usar dentro de una transacción abierta)
     * @return array ['total_cargos' => float, 'total_pagado' => float, 'saldo' => float]
     */
    public function calcularSaldo($idrecepcion, $paraUpdate = false)
    {
        $query = "SELECT
                COALESCE(SUM(CASE
                    WHEN p.tipo = 'cargo' THEN p.montototal
                    WHEN p.tipo = 'reverso' AND orig.tipo = 'cargo' THEN -p.montototal
                    ELSE 0
                END), 0) AS total_cargos,
                COALESCE(SUM(CASE
                    WHEN p.tipo = 'pago' THEN p.montototal
                    WHEN p.tipo = 'reverso' AND orig.tipo = 'pago' THEN -p.montototal
                    ELSE 0
                END), 0) AS total_pagado
              FROM {$this->tabla} p
              LEFT JOIN {$this->tabla} orig ON orig.id_pago = p.id_pago_reversado
              WHERE p.idrecepcion = :idrecepcion";

        if ($paraUpdate) {
            $query .= " FOR UPDATE";
        }

        $stmt = $this->conexion->prepare($query);
        $stmt->bindParam(':idrecepcion', $idrecepcion, PDO::PARAM_INT);
        $stmt->execute();
        $fila = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_cargos' => 0, 'total_pagado' => 0];

        $totalCargos = (float)$fila['total_cargos'];
        $totalPagado = (float)$fila['total_pagado'];

        return [
            'total_cargos' => $totalCargos,
            'total_pagado' => $totalPagado,
            'saldo' => $totalCargos - $totalPagado,
        ];
    }

    /**
     * Registra una línea de folio (cargo, pago o reverso) y recalcula el cache
     * en `recepcion` dentro de la misma transacción. Único punto de escritura
     * de `pagos` — no insertar directamente a la tabla desde otro lugar.
     *
     * @param int $idrecepcion
     * @param string $tipo 'cargo'|'pago'|'reverso'
     * @param string $concepto
     * @param float $monto Siempre positivo; el signo lo determina $tipo
     * @param string $metodopago 'Efectivo'|'QR'|'OTROS'
     * @param int $idusuario Usuario que registra la línea
     * @param int|null $idPagoReversado Requerido si $tipo === 'reverso'
     * @param int|null $idServicioBano Servicio de baño que origina la línea (cargo al folio)
     * @return bool|int ID de la línea creada o false si falló
     */
    public function registrarLinea($idrecepcion, $tipo, $concepto, $monto, $metodopago, $idusuario, $idPagoReversado = null, $idServicioBano = null)
    {
        if (!in_array($tipo, ['cargo', 'pago', 'reverso'], true)) {
            $this->lastError = 'Tipo de línea de folio no válido.';
            return false;
        }

        if ($monto <= 0) {
            $this->lastError = 'El monto debe ser mayor que cero.';
            return false;
        }

        $propia = false;
        try {
            // Si ya hay una transacción abierta (check-out atómico), se participa de ella
            $propia = !$this->conexion->inTransaction();
            if ($propia) {
                $this->conexion->beginTransaction();
            }

            // Bloquear la recepción para evitar folios inconsistentes por escrituras concurrentes
            $stmtRecepcion = $this->conexion->prepare(
                "SELECT idrecepcion, estado FROM recepcion WHERE idrecepcion = :id FOR UPDATE"
            );
            $stmtRecepcion->bindParam(':id', $idrecepcion, PDO::PARAM_INT);
            $stmtRecepcion->execute();
            $recepcion = $stmtRecepcion->fetch(PDO::FETCH_ASSOC);

            if (!$recepcion) {
                if ($propia) {
                    $this->conexion->rollBack();
                }
                $this->lastError = 'La recepción indicada no existe.';
                return false;
            }

            // Una estancia cerrada solo admite reversos (p. ej. reembolsar lo cobrado en una
            // reserva cancelada); cargos y pagos nuevos no tienen sentido
            if (EstadoRecepcion::cerrada($recepcion['estado']) && $tipo !== 'reverso') {
                if ($propia) {
                    $this->conexion->rollBack();
                }
                $this->lastError = 'Una recepción cancelada o finalizada solo admite reversos.';
                return false;
            }

            $saldoPrevio = $this->calcularSaldo($idrecepcion, true);

            if ($tipo === 'pago' && $monto > $saldoPrevio['saldo'] + 0.01) {
                if ($propia) {
                    $this->conexion->rollBack();
                }
                $this->lastError = 'El pago no puede ser mayor al saldo pendiente.';
                return false;
            }

            if ($tipo === 'reverso' && empty($idPagoReversado)) {
                if ($propia) {
                    $this->conexion->rollBack();
                }
                $this->lastError = 'Debe indicarse la línea que se está reversando.';
                return false;
            }

            // Un reverso anula la línea original completa: se bloquea para que dos reversos
            // concurrentes no la anulen dos veces ni se revierta una línea de otro folio.
            if ($tipo === 'reverso') {
                $stmtOriginal = $this->conexion->prepare(
                    "SELECT tipo, montototal FROM {$this->tabla} WHERE id_pago = :id AND idrecepcion = :idrecepcion FOR UPDATE"
                );
                $stmtOriginal->bindValue(':id', (int)$idPagoReversado, PDO::PARAM_INT);
                $stmtOriginal->bindValue(':idrecepcion', (int)$idrecepcion, PDO::PARAM_INT);
                $stmtOriginal->execute();
                $original = $stmtOriginal->fetch(PDO::FETCH_ASSOC);

                $stmtYaReversada = $this->conexion->prepare(
                    "SELECT COUNT(*) FROM {$this->tabla} WHERE id_pago_reversado = :id"
                );
                $stmtYaReversada->bindValue(':id', (int)$idPagoReversado, PDO::PARAM_INT);
                $stmtYaReversada->execute();

                $error = null;
                if (!$original) {
                    $error = 'La línea a reversar no pertenece a esta recepción.';
                } elseif (!in_array($original['tipo'], ['cargo', 'pago'], true)) {
                    $error = 'Un reverso no puede reversarse.';
                } elseif ((int)$stmtYaReversada->fetchColumn() > 0) {
                    $error = 'La línea ya fue reversada.';
                } elseif (round((float)$monto, 2) !== round((float)$original['montototal'], 2)) {
                    $error = 'El reverso debe ser por el monto íntegro de la línea original.';
                }
                if ($error !== null) {
                    if ($propia) {
                        $this->conexion->rollBack();
                    }
                    $this->lastError = $error;
                    return false;
                }
            }

            $query = "INSERT INTO {$this->tabla}
                      (idrecepcion, idservicio_bano, tipo, concepto, montototal, metodopago, idusuario, id_pago_reversado)
                      VALUES (:idrecepcion, :idservicio, :tipo, :concepto, :monto, :metodopago, :idusuario, :idreversado)";
            $stmt = $this->conexion->prepare($query);
            $stmt->bindParam(':idrecepcion', $idrecepcion, PDO::PARAM_INT);
            $stmt->bindValue(':idservicio', $idServicioBano ? (int)$idServicioBano : null, PDO::PARAM_INT);
            $stmt->bindParam(':tipo', $tipo, PDO::PARAM_STR);
            $stmt->bindParam(':concepto', $concepto, PDO::PARAM_STR);
            $stmt->bindParam(':monto', $monto, PDO::PARAM_STR);
            $stmt->bindParam(':metodopago', $metodopago, PDO::PARAM_STR);
            $stmt->bindParam(':idusuario', $idusuario, PDO::PARAM_INT);

            if ($idPagoReversado) {
                $stmt->bindParam(':idreversado', $idPagoReversado, PDO::PARAM_INT);
            } else {
                $stmt->bindValue(':idreversado', null, PDO::PARAM_NULL);
            }

            if (!$stmt->execute()) {
                if ($propia) {
                    $this->conexion->rollBack();
                }
                error_log('[' . static::class . '] ' . implode(' ', $stmt->errorInfo()));
                $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
                return false;
            }

            $idLinea = $this->conexion->lastInsertId();

            $saldoActual = $this->calcularSaldo($idrecepcion, true);

            $stmtCache = $this->conexion->prepare(
                "UPDATE recepcion SET montototal = :montototal, montopagado = :montopagado WHERE idrecepcion = :id"
            );
            $stmtCache->bindValue(':montototal', $saldoActual['total_cargos'], PDO::PARAM_STR);
            $stmtCache->bindValue(':montopagado', $saldoActual['total_pagado'], PDO::PARAM_STR);
            $stmtCache->bindParam(':id', $idrecepcion, PDO::PARAM_INT);

            if (!$stmtCache->execute()) {
                if ($propia) {
                    $this->conexion->rollBack();
                }
                error_log('[' . static::class . '] ' . implode(' ', $stmtCache->errorInfo()));
                $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
                return false;
            }

            if ($propia) {
                $this->conexion->commit();
            }
            return $idLinea;
        } catch (PDOException $e) {
            if ($propia) {
                $this->conexion->rollBack();
            }
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return false;
        }
    }

    /**
     * @return bool|int
     */
    public function registrarPago($idrecepcion, $monto, $metodopago, $idusuario, $concepto = 'Abono')
    {
        return $this->registrarLinea($idrecepcion, 'pago', $concepto, $monto, $metodopago, $idusuario);
    }

    /**
     * Un cargo no implica un método de pago propio; se guarda 'OTROS' como
     * placeholder porque la columna es NOT NULL y es compartida con las líneas de pago.
     *
     * @return bool|int
     */
    public function registrarCargo($idrecepcion, $monto, $concepto, $idusuario)
    {
        return $this->registrarLinea($idrecepcion, 'cargo', $concepto, $monto, 'OTROS', $idusuario);
    }

    /**
     * Recepciones donde el cache de `recepcion` diverge de la suma real del folio.
     * Uso: verificación manual/administrativa, no se llama en el flujo normal.
     *
     * @return array|null Divergencias, o null si la consulta falló (no es lo mismo que "ninguna")
     */
    public function verificarConsistencia()
    {
        return $this->consultarDivergencias("SELECT r.idrecepcion, r.montototal AS cache_montototal, r.montopagado AS cache_montopagado,
                        COALESCE(SUM(CASE
                            WHEN p.tipo = 'cargo' THEN p.montototal
                            WHEN p.tipo = 'reverso' AND orig.tipo = 'cargo' THEN -p.montototal
                            ELSE 0
                        END), 0) AS real_montototal,
                        COALESCE(SUM(CASE
                            WHEN p.tipo = 'pago' THEN p.montototal
                            WHEN p.tipo = 'reverso' AND orig.tipo = 'pago' THEN -p.montototal
                            ELSE 0
                        END), 0) AS real_montopagado
                      FROM recepcion r
                      LEFT JOIN {$this->tabla} p ON p.idrecepcion = r.idrecepcion
                      LEFT JOIN {$this->tabla} orig ON orig.id_pago = p.id_pago_reversado
                      GROUP BY r.idrecepcion, r.montototal, r.montopagado
                      HAVING ABS(r.montototal - real_montototal) > 0.01
                          OR ABS(r.montopagado - real_montopagado) > 0.01");
    }

    /**
     * Equipajes cuyo `monto` no coincide con los cargos vivos de su folio.
     *
     * @return array|null Divergencias, o null si la consulta falló
     */
    public function verificarConsistenciaEquipaje()
    {
        return $this->consultarDivergencias("SELECT a.idalmacen, a.monto AS cache_monto,
                        COALESCE(SUM(CASE
                            WHEN p.tipo = 'cargo' THEN p.montototal
                            WHEN p.tipo = 'reverso' AND orig.tipo = 'cargo' THEN -p.montototal
                            ELSE 0
                        END), 0) AS real_monto
                      FROM almacenamiento_equipaje a
                      LEFT JOIN {$this->tabla} p ON p.idequipaje = a.idalmacen
                      LEFT JOIN {$this->tabla} orig ON orig.id_pago = p.id_pago_reversado
                      GROUP BY a.idalmacen, a.monto
                      HAVING ABS(a.monto - real_monto) > 0.01");
    }

    /**
     * Servicios de baño cuyo `total` no coincide con su folio: los cargos vivos deben
     * igualar el total (0 si se canceló) y, al contado, los pagos vivos también.
     *
     * @return array|null Divergencias, o null si la consulta falló
     */
    public function verificarConsistenciaBano()
    {
        return $this->consultarDivergencias("SELECT s.idservicio, s.estado, s.modalidad_cobro, s.total AS cache_total,
                        COALESCE(SUM(CASE
                            WHEN p.tipo = 'cargo' THEN p.montototal
                            WHEN p.tipo = 'reverso' AND orig.tipo = 'cargo' THEN -p.montototal
                            ELSE 0
                        END), 0) AS real_cargos,
                        COALESCE(SUM(CASE
                            WHEN p.tipo = 'pago' THEN p.montototal
                            WHEN p.tipo = 'reverso' AND orig.tipo = 'pago' THEN -p.montototal
                            ELSE 0
                        END), 0) AS real_pagos
                      FROM servicio_bano s
                      LEFT JOIN {$this->tabla} p ON p.idservicio_bano = s.idservicio
                      LEFT JOIN {$this->tabla} orig ON orig.id_pago = p.id_pago_reversado
                      GROUP BY s.idservicio, s.estado, s.modalidad_cobro, s.total
                      HAVING ABS(IF(s.estado = 'cancelado', 0, s.total) - real_cargos) > 0.01
                          OR (s.modalidad_cobro = 'contado' AND ABS(IF(s.estado = 'cancelado', 0, s.total) - real_pagos) > 0.01)");
    }

    /** @return array|null null si la consulta falló: un fallo no debe leerse como "sin divergencias" */
    private function consultarDivergencias(string $query)
    {
        try {
            $stmt = $this->conexion->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('[' . static::class . '] ' . $e->getMessage());
            $this->lastError = 'Ocurrió un error inesperado. Intente nuevamente.';
            return null;
        }
    }
}
