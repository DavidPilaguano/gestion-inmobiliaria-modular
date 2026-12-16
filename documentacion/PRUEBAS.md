# Verificaci�n de la revisi�n

Fecha: 15 de diciembre de 2026. Los estados siguientes no representan una aprobaci�n del cliente.

## Ejecutado en esta sesi�n

Validaci�n de configuraci�n Compose principal y de pruebas. An�lisis de gram�tica PHP con tree-sitter-php. Verificaci�n sint�ctica JavaScript con node --check. Comprobaci�n de secretos separados, dependencias y rutas en la configuraci�n expandida. Inspecci�n de documentaci�n y diagramas exportados. El resultado exacto de los controles est� en verificacion.json.

## Suite preparada, pendiente de ejecuci�n

tests/regression.php necesita PHP/PostgreSQL y el gateway activos. Se ejecuta con el perfil de pruebas aislado indicado en OPERACION.md. Contiene comprobaciones de:

- Inicio de sesi�n y contexto central en servicios distintos.
- IDOR de inventario, propiedad falsa y ausencia de cambios no autorizados.
- Revocaci�n de asignaciones y desactivaci�n con sesi�n ya iniciada.
- Rollback de propiedad, asignaci�n e historial por fallo inducido.
- Rollback de cambio de modalidad manteniendo un �nico historial abierto.
- Estado efectivo vencido, programado y terminado.
- Limpieza del PDF si falla la persistencia de metadatos del contrato.
- Limpieza del comprobante si un per�odo cerrado rechaza el movimiento.
- Paginaci�n y totales, informe mensual y c�lculo de comisi�n sin duplicaci�n.
- Snapshot verificable e idempotencia del cierre.
- Exportaciones PDF/XLSX/CSV, PDF multip�gina y XLSX sin f�rmulas de entrada.
- INSERT/UPDATE/DELETE bloqueados despu�s del cierre.
- Dos workers de concurrencia: movimiento previo incluido en el cierre e inserci�n posterior rechazada. La prueba confirma una espera de bloqueo real en pg_stat_activity.
- Roles de inventario y dashboard sin acceso a hashes ni escritura en contratos.
- Cinco intentos fallidos y bloqueo del sexto con HTTP 429.

La suite no se pudo ejecutar porque el entorno deniega acceso al motor Docker. No se marca PASS por haber escrito pruebas. El parser PHP comprueba gram�tica, no sustituye php -l ni la ejecuci�n de las reglas de negocio.

## Aceptaci�n adicional

Medir RNF-06 en el host objetivo, verificar visualmente exportaciones generadas por PHP, probar navegaci�n m�vil/teclado y restaurar un respaldo. Validar con el negocio la base CANON de comisi�n y los porcentajes m�ltiples de un mismo mes. Estas verificaciones siguen pendientes aunque las comprobaciones est�ticas sean satisfactorias.
