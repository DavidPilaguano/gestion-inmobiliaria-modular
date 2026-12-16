-- ============================================================================
-- Sistema Web de Gesti�n Inmobiliaria (DADS-INM-001)
-- Esquema inicial para PostgreSQL 17
-- Cumple: RNF-02 (NUMERIC 12,2 / 5,2) y RNF-03 (bloqueo de cierre por trigger)
-- Nota: No incluir contrase�as ni datos sensibles en este script.
-- ============================================================================

BEGIN;

CREATE TABLE IF NOT EXISTS usuarios (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash TEXT NOT NULL,
    rol VARCHAR(30) NOT NULL CHECK (rol IN ('PROPIETARIO', 'ADMIN_EXTERNO', 'ADMIN_SISTEMA')),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE UNIQUE INDEX IF NOT EXISTS ux_usuarios_email_lower
    ON usuarios (LOWER(email));

CREATE TABLE IF NOT EXISTS propiedades (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL,
    nombre VARCHAR(150),
    tipo VARCHAR(80) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    ciudad VARCHAR(100),
    provincia VARCHAR(100),
    modalidad VARCHAR(30) NOT NULL CHECK (modalidad IN ('RENTA_TRADICIONAL', 'RENTA_TEMPORAL', 'ANTICRESIS')),
    estado VARCHAR(30) NOT NULL DEFAULT 'ACTIVA' CHECK (estado IN ('ACTIVA', 'INACTIVA', 'DADO_DE_BAJA')),
    usuario_id INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE UNIQUE INDEX IF NOT EXISTS ux_propiedades_codigo_upper
    ON propiedades (UPPER(codigo));

CREATE INDEX IF NOT EXISTS ix_propiedades_modalidad_estado
    ON propiedades (modalidad, estado);

CREATE TABLE IF NOT EXISTS usuario_propiedades (
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id) ON DELETE CASCADE,
    asignado_en TIMESTAMP NOT NULL DEFAULT NOW(),
    PRIMARY KEY (usuario_id, propiedad_id)
);

CREATE TABLE IF NOT EXISTS historial_modalidades (
    id SERIAL PRIMARY KEY,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id) ON DELETE CASCADE,
    modalidad VARCHAR(30) NOT NULL CHECK (modalidad IN ('RENTA_TRADICIONAL', 'RENTA_TEMPORAL', 'ANTICRESIS')),
    fecha_desde TIMESTAMP NOT NULL DEFAULT NOW(),
    fecha_hasta TIMESTAMP NULL
);

CREATE INDEX IF NOT EXISTS ix_historial_modalidades_propiedad
    ON historial_modalidades (propiedad_id, fecha_hasta);

CREATE TABLE IF NOT EXISTS contratos (
    id SERIAL PRIMARY KEY,
    numero_contrato VARCHAR(80) NOT NULL UNIQUE,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id) ON DELETE RESTRICT,
    tipo VARCHAR(30) NOT NULL CHECK (tipo IN ('RENTA_TRADICIONAL', 'RENTA_TEMPORAL', 'ANTICRESIS')),
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    canon NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (canon >= 0),
    garantia NUMERIC(12,2) NOT NULL DEFAULT 0 CHECK (garantia >= 0),
    comision NUMERIC(5,2) NULL CHECK (comision IS NULL OR comision IN (20.00, 25.00, 30.00)),
    dias_aviso INTEGER NOT NULL DEFAULT 30 CHECK (dias_aviso IN (15, 30)),
    estado VARCHAR(20) NOT NULL DEFAULT 'VIGENTE' CHECK (estado IN ('VIGENTE', 'VENCIDO', 'TERMINADO')),
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_contratos_fechas CHECK (fecha_fin >= fecha_inicio)
);

CREATE INDEX IF NOT EXISTS ix_contratos_propiedad_estado
    ON contratos (propiedad_id, estado, fecha_fin);

CREATE TABLE IF NOT EXISTS contrato_documentos (
    id SERIAL PRIMARY KEY,
    contrato_id INTEGER NOT NULL UNIQUE REFERENCES contratos(id) ON DELETE CASCADE,
    nombre VARCHAR(120) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    ruta TEXT NOT NULL UNIQUE,
    mime VARCHAR(100) NOT NULL,
    tamano BIGINT NOT NULL CHECK (tamano > 0 AND tamano <= 10485760),
    sha256 CHAR(64),
    fecha_carga TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS inventario_items (
    id SERIAL PRIMARY KEY,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id) ON DELETE CASCADE,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    cantidad INTEGER NOT NULL CHECK (cantidad > 0),
    precio_unitario NUMERIC(12,2) NOT NULL CHECK (precio_unitario >= 0),
    estado VARCHAR(20) NOT NULL CHECK (estado IN ('BUENO', 'REGULAR', 'MALO')),
    created_at TIMESTAMP NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS ix_inventario_propiedad
    ON inventario_items (propiedad_id);

CREATE TABLE IF NOT EXISTS movimientos (
    id SERIAL PRIMARY KEY,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id) ON DELETE RESTRICT,
    tipo VARCHAR(15) NOT NULL CHECK (tipo IN ('INGRESO', 'EGRESO')),
    categoria VARCHAR(60) NOT NULL,
    fecha DATE NOT NULL,
    periodo CHAR(7) NOT NULL CHECK (periodo ~ '^\d{4}-(0[1-9]|1[0-2])$'),
    monto NUMERIC(12,2) NOT NULL CHECK (monto > 0),
    descripcion TEXT,
    usuario_id INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS ix_movimientos_propiedad_periodo
    ON movimientos (propiedad_id, periodo, tipo);

CREATE TABLE IF NOT EXISTS comprobantes_pago (
    id SERIAL PRIMARY KEY,
    movimiento_id INTEGER NOT NULL UNIQUE REFERENCES movimientos(id) ON DELETE CASCADE,
    nombre VARCHAR(120) NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    ruta TEXT NOT NULL UNIQUE,
    mime VARCHAR(100) NOT NULL,
    tamano BIGINT NOT NULL CHECK (tamano > 0 AND tamano <= 10485760),
    sha256 CHAR(64),
    fecha_carga TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS cierres_mensuales (
    id SERIAL PRIMARY KEY,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id) ON DELETE RESTRICT,
    periodo CHAR(7) NOT NULL CHECK (periodo ~ '^\d{4}-(0[1-9]|1[0-2])$'),
    estado VARCHAR(20) NOT NULL DEFAULT 'ABIERTO' CHECK (estado IN ('ABIERTO', 'CERRADO')),
    fecha_cierre TIMESTAMP NULL,
    cerrado_por INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
    CONSTRAINT uq_cierre_propiedad_periodo UNIQUE (propiedad_id, periodo),
    CONSTRAINT chk_cierre_fecha CHECK (estado <> 'CERRADO' OR fecha_cierre IS NOT NULL)
);

-- ============================================================================
-- RNF-03 / ADR-06: Trigger que impide modificar movimientos de un per�odo CERRADO
-- ============================================================================
CREATE OR REPLACE FUNCTION bloquear_movimientos_periodo_cerrado()
RETURNS TRIGGER AS $$
DECLARE
    v_propiedad_id INTEGER;
    v_periodo CHAR(7);
BEGIN
    IF TG_OP = 'DELETE' THEN
        v_propiedad_id := OLD.propiedad_id;
        v_periodo := OLD.periodo;
    ELSE
        v_propiedad_id := NEW.propiedad_id;
        v_periodo := NEW.periodo;
    END IF;

    IF EXISTS (
        SELECT 1
        FROM cierres_mensuales
        WHERE propiedad_id = v_propiedad_id
          AND periodo = v_periodo
          AND estado = 'CERRADO'
    ) THEN
        RAISE EXCEPTION 'El per�odo % de la propiedad % est� CERRADO y no admite modificaciones.', v_periodo, v_propiedad_id
            USING ERRCODE = 'P0001';
    END IF;

    IF TG_OP = 'UPDATE' AND (OLD.propiedad_id <> NEW.propiedad_id OR OLD.periodo <> NEW.periodo) THEN
        IF EXISTS (
            SELECT 1
            FROM cierres_mensuales
            WHERE propiedad_id = OLD.propiedad_id
              AND periodo = OLD.periodo
              AND estado = 'CERRADO'
        ) THEN
            RAISE EXCEPTION 'El per�odo origen % de la propiedad % est� CERRADO y no admite modificaciones.', OLD.periodo, OLD.propiedad_id
                USING ERRCODE = 'P0001';
        END IF;
    END IF;

    RETURN COALESCE(NEW, OLD);
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_bloquear_movimientos_periodo_cerrado ON movimientos;

CREATE TRIGGER trg_bloquear_movimientos_periodo_cerrado
BEFORE INSERT OR UPDATE OR DELETE ON movimientos
FOR EACH ROW
EXECUTE FUNCTION bloquear_movimientos_periodo_cerrado();

COMMIT;
