# SRS-SOFI-001 � Revisi�n t�cnica 1.1

Fecha: 15 de diciembre de 2026. Estado: implementaci�n candidata; aceptaci�n pendiente. Esta revisi�n complementa Grupo2_SRS.pdf. Conserva sus identificadores y no afirma aprobaci�n del cliente ni cumplimiento de m�tricas no medidas.

## Alcance implementado

SOFI administra propiedades, modalidades e historial, contratos PDF, inventario, ingresos y egresos. Esta revisi�n a�ade controles de acceso sobre el recurso real, actualizaci�n de permisos por solicitud, cierres e informes mensuales y exportaciones financieras. Se mantienen excluidos pagos en l�nea, facturaci�n electr�nica e integraciones Airbnb/Booking. No se incorporan requisitos ajenos a los diez hallazgos solicitados.

## Requisitos verificables de esta revisi�n

| ID | Comportamiento y criterio de aceptaci�n | Evidencia prevista |
| --- | --- | --- |
| RF-01 a RF-05 | Crear propiedad, asignaci�n e historial de forma at�mica. Un fallo de historial revierte todo. El cambio de modalidad se serializa con contratos. | regression.php: rollback y estado del historial |
| RF-06 a RF-08 | Guardar PDF y metadatos; eliminar el binario si la operaci�n falla. Descargar solo tras autorizar la propiedad almacenada y verificar SHA-256. | carga con fallo inducido y acceso por propiedad |
| RF-09 | Determinar estado efectivo por fechas en Guayaquil. TERMINADO prevalece; antes de inicio PROGRAMADO; durante el rango VIGENTE; despu�s del fin VENCIDO. | EstadoContrato y consulta SQL equivalente |
| RF-10 y RF-11 | Autorizar la propiedad real del �tem; rechazar cualquier discrepancia entre propiedad enviada y almacenada. | IDOR con dos propiedades y dos usuarios |
| RF-12 y RF-13 | Registrar movimientos con CSRF y permisos actuales; compensar archivos al fallar y bloquear escrituras en meses cerrados. | INSERT, UPDATE, DELETE y rollback de archivo |
| RF-14 | Guardar un informe textual mensual por propiedad y per�odo, autor y fecha. No modificar despu�s del cierre. | guardarInforme y control de cierre |
| RF-15 | Calcular comisi�n con NUMERIC y porcentaje contractual. No descontar dos veces administraci�n ya registrada. | ejemplo 1000 de canon, 150 de egresos, 25%: utilidad 650 |
| RF-16 y RF-17 | Consultar resumen por propiedad/mes y descargar PDF, XLSX y CSV autenticados. | formato, autorizaci�n, XLSX sin f�rmulas de usuario |
| RF-18 | Cerrar �nicamente meses finalizados, por propietario autorizado o administrador del sistema. Reintento devuelve el mismo cierre. | idempotencia y dos escenarios concurrentes |
| RNF-01 | Sesi�n central en auth; revocaci�n o desactivaci�n se refleja en la solicitud siguiente. CSRF en escrituras. Cinco fallos por cuenta o IP durante 15 minutos causan HTTP 429. | regresi�n HTTP y auditor�a de login |
| RNF-02 | C�lculos financieros del cierre en PostgreSQL NUMERIC; redondeo de comisi�n a dos decimales. | comparaci�n de importes y pruebas de l�mites |
| RNF-03 | Cierre y movimientos usan el mismo bloqueo transaccional por propiedad; snapshot cerrado inmutable. | workers con espera de bloqueo comprobada |
| RNF-04 | Contratos y comprobantes en montajes distintos; metadatos y hash en BD, m�ximo 10 MB. | pruebas de archivo, permisos y descarga |
| RNF-05 | Nginx en 127.0.0.1:8080 y servicios internos con credenciales distintas. | Compose validado; despliegue pendiente |
| RNF-06 | Reportes sin cargar todos los movimientos y listados paginados de 1 a 100 registros. El objetivo original de menos de 3 s requiere medici�n real. | consultas agregadas; carga pendiente |

## Reglas financieras operativas

Base de comisi�n: ingresos de categor�a CANON del per�odo. Comisi�n calculada = redondear(base x porcentaje / 100, 2). Administraci�n registrada = egresos ADMINISTRACION. Comisi�n pendiente = m�ximo(comisi�n calculada - administraci�n registrada, 0). Utilidad neta = ingresos - egresos - comisi�n pendiente. La comisi�n pendiente se presenta en el reporte; no se crea un egreso duplicado autom�ticamente.

Se usa el porcentaje de los contratos que intersectan el mes. Si existen porcentajes distintos, el sistema bloquea el c�lculo y exige conciliar contratos. Renta temporal y anticresis necesitan un contrato durante el per�odo. Estas decisiones resuelven operativamente una base de c�lculo que el SRS original deja incompleta; requieren validaci�n del negocio. No se inventa un prorrateo entre tasas ni un flujo de aprobaci�n del cliente.

## Estados y conservaci�n

Los contratos almacenan estados administrativos; PROGRAMADO y VENCIDO se calculan al consultar. Contratos vigentes o programados bloquean cambio de modalidad. El cierre guarda resumen, informe mensual, actor y fecha; los reportes posteriores utilizan ese snapshot y verifican su hash. Cierres hist�ricos sin snapshot se rechazan para conciliaci�n, sin recalcularlos silenciosamente.

## L�mites de la revisi�n

La revocaci�n se comprueba al comienzo de cada solicitud; una solicitud ya autorizada conserva su contexto hasta terminar. Los servicios mantienen lecturas SQL entre dominios y claves for�neas en un mismo PostgreSQL. No son bases independientes. El informe mensual es textual; no implementa un subm�dulo de reservas ni actas de entrega que no formaban parte de esta correcci�n. Los documentos originales conservan esos requisitos para futuras entregas.

## Aceptaci�n

La revisi�n solo debe aceptarse despu�s de ejecutar la suite aislada, validar los documentos exportados y medir rendimiento y consumo. No se registran resultados ficticios ni se declara conformidad con normas por inspecci�n del c�digo.
