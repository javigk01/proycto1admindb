-- ============================================================
-- PROYECTO RESTAURANTE – Javier Aldana
-- Esquema completo con tablespaces, particiones y funciones PL/pgSQL
-- ============================================================

SET TIME ZONE 'America/Bogota';

-- Para SHA256 se necesita la extensión pgcrypto
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- ============================================================
-- TABLESPACES
-- Requieren que los directorios existan antes de ejecutar:
--   sudo mkdir -p /var/lib/postgresql/ts_datos1
--   sudo mkdir -p /var/lib/postgresql/ts_datos2
--   sudo chown postgres: /var/lib/postgresql/ts_datos1
--   sudo chown postgres: /var/lib/postgresql/ts_datos2
-- ============================================================
CREATE TABLESPACE ts_datos1 LOCATION '/var/lib/postgresql/ts_datos1';
CREATE TABLESPACE ts_datos2 LOCATION '/var/lib/postgresql/ts_datos2';

-- ============================================================
-- TABLAS BASE
-- ============================================================

-- Tabla Roles
CREATE TABLE IF NOT EXISTS Roles (
    id     SERIAL PRIMARY KEY,
    nombre TEXT NOT NULL
);

-- Tabla Usuarios (con login y token para el sistema web)
CREATE TABLE IF NOT EXISTS Usuarios (
    id          SERIAL PRIMARY KEY,
    nombre      TEXT NOT NULL,
    clave       BYTEA NOT NULL,
    fecha_clave TIMESTAMP,
    login       VARCHAR(50) UNIQUE,
    token       VARCHAR(13)
);

-- Tabla Actuaciones (usuarios con roles, relación N:M)
CREATE TABLE IF NOT EXISTS Actuaciones (
    id         SERIAL PRIMARY KEY,
    rol_id     INT NOT NULL REFERENCES Roles(id),
    usuario_id INT NOT NULL REFERENCES Usuarios(id)
);

-- Tabla Mesas
CREATE TABLE IF NOT EXISTS Mesas (
    id     SERIAL PRIMARY KEY,
    sillas INT NOT NULL CHECK (sillas > 0)
);

-- Tabla Tipos de Plato
CREATE TABLE IF NOT EXISTS Tipos (
    id     SERIAL PRIMARY KEY,
    nombre TEXT NOT NULL
);

-- Tabla Platos
CREATE TABLE IF NOT EXISTS Platos (
    id          SERIAL PRIMARY KEY,
    tipo_id     INT  NOT NULL REFERENCES Tipos(id),
    nombre      TEXT NOT NULL,
    descripcion TEXT,
    tiempo      INTERVAL,
    precio      NUMERIC(10,2) CHECK (precio >= 0)
);

-- Tabla Especialidades (cocinero puede preparar plato)
CREATE TABLE IF NOT EXISTS Especialidades (
    id          SERIAL PRIMARY KEY,
    cocinero_id INT NOT NULL REFERENCES Usuarios(id),
    plato_id    INT NOT NULL REFERENCES Platos(id),
    UNIQUE (cocinero_id, plato_id)
);

-- Tabla Pedidos
CREATE TABLE IF NOT EXISTS Pedidos (
    id          SERIAL PRIMARY KEY,
    cliente_id  INT NOT NULL REFERENCES Usuarios(id),
    mesero_id   INT NOT NULL REFERENCES Usuarios(id)
);

-- Tabla Reservaciones
CREATE TABLE IF NOT EXISTS Reservaciones (
    id         SERIAL PRIMARY KEY,
    cliente_id INT  NOT NULL REFERENCES Usuarios(id),
    cantidad   INT  NOT NULL CHECK (cantidad > 0),
    estado     TEXT NOT NULL DEFAULT 'reservada'
               CHECK (estado IN ('reservada','ocupada','liberada','cancelada'))
);

-- Tabla Notificaciones (para meseros y maitres)
CREATE TABLE IF NOT EXISTS Notificaciones (
    id          SERIAL PRIMARY KEY,
    empleado_id INT     NOT NULL REFERENCES Usuarios(id),
    mensaje     TEXT    NOT NULL,
    fecha       TIMESTAMP DEFAULT NOW(),
    leido       BOOLEAN   DEFAULT FALSE
);

-- ============================================================
-- TABLAS PARTICIONADAS POR FECHAS
-- La tabla Horarios se particiona por año usando los tablespaces
-- La tabla Ordenes también se particiona por año de solicitud
-- ============================================================

-- Secuencia para la PK de Horarios (necesaria para tablas particionadas)
CREATE SEQUENCE IF NOT EXISTS horarios_id_seq;

-- Tabla Horarios — particionada por rango de fecha (inicio)
CREATE TABLE IF NOT EXISTS Horarios (
    id              BIGINT   NOT NULL DEFAULT nextval('horarios_id_seq'),
    mesa_id         INT      NOT NULL REFERENCES Mesas(id),
    reservacion_id  INT      NOT NULL REFERENCES Reservaciones(id),
    inicio          TIMESTAMP NOT NULL,
    duracion        INTERVAL  NOT NULL DEFAULT '2 hours'
                    CHECK (duracion <= INTERVAL '2 hours'),
    PRIMARY KEY (id, inicio)
) PARTITION BY RANGE (inicio);

-- Partición 2025 → tablespace ts_datos2 (histórico)
CREATE TABLE IF NOT EXISTS Horarios_2025
    PARTITION OF Horarios
    FOR VALUES FROM ('2025-01-01') TO ('2026-01-01')
    TABLESPACE ts_datos2;

-- Partición 2026 → tablespace ts_datos1 (datos activos)
CREATE TABLE IF NOT EXISTS Horarios_2026
    PARTITION OF Horarios
    FOR VALUES FROM ('2026-01-01') TO ('2027-01-01')
    TABLESPACE ts_datos1;

-- Partición por defecto para fechas fuera del rango
CREATE TABLE IF NOT EXISTS Horarios_default
    PARTITION OF Horarios DEFAULT
    TABLESPACE ts_datos1;

-- Secuencia para la PK de Ordenes
CREATE SEQUENCE IF NOT EXISTS ordenes_id_seq;

-- Tabla Ordenes — particionada por rango de fecha (solicitado)
CREATE TABLE IF NOT EXISTS Ordenes (
    id         BIGINT    NOT NULL DEFAULT nextval('ordenes_id_seq'),
    plato_id   INT       NOT NULL REFERENCES Platos(id),
    pedido_id  INT       NOT NULL REFERENCES Pedidos(id),
    estado     TEXT      NOT NULL DEFAULT 'solicitado'
               CHECK (estado IN ('solicitado','preparado','entregado')),
    cantidad   INT       NOT NULL CHECK (cantidad > 0),
    solicitado TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW(),
    PRIMARY KEY (id, solicitado)
) PARTITION BY RANGE (solicitado);

-- Partición 2025 → tablespace ts_datos2 (histórico)
CREATE TABLE IF NOT EXISTS Ordenes_2025
    PARTITION OF Ordenes
    FOR VALUES FROM ('2025-01-01') TO ('2026-01-01')
    TABLESPACE ts_datos2;

-- Partición 2026 → tablespace ts_datos1 (datos activos)
CREATE TABLE IF NOT EXISTS Ordenes_2026
    PARTITION OF Ordenes
    FOR VALUES FROM ('2026-01-01') TO ('2027-01-01')
    TABLESPACE ts_datos1;

-- Partición por defecto
CREATE TABLE IF NOT EXISTS Ordenes_default
    PARTITION OF Ordenes DEFAULT
    TABLESPACE ts_datos1;

-- Tabla Preparaciones (cocinero asignado a orden)
CREATE TABLE IF NOT EXISTS Preparaciones (
    id          SERIAL PRIMARY KEY,
    cocinero_id INT NOT NULL REFERENCES Usuarios(id),
    orden_id    BIGINT NOT NULL,
    solicitado  TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT NOW()
);

-- ============================================================
-- ÍNDICES
-- ============================================================
CREATE INDEX IF NOT EXISTS idx_actuaciones_usuario  ON Actuaciones(usuario_id);
CREATE INDEX IF NOT EXISTS idx_actuaciones_rol      ON Actuaciones(rol_id);
CREATE INDEX IF NOT EXISTS idx_especialidades_cocin ON Especialidades(cocinero_id);
CREATE INDEX IF NOT EXISTS idx_especialidades_plato ON Especialidades(plato_id);
CREATE INDEX IF NOT EXISTS idx_pedidos_cliente      ON Pedidos(cliente_id);
CREATE INDEX IF NOT EXISTS idx_pedidos_mesero       ON Pedidos(mesero_id);
CREATE INDEX IF NOT EXISTS idx_horarios_mesa        ON Horarios(mesa_id);
CREATE INDEX IF NOT EXISTS idx_horarios_reservacion ON Horarios(reservacion_id);
CREATE INDEX IF NOT EXISTS idx_reservaciones_client ON Reservaciones(cliente_id);
CREATE INDEX IF NOT EXISTS idx_notif_empleado       ON Notificaciones(empleado_id);
CREATE INDEX IF NOT EXISTS idx_notif_leido          ON Notificaciones(leido);

-- ============================================================
-- TRIGGER: Verificar que el cocinero asignado en Especialidades
--          realmente tenga el rol de cocinero.
-- ============================================================
CREATE OR REPLACE FUNCTION fn_check_cocinero_rol()
RETURNS TRIGGER LANGUAGE plpgsql AS
$$
DECLARE
    v_es_cocinero INT;
BEGIN
    SELECT COUNT(*) INTO v_es_cocinero
    FROM Actuaciones a
    JOIN Roles r ON a.rol_id = r.id
    WHERE a.usuario_id = NEW.cocinero_id
      AND LOWER(r.nombre) = 'cocinero';

    IF v_es_cocinero = 0 THEN
        RAISE EXCEPTION 'El usuario % no tiene rol de cocinero.', NEW.cocinero_id;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_check_cocinero_rol
BEFORE INSERT OR UPDATE ON Especialidades
FOR EACH ROW EXECUTE FUNCTION fn_check_cocinero_rol();

-- ============================================================
-- TRIGGER: Verificar que el mesero en Pedidos tenga rol mesero.
-- ============================================================
CREATE OR REPLACE FUNCTION fn_check_mesero_rol()
RETURNS TRIGGER LANGUAGE plpgsql AS
$$
DECLARE
    v_es_mesero INT;
BEGIN
    SELECT COUNT(*) INTO v_es_mesero
    FROM Actuaciones a
    JOIN Roles r ON a.rol_id = r.id
    WHERE a.usuario_id = NEW.mesero_id
      AND LOWER(r.nombre) = 'mesero';

    IF v_es_mesero = 0 THEN
        RAISE EXCEPTION 'El usuario % no tiene rol de mesero.', NEW.mesero_id;
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_check_mesero_rol
BEFORE INSERT OR UPDATE ON Pedidos
FOR EACH ROW EXECUTE FUNCTION fn_check_mesero_rol();

-- ============================================================
-- FUNCIONES PL/pgSQL DE GESTIÓN
-- ============================================================

-- ----------------------------------------------------------
-- 1. GESTIÓN DE MESAS
-- ----------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_listar_mesas()
RETURNS TABLE(id INT, sillas INT)
LANGUAGE plpgsql AS
$$
/**
 * @brief Retorna todas las mesas registradas.
 * @return TABLE – id y número de sillas.
 */
BEGIN
    RETURN QUERY
    SELECT m.id, m.sillas
    FROM Mesas m
    ORDER BY m.id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_insertar_mesa(p_sillas INT)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Inserta una nueva mesa.
 * @param p_sillas INT – número de sillas, debe ser > 0.
 * @return INT – id de la mesa insertada.
 */
DECLARE
    v_id INT;
BEGIN
    IF p_sillas IS NULL OR p_sillas <= 0 THEN
        RAISE EXCEPTION 'Número de sillas debe ser mayor a 0.';
    END IF;
    INSERT INTO Mesas(sillas) VALUES (p_sillas) RETURNING id INTO v_id;
    RETURN v_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_eliminar_mesa(p_id INT)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Elimina una mesa por su id (solo si no tiene horarios).
 * @param p_id INT – identificador de la mesa.
 * @return INT – id de la mesa eliminada.
 */
DECLARE
    v_existe INT;
BEGIN
    SELECT COUNT(*) INTO v_existe FROM Mesas WHERE id = p_id;
    IF v_existe = 0 THEN
        RAISE EXCEPTION 'Mesa % no encontrada.', p_id;
    END IF;
    DELETE FROM Mesas WHERE id = p_id;
    RETURN p_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_cupo_total()
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Calcula el cupo total del restaurante sumando todas las sillas.
 * @return INT – total de sillas.
 */
DECLARE
    v_total INT;
BEGIN
    SELECT COALESCE(SUM(sillas), 0) INTO v_total FROM Mesas;
    RETURN v_total;
END;
$$;

-- ----------------------------------------------------------
-- 2. GESTIÓN DE RESERVACIONES
-- ----------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_registrar_reservacion(
    p_cliente_id INT,
    p_mesa_id    INT,
    p_cantidad   INT,
    p_inicio     TIMESTAMP,
    p_duracion   INTERVAL DEFAULT INTERVAL '2 hours'
)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Registra una reservación verificando disponibilidad de mesa y cupo.
 * @param p_cliente_id INT – id del cliente.
 * @param p_mesa_id    INT – id de la mesa.
 * @param p_cantidad   INT – número de personas.
 * @param p_inicio     TIMESTAMP – fecha y hora de inicio.
 * @param p_duracion   INTERVAL – duración de la reserva (máx. 2 horas).
 * @return INT – id de la reservación creada.
 * @post Inserta en Reservaciones y Horarios; verifica conflictos de horario y cupo.
 */
DECLARE
    v_conflicto   INT;
    v_sillas      INT;
    v_cupo_ocup   INT;
    v_cupo_total  INT;
    v_reserva_id  INT;
BEGIN
    IF p_cantidad <= 0 THEN
        RAISE EXCEPTION 'La cantidad de personas debe ser mayor a 0.';
    END IF;

    -- Verificar sillas de la mesa
    SELECT sillas INTO v_sillas FROM Mesas WHERE id = p_mesa_id;
    IF v_sillas IS NULL THEN
        RAISE EXCEPTION 'Mesa % no encontrada.', p_mesa_id;
    END IF;
    IF p_cantidad > v_sillas THEN
        RAISE EXCEPTION 'La mesa % solo tiene % sillas (se solicitaron %).', p_mesa_id, v_sillas, p_cantidad;
    END IF;

    -- Verificar conflicto de horario en la misma mesa
    SELECT COUNT(*) INTO v_conflicto
    FROM Horarios
    WHERE mesa_id = p_mesa_id
      AND p_inicio < (inicio + duracion)
      AND (p_inicio + p_duracion) > inicio;

    IF v_conflicto > 0 THEN
        RAISE EXCEPTION 'La mesa % ya está reservada en ese horario.', p_mesa_id;
    END IF;

    -- Verificar cupo total del restaurante
    SELECT COALESCE(SUM(m.sillas), 0) INTO v_cupo_ocup
    FROM Horarios h
    JOIN Mesas m ON h.mesa_id = m.id
    WHERE p_inicio < (h.inicio + h.duracion)
      AND (p_inicio + p_duracion) > h.inicio;

    SELECT COALESCE(SUM(sillas), 0) INTO v_cupo_total FROM Mesas;

    IF (v_cupo_ocup + v_sillas) > v_cupo_total THEN
        RAISE EXCEPTION 'Se supera el cupo total del restaurante (% asientos).', v_cupo_total;
    END IF;

    INSERT INTO Reservaciones(cliente_id, cantidad, estado)
    VALUES (p_cliente_id, p_cantidad, 'reservada')
    RETURNING id INTO v_reserva_id;

    INSERT INTO Horarios(mesa_id, reservacion_id, inicio, duracion)
    VALUES (p_mesa_id, v_reserva_id, p_inicio, p_duracion);

    RETURN v_reserva_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_cancelar_reservacion(p_id INT)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Cancela una reservación cambiando su estado a 'cancelada'.
 * @param p_id INT – id de la reservación.
 * @return INT – id cancelado.
 */
DECLARE
    v_existe INT;
BEGIN
    SELECT COUNT(*) INTO v_existe FROM Reservaciones WHERE id = p_id;
    IF v_existe = 0 THEN
        RAISE EXCEPTION 'Reservación % no encontrada.', p_id;
    END IF;
    UPDATE Reservaciones SET estado = 'cancelada' WHERE id = p_id;
    RETURN p_id;
END;
$$;

-- ----------------------------------------------------------
-- 3. GESTIÓN DEL MENÚ
-- ----------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_listar_platos()
RETURNS TABLE(id INT, nombre TEXT, tipo TEXT, descripcion TEXT, tiempo INTERVAL, precio NUMERIC)
LANGUAGE plpgsql AS
$$
/**
 * @brief Lista todos los platos con su tipo.
 */
BEGIN
    RETURN QUERY
    SELECT p.id, p.nombre, t.nombre, p.descripcion, p.tiempo, p.precio
    FROM Platos p
    JOIN Tipos t ON p.tipo_id = t.id
    ORDER BY t.id, p.nombre;
END;
$$;

CREATE OR REPLACE FUNCTION fn_crear_plato(
    p_tipo_id      INT,
    p_nombre       TEXT,
    p_descripcion  TEXT,
    p_tiempo       INTERVAL,
    p_precio       NUMERIC,
    p_cocinero_id  INT
)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Crea un plato y asigna un cocinero especialista.
 * @return INT – id del plato creado o existente.
 */
DECLARE
    v_plato_id           INT;
    v_tipo_existe        INT;
    v_cocinero_existe    INT;
    v_especialidad_existe INT;
BEGIN
    SELECT COUNT(*) INTO v_tipo_existe     FROM Tipos WHERE id = p_tipo_id;
    SELECT COUNT(*) INTO v_cocinero_existe FROM Usuarios WHERE id = p_cocinero_id;

    IF v_tipo_existe = 0    THEN RAISE EXCEPTION 'Tipo % no encontrado.', p_tipo_id; END IF;
    IF v_cocinero_existe = 0 THEN RAISE EXCEPTION 'Cocinero % no encontrado.', p_cocinero_id; END IF;

    SELECT id INTO v_plato_id FROM Platos WHERE nombre = p_nombre;
    IF v_plato_id IS NULL THEN
        INSERT INTO Platos(tipo_id, nombre, descripcion, tiempo, precio)
        VALUES (p_tipo_id, p_nombre, p_descripcion, p_tiempo, p_precio)
        RETURNING id INTO v_plato_id;
    END IF;

    SELECT COUNT(*) INTO v_especialidad_existe
    FROM Especialidades WHERE cocinero_id = p_cocinero_id AND plato_id = v_plato_id;

    IF v_especialidad_existe = 0 THEN
        INSERT INTO Especialidades(cocinero_id, plato_id) VALUES (p_cocinero_id, v_plato_id);
    END IF;

    RETURN v_plato_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_actualizar_plato(
    p_id          INT,
    p_tipo_id     INT,
    p_nombre      TEXT,
    p_descripcion TEXT,
    p_tiempo      INTERVAL,
    p_precio      NUMERIC
)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Actualiza todos los campos de un plato existente.
 * @return INT – id del plato actualizado.
 */
DECLARE
    v_existe     INT;
    v_tipo_existe INT;
BEGIN
    IF p_precio IS NULL OR p_precio < 0 THEN
        RAISE EXCEPTION 'El precio debe ser mayor o igual a 0.';
    END IF;
    SELECT COUNT(*) INTO v_existe      FROM Platos WHERE id = p_id;
    SELECT COUNT(*) INTO v_tipo_existe FROM Tipos  WHERE id = p_tipo_id;
    IF v_existe = 0      THEN RAISE EXCEPTION 'Plato % no encontrado.', p_id; END IF;
    IF v_tipo_existe = 0 THEN RAISE EXCEPTION 'Tipo % no encontrado.', p_tipo_id; END IF;

    UPDATE Platos
    SET tipo_id = p_tipo_id, nombre = p_nombre, descripcion = p_descripcion,
        tiempo = p_tiempo, precio = p_precio
    WHERE id = p_id;
    RETURN p_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_listar_platos_cocinero(p_cocinero_id INT)
RETURNS TABLE(plato_id INT, nombre TEXT, tipo TEXT, tiempo INTERVAL)
LANGUAGE plpgsql AS
$$
/**
 * @brief Lista los platos asignados a un cocinero específico, ordenados por tiempo desc.
 * @param p_cocinero_id INT – id del cocinero.
 */
BEGIN
    RETURN QUERY
    SELECT p.id, p.nombre, t.nombre, p.tiempo
    FROM Platos p
    JOIN Tipos t ON p.tipo_id = t.id
    JOIN Especialidades e ON p.id = e.plato_id
    WHERE e.cocinero_id = p_cocinero_id
    ORDER BY p.tiempo DESC;
END;
$$;

-- ----------------------------------------------------------
-- 4. GESTIÓN DE PEDIDOS Y ÓRDENES
-- ----------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_registrar_pedido(
    p_cliente_id INT,
    p_mesero_id  INT
)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Registra un pedido (cabecera) con cliente y mesero.
 * @return INT – id del pedido creado.
 */
DECLARE
    v_id INT;
BEGIN
    INSERT INTO Pedidos(cliente_id, mesero_id) VALUES (p_cliente_id, p_mesero_id)
    RETURNING id INTO v_id;
    RETURN v_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_agregar_orden(
    p_pedido_id  INT,
    p_plato_id   INT,
    p_cantidad   INT
)
RETURNS BIGINT LANGUAGE plpgsql AS
$$
/**
 * @brief Agrega una línea de orden a un pedido existente.
 * @return BIGINT – id de la orden creada.
 */
DECLARE
    v_id BIGINT;
BEGIN
    IF p_cantidad <= 0 THEN
        RAISE EXCEPTION 'La cantidad debe ser mayor a 0.';
    END IF;
    INSERT INTO Ordenes(plato_id, pedido_id, estado, cantidad)
    VALUES (p_plato_id, p_pedido_id, 'solicitado', p_cantidad)
    RETURNING id INTO v_id;
    RETURN v_id;
END;
$$;

CREATE OR REPLACE FUNCTION fn_actualizar_estado_orden(
    p_orden_id BIGINT,
    p_estado   TEXT
)
RETURNS BIGINT LANGUAGE plpgsql AS
$$
/**
 * @brief Actualiza el estado de una orden (solicitado → preparado → entregado).
 * @return BIGINT – id de la orden actualizada.
 */
BEGIN
    IF p_estado NOT IN ('solicitado', 'preparado', 'entregado') THEN
        RAISE EXCEPTION 'Estado inválido: %. Use solicitado, preparado o entregado.', p_estado;
    END IF;
    UPDATE Ordenes SET estado = p_estado WHERE id = p_orden_id;
    RETURN p_orden_id;
END;
$$;

-- ----------------------------------------------------------
-- 5. HISTORIAL DE CLIENTES
-- ----------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_historial_cliente(p_cliente_id INT)
RETURNS TABLE(tipo TEXT, referencia_id BIGINT, fecha TIMESTAMP, estado TEXT)
LANGUAGE plpgsql AS
$$
/**
 * @brief Retorna historial de reservaciones y pedidos de un cliente.
 * @param p_cliente_id INT – id del cliente.
 */
BEGIN
    RETURN QUERY
    SELECT 'reservacion'::TEXT,
           r.id::BIGINT,
           h.inicio,
           r.estado
    FROM Reservaciones r
    JOIN Horarios h ON r.id = h.reservacion_id
    WHERE r.cliente_id = p_cliente_id

    UNION ALL

    SELECT 'orden'::TEXT,
           o.id::BIGINT,
           o.solicitado::TIMESTAMP,
           o.estado
    FROM Ordenes o
    JOIN Pedidos p ON o.pedido_id = p.id
    WHERE p.cliente_id = p_cliente_id
    ORDER BY fecha DESC;
END;
$$;

-- ----------------------------------------------------------
-- 6. NOTIFICACIONES
-- ----------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_notificar_mesero_pedido(p_orden_id BIGINT)
RETURNS INT LANGUAGE plpgsql AS
$$
/**
 * @brief Crea una notificación para el mesero cuando una orden está preparada.
 * @param p_orden_id BIGINT – id de la orden.
 * @return INT – id de la notificación creada.
 */
DECLARE
    v_mesero_id  INT;
    v_estado     TEXT;
    v_notif_id   INT;
BEGIN
    SELECT o.estado, p.mesero_id
    INTO v_estado, v_mesero_id
    FROM Ordenes o
    JOIN Pedidos p ON o.pedido_id = p.id
    WHERE o.id = p_orden_id;

    IF v_estado IS NULL THEN
        RAISE EXCEPTION 'Orden % no encontrada.', p_orden_id;
    END IF;
    IF v_estado <> 'preparado' THEN
        RAISE EXCEPTION 'La orden % aún no está preparada.', p_orden_id;
    END IF;

    INSERT INTO Notificaciones(empleado_id, mensaje)
    VALUES (v_mesero_id, 'Orden #' || p_orden_id || ' lista para entregar.')
    RETURNING id INTO v_notif_id;

    RETURN v_notif_id;
END;
$$;

-- Trigger automático: notificar mesero cuando una orden cambia a 'preparado'
CREATE OR REPLACE FUNCTION fn_trigger_notificar_mesero()
RETURNS TRIGGER LANGUAGE plpgsql AS
$$
DECLARE
    v_mesero_id INT;
BEGIN
    IF NEW.estado = 'preparado' AND OLD.estado = 'solicitado' THEN
        SELECT mesero_id INTO v_mesero_id FROM Pedidos WHERE id = NEW.pedido_id;
        INSERT INTO Notificaciones(empleado_id, mensaje)
        VALUES (v_mesero_id, 'Orden #' || NEW.id || ' lista para entregar.');
    END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_notificar_mesero
AFTER UPDATE ON Ordenes
FOR EACH ROW EXECUTE FUNCTION fn_trigger_notificar_mesero();

-- ----------------------------------------------------------
-- 7. REPORTES ESTADÍSTICOS
-- ----------------------------------------------------------

-- Función: reservaciones por período
CREATE OR REPLACE FUNCTION fn_reporte_reservaciones(p_inicio TIMESTAMP, p_fin TIMESTAMP)
RETURNS TABLE(fecha DATE, total_reservas BIGINT)
LANGUAGE plpgsql AS
$$
/**
 * @brief Cuenta reservaciones agrupadas por día en un rango de fechas.
 */
BEGIN
    RETURN QUERY
    SELECT DATE(h.inicio), COUNT(r.id)
    FROM Reservaciones r
    JOIN Horarios h ON r.id = h.reservacion_id
    WHERE h.inicio BETWEEN p_inicio AND p_fin
    GROUP BY DATE(h.inicio)
    ORDER BY DATE(h.inicio);
END;
$$;

-- Función: platos más solicitados
CREATE OR REPLACE FUNCTION fn_reporte_platos_top(p_limite INT DEFAULT 10)
RETURNS TABLE(nombre TEXT, cantidad BIGINT)
LANGUAGE plpgsql AS
$$
/**
 * @brief Retorna los N platos más pedidos de todos los tiempos.
 */
BEGIN
    RETURN QUERY
    SELECT p.nombre, COUNT(o.id)
    FROM Ordenes o
    JOIN Platos p ON o.plato_id = p.id
    GROUP BY p.nombre
    ORDER BY COUNT(o.id) DESC
    LIMIT p_limite;
END;
$$;

-- Función: ventas totales por período
CREATE OR REPLACE FUNCTION fn_reporte_ventas(p_inicio TIMESTAMP, p_fin TIMESTAMP)
RETURNS TABLE(fecha DATE, total_ventas NUMERIC)
LANGUAGE plpgsql AS
$$
/**
 * @brief Calcula las ventas totales agrupadas por día en un rango de fechas.
 */
BEGIN
    RETURN QUERY
    SELECT DATE(o.solicitado::TIMESTAMP),
           SUM(p.precio * o.cantidad)
    FROM Ordenes o
    JOIN Platos p ON o.plato_id = p.id
    WHERE o.solicitado BETWEEN p_inicio AND p_fin
      AND o.estado IN ('preparado', 'entregado')
    GROUP BY DATE(o.solicitado::TIMESTAMP)
    ORDER BY DATE(o.solicitado::TIMESTAMP);
END;
$$;

-- ============================================================
-- VERIFICACIÓN
-- ============================================================
SELECT 'Esquema del Proyecto Restaurante cargado correctamente.' AS estado;
