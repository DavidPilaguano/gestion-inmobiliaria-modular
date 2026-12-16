# Gesti�n Inmobiliaria Modular

Repositorio p�blico del sistema de gesti�n inmobiliaria (nombre interno: SOFI).

## Obtener una copia

```powershell
git clone https://github.com/DavidPilaguano/gestion-inmobiliaria-modular.git
Set-Location -LiteralPath '.\gestion-inmobiliaria-modular'
```

En una instalaci�n nueva, usar la carpeta clonada para todos los comandos. Las rutas `D:\ESPE\SOFI\Versi�n 0.1.1` de esta gu�a identifican la copia original de desarrollo; deben sustituirse por la ruta elegida al clonar.

El repositorio incluye c�digo, configuraci�n de ejemplo, pruebas, cargador de datos ficticios y documentaci�n. `.env`, `.secrets/`, los documentos cargados por usuarios y los archivos temporales se mantienen locales.


SOFI administra propiedades, contratos PDF, inventario, ingresos, egresos, informes y cierres mensuales. El frontend usa HTML, CSS y JavaScript; el backend usa PHP 8.3 y Apache; Nginx recibe las solicitudes y PostgreSQL 17 almacena los datos.

## 1. D�nde est� el proyecto

La carpeta actual del proyecto es:

```text
D:\ESPE\SOFI\Versi�n 0.1.1
```

Todos los comandos siguientes se ejecutan desde esa carpeta. La carpeta superior `D:\ESPE\SOFI` no contiene el archivo de Docker Compose.

```powershell
Set-Location -LiteralPath 'D:\ESPE\SOFI\Versi�n 0.1.1'
Get-ChildItem
```

Debes ver `docker-compose.yml`, `Dockerfile`, `index.html`, `server` y `documentacion`.

## 2. D�nde est� cada parte

Las rutas de las tablas son relativas a la ra�z del proyecto.

| Ruta | Qu� contiene / cu�ndo modificarla |
| --- | --- |
| `index.html` | Pantalla principal y dashboard. |
| `paginas/` | Pantallas de login, propiedades, detalle, contratos, inventario, movimientos y cierres. |
| `estilos/` | Dise�o visual: CSS global, componentes, m�dulos y modo oscuro. |
| `imagenes/` | Recursos gr�ficos del frontend. |
| `script/app.js` | Carga de indicadores y alertas del dashboard. |
| `script/sesion.js` y `script/autenticacion.js` | Consulta de sesi�n, inicio y cierre de sesi�n. |
| `script/modulos/` | Comportamiento de cada pantalla; `finanzas.js` controla cierres y reportes. |
| `script/servicios/api.js` | Solicitudes HTTP, errores y controles de paginaci�n. |
| `server/api/` | Controladores HTTP de propiedades, contratos, inventario, movimientos, dashboard y finanzas. |
| `server/auth/` | Login, logout y consulta de sesi�n. Tambi�n conserva el controlador de propiedades usado por su ruta compatible. |
| `server/internal/sesion.php` | Introspecci�n de sesi�n entre servicios; no es una ruta p�blica. |
| `server/services/` | Reglas de negocio: validaci�n, operaciones, transacciones y cierres. |
| `server/repositories/` | Consultas y persistencia en PostgreSQL. |
| `server/config/` | Configuraci�n general, conexi�n a la base de datos e inicializaci�n. |
| `server/utils/` | Seguridad, archivos, exportaci�n PDF/Excel/CSV, paginaci�n, vigencia y limitaci�n de login. |
| `server/utils/crear_administrador.php` | Creaci�n interactiva del administrador desde consola. |
| `server/storage/documentos/contratos/` | PDF de contratos cargados por los usuarios. |
| `server/storage/documentos/comprobantes/` | Comprobantes de ingresos y egresos. |
| `server/storage/data/` | Archivos JSON heredados. La configuraci�n Docker actual usa PostgreSQL; estos JSON no crean usuarios web. |
| `database/init.sql` | Esquema base de tablas, �ndices y restricciones. |
| `database/migrations/002_auditoria.sql` | Auditor�a de login, informes mensuales, snapshots y protecci�n del cierre. |
| `database/permissions.sql` | Permisos SQL por servicio. |
| `database/migrate.sh` | Aplica el esquema, la migraci�n y los roles al arrancar. |
| `docker-compose.yml` | Define servicios, dependencias, red, secretos, vol�menes y puerto de la aplicaci�n. |
| `Dockerfile` | Imagen PHP/Apache del backend. |
| `docker/package-service.sh` | Selecciona el c�digo de dominio que queda en cada imagen. |
| `docker/nginx.conf` y `docker/proxy.conf` | Rutas p�blicas y env�o de solicitudes al servicio correspondiente. |
| `docker/service.conf` | Rutas admitidas por cada servicio Apache. |
| `docker/configure.ps1` | Genera secretos locales sin reemplazar los existentes. Se ejecuta con PowerShell 7. |
| `.env` | Nombre de base de datos y credenciales administrativas de PostgreSQL. No publicarlo. |
| `.env.example` | Plantilla de configuraci�n para una instalaci�n nueva. |
| `.secrets/` | Contrase�as separadas de los servicios y token interno. No publicar ni borrar. |
| `docker-compose.test.yml` y `docker/test.Dockerfile` | Entorno aislado para pruebas de regresi�n. |
| `tests/regression.php` | Pruebas de seguridad, permisos, transacciones, archivos, exportaci�n y cierres. |
| `tests/concurrency.php` | Worker utilizado para comprobar cierres concurrentes. |
| `tools/verificar.py` | Comprobaciones est�ticas y registro de resultados. |
| `tools/generar_documentacion.py` | Regenera documentos PDF y diagramas a partir de sus fuentes. |

## 3. Documentaci�n y diagramas

| Ruta | Contenido |
| --- | --- |
| `documentacion/index.html` | Entrada al portal local de documentaci�n. Puede abrirse desde disco. |
| `documentacion/indice.md` | Indice de todos los documentos. |
| `documentacion/SRS_SOFI_v1.1.md` | Requisitos y criterios de aceptaci�n actualizados. |
| `documentacion/DADS_SOFI_v0.2.md` | Arquitectura real, decisiones, responsabilidades y l�mites. |
| `documentacion/TRAZABILIDAD.md` | Relaci�n entre los hallazgos de auditor�a y sus correcciones. |
| `documentacion/OPERACION.md` | Migraci�n, operaci�n, respaldo y recuperaci�n. |
| `documentacion/PRUEBAS.md` | Cobertura de pruebas y validaciones pendientes. |
| `documentacion/verificacion.json` | Resultado de los controles est�ticos ejecutados. |
| `documentacion/diagramas/` | Seis diagramas en SVG y sus fuentes editables Mermaid `.mmd`. |
| `documentacion/public/` | Portal, PDF y diagramas que se copian a Nginx. |
| `documentacion/originales/` | Documentos PDF originales conservados sin alteraci�n. |
| `Grupo2_SRS.pdf` y `Grupo 2_DADS.pdf` | Documentos de la ra�z con la revisi�n t�cnica al principio y el antecedente hist�rico despu�s. |

Los diagramas explican despliegue, entidades, autorizaci�n del inventario, cierre concurrente, compensaci�n de archivos y actualizaci�n de permisos.

## 4. Servicios Docker y c�mo se comunican

| Servicio | Responsabilidad |
| --- | --- |
| `gateway` | Sirve frontend y documentaci�n; recibe las solicitudes en `localhost:8080`. |
| `auth` | Usuarios, sesiones, permisos actuales y limitaci�n de intentos de login. |
| `propiedades` | Propiedades, asignaci�n inicial e historial de modalidad. |
| `contratos` | Contratos, documentos PDF y estado efectivo por fechas. |
| `inventario` | Bienes y equipamiento; comprueba la propiedad real del �tem al actualizar. |
| `movimientos` | Ingresos, egresos y comprobantes. |
| `dashboard` | Indicadores y alertas mediante consultas agregadas. |
| `finanzas` | Informes mensuales, comisiones, cierres y exportaci�n PDF/XLSX/CSV. |
| `db` | PostgreSQL y almacenamiento persistente. |
| `migrate` | Tarea temporal que prepara tablas, migraciones, roles y permisos. Debe terminar con c�digo 0. |
| `tests` | Suite de pruebas, habilitada solo mediante el perfil `test`. |

El navegador se comunica con Nginx. Nginx env�a cada ruta al servicio PHP correspondiente. Los servicios de negocio consultan la identidad vigente en `auth` y usan su propia cuenta SQL. Solo `auth` monta el volumen de sesiones; contratos y movimientos montan sus respectivos archivos.

Se mantiene una base PostgreSQL compartida con permisos de escritura por dominio y lecturas cruzadas expl�citas. Esta configuraci�n no implica bases de datos aut�nomas por microservicio.

## 5. Requisitos para ejecutar

- Docker Desktop abierto y con el motor de contenedores Linux funcionando.
- Docker Compose disponible: `docker compose version`.
- Acceso a Internet durante la primera construcci�n para descargar im�genes y paquetes.
- Puerto 8080 libre para la aplicaci�n; 8081 libre si se ejecutan pruebas.
- PowerShell 7 para ejecutar `docker/configure.ps1`. Los comandos de Docker tambi�n pueden ejecutarse desde Windows PowerShell 5.1.

No necesitas instalar PHP, Apache, PostgreSQL, Node.js ni Composer en Windows para ejecutar la aplicaci�n con Docker. Python y Node son herramientas opcionales para regenerar documentaci�n o realizar comprobaciones locales.

## 6. Primera ejecuci�n, paso a paso

### Paso 1: entrar a la carpeta correcta

```powershell
Set-Location -LiteralPath 'D:\ESPE\SOFI\Versi�n 0.1.1'
docker version
docker compose version
```

`docker version` debe mostrar informaci�n tanto de Client como de Server. Si Server no responde, revisar Docker Desktop antes de continuar.

### Paso 2: preparar la configuraci�n

Crear `.env` �nicamente si todav�a no existe:

```powershell
if (!(Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.example' -Destination '.env'
}
```

Para una instalaci�n nueva, configurar `POSTGRES_DB`, `POSTGRES_USER` y `POSTGRES_PASSWORD` en `.env` y reemplazar la contrase�a de ejemplo. Si ya existe una base de datos, conservar sus credenciales: cambiar `.env` no cambia la contrase�a guardada en un volumen PostgreSQL existente.

Generar los secretos desde PowerShell 7:

```powershell
pwsh -File .\docker\configure.ps1
```

Si `.secrets/` ya contiene todos los archivos de los servicios y `internal_token.txt`, se pueden reutilizar. El script conserva los secretos existentes. No se deben copiar las credenciales SQL en el JavaScript ni usarlas como contrase�a del login web.

### Paso 3: validar y levantar los servicios

```powershell
docker compose config --quiet
docker compose up -d --build --remove-orphans
docker compose ps -a
```

Qu� significa cada opci�n:

| Opci�n | Significado |
| --- | --- |
| `up` | Crea o actualiza los contenedores y los inicia. |
| `-d` | Los deja ejecut�ndose en segundo plano. |
| `--build` | Construye las im�genes necesarias con el c�digo actual. |
| `--remove-orphans` | Retira contenedores anteriores de este mismo proyecto que ya no est�n definidos, como el antiguo servicio `app`. |

Durante el arranque, `db` debe estar disponible y `migrate` debe terminar correctamente antes de iniciar los servicios dependientes. Es normal que `migrate` aparezca como `Exited (0)`: es una tarea de preparaci�n, no un servidor permanente.

### Paso 4: crear el administrador web

Solo despu�s de que `auth` est� funcionando:

```powershell
docker compose exec auth php server/utils/crear_administrador.php
```

La consola pide nombre, correo, contrase�a de al menos 12 caracteres y confirmaci�n. Luego se ingresa a la aplicaci�n con ese correo y esa contrase�a. No hay una cuenta web predeterminada; los datos de PostgreSQL en `.env` no sirven para iniciar sesi�n en la p�gina.

### Paso 5: abrir la aplicaci�n

| Direcci�n | Uso |
| --- | --- |
| [http://localhost:8080](http://localhost:8080) | Aplicaci�n. |
| [http://localhost:8080/paginas/login.html](http://localhost:8080/paginas/login.html) | Login. |
| [http://localhost:8080/documentacion/](http://localhost:8080/documentacion/) | Documentos y diagramas. |
| [http://localhost:8080/health](http://localhost:8080/health) | Respuesta de salud del gateway. No comprueba por s� sola todos los m�dulos. |

`localhost` se refiere al equipo donde corre Docker. El puerto est� publicado en `127.0.0.1`; esta configuraci�n no permite acceder desde otro equipo o tel�fono de la red.

## 7. Comandos de uso diario

```powershell
# Levantar servicios ya construidos.
docker compose up -d

# Incorporar cambios de PHP, HTML, CSS, JS o documentaci�n p�blica.
docker compose up -d --build --remove-orphans

# Estado de todos los contenedores, incluidos los detenidos.
docker compose ps -a

# Ver registros recientes de la preparaci�n de la base.
docker compose logs --tail=100 migrate

# Seguir los registros de servicios concretos; Ctrl+C deja de verlos.
docker compose logs -f --tail=100 auth finanzas

# Detener temporalmente los contenedores.
docker compose stop

# Retirar contenedores y red conservando los vol�menes de datos.
docker compose down
```

El c�digo del frontend y backend se copia a las im�genes durante la construcci�n. Editar un archivo en Windows no actualiza autom�ticamente un contenedor ya construido: despu�s del cambio se debe reconstruir el servicio correspondiente o ejecutar el comando de reconstrucci�n completo.

## 8. D�nde se conservan los datos

| Informaci�n | Ubicaci�n |
| --- | --- |
| Usuarios, propiedades, contratos, inventario, movimientos y cierres | Volumen Docker `pgdata`; no es una carpeta de c�digo fuente. |
| Sesiones | Volumen Docker `sessions`, montado solo en `auth`. |
| PDF de contratos | Carpeta local `server/storage/documentos/contratos/`. |
| Comprobantes | Carpeta local `server/storage/documentos/comprobantes/`. |
| Secretos SQL e internos | Carpeta local `.secrets/`. |

El nombre real del volumen incluye el nombre del proyecto Compose. Consultar los vol�menes con `docker volume ls`.

No usar `docker compose down -v` en el proyecto principal si se desea conservar los datos: `-v` elimina sus vol�menes. Antes de migraciones o cambios de permisos, respaldar la base, los documentos y los secretos siguiendo `documentacion/OPERACION.md`.

## 9. Ejecutar las pruebas de negocio

Las pruebas usan otro proyecto Compose, base `sofi_test`, puerto 8081 y vol�menes propios. Necesitan una versi�n de Compose que admita `!override`; puede comprobarse con la primera orden.

```powershell
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test config --quiet

docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test up --build --abort-on-container-exit --exit-code-from tests tests
```

La suite prueba acceso entre propiedades, revocaci�n de permisos, desactivaci�n de usuarios, rollback, limpieza de archivos, vigencia, comisiones, exportaciones, privilegios SQL y cierres concurrentes. La ejecuci�n debe terminar con c�digo 0 y un resumen `PASS`.

Al terminar, retirar �nicamente el entorno de pruebas y sus datos:

```powershell
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test down -v
```

Conservar exactamente el nombre `sofi-test` y los dos archivos de configuraci�n en esta orden. La suite contiene fallos intencionales y solo permite ejecutarse contra `sofi_test`.

## 10. Regenerar documentaci�n y ejecutar controles est�ticos

Estas tareas son opcionales para ejecutar la aplicaci�n. Requieren Python con las dependencias indicadas; las instrucciones suponen que `python` est� disponible en la terminal.

```powershell
python -m pip install reportlab pypdf PyMuPDF tree-sitter tree-sitter-php

python tools/generar_documentacion.py
python tools/verificar.py
```

`generar_documentacion.py` actualiza Markdown, PDF, diagramas y portal. Los originales se conservan en `documentacion/originales/`. Si se modific� el generador, volver a ejecutarlo y reconstruir `gateway` para publicar los resultados.

`verificar.py` comprueba gram�tica PHP, sintaxis JavaScript si encuentra Node, configuraci�n si encuentra Docker, SVG y PDF. Escribe `documentacion/verificacion.json`. Una comprobaci�n est�tica satisfactoria no sustituye ejecutar la suite ni probar la aplicaci�n en el navegador.

## 11. C�mo leer la salida de Docker y resolver errores

| Mensaje / estado | Qu� significa | Qu� revisar |
| --- | --- | --- |
| `no configuration file provided: not found` | El comando se ejecut� en una carpeta sin Compose. | Entrar a `D:\ESPE\SOFI\Versi�n 0.1.1`. |
| `Built` / `FINISHED` | Se construy� la imagen. | No significa que el servicio haya arrancado o que sus pruebas pasen. |
| `CACHED` | Docker reutiliz� una capa ya construida. | Es normal y acelera la construcci�n. |
| `Created` / `Recreated` | Se cre� o reemplaz� el contenedor. | Revisar si despu�s llega a `Running` o `Healthy`. |
| `Started` / `Running` | El proceso se inici�. | A�n puede estar esperando su healthcheck. |
| `Healthy` | El control de salud del servicio pas�. | No equivale a una prueba completa de todas sus funciones. |
| `migrate` con `Exited (0)` | La preparaci�n de la base finaliz� correctamente. | Es el resultado esperado de esa tarea temporal. |
| `migrate ... exit 2` u otro c�digo distinto de cero | La preparaci�n fall� y bloquea a los servicios dependientes. | Consultar sus logs; el n�mero por s� solo no identifica la causa. |
| Error de conexi�n al motor o `permission denied` | La terminal no puede acceder a Docker Desktop. | Comprobar motor activo y acceso con `docker version`. |
| Puerto 8080 ocupado | Otro proceso o contenedor usa ese puerto. | Revisar `docker ps` y `Get-NetTCPConnection -LocalPort 8080`. |
| `pwsh` no se reconoce | PowerShell 7 no est� disponible en PATH. | Abrir PowerShell 7 para ejecutar `configure.ps1`; los comandos Docker pueden seguir ejecut�ndose en 5.1. |
| Falta un secreto | Compose no encuentra los archivos de `.secrets/`. | Ejecutar el configurador desde la instalaci�n de PowerShell 7 y conservar los archivos resultantes. |
| Error de autenticaci�n PostgreSQL | Las credenciales no coinciden con las de la base existente. | Revisar `.env` y los logs. No borrar el volumen como primer intento de soluci�n. |
| HTTP 429 al ingresar | Se alcanz� el l�mite de intentos fallidos por cuenta o IP. | Esperar la ventana de 15 minutos. |

### Si falla migrate

```powershell
docker compose logs --no-color --tail=200 migrate
docker compose logs --no-color --tail=100 db
docker compose ps -a
```

La l�nea final `service "migrate" didn't complete successfully: exit 2` solo informa del fallo. La explicaci�n concreta aparece antes, dentro de los logs de `migrate` o `db`. No asumir que la causa es una contrase�a, una tabla o un archivo sin consultar esos registros.

Despu�s de corregir la causa:

```powershell
docker compose up -d --build --remove-orphans
```

## 12. Estado de verificaci�n

Los controles est�ticos del c�digo y de la configuraci�n se han ejecutado; los resultados est�n en `documentacion/verificacion.json`. Las pruebas de integraci�n no se han podido ejecutar desde el entorno del asistente por restricciones de acceso a Docker.

El registro compartido por el usuario muestra construcci�n correcta de las im�genes, pero el �ltimo arranque termin� con `migrate` en c�digo 2. Ese registro no contiene la causa interna. Hasta revisar sus logs y completar el arranque, no se debe considerar la �ltima revisi�n operativa ni la suite de pruebas aprobada.

## Diagramas en PlantUML

Las seis fuentes `.puml` est�n en `documentacion/diagramas/` y se pueden descargar desde el portal de documentaci�n. Cubren despliegue, datos, inventario, cierre, documentos y permisos.

Para editar y previsualizar, abrir un archivo `.puml` con una extensi�n compatible con PlantUML. Para exportar con un JAR de PlantUML ya instalado y Java disponible:

```powershell
java -jar C:\herramientas\plantuml.jar -tsvg documentacion/diagramas/*.puml
```

Sustituir la ruta del JAR por su ubicaci�n real. Los diagramas con distribuci�n autom�tica pueden requerir Graphviz seg�n el motor de renderizado. Las vistas SVG existentes se conservan; no se han vuelto a renderizar desde PlantUML en esta sesi�n.

Para regenerar las fuentes y los enlaces del portal:

```powershell
python tools/generar_plantuml.py
```

## Datos de demostraci�n

Despu�s de que migrate termine correctamente, cargar todos los m�dulos con:

```powershell
docker compose --profile demo run --build --rm seed
```

La carga es expl�cita: no se ejecuta al arrancar normalmente. Usa una transacci�n, reserva el lote `sofi-demo-v1`, cancela ante correos/c�digos existentes y no reemplaza datos. Al repetir devuelve `YA_CARGADO` y no duplica registros. Los archivos nuevos se eliminan si la transacci�n falla. Los documentos se crean con el usuario de archivos de la aplicaci�n.

Contenido previsto: 9 usuarios, 12 propiedades, 24 asignaciones, 24 registros de historial, 48 contratos con PDF, 72 �tems de inventario, 180 movimientos con comprobante, 36 informes y 24 per�odos de cierre (12 cerrados y 12 abiertos). Se utilizan fechas relativas al mes de la primera carga, las tres modalidades, estados activos e inactivos, contratos vencidos/terminados/vigentes/programados y alertas de pr�ximo vencimiento. Los archivos est�n marcados como ficticios, sin validez legal.

| Correo | Rol | Estado |
| --- | --- | --- |
| admin.demo@sofi.test | ADMIN_SISTEMA | Activo |
| ana.demo@sofi.test | PROPIETARIO | Activo |
| carlos.demo@sofi.test | PROPIETARIO | Activo |
| diana.demo@sofi.test | PROPIETARIO | Activo |
| esteban.demo@sofi.test | PROPIETARIO | Activo |
| sofia.demo@sofi.test | ADMIN_EXTERNO | Activo |
| mateo.demo@sofi.test | ADMIN_EXTERNO | Activo |
| luisa.demo@sofi.test | ADMIN_EXTERNO | Activo |
| inactivo.demo@sofi.test | ADMIN_EXTERNO | Desactivado; login rechazado |

Contrase�a de todas las cuentas de demostraci�n: `SofiDemo2026!`. Cada propietario tiene tres propiedades; cada administrador externo tiene cuatro. El administrador del sistema puede ver todas. El usuario desactivado permite probar el rechazo de acceso. No se fabrican eventos de autenticaci�n: se registran al intentar iniciar sesi�n.

Las cuentas existen solo cuando el comando devuelve `CARGADO` o `YA_CARGADO`. En el entorno del asistente Docker deniega el acceso; la existencia de los registros debe confirmarse con el resultado de la ejecuci�n local.
