# DADS-SOFI-001 � Revisi�n de arquitectura 0.2

Fecha: 15 de diciembre de 2026. Sustituye las decisiones t�cnicas incompatibles con el c�digo actual; la l�nea base original se conserva como antecedente. Estado: candidata a verificaci�n.

## Arquitectura efectiva

El frontend HTML/CSS/JavaScript se sirve desde Nginx. El backend implementado es PHP 8.3 con Apache; no FastAPI, Python ni SQLAlchemy. El despliegue incluye auth, propiedades, contratos, inventario, movimientos, dashboard, finanzas, db y una tarea migrate. Cada imagen PHP contiene solo los controladores, servicio de negocio y repositorios requeridos por su dominio, adem�s de bibliotecas comunes.

Nginx conserva las rutas /server/api/*.php y /server/auth/*.php para compatibilidad. Solo publica 8080 en loopback. Los controladores internos de autenticaci�n no se enrutan desde el gateway. Cada Apache aplica una lista de rutas autorizadas; los archivos internos y de almacenamiento no se sirven directamente.

## Decisiones actualizadas

| ADR | Decisi�n | Consecuencia |
| --- | --- | --- |
| ADR-01 | Separaci�n de despliegue por dominios mediante Compose. | No se presume viabilidad en el host original de 1 GB; medir consumo de siete procesos Apache. |
| ADR-02 | Mantener PHP 8.3 y rutas actuales. | Se sustituye la decisi�n anterior de FastAPI; no se afirma OpenAPI autom�tico. |
| ADR-03 | Mantener frontend sin compilaci�n; paginaci�n y filtros SQL. | Controles anterior/siguiente y metadatos HTTP, sin cambiar formas de respuesta existentes. |
| ADR-04 | Contratos y comprobantes en montajes separados por servicio. | Compensaci�n en rollback y descarga con autorizaci�n/hash; un fallo abrupto del proceso todav�a exige reconciliaci�n operativa. |
| ADR-05 | Sesiones propiedad exclusiva de auth e introspecci�n interna. | Cada solicitud refresca usuario, activo, rol y asignaciones. Los servicios de negocio no montan sesiones ni leen usuarios. |
| ADR-06 | NUMERIC, transacciones y bloqueo advisory por propiedad. | Cierre e inserciones concurrentes se ordenan y no dejan una liquidaci�n parcial. |
| ADR-07 | Exportaci�n PHP de resumen financiero a PDF, XLSX y CSV. | XLSX usa celdas de texto para evitar f�rmulas; PDF admite m�ltiples p�ginas y texto occidental. No se usa WeasyPrint. |
| ADR-08 | Credenciales separadas y permisos SQL por tabla. | Cada servicio escribe solo en su dominio, con lecturas expl�citas de otros dominios. |
| ADR-09 | Migraciones idempotentes antes del arranque. | Vol�menes existentes se preservan; conflictos hist�ricos impiden la migraci�n para correcci�n administrativa. |
| ADR-10 | Pruebas en proyecto Compose y volumen de datos separados. | La suite rechaza ejecutarse si DB_NAME no es sofi_test. |

## Propiedad y permisos de datos

| Servicio | Escrituras | Lecturas adicionales |
| --- | --- | --- |
| auth | usuarios, usuario_propiedades, auth_limites, auth_eventos | propiedades |
| propiedades | propiedades, historial_modalidades; inserci�n delegada en usuario_propiedades | contratos y asignaciones |
| contratos | contratos, contrato_documentos | propiedades y asignaciones |
| inventario | inventario_items | propiedades |
| movimientos | movimientos, comprobantes_pago | propiedades y cierres |
| dashboard | Ninguna | propiedades, asignaciones, contratos y movimientos |
| finanzas | cierres_mensuales e informes_mensuales | propiedades, contratos y movimientos |

Las tablas permanecen en el esquema public y el administrador de migraciones conserva su propiedad t�cnica. La propiedad de negocio se implementa mediante privilegios de escritura; hay una delegaci�n expl�cita para asignar la propiedad reci�n creada. La base f�sica sigue compartida para conservar transacciones y claves for�neas. Esta arquitectura no equivale a microservicios aut�nomos con bases independientes. Una evoluci�n posterior sustituir� lecturas cruzadas por contratos de API o eventos antes de dividir la persistencia.

## Seguridad e identidad

auth mantiene el volumen sessions, cookie HttpOnly/SameSite y el token CSRF. Los dem�s servicios env�an solo la cookie de sesi�n a /server/internal/sesion.php, con secreto interno. auth consulta el usuario vigente y devuelve identidad y CSRF. El gateway bloquea esa ruta. El secreto se monta desde .secrets y nunca se incluye en la imagen. La exposici�n p�blica requiere terminaci�n TLS y configuraci�n de confianza del proxy, fuera del alcance del servidor local en loopback.

La limitaci�n de login usa buckets por hash de cuenta e IP, bloqueo transaccional, ventana de 15 minutos y cinco fallos. Los intentos se auditan sin contrase�as y sin correo en claro. Debe definirse retenci�n de IP y eventos antes del uso productivo.

Los roles efectivos son PROPIETARIO, ADMIN_EXTERNO y ADMIN_SISTEMA. ADMIN_TEMPORAL en el antecedente documental se corresponde con ADMIN_EXTERNO en esta implementaci�n; no existe un cuarto rol.

## Consistencia

Database::transaccion confirma una operaci�n completa o revierte su escritura. Cambios de modalidad, nuevos contratos, movimientos y cierre adquieren pg_advisory_xact_lock(7001, propiedad_id). El trigger de movimientos aplica el mismo bloqueo incluso a SQL directo. La autorizaci�n del inventario usa el registro guardado. El archivo cargado se elimina cuando falla la transacci�n del contrato o movimiento. El cierre no se reabre ni modifica una vez confirmado.

El dashboard utiliza tres consultas de tama�o fijo: agregados, cinco propiedades recientes y hasta treinta alertas. Los listados principales usan LIMIT/OFFSET y cabeceras X-Page, X-Page-Size, X-Total-Count y X-Total-Pages. El selector de propiedades recorre p�ginas separadas.

## Migraci�n y compatibilidad

La tarea migrate aplica init.sql, 002_auditoria.sql y permissions.sql; crea roles sofi_* con contrase�as locales distintas. La nueva revisi�n agrega auditor�a de autenticaci�n, informe mensual y snapshot/hash del cierre. Un �ndice �nico limita a una modalidad abierta por propiedad. Si datos existentes violan esta condici�n, la migraci�n falla en vez de borrar datos. Los secretos deben preservarse con los respaldos protegidos; regenerarlos requiere reaplicar migrate y reiniciar servicios.

## Diagramas

DD-01: despliegue y almacenamiento. MER-01: relaciones de entidades. DS-01: autorizaci�n de inventario. DS-02: cierre concurrente. DA-01: carga y compensaci�n de documentos. DS-03: actualizaci�n de permisos. Las fuentes Mermaid y vistas SVG est�n en documentacion/diagramas y se publican en el �ndice local de documentaci�n.

## Verificaci�n y l�mites

Ver PRUEBAS.md para los controles ejecutados y pendientes. Docker no est� accesible desde esta sesi�n; el funcionamiento integrado, los privilegios efectivos, los exportadores PHP y la concurrencia a�n requieren ejecutar la suite. No se reutilizan como evidencia los resultados de FastAPI o PostgreSQL citados en los PDF originales.
