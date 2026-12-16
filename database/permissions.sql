BEGIN;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
-- Identity service owns user records, assignments and login audit.
GRANT SELECT,INSERT,UPDATE,DELETE ON usuarios,usuario_propiedades,auth_limites,auth_eventos TO sofi_auth;
GRANT USAGE,SELECT ON SEQUENCE usuarios_id_seq,auth_eventos_id_seq TO sofi_auth;
GRANT SELECT ON propiedades TO sofi_auth;
-- Each business service has exclusive writes to its own domain tables.
GRANT SELECT,INSERT,UPDATE,DELETE ON propiedades,historial_modalidades TO sofi_propiedades;
GRANT SELECT,INSERT ON usuario_propiedades TO sofi_propiedades;
GRANT SELECT ON contratos TO sofi_propiedades;
GRANT USAGE,SELECT ON SEQUENCE propiedades_id_seq,historial_modalidades_id_seq TO sofi_propiedades;
GRANT SELECT,INSERT,UPDATE,DELETE ON contratos,contrato_documentos TO sofi_contratos;
GRANT SELECT ON propiedades,usuario_propiedades TO sofi_contratos;
GRANT USAGE,SELECT ON SEQUENCE contratos_id_seq,contrato_documentos_id_seq TO sofi_contratos;
GRANT SELECT,INSERT,UPDATE,DELETE ON inventario_items TO sofi_inventario;
GRANT SELECT ON propiedades TO sofi_inventario;
GRANT USAGE,SELECT ON SEQUENCE inventario_items_id_seq TO sofi_inventario;
GRANT SELECT,INSERT,UPDATE,DELETE ON movimientos,comprobantes_pago TO sofi_movimientos;
GRANT SELECT ON propiedades,cierres_mensuales TO sofi_movimientos;
GRANT USAGE,SELECT ON SEQUENCE movimientos_id_seq,comprobantes_pago_id_seq TO sofi_movimientos;
GRANT SELECT ON propiedades,usuario_propiedades,contratos,movimientos TO sofi_dashboard;
GRANT SELECT,INSERT,UPDATE ON cierres_mensuales,informes_mensuales TO sofi_finanzas;
GRANT SELECT ON propiedades,contratos,movimientos TO sofi_finanzas;
GRANT USAGE,SELECT ON SEQUENCE cierres_mensuales_id_seq,informes_mensuales_id_seq TO sofi_finanzas;
COMMIT;
