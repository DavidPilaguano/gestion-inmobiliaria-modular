"""Rebuild SOFI's revision documents and exact vector diagrams from local sources."""
from pathlib import Path
from html import escape
import hashlib
import re
import shutil
from reportlab.platypus import SimpleDocTemplate, Paragraph, Spacer, Table, TableStyle, PageBreak
from reportlab.lib import colors
from reportlab.lib.styles import getSampleStyleSheet
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.graphics.shapes import Drawing, Rect, Line, String, Polygon
from pypdf import PdfReader, PdfWriter
from io import BytesIO
import pymupdf

ROOT = Path(__file__).resolve().parents[1]
DOC = ROOT / 'documentacion'
PUB = DOC / 'public'
DIAG = DOC / 'diagramas'
for folder in [DOC, PUB, DIAG, DOC/'originales']:
    folder.mkdir(exist_ok=True, parents=True)

documents = {
'SRS_SOFI_v1.1': '''# SRS-SOFI-001 � Revisi�n t�cnica 1.1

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
''',
'DADS_SOFI_v0.2': '''# DADS-SOFI-001 � Revisi�n de arquitectura 0.2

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
''',
'OPERACION': '''# Operaci�n y migraci�n de SOFI 0.2

## Arranque

Requisitos: Docker Desktop con contenedores Linux y Compose con soporte de !override. Desde la ra�z del proyecto:

```powershell
pwsh -File docker/configure.ps1
docker compose config --quiet
docker compose up -d --build --remove-orphans
docker compose ps -a
docker compose logs --tail=100 migrate
```

El secreto existente no se reemplaza. La base usa el volumen pgdata anterior. La tarea migrate debe terminar con c�digo 0 antes de arrancar los servicios. El contenedor app anterior se retira para liberar 8080. No ejecutar down -v sobre el proyecto principal.

Aplicaci�n: http://localhost:8080. Documentaci�n: http://localhost:8080/documentacion/. Tambi�n puede abrirse documentacion/index.html directamente desde disco.

```powershell
docker compose exec auth php server/utils/crear_administrador.php
docker compose logs --tail=100 auth propiedades contratos movimientos finanzas
docker compose down
```

El administrador inicial se crea de forma interactiva y no existe una contrase�a web predeterminada. Las contrase�as SQL de los servicios son diferentes de la cuenta administrativa indicada en .env. No publicar .env ni .secrets.

## Pruebas aisladas

```powershell
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test up --build --abort-on-container-exit --exit-code-from tests tests
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test down -v
```

La segunda orden borra exclusivamente los vol�menes del proyecto sofi-test. La suite crea usuarios y documentos ficticios, prueba fallos y deja sus datos en sofi_test hasta retirar ese entorno. El puerto de prueba es 8081. No sustituir estos comandos por la configuraci�n principal para las pruebas destructivas de triggers.

## Respaldo y recuperaci�n

Respaldar antes de migrar: pg_dump en formato custom, los directorios server/storage/documentos/contratos y comprobantes, y .secrets/.env con controles de acceso. Ejemplo de volcado dentro del contenedor para evitar redirecci�n binaria de PowerShell:

```powershell
docker compose exec db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" -Fc -f /tmp/sofi.dump'
docker compose cp db:/tmp/sofi.dump ./sofi.dump
```

Guardar el dump fuera del repositorio. Ensayar restauraci�n en otro proyecto/volumen antes de aceptarla. No se afirma que una restauraci�n se haya probado en esta sesi�n. Conservar las mismas contrase�as de servicio para volver a aplicar permisos.

## Manejo de conflictos de migraci�n

Si el �ndice ux_modalidad_abierta falla, revisar registros de historial sin fecha_hasta y corregir su cronolog�a con aprobaci�n administrativa. Si existe un cierre CERRADO sin resumen, realizar conciliaci�n hist�rica: el sistema impide reconstruirlo con datos actuales. No deshabilitar los triggers para continuar operaciones normales.

## Supervisi�n

Comprobar estado de migrate, healthchecks, HTTP 503 de autenticaci�n y fallos SQL. Medir CPU/RAM con docker stats y tiempo de exportaci�n con conjuntos representativos. El �ndice de documentaci�n distingue cambios implementados de pruebas a�n pendientes. Planificar retenci�n de logs, reconciliaci�n de archivos tras fallos abruptos y respaldo probado antes de producci�n.
''',
'PRUEBAS': '''# Verificaci�n de la revisi�n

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
''',
'TRAZABILIDAD': '''# Trazabilidad de los diez hallazgos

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
'''
}

diagrams = {
'DD-01_Despliegue': ('Despliegue y l�mites de datos', '''flowchart TB
    U["Navegador"] --> G["Nginx � 127.0.0.1:8080"]
    G --> A["auth � sesiones y permisos"]
    G --> D["Propiedades � Inventario � Dashboard"]
    G --> F["Contratos � Movimientos � Finanzas"]
    D -. "Introspecci�n" .-> A
    F -. "Introspecci�n" .-> A
    A --> S["Volumen sessions"]
    A --> DB["PostgreSQL 17 � roles por dominio"]
    D --> DB
    F --> DB
    F --> V["Montajes separados: contratos y comprobantes"]
    M["migrate � administrador"] --> DB
''', [
 ('u',390,35,220,55,['Navegador']), ('g',350,135,300,65,['Nginx � frontend y gateway','127.0.0.1:8080']),
 ('a',40,280,270,75,['auth','Sesiones y permisos actuales']),('d',365,280,270,75,['Propiedades � Inventario','Dashboard']),('f',690,280,270,75,['Contratos � Movimientos','Finanzas']),
 ('s',40,440,270,65,['Volumen sessions','Solo auth']),('db',365,440,270,85,['PostgreSQL 17','Roles y escrituras por dominio','Lecturas cruzadas expl�citas']),('v',690,440,270,85,['Archivos privados','contratos / comprobantes','Montajes separados']),
 ('m',365,610,270,55,['migrate � administrador'])],
 [('u','g','HTTP'),('g','a','auth'),('g','d','API'),('g','f','API'),('a','s','sesiones'),('a','db','identidad'),('d','db','SQL'),('f','db','SQL'),('f','v','archivos'),('m','db','DDL y roles')]),
'MER-01_Datos': ('Entidades persistidas y relaciones', '''erDiagram
    direction TB
    usuarios ||--o{ usuario_propiedades : asignacion
    propiedades ||--o{ usuario_propiedades : acceso
    propiedades ||--o{ historial_modalidades : historial
    propiedades ||--o{ contratos : contratos
    contratos ||--o| contrato_documentos : PDF
    propiedades ||--o{ inventario_items : inventario
    propiedades ||--o{ movimientos : finanzas
    movimientos ||--o| comprobantes_pago : documento
    propiedades ||--o{ cierres_mensuales : cierre
    propiedades ||--o{ informes_mensuales : informe
    usuarios ||--o{ informes_mensuales : autor
''',[
 ('u',50,45,250,65,['usuarios','PK id � email �nico']),('p',375,45,250,65,['propiedades','PK id � c�digo �nico']),('up',700,45,250,65,['usuario_propiedades','PK usuario_id + propiedad_id']),
 ('h',50,220,250,65,['historial_modalidades','Una modalidad abierta']),('c',375,220,250,65,['contratos','Fechas, montos y comisi�n']),('i',700,220,250,65,['inventario_items','Cantidad y precio']),
 ('cd',50,410,250,65,['contrato_documentos','FK contrato �nico � SHA-256']),('m',375,410,250,65,['movimientos','NUMERIC � per�odo y fecha']),('ci',700,410,250,65,['cierres_mensuales','Snapshot JSONB � hash']),
 ('cp',375,610,250,65,['comprobantes_pago','FK movimiento �nico � hash']),('in',700,610,250,65,['informes_mensuales','Propiedad + mes �nicos'])],
 [('u','up','1:N'),('p','up','1:N'),('p','h','1:N'),('p','c','1:N'),('p','i','1:N'),('c','cd','1:0..1'),('p','m','1:N'),('p','ci','1:N'),('m','cp','1:0..1'),('p','in','1:N')]),
'DS-01_Inventario': ('Autorizar el recurso real antes de actualizar', '''sequenceDiagram
    participant C as Navegador
    participant I as Inventario
    participant A as Auth
    participant D as PostgreSQL
    C->>I: PUT �tem, propiedad, CSRF
    I->>A: Cookie e identidad vigente
    A->>D: Consultar usuario y asignaciones
    A-->>I: Usuario activo y CSRF
    I->>D: Buscar �tem por ID
    D-->>I: Propiedad real del �tem
    alt Sin acceso a propiedad real
        I-->>C: HTTP 403
    else Propiedad enviada distinta
        I-->>C: HTTP 422
    else Acceso v�lido
        I->>D: UPDATE del �tem autorizado
        I-->>C: HTTP 200
    end
''', None,None),
'DS-02_Cierre': ('Orden transaccional del cierre y los movimientos', '''sequenceDiagram
    participant M as Movimientos
    participant D as PostgreSQL
    participant F as Finanzas
    M->>D: BEGIN y lock por propiedad
    M->>D: INSERT del movimiento
    F->>D: BEGIN y mismo lock
    Note over D,F: Finanzas espera al movimiento
    M->>D: COMMIT libera lock
    D-->>F: Lock concedido
    F->>D: Agregar importes confirmados
    F->>D: Guardar snapshot, hash y CERRADO
    F->>D: COMMIT
    M->>D: Nuevo INSERT del mes cerrado
    D-->>M: Trigger rechaza; rollback y limpia archivo
''',None,None),
'DA-01_Documentos': ('Carga de archivos con compensaci�n', '''flowchart TB
    A["Validar sesi�n, propiedad y CSRF"] --> B["BEGIN y lock por propiedad"]
    B --> C["Validar y guardar archivo"]
    C --> D["Insertar registro y metadatos"]
    D --> E{"�Transacci�n confirmada?"}
    E -->|S�| F["Conservar archivo y responder"]
    E -->|No| G["ROLLBACK y eliminar archivo"]
    G --> H["Registrar fallo de limpieza si ocurre"]
''',[
 ('a',260,25,480,55,['Validar sesi�n, propiedad y CSRF']),('b',260,125,480,55,['BEGIN y bloqueo por propiedad']),('c',260,225,480,55,['Validar y guardar archivo']),('d',260,325,480,55,['Insertar registro y metadatos']),('e',260,425,480,55,['Confirmar transacci�n']),('ok',30,555,430,65,['COMMIT correcto','Conservar archivo y responder']),('no',540,555,430,65,['Fallo: ROLLBACK','Eliminar archivo o registrar fallo'])],
 [('a','b',''),('b','c',''),('c','d',''),('d','e',''),('e','ok','S�'),('e','no','No')]),
'DS-03_Permisos': ('Sesi�n central y permisos actualizados', '''sequenceDiagram
    participant C as Navegador
    participant S as Servicio
    participant A as Auth
    participant D as PostgreSQL
    C->>S: Solicitud con cookie
    S->>A: Introspecci�n con secreto interno
    A->>D: Usuario, activo, rol y asignaciones
    D-->>A: Estado actual
    alt Usuario desactivado o sesi�n vencida
        A-->>S: HTTP 401
        S-->>C: HTTP 401
    else Identidad v�lida
        A-->>S: Identidad y token CSRF
        S->>S: Autorizar propiedad del recurso
        S-->>C: Resultado o HTTP 403
    end
''',None,None)
}

def svg_graph(title,nodes,edges):
    out=['<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="760" viewBox="0 0 1000 760" role="img">',f'<title>{escape(title)}</title>',
        '<defs><marker id="a" markerWidth="10" markerHeight="10" refX="9" refY="3" orient="auto"><path d="M0,0 L0,6 L9,3 z" fill="#52677b"/></marker></defs>',
        '<rect width="1000" height="760" fill="#f4f7fc"/>',f'<text x="32" y="735" font-family="Arial" font-size="17" fill="#233b53">{escape(title)} � SOFI 0.2</text>']
    by={n[0]:n for n in nodes}
    for a,b,label in edges:
        aa=by[a];bb=by[b];ax=aa[1]+aa[3]/2;ay=aa[2]+aa[4];bx=bb[1]+bb[3]/2;byy=bb[2]
        if byy < aa[2]: ay=aa[2];byy=bb[2]+bb[4]
        if abs(aa[2]-bb[2])<80: ax=aa[1]+aa[3];ay=aa[2]+aa[4]/2;bx=bb[1];byy=bb[2]+bb[4]/2
        out.append(f'<line x1="{ax}" y1="{ay}" x2="{bx}" y2="{byy}" stroke="#52677b" stroke-width="2" marker-end="url(#a)"/>')
        if label: out.append(f'<text x="{(ax+bx)/2+8}" y="{(ay+byy)/2-6}" font-family="Arial" font-size="13" fill="#233b53">{escape(label)}</text>')
    if title == 'Despliegue y l�mites de datos':
        out.append('<path d="M500,280 V248 H175 V280 M825,280 V220 H175 V280" fill="none" stroke="#937127" stroke-width="2" stroke-dasharray="6 4" marker-end="url(#a)"/>')
        out.append('<text x="600" y="213" font-family="Arial" font-size="13" fill="#765618">Introspecci�n interna hacia auth</text>')
    for _,x,y,w,h,lines in nodes:
        out.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="10" fill="white" stroke="#2664a5" stroke-width="2"/>')
        for i,line in enumerate(lines): out.append(f'<text x="{x+w/2}" y="{y+23+i*21}" text-anchor="middle" font-family="Arial" font-size="16" fill="#133a61">{escape(line)}</text>')
    return '\n'.join(out+['</svg>'])

def sequence_svg(title,actors,steps):
    xs=[100+i*800/max(len(actors)-1,1) for i in range(len(actors))]
    out=['<svg xmlns="http://www.w3.org/2000/svg" width="1000" height="760" viewBox="0 0 1000 760">',f'<title>{escape(title)}</title>',
         '<defs><marker id="a" markerWidth="10" markerHeight="10" refX="9" refY="3" orient="auto"><path d="M0,0 L0,6 L9,3 z" fill="#2664a5"/></marker></defs>', '<rect width="1000" height="760" fill="#f4f7fc"/>']
    for x,a in zip(xs,actors):
        out.extend([f'<rect x="{x-85}" y="25" width="170" height="55" rx="8" fill="#143b65"/>',f'<text x="{x}" y="59" text-anchor="middle" font-family="Arial" font-size="18" fill="white">{escape(a)}</text>',f'<line x1="{x}" y1="80" x2="{x}" y2="695" stroke="#8da6bd" stroke-dasharray="7 5"/>'])
    for i,(a,b,text) in enumerate(steps):
        y=120+i*55;x1=xs[a];x2=xs[b]
        out.append(f'<line x1="{x1}" y1="{y}" x2="{x2}" y2="{y}" stroke="#2664a5" stroke-width="2" marker-end="url(#a)"/>')
        out.append(f'<text x="{(x1+x2)/2}" y="{y-10}" text-anchor="middle" font-family="Arial" font-size="15" fill="#233b53">{escape(text)}</text>')
    out.append(f'<text x="32" y="735" font-family="Arial" font-size="17" fill="#233b53">{escape(title)} � SOFI 0.2</text></svg>')
    return '\n'.join(out)

seqs={
'DS-01_Inventario':(['Navegador','Inventario','Auth','PostgreSQL'],[(0,1,'PUT �tem + propiedad + CSRF'),(1,2,'Validar identidad actual'),(2,3,'Consultar usuario y asignaciones'),(3,2,'Estado actual'),(2,1,'Identidad y token'),(1,3,'Obtener propiedad REAL del �tem'),(3,1,'Registro persistido'),(1,0,'Sin permiso: 403; propiedad falsa: 422'),(1,3,'Solo autorizado: UPDATE'),(1,0,'Resultado')]),
'DS-02_Cierre':(['Movimientos','PostgreSQL','Finanzas'],[(0,1,'BEGIN + lock por propiedad'),(0,1,'INSERT del movimiento'),(2,1,'BEGIN + mismo lock: ESPERA'),(0,1,'COMMIT: libera bloqueo'),(1,2,'Lock concedido'),(2,1,'Agregar importes confirmados'),(2,1,'Snapshot + hash + CERRADO'),(2,1,'COMMIT'),(0,1,'Nuevo INSERT en mes cerrado'),(1,0,'Rechazo; rollback y limpieza')]),
'DS-03_Permisos':(['Navegador','Servicio','Auth','PostgreSQL'],[(0,1,'Solicitud con cookie'),(1,2,'Cookie + secreto interno'),(2,3,'Consultar usuario ACTUAL'),(3,2,'Activo, rol y asignaciones'),(2,1,'Inactivo o vencido: HTTP 401'),(1,0,'Solicitud rechazada'),(2,1,'Si v�lido: identidad y CSRF'),(1,3,'Operaci�n solo tras autorizar recurso'),(1,0,'Resultado o HTTP 403')])}

for key,(title,mmd,nodes,edges) in diagrams.items():
    (DIAG/(key+'.mmd')).write_text(mmd,encoding='utf-8')
    svg=svg_graph(title,nodes,edges) if nodes else sequence_svg(title,*seqs[key])
    (DIAG/(key+'.svg')).write_text(svg,encoding='utf-8')
    shutil.copy2(DIAG/(key+'.svg'),PUB/(key+'.svg'))
    shutil.copy2(DIAG/(key+'.mmd'),PUB/(key+'.mmd'))

styles=getSampleStyleSheet()
styles['BodyText'].fontSize=10;styles['BodyText'].leading=15;styles['BodyText'].spaceAfter=8
styles['Heading1'].textColor=colors.HexColor('#143b65');styles['Heading2'].textColor=colors.HexColor('#2664a5')
styles['Code'].fontSize=8;styles['Code'].leading=12

def footer(canvas,doc):
    canvas.setStrokeColor(colors.HexColor('#bdd2e7'));canvas.line(42,40,553,40)
    canvas.setFont('Helvetica',8);canvas.setFillColor(colors.HexColor('#52677b'))
    canvas.drawString(42,27,'SOFI � Revisi�n t�cnica � 15/12/2026 � Validaci�n integrada pendiente')
    canvas.drawRightString(553,27,str(doc.page))

def markdown_pdf(text,path):
    story=[];lines=text.splitlines();i=0;code=False
    while i<len(lines):
        line=lines[i].strip()
        if line.startswith('```'): code=not code;i+=1;continue
        if not line: story.append(Spacer(1,4));i+=1;continue
        if line.startswith('|'):
            rows=[]
            while i<len(lines) and lines[i].strip().startswith('|'):
                values=[x.strip() for x in lines[i].strip().strip('|').split('|')]
                if not all(re.fullmatch(r'[-: ]+',x) for x in values): rows.append(values)
                i+=1
            width=511;columns=len(rows[0]);widths=([80]+[(width-80)/(columns-1)]*(columns-1)) if columns>1 else [width]
            data=[[Paragraph(escape(x),styles['BodyText']) for x in row] for row in rows]
            table=Table(data,colWidths=widths,repeatRows=1,hAlign='LEFT')
            table.setStyle(TableStyle([('BACKGROUND',(0,0),(-1,0),colors.HexColor('#e7f0fa')),('VALIGN',(0,0),(-1,-1),'TOP'),('GRID',(0,0),(-1,-1),.4,colors.HexColor('#bdd2e7')),('LEFTPADDING',(0,0),(-1,-1),7),('RIGHTPADDING',(0,0),(-1,-1),7),('TOPPADDING',(0,0),(-1,-1),7)]))
            story.extend([table,Spacer(1,12)]);continue
        level=len(line)-len(line.lstrip('#')) if line.startswith('#') else 0
        style=styles['Title'] if level==1 else styles['Heading2'] if level else styles['Code'] if code else styles['BodyText']
        content=line.lstrip('# ').replace('**','')
        story.append(Paragraph(escape(content),style));i+=1
    SimpleDocTemplate(str(path),pagesize=A4,rightMargin=42,leftMargin=42,topMargin=42,bottomMargin=55,title=path.stem,author='SOFI � Revisi�n t�cnica').build(story,onFirstPage=footer,onLaterPages=footer)

for name,text in documents.items():
    (DOC/(name+'.md')).write_text(text,encoding='utf-8')
    markdown_pdf(text,PUB/(name+'.pdf'))

# Embed the same vector diagrams in the architecture document.
architecture=PdfWriter()
architecture.append(PUB/'DADS_SOFI_v0.2.pdf')
for key in diagrams:
    with pymupdf.open(DIAG/(key+'.svg')) as svg_doc:
        architecture.append(BytesIO(svg_doc.convert_to_pdf()))
with (PUB/'DADS_SOFI_v0.2.pdf').open('wb') as file:
    architecture.write(file)

# Preserve original documents verbatim. Add the current revision before the historical baseline.
for original,revision,output in [('Grupo2_SRS.pdf','SRS_SOFI_v1.1','SRS_SOFI_v1.1_con_antecedente.pdf'),('Grupo 2_DADS.pdf','DADS_SOFI_v0.2','DADS_SOFI_v0.2_con_antecedente.pdf')]:
    baseline=DOC/'originales'/original
    if not baseline.exists(): shutil.copy2(ROOT/original,baseline)
    writer=PdfWriter();writer.append(PUB/(revision+'.pdf'));writer.append(baseline)
    writer.add_metadata({'/Title':revision+' - revisi�n vigente y antecedente hist�rico','/Subject':'La revisi�n t�cnica inicial prevalece sobre decisiones incompatibles del antecedente. Aceptaci�n pendiente.'})
    with (PUB/output).open('wb') as file: writer.write(file)
    shutil.copy2(PUB/output,ROOT/original)

sections=''.join(f'<article><h2>{escape(title)}</h2><img src="{key}.svg" alt="{escape(title)}" loading="lazy"><p><a href="{key}.svg">SVG</a> � <a href="{key}.mmd">Fuente Mermaid</a></p></article>' for key,(title,*_) in diagrams.items())
links=''.join(f'<li><a href="{name}.pdf">{name}.pdf</a></li>' for name in documents)
html='''<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Documentaci�n SOFI</title><style>
body{font:17px/1.65 system-ui,sans-serif;background:#edf2f8;color:#17324d;margin:0}header,main{max-width:1100px;margin:auto;padding:32px}header{padding-top:48px}h1{font-size:42px;line-height:1.2}h2{font-size:25px}article,section{background:white;border:1px solid #cbd9e8;border-radius:14px;padding:25px;margin:24px 0}img{display:block;width:100%;height:auto}a{color:#155ca5}code{background:#e7f0fa;padding:2px 5px;border-radius:4px}.estado{border-left:5px solid #be8620;padding:12px 20px;background:#fff8e9}nav{display:flex;gap:20px;flex-wrap:wrap}footer{padding:24px;text-align:center} @media print{body{background:white}article{break-inside:avoid}a{color:inherit}}
</style><header><p>SOFI � Documentaci�n t�cnica � 15 diciembre 2026</p><h1>Arquitectura, requisitos<br>y evidencia de cambios</h1><p>Revisi�n 0.2 del sistema de gesti�n inmobiliaria.</p><nav><a href="/">Aplicaci�n</a><a href="#documentos">Documentos</a><a href="#diagramas">Diagramas</a></nav><p class="estado">Implementaci�n candidata. La configuraci�n y la sintaxis se verificaron; la ejecuci�n integrada y la aceptaci�n del negocio siguen pendientes.</p></header><main><section id="documentos"><h2>Documentos actualizados</h2><ul>'''+links+'''<li><a href="SRS_SOFI_v1.1_con_antecedente.pdf">SRS completo con antecedente</a></li><li><a href="DADS_SOFI_v0.2_con_antecedente.pdf">DADS completo con antecedente</a></li></ul><p>PHP 8.3, Nginx y PostgreSQL 17. La persistencia f�sica se comparte con permisos de escritura por dominio; no se presenta como bases independientes.</p></section><div id="diagramas">'''+sections+'''</div></main><footer>Fuentes editables y trazabilidad disponibles en la carpeta documentacion.</footer></html>'''
(PUB/'index.html').write_text(html,encoding='utf-8')
(DOC/'index.html').write_text('<!doctype html><html lang="es"><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=public/index.html"><title>Documentaci�n SOFI</title><a href="public/index.html">Abrir documentaci�n SOFI</a></html>',encoding='utf-8')
(DOC/'indice.md').write_text('''# Documentaci�n SOFI

Abrir index.html o, despu�s de levantar Docker, http://localhost:8080/documentacion/.

- SRS_SOFI_v1.1.md: requisitos y criterios de aceptaci�n.
- DADS_SOFI_v0.2.md: arquitectura real, decisiones y l�mites.
- TRAZABILIDAD.md: relaci�n entre los diez hallazgos y los cambios.
- PRUEBAS.md: controles realizados y pruebas pendientes.
- OPERACION.md: arranque, migraci�n, respaldos y pruebas aisladas.
- diagramas/: seis fuentes Mermaid y sus vistas SVG.
- public/: documentos PDF y portal navegable.
- originales/: PDF recibidos, conservados sin alteraci�n.

Los PDF de la ra�z incluyen al principio la revisi�n t�cnica actualizada y despu�s la l�nea base hist�rica. No se sustituyen resultados de prueba pendientes por afirmaciones de cumplimiento.
''',encoding='utf-8')
print('Documentos y seis diagramas generados en documentacion/.')

# Keep PlantUML sources and their download links when rebuilding documentation.
import runpy
runpy.run_path(str(ROOT / 'tools/generar_plantuml.py'), run_name='__main__')
