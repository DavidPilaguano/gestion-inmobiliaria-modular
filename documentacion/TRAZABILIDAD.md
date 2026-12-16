# Trazabilidad de los diez hallazgos

| Hallazgo | Cambio implementado | Artefactos | Comprobaci�n |
| --- | --- | --- | --- |
| Inventario ajeno | Autorizar propiedad del �tem persistido y comprobar coincidencia. | InventarioService.php | IDOR y datos sin cambios |
| Permisos antiguos | Introspecci�n auth y refresco de usuario/estado/asignaciones. | AuthContext.php, seguridad.php, internal/sesion.php | Revocaci�n y desactivaci�n |
| Historial inconsistente | Transacci�n del servicio y bloqueo por propiedad. | Database, PropiedadService | Fallos inducidos y rollback |
| Archivos hu�rfanos | Compensaci�n del binario al fallar la transacci�n. | ContratoService, MovimientoService | Contrato y movimiento con archivo |
| Vigencia obsoleta | Regla efectiva por fechas en PHP y SQL. | EstadoContrato.php, 002_auditoria.sql | Vencido, programado, terminado |
| Login ilimitado | Buckets transaccionales por cuenta e IP y auditor�a. | LoginThrottle.php | Sexto intento recibe 429 |
| Servicios acoplados | Im�genes por dominio, secretos distintos, permisos SQL y sesiones/documentos sin volumen com�n. | Compose, package-service.sh, permissions.sql | Gram�tica/configuraci�n; privilegios en suite |
| Dashboard/listas | Tres consultas agregadas y paginaci�n con filtros SQL. | dashboard.php, Paginacion.php, api.js | P�gina limitada y totales |
| Cierres/reportes | Pantalla completa, informe, snapshot y exportaciones. | FinanzasService, Exportador, finanzas.js | Cierre concurrente y formatos |
| Falta de pruebas | Entorno separado y suite de regresi�n de negocio. | docker-compose.test.yml, tests/ | Ejecuci�n integrada pendiente |

Todos los cambios tienen implementaci�n candidata. Ning�n hallazgo se declara validado en ejecuci�n sin completar la suite. Se mantiene una base f�sica compartida con lecturas cruzadas; el aislamiento de escritura, c�digo de dominio y archivos mejora esta revisi�n sin fingir bases aut�nomas.
