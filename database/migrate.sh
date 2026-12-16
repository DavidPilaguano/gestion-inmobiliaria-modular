#!/bin/sh
set -eu
psql -v ON_ERROR_STOP=1 -f /database/init.sql
psql -v ON_ERROR_STOP=1 -f /database/migrations/002_auditoria.sql
for service in auth propiedades contratos inventario movimientos dashboard finanzas; do
    password=$(cat "/run/secrets/${service}_password")
    psql -v ON_ERROR_STOP=1 -v service="sofi_$service" -v password="$password" <<'SQL'
SELECT format('CREATE ROLE %I LOGIN', :'service') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname=:'service') \gexec
ALTER ROLE :"service" WITH PASSWORD :'password' NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION;
GRANT CONNECT ON DATABASE :"DBNAME" TO :"service";
GRANT USAGE ON SCHEMA public TO :"service";
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM :"service";
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM :"service";
SQL
done
psql -v ON_ERROR_STOP=1 -f /database/permissions.sql
