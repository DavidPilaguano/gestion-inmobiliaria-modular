BEGIN;
CREATE TABLE IF NOT EXISTS auth_limites (
    clave CHAR(64) PRIMARY KEY,
    fallos INTEGER NOT NULL DEFAULT 0 CHECK (fallos >= 0),
    inicio TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS auth_eventos (
    id BIGSERIAL PRIMARY KEY,
    cuenta_hash CHAR(64) NOT NULL,
    ip INET NOT NULL,
    resultado VARCHAR(10) NOT NULL CHECK (resultado IN ('EXITO', 'FALLO', 'LIMITADO')),
    fecha TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS ix_auth_eventos_fecha ON auth_eventos(fecha);
ALTER TABLE cierres_mensuales ADD COLUMN IF NOT EXISTS resumen JSONB;
ALTER TABLE cierres_mensuales ADD COLUMN IF NOT EXISTS snapshot_sha256 CHAR(64);
CREATE TABLE IF NOT EXISTS informes_mensuales (
    id SERIAL PRIMARY KEY,
    propiedad_id INTEGER NOT NULL REFERENCES propiedades(id),
    periodo CHAR(7) NOT NULL CHECK (periodo ~ '^\d{4}-(0[1-9]|1[0-2])$'),
    contenido TEXT NOT NULL CHECK (length(contenido) BETWEEN 1 AND 10000),
    presentado_por INTEGER NOT NULL REFERENCES usuarios(id),
    actualizado_en TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE(propiedad_id,periodo)
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_modalidad_abierta ON historial_modalidades(propiedad_id) WHERE fecha_hasta IS NULL;

CREATE OR REPLACE FUNCTION estado_contrato_actual(estado TEXT, inicio DATE, fin DATE)
RETURNS TEXT LANGUAGE SQL STABLE AS $$
    SELECT CASE WHEN estado = 'TERMINADO' THEN 'TERMINADO'
        WHEN fin < (CURRENT_TIMESTAMP AT TIME ZONE 'America/Guayaquil')::DATE THEN 'VENCIDO'
        WHEN inicio > (CURRENT_TIMESTAMP AT TIME ZONE 'America/Guayaquil')::DATE THEN 'PROGRAMADO'
        ELSE 'VIGENTE' END
$$;

CREATE OR REPLACE FUNCTION bloquear_movimientos_periodo_cerrado()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE ids INTEGER[]; pid INTEGER; p CHAR(7);
BEGIN
    IF TG_OP = 'UPDATE' THEN
        ids := ARRAY[LEAST(OLD.propiedad_id,NEW.propiedad_id),GREATEST(OLD.propiedad_id,NEW.propiedad_id)];
    ELSIF TG_OP = 'DELETE' THEN ids := ARRAY[OLD.propiedad_id];
    ELSE ids := ARRAY[NEW.propiedad_id]; END IF;
    FOREACH pid IN ARRAY ids LOOP
        PERFORM pg_advisory_xact_lock(7001, pid);
    END LOOP;
    IF TG_OP <> 'DELETE' THEN
        IF NEW.periodo <> to_char(NEW.fecha, 'YYYY-MM') THEN
            RAISE EXCEPTION 'El per�odo debe corresponder a la fecha.' USING ERRCODE='23514';
        END IF;
        IF EXISTS(SELECT 1 FROM cierres_mensuales WHERE propiedad_id=NEW.propiedad_id AND periodo=NEW.periodo AND estado='CERRADO') THEN
            RAISE EXCEPTION 'El per�odo est� cerrado.' USING ERRCODE='P0001';
        END IF;
    END IF;
    IF TG_OP <> 'INSERT' THEN
        IF EXISTS(SELECT 1 FROM cierres_mensuales WHERE propiedad_id=OLD.propiedad_id AND periodo=OLD.periodo AND estado='CERRADO') THEN
            RAISE EXCEPTION 'El per�odo origen est� cerrado.' USING ERRCODE='P0001';
        END IF;
    END IF;
    IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
    RETURN NEW;
END;
$$;

-- Serialize direct SQL closing with movement writes too; a closed snapshot is immutable.
CREATE OR REPLACE FUNCTION proteger_cierre()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' THEN
        PERFORM pg_advisory_xact_lock(7001, OLD.propiedad_id);
        IF OLD.estado='CERRADO' THEN RAISE EXCEPTION 'Un cierre confirmado es inmutable.'; END IF;
        RETURN OLD;
    END IF;
    PERFORM pg_advisory_xact_lock(7001, NEW.propiedad_id);
    IF TG_OP = 'UPDATE' AND OLD.estado='CERRADO' AND NEW IS DISTINCT FROM OLD THEN
        RAISE EXCEPTION 'Un cierre confirmado es inmutable.';
    END IF;
    RETURN NEW;
END;
$$;
DROP TRIGGER IF EXISTS trg_proteger_cierre ON cierres_mensuales;
CREATE TRIGGER trg_proteger_cierre BEFORE INSERT OR UPDATE OR DELETE ON cierres_mensuales
FOR EACH ROW EXECUTE FUNCTION proteger_cierre();
COMMIT;
