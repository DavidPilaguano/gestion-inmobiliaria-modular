# Gestión Inmobiliaria Modular — SOFI

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Nginx](https://img.shields.io/badge/Nginx-Gateway-009639?logo=nginx&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Frontend-F7DF1E?logo=javascript&logoColor=black)
![HTML5](https://img.shields.io/badge/HTML5-Frontend-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-Styles-1572B6?logo=css3&logoColor=white)

## Descripción del proyecto

SOFI es un sistema web de gestión inmobiliaria diseñado para centralizar
la administración de propiedades, contratos, inventarios, ingresos,
egresos, informes financieros y cierres mensuales.

El sistema utiliza una arquitectura modular basada en servicios
independientes por dominio, desplegados mediante contenedores Docker,
con un gateway Nginx y una base de datos PostgreSQL compartida con
permisos diferenciados.

El objetivo es facilitar la administración inmobiliaria mediante una
plataforma organizada, mantenible, segura y extensible.

**Repositorio oficial:**

https://github.com/DavidPilaguano/gestion-inmobiliaria-modular

---

## Índice de contenidos

- [Funcionalidades](#funcionalidades)
- [Tecnologías utilizadas](#tecnologías-utilizadas)
- [Arquitectura del sistema](#arquitectura-del-sistema)
- [Servicios Docker](#servicios-docker)
- [Requisitos previos](#requisitos-previos)
- [Instalación y ejecución](#instalación-y-ejecución)
- [Datos de demostración](#datos-de-demostración)
- [Credenciales de acceso](#credenciales-de-acceso)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Documentación técnica](#documentación-técnica)
- [Diagramas del sistema](#diagramas-del-sistema)
- [Comandos de administración](#comandos-de-administración)
- [Persistencia de datos](#persistencia-de-datos)
- [Pruebas del sistema](#pruebas-del-sistema)
- [Seguridad](#seguridad)
- [Solución de problemas](#solución-de-problemas)
- [Estado del proyecto](#estado-del-proyecto)
- [Repositorio y contribuciones](#repositorio-y-contribuciones)

---

## Funcionalidades

| Módulo | Descripción |
| --- | --- |
| Autenticación | Inicio y cierre de sesión, validación de identidad y control de acceso. |
| Propiedades | Registro, administración y asignación de propiedades inmobiliarias. |
| Contratos | Gestión de contratos, documentos PDF, vigencia y vencimientos. |
| Inventario | Administración de bienes y equipamiento asociados a cada propiedad. |
| Movimientos | Registro de ingresos, egresos y comprobantes. |
| Dashboard | Visualización de indicadores, estadísticas y alertas. |
| Finanzas | Cálculo de comisiones, informes financieros y cierres mensuales. |
| Exportación | Generación de reportes en PDF, Excel y CSV. |
| Auditoría | Registro de eventos de autenticación y controles sobre cierres financieros. |

### Roles de usuario

El sistema contempla tres roles principales:

| Rol | Responsabilidad |
| --- | --- |
| `ADMIN_SISTEMA` | Administración global y acceso a todas las propiedades. |
| `PROPIETARIO` | Consulta y gestión de propiedades asignadas, según sus permisos. |
| `ADMIN_EXTERNO` | Administración de propiedades asignadas, según sus permisos. |

El acceso a la información se encuentra condicionado por el rol,
los permisos vigentes y las propiedades asignadas al usuario.

---

## Tecnologías utilizadas

| Categoría | Tecnología |
| --- | --- |
| Frontend | HTML5 |
| Estilos | CSS3 |
| Interactividad | JavaScript |
| Backend | PHP 8.3 |
| Servidor web | Apache |
| Gateway | Nginx |
| Base de datos | PostgreSQL 17 |
| Contenedores | Docker |
| Orquestación local | Docker Compose |
| Automatización | PowerShell y Python |
| Modelado | PlantUML y Mermaid |
| Control de versiones | Git y GitHub |
| Documentación | Markdown y PDF |

---

## Arquitectura del sistema

La aplicación utiliza una arquitectura modular en la cual cada
servicio tiene responsabilidades específicas dentro del negocio.

```mermaid
flowchart TB
    U["Usuario / Navegador Web"]
    G["Nginx Gateway - Puerto 8080"]

    U --> G

    subgraph BACKEND["Servicios de Backend - PHP / Apache"]
        A["Autenticación"]
        P["Propiedades"]
        C["Contratos"]
        I["Inventario"]
        M["Movimientos"]
        D["Dashboard"]
        F["Finanzas"]
    end

    G --> A
    G --> P
    G --> C
    G --> I
    G --> M
    G --> D
    G --> F

    P -. Validación de sesión .-> A
    C -. Validación de sesión .-> A
    I -. Validación de sesión .-> A
    M -. Validación de sesión .-> A
    D -. Validación de sesión .-> A
    F -. Validación de sesión .-> A

    A --> DB[("PostgreSQL 17")]
    P --> DB
    C --> DB
    I --> DB
    M --> DB
    D --> DB
    F --> DB

    MIG["Migraciones"] --> DB
    A --> S[("Sesiones")]
    C --> PDF[("Contratos PDF")]
    M --> COMP[("Comprobantes")]
```

### Flujo de comunicación

1. El usuario accede a la aplicación desde el navegador.
2. Nginx recibe las solicitudes HTTP.
3. El gateway dirige cada solicitud al servicio correspondiente.
4. El servicio valida la identidad y los permisos del usuario.
5. Se ejecutan las reglas de negocio correspondientes.
6. Se consulta o modifica la información en PostgreSQL.
7. El servicio devuelve una respuesta al frontend.
8. La interfaz presenta los resultados al usuario.

### Decisiones arquitectónicas

- Separación de responsabilidades por dominio.
- Comunicación HTTP entre componentes.
- Gateway centralizado mediante Nginx.
- Contenedores independientes por servicio.
- Validación centralizada de sesiones.
- Permisos SQL diferenciados por servicio.
- Persistencia de información mediante volúmenes.
- Separación entre controladores, servicios y repositorios.
- Configuración y secretos externos al código fuente.

> **Nota arquitectónica:** los servicios utilizan una base de datos
> PostgreSQL compartida con permisos diferenciados. Por tanto, no se
> implementa una arquitectura de base de datos independiente por
> microservicio.

---

## Servicios Docker

| Servicio | Responsabilidad |
| --- | --- |
| `gateway` | Publicación del frontend, documentación y enrutamiento HTTP. |
| `auth` | Autenticación, sesiones, permisos y limitación de intentos. |
| `propiedades` | Gestión de inmuebles, asignaciones e historial de modalidades. |
| `contratos` | Administración de contratos y documentos PDF. |
| `inventario` | Gestión de bienes y equipamiento inmobiliario. |
| `movimientos` | Administración de ingresos, egresos y comprobantes. |
| `dashboard` | Consultas agregadas, indicadores y alertas. |
| `finanzas` | Comisiones, informes, exportaciones y cierres mensuales. |
| `db` | Motor PostgreSQL y persistencia de información. |
| `migrate` | Inicialización del esquema, migraciones y permisos SQL. |
| `seed` | Generación opcional de datos ficticios de demostración. |
| `tests` | Ejecución de pruebas automatizadas de regresión. |

Los servicios `seed` y `tests` utilizan perfiles específicos de
Docker Compose y no se ejecutan durante el inicio normal de la aplicación.

---

## Requisitos previos

Antes de ejecutar el proyecto, se requiere:

- Git.
- Docker Desktop.
- Docker Compose.
- PowerShell 7.
- Conexión a Internet para descargar las imágenes iniciales.
- Puerto `8080` disponible.
- Puerto `8081` disponible para las pruebas aisladas.

### Herramientas de instalación

| Herramienta | Enlace |
| --- | --- |
| Git | https://git-scm.com/downloads |
| Docker Desktop | https://www.docker.com/products/docker-desktop/ |
| PowerShell | https://github.com/PowerShell/PowerShell/releases |
| Visual Studio Code | https://code.visualstudio.com/ |

No es necesario instalar PHP, Apache, PostgreSQL, Node.js ni Composer
directamente en Windows para ejecutar la aplicación, debido a que
el entorno principal se encuentra contenido en Docker.

### Herramientas opcionales

Para modificar o regenerar la documentación:

- Python.
- Java.
- PlantUML.
- Graphviz.
- Node.js.

---

## Instalación y ejecución

### Paso 1. Clonar el repositorio

Abrir PowerShell en la carpeta donde se desea instalar el proyecto.

```powershell
git clone https://github.com/DavidPilaguano/gestion-inmobiliaria-modular.git
```

Ingresar a la carpeta:

```powershell
Set-Location -LiteralPath '.\gestion-inmobiliaria-modular'
```

Verificar los archivos:

```powershell
Get-ChildItem
```

Todos los comandos posteriores deben ejecutarse desde la raíz del
repositorio, donde se encuentra el archivo `docker-compose.yml`.

### Paso 2. Verificar Docker

Abrir Docker Desktop y comprobar que el motor de contenedores Linux
se encuentre funcionando.

```powershell
docker version
docker compose version
pwsh --version
```

Docker debe mostrar información tanto del cliente como del servidor.

### Paso 3. Crear las variables de entorno

Ejecutar:

```powershell
if (!(Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.example' -Destination '.env'
}
```

Abrir el archivo de configuración:

```powershell
notepad .env
```

Revisar las variables y sustituir las contraseñas de ejemplo por
contraseñas seguras.

```env
POSTGRES_DB=inmobiliaria
POSTGRES_USER=inmo_app
POSTGRES_PASSWORD=REEMPLAZAR_CON_CLAVE_SEGURA

DB_HOST=db
DB_PORT=5432
DB_NAME=inmobiliaria
DB_USER=inmo_app
DB_PASSWORD=REEMPLAZAR_CON_CLAVE_SEGURA
```

| Variable | Descripción |
| --- | --- |
| `POSTGRES_DB` | Nombre de la base de datos. |
| `POSTGRES_USER` | Usuario administrador de PostgreSQL para inicialización. |
| `POSTGRES_PASSWORD` | Contraseña de PostgreSQL. |
| `DB_HOST` | Nombre del servicio de base de datos. |
| `DB_PORT` | Puerto interno de PostgreSQL. |

Mantener coherentes las variables `POSTGRES_*` y `DB_*` equivalentes.

> [!IMPORTANT]
> El archivo `.env` contiene información sensible y no debe subirse
> al repositorio público. Si existe una base de datos inicializada,
> modificar el archivo `.env` no cambia automáticamente la contraseña
> almacenada en PostgreSQL.

### Paso 4. Generar los secretos

Ejecutar el configurador mediante PowerShell 7:

```powershell
pwsh -File .\docker\configure.ps1
```

El script generará la siguiente estructura:

```text
.secrets/
├── auth.txt
├── propiedades.txt
├── contratos.txt
├── inventario.txt
├── movimientos.txt
├── dashboard.txt
├── finanzas.txt
└── internal_token.txt
```

Cada servicio dispone de sus propias credenciales de acceso.

El script conserva los secretos existentes y no los reemplaza
automáticamente.

> [!WARNING]
> No eliminar ni publicar la carpeta `.secrets/`.

### Paso 5. Validar la configuración

```powershell
docker compose config --quiet
```

Si el comando finaliza sin errores, la configuración de Docker Compose
es válida.

### Paso 6. Construir e iniciar los contenedores

```powershell
docker compose up -d --build --remove-orphans
```

Consultar el estado:

```powershell
docker compose ps -a
```

### Estados esperados

| Estado | Significado |
| --- | --- |
| `Running` | El contenedor está ejecutándose. |
| `Healthy` | El servicio superó su control de salud. |
| `Exited (0)` | La tarea temporal finalizó correctamente. |
| `Exited (1)` | La ejecución terminó con un error. |
| `Exited (2)` | La ejecución terminó con un error que requiere revisar los logs. |

Es normal que el servicio `migrate` aparezca como `Exited (0)`,
debido a que únicamente prepara la base de datos.

### Paso 7. Crear un administrador

Este paso es necesario si se desea utilizar una instalación sin
cuentas de demostración.

```powershell
docker compose exec auth php server/utils/crear_administrador.php
```

La consola solicitará:

- Nombre del administrador.
- Correo electrónico.
- Contraseña de al menos 12 caracteres.
- Confirmación de contraseña.

Las credenciales de PostgreSQL no permiten iniciar sesión en
la interfaz web.

### Paso 8. Abrir la aplicación

| Recurso | URL |
| --- | --- |
| Aplicación principal | http://localhost:8080 |
| Inicio de sesión | http://localhost:8080/paginas/login.html |
| Documentación | http://localhost:8080/documentacion/ |
| Estado del gateway | http://localhost:8080/health |

La aplicación se encuentra disponible únicamente en el equipo donde
se ejecuta Docker, debido a que el puerto está publicado en
`127.0.0.1:8080`.

El endpoint `/health` comprueba la salud del gateway, pero no
garantiza por sí solo el funcionamiento de todos los módulos.

---

## Datos de demostración

El proyecto incluye un cargador de datos ficticios que permite
evaluar las funcionalidades sin ingresar toda la información manualmente.

Después de que `migrate` termine correctamente, ejecutar:

```powershell
docker compose --profile demo run --build --rm seed
```

### Información generada

| Entidad | Cantidad prevista |
| --- | ---: |
| Usuarios | 9 |
| Propiedades | 12 |
| Asignaciones de propiedades | 24 |
| Registros de historial | 24 |
| Contratos con PDF | 48 |
| Elementos de inventario | 72 |
| Movimientos financieros | 180 |
| Informes mensuales | 36 |
| Períodos cerrados | 12 |
| Períodos abiertos | 12 |

Los datos incluyen:

- Propiedades activas e inactivas.
- Diferentes modalidades de administración.
- Contratos vigentes.
- Contratos vencidos.
- Contratos terminados.
- Contratos programados.
- Alertas de próximo vencimiento.
- Inventarios de bienes.
- Ingresos y egresos.
- Comprobantes ficticios.
- Informes financieros.
- Cierres mensuales.

### Comportamiento del cargador

El cargador utiliza el identificador de lote `sofi-demo-v1`.

- Ejecuta las operaciones dentro de una transacción.
- No reemplaza los registros existentes.
- Cancela la operación ante conflictos de correos o códigos.
- Evita la duplicación de información.
- Elimina los documentos nuevos si la transacción falla.

Resultados esperados:

```text
CARGADO
```

Si los datos ya existen:

```text
YA_CARGADO
```

Todos los documentos generados son ficticios y no tienen validez legal.

---

## Credenciales de acceso

Las siguientes cuentas están disponibles después de ejecutar
correctamente el cargador de demostración.

### Contraseña de demostración

```text
SofiDemo2026!
```

### Administrador del sistema

| Campo | Valor |
| --- | --- |
| Correo | admin.demo@sofi.test |
| Contraseña | `SofiDemo2026!` |
| Rol | `ADMIN_SISTEMA` |
| Estado | Activo |

### Propietarios

| Correo | Contraseña | Estado |
| --- | --- | --- |
| ana.demo@sofi.test | `SofiDemo2026!` | Activo |
| carlos.demo@sofi.test | `SofiDemo2026!` | Activo |
| diana.demo@sofi.test | `SofiDemo2026!` | Activo |
| esteban.demo@sofi.test | `SofiDemo2026!` | Activo |

Cada propietario dispone de tres propiedades asignadas.

### Administradores externos

| Correo | Contraseña | Estado |
| --- | --- | --- |
| sofia.demo@sofi.test | `SofiDemo2026!` | Activo |
| mateo.demo@sofi.test | `SofiDemo2026!` | Activo |
| luisa.demo@sofi.test | `SofiDemo2026!` | Activo |
| inactivo.demo@sofi.test | `SofiDemo2026!` | Desactivado |

Cada administrador externo activo dispone de cuatro propiedades asignadas.

La cuenta desactivada permite comprobar que el sistema rechaza
correctamente los intentos de autenticación de usuarios inactivos.

> [!CAUTION]
> Estas credenciales son exclusivamente para demostraciones y
> pruebas locales. No deben utilizarse en producción.

---

## Estructura del proyecto

```text
gestion-inmobiliaria-modular/
│
├── index.html
│
├── paginas/
│   └── Pantallas de la aplicación
│
├── estilos/
│   └── Archivos CSS
│
├── imagenes/
│   └── Recursos gráficos
│
├── script/
│   ├── app.js
│   ├── sesion.js
│   ├── autenticacion.js
│   ├── modulos/
│   └── servicios/
│       └── api.js
│
├── server/
│   ├── api/
│   ├── auth/
│   ├── internal/
│   ├── services/
│   ├── repositories/
│   ├── config/
│   ├── utils/
│   │   └── crear_administrador.php
│   └── storage/
│       ├── documentos/
│       │   ├── contratos/
│       │   └── comprobantes/
│       └── data/
│
├── database/
│   ├── init.sql
│   ├── permissions.sql
│   ├── migrate.sh
│   └── migrations/
│       └── 002_auditoria.sql
│
├── docker/
│   ├── configure.ps1
│   ├── package-service.sh
│   ├── nginx.conf
│   ├── proxy.conf
│   ├── service.conf
│   ├── gateway.Dockerfile
│   ├── seed.Dockerfile
│   └── test.Dockerfile
│
├── tests/
│   ├── regression.php
│   └── concurrency.php
│
├── tools/
│   ├── verificar.py
│   ├── generar_documentacion.py
│   └── generar_plantuml.py
│
├── documentacion/
│   ├── diagramas/
│   ├── originales/
│   ├── public/
│   ├── index.html
│   ├── indice.md
│   ├── SRS_SOFI_v1.1.md
│   ├── DADS_SOFI_v0.2.md
│   ├── TRAZABILIDAD.md
│   ├── OPERACION.md
│   ├── PRUEBAS.md
│   └── verificacion.json
│
├── .env.example
├── .gitignore
├── Dockerfile
├── docker-compose.yml
├── docker-compose.test.yml
├── Grupo2_SRS.pdf
├── Grupo 2_DADS.pdf
└── README.md
```

Los archivos `.env` y `.secrets/` se generan localmente y no forman
parte del repositorio público.

### Frontend

| Ruta | Responsabilidad |
| --- | --- |
| `index.html` | Pantalla principal y dashboard. |
| `paginas/` | Interfaces de los módulos. |
| `estilos/` | Diseño visual, componentes y modo oscuro. |
| `imagenes/` | Recursos gráficos. |
| `script/app.js` | Indicadores y alertas del dashboard. |
| `script/sesion.js` | Control de sesión. |
| `script/autenticacion.js` | Inicio y cierre de sesión. |
| `script/modulos/` | Lógica de cada pantalla. |
| `script/modulos/finanzas.js` | Informes financieros y cierres. |
| `script/servicios/api.js` | Solicitudes HTTP, errores y paginación. |

### Backend

| Ruta | Responsabilidad |
| --- | --- |
| `server/api/` | Controladores HTTP de los módulos. |
| `server/auth/` | Autenticación y gestión de sesiones. |
| `server/internal/sesion.php` | Validación interna de sesiones. |
| `server/services/` | Reglas de negocio y operaciones. |
| `server/repositories/` | Consultas y persistencia de datos. |
| `server/config/` | Configuración y conexión a PostgreSQL. |
| `server/utils/` | Seguridad, archivos, exportación y utilidades. |
| `server/storage/` | Almacenamiento de documentos y archivos heredados. |

### Base de datos

| Archivo | Responsabilidad |
| --- | --- |
| `database/init.sql` | Creación de tablas, índices y restricciones. |
| `database/permissions.sql` | Asignación de permisos por servicio. |
| `database/migrate.sh` | Ejecución de migraciones e inicialización. |
| `database/migrations/002_auditoria.sql` | Auditoría, informes, snapshots y protección de cierres. |

### Infraestructura

| Archivo | Responsabilidad |
| --- | --- |
| `docker-compose.yml` | Definición de servicios, redes, dependencias y volúmenes. |
| `Dockerfile` | Construcción de las imágenes PHP y Apache. |
| `docker/configure.ps1` | Generación de secretos. |
| `docker/package-service.sh` | Separación del código incluido en cada servicio. |
| `docker/nginx.conf` | Configuración del gateway. |
| `docker/proxy.conf` | Comunicación con los servicios internos. |
| `docker/service.conf` | Restricción de rutas por servicio. |
| `docker/gateway.Dockerfile` | Imagen del gateway Nginx. |
| `docker/seed.Dockerfile` | Imagen del cargador de demostración. |
| `docker/test.Dockerfile` | Imagen para las pruebas automatizadas. |

---

## Documentación técnica

La documentación incluye los requisitos funcionales, diseño
arquitectónico, trazabilidad, procedimientos de operación y pruebas.

| Documento | Descripción |
| --- | --- |
| [Índice general](documentacion/indice.md) | Organización de la documentación. |
| [SRS v1.1](documentacion/SRS_SOFI_v1.1.md) | Especificación de requisitos de software. |
| [DADS v0.2](documentacion/DADS_SOFI_v0.2.md) | Diseño y arquitectura del sistema. |
| [Trazabilidad](documentacion/TRAZABILIDAD.md) | Relación entre hallazgos y correcciones. |
| [Operación](documentacion/OPERACION.md) | Instalación, respaldo y recuperación. |
| [Pruebas](documentacion/PRUEBAS.md) | Cobertura y validaciones. |
| [Verificación](documentacion/verificacion.json) | Resultados de comprobaciones estáticas. |
| [SRS en PDF](Grupo2_SRS.pdf) | Documento de requisitos. |
| [DADS en PDF](Grupo%202_DADS.pdf) | Documento de arquitectura. |
| [Documentos originales](documentacion/originales/) | Documentación histórica. |
| [Diagramas](documentacion/diagramas/) | Diagramas técnicos y fuentes editables. |

### Portal de documentación

Con Docker en funcionamiento, acceder a:

http://localhost:8080/documentacion/

También se puede abrir directamente el archivo:

```text
documentacion/index.html
```

---

## Diagramas del sistema

Los diagramas se encuentran en:

```text
documentacion/diagramas/
```

Formatos disponibles:

- `.puml` — PlantUML.
- `.mmd` — Mermaid.
- `.svg` — Imágenes vectoriales existentes.

### Diagramas incluidos

| N.º | Diagrama | Propósito |
| ---: | --- | --- |
| 1 | Arquitectura de despliegue | Representar los servicios y contenedores. |
| 2 | Modelo de datos | Mostrar entidades y relaciones. |
| 3 | Autorización de inventario | Explicar el control de acceso a propiedades. |
| 4 | Cierre concurrente | Representar la protección de cierres simultáneos. |
| 5 | Compensación de archivos | Explicar la recuperación ante errores transaccionales. |
| 6 | Actualización de permisos | Representar la validación y revocación de accesos. |

### Visualización con Visual Studio Code

Instalar una extensión compatible con PlantUML y abrir cualquier
archivo `.puml`.

### Generar imágenes SVG

Con Java y PlantUML instalados:

```powershell
java -jar C:\herramientas\plantuml.jar -tsvg 'documentacion/diagramas/*.puml'
```

Sustituir la ruta del archivo JAR por la ubicación correspondiente.

Algunos diagramas pueden requerir Graphviz.

### Regenerar los diagramas PlantUML

```powershell
python tools/generar_plantuml.py
```

### Regenerar la documentación completa

Instalar las dependencias:

```powershell
python -m pip install reportlab pypdf PyMuPDF tree-sitter tree-sitter-php
```

Ejecutar:

```powershell
python tools/generar_documentacion.py
python tools/generar_plantuml.py
```

Actualizar el portal:

```powershell
docker compose up -d --build gateway
```

---

## Comandos de administración

### Iniciar la aplicación

```powershell
docker compose up -d
```

### Reconstruir todos los servicios

```powershell
docker compose up -d --build --remove-orphans
```

### Consultar el estado

```powershell
docker compose ps -a
```

### Consultar los logs

```powershell
docker compose logs --tail=100
```

### Consultar los logs de autenticación

```powershell
docker compose logs --tail=100 auth
```

### Consultar los logs de migración

```powershell
docker compose logs --tail=200 migrate
```

### Consultar los logs en tiempo real

```powershell
docker compose logs -f auth finanzas
```

### Reiniciar un servicio

```powershell
docker compose restart auth
```

### Reconstruir un servicio específico

```powershell
docker compose up -d --build inventario
```

### Acceder a PostgreSQL

```powershell
docker compose exec db psql -U inmo_app -d inmobiliaria
```

Si se modificaron las variables de entorno, sustituir el usuario
y el nombre de la base de datos por los valores correspondientes.

Para salir de PostgreSQL:

```sql
\q
```

### Detener temporalmente los servicios

```powershell
docker compose stop
```

### Eliminar contenedores conservando los datos

```powershell
docker compose down
```

### Consultar los volúmenes

```powershell
docker volume ls
```

### Actualizar el código desde GitHub

```powershell
git pull origin main
docker compose up -d --build --remove-orphans
```

> **Nota:** el código del frontend y backend se copia a las imágenes
> durante su construcción. Si se modifica un archivo PHP, HTML, CSS
> o JavaScript, es necesario reconstruir el servicio correspondiente.

---

## Persistencia de datos

La información se conserva mediante volúmenes Docker y carpetas
de almacenamiento local.

| Información | Ubicación |
| --- | --- |
| Usuarios | Volumen `pgdata`. |
| Propiedades | Volumen `pgdata`. |
| Contratos | Volumen `pgdata`. |
| Inventario | Volumen `pgdata`. |
| Movimientos financieros | Volumen `pgdata`. |
| Informes y cierres | Volumen `pgdata`. |
| Sesiones | Volumen `sessions`. |
| Contratos PDF | `server/storage/documentos/contratos/`. |
| Comprobantes | `server/storage/documentos/comprobantes/`. |
| Credenciales locales | `.env` y `.secrets/`. |

El nombre real de los volúmenes incluye el nombre del proyecto
Docker Compose.

> [!CAUTION]
> No ejecutar el siguiente comando en el entorno principal si se
> desea conservar la información:
>
> ```powershell
> docker compose down -v
> ```
>
> La opción `-v` elimina los volúmenes asociados al proyecto.

Antes de realizar migraciones, cambios de configuración o modificaciones
de permisos, consultar la [guía de operación](documentacion/OPERACION.md)
y generar los respaldos correspondientes.

---

## Pruebas del sistema

El proyecto incluye un entorno aislado para pruebas automatizadas
de seguridad y funcionalidad.

### Archivos de pruebas

| Archivo | Responsabilidad |
| --- | --- |
| `docker-compose.test.yml` | Configuración del entorno aislado. |
| `docker/test.Dockerfile` | Construcción de la imagen de pruebas. |
| `tests/regression.php` | Pruebas de regresión. |
| `tests/concurrency.php` | Pruebas relacionadas con concurrencia. |
| `tools/verificar.py` | Comprobaciones estáticas del proyecto. |

### Cobertura de pruebas

- Validación de permisos.
- Acceso no autorizado entre propiedades.
- Autenticación de usuarios desactivados.
- Revocación de permisos.
- Consistencia transaccional.
- Rollback de operaciones.
- Limpieza de archivos.
- Validación de vigencia contractual.
- Cálculo de comisiones.
- Exportación de documentos.
- Permisos de PostgreSQL.
- Cierres financieros concurrentes.

### Validar el entorno de pruebas

Se requiere una versión de Docker Compose compatible con `!override`.

```powershell
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test config --quiet
```

### Ejecutar las pruebas

```powershell
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test up --build --abort-on-container-exit --exit-code-from tests tests
```

El resultado esperado es un código de salida `0` y un resumen de
pruebas satisfactorias:

```text
PASS
```

### Eliminar el entorno de pruebas

```powershell
docker compose -p sofi-test -f docker-compose.yml -f docker-compose.test.yml --profile test down -v
```

> [!IMPORTANT]
> Mantener el nombre `sofi-test` y los dos archivos de configuración
> en el comando. Las pruebas utilizan la base de datos `sofi_test`
> y el puerto `8081`, independientes del entorno principal.

### Ejecutar comprobaciones estáticas

Instalar las dependencias:

```powershell
python -m pip install reportlab pypdf PyMuPDF tree-sitter tree-sitter-php
```

Ejecutar:

```powershell
python tools/verificar.py
```

Consultar los resultados en:

```text
documentacion/verificacion.json
```

Las comprobaciones estáticas no sustituyen las pruebas de integración
ni las pruebas funcionales realizadas desde el navegador.

---

## Seguridad

El sistema contempla diferentes mecanismos orientados a proteger
la información y controlar las operaciones de los usuarios.

### Controles de seguridad

- Autenticación mediante sesiones.
- Control de acceso basado en roles.
- Validación de permisos por propiedad.
- Validación interna de identidad entre servicios.
- Separación de credenciales por servicio.
- Restricción de rutas internas.
- Limitación de intentos de inicio de sesión.
- Auditoría de autenticación.
- Validación de archivos.
- Operaciones transaccionales.
- Protección de cierres financieros.
- Restricción de privilegios SQL.
- Almacenamiento externo de secretos.
- Separación entre entornos de aplicación y pruebas.

### Archivos excluidos del repositorio

El archivo `.gitignore` excluye información sensible y archivos
generados localmente, incluyendo:

```gitignore
.env
.env.*
!.env.example

.secrets/

server/storage/data/*.json
server/storage/documentos/contratos/*
server/storage/documentos/comprobantes/*
server/storage/documentos/actas/*
!server/storage/documentos/**/.gitkeep

tmp/
__pycache__/
.venv/
node_modules/

*.dump
*.sql.gz
*.log
*.pem
*.key

/DEMO-*.pdf
```

### Recomendaciones para producción

Antes de desplegar el sistema en un entorno de producción:

- Implementar HTTPS mediante certificados TLS.
- Eliminar las cuentas de demostración.
- Utilizar contraseñas únicas y seguras.
- Revisar los permisos de acceso.
- Configurar respaldos periódicos.
- Proteger los documentos de los usuarios.
- Implementar monitoreo de servicios.
- Ejecutar pruebas de seguridad adicionales.
- Restringir la exposición de los servicios internos.
- Mantener actualizadas las dependencias.

La presencia de controles de seguridad no garantiza la ausencia
de vulnerabilidades ni representa una certificación de seguridad.

---

## Solución de problemas

### Docker no se encuentra disponible

Verificar que Docker Desktop esté abierto:

```powershell
docker version
```

Comprobar que aparezca la información del servidor.

### Docker Compose no encuentra la configuración

Error:

```text
no configuration file provided: not found
```

Solución:

Ingresar a la carpeta raíz del repositorio.

```powershell
Set-Location -LiteralPath '.\gestion-inmobiliaria-modular'
```

Verificar que exista:

```text
docker-compose.yml
```

### Puerto 8080 ocupado

Consultar los contenedores:

```powershell
docker ps
```

Consultar el proceso que utiliza el puerto:

```powershell
Get-NetTCPConnection -LocalPort 8080
```

Detener el proceso correspondiente únicamente si se identifica
y se confirma que no es necesario.

### PowerShell 7 no se reconoce

Error:

```text
pwsh is not recognized
```

Instalar PowerShell 7 y verificar:

```powershell
pwsh --version
```

### Faltan archivos de secretos

Ejecutar nuevamente:

```powershell
pwsh -File .\docker\configure.ps1
```

El configurador no reemplazará los secretos existentes.

### Error en el servicio migrate

Consultar los registros:

```powershell
docker compose logs --no-color --tail=200 migrate
docker compose logs --no-color --tail=100 db
docker compose ps -a
```

Si aparece:

```text
service "migrate" didn't complete successfully: exit 2
```

Significa que la inicialización de la base de datos falló.
La causa específica debe identificarse en los logs.

### Error de finales de línea CRLF

Si aparece:

```text
/database/migrate.sh: set: line 2: illegal option -
```

Una posible causa es que el archivo utiliza finales de línea
Windows (`CRLF`) en lugar de Linux (`LF`).

Para corregirlo desde Visual Studio Code:

1. Abrir `database/migrate.sh`.
2. Localizar `CRLF` en la barra inferior.
3. Cambiarlo a `LF`.
4. Guardar el archivo en UTF-8 sin BOM.
5. Revisar otros archivos `.sh` si presentan el mismo problema.

También se puede normalizar el archivo mediante PowerShell:

```powershell
$path = (Resolve-Path '.\database\migrate.sh').Path
$content = [System.IO.File]::ReadAllText($path)
$content = $content.Replace("`r`n", "`n")
[System.IO.File]::WriteAllText(
    $path,
    $content,
    [System.Text.UTF8Encoding]::new($false)
)
```

Volver a iniciar los servicios:

```powershell
docker compose up -d --build --remove-orphans
```

### Error de autenticación en PostgreSQL

Verificar los valores del archivo `.env`.

Si PostgreSQL ya fue inicializado, cambiar las credenciales en
`.env` no modifica automáticamente las credenciales del volumen existente.

Consultar:

```powershell
docker compose logs --tail=100 db
```

No eliminar el volumen como primera medida.

### Error HTTP 429

Indica que se alcanzó el límite permitido de intentos de autenticación.

Esperar la ventana de 15 minutos antes de realizar nuevos intentos.

### La aplicación no muestra los cambios realizados

Reconstruir los servicios:

```powershell
docker compose up -d --build --remove-orphans
```

Si únicamente se modificó la interfaz:

```powershell
docker compose up -d --build gateway
```

### Las cuentas de demostración no funcionan

Verificar que el cargador haya finalizado correctamente:

```powershell
docker compose --profile demo run --build --rm seed
```

Debe devolver `CARGADO` o `YA_CARGADO`.

Comprobar también que los servicios `auth` y `db` estén disponibles.

---

## Estado del proyecto

| Componente | Estado |
| --- | --- |
| Frontend | Implementado |
| Backend modular | Implementado |
| Gateway Nginx | Configurado |
| PostgreSQL | Configurado |
| Autenticación | Implementada |
| Gestión de propiedades | Implementada |
| Contratos | Implementados |
| Inventario | Implementado |
| Movimientos financieros | Implementados |
| Dashboard | Implementado |
| Cierres mensuales | Implementados |
| Datos de demostración | Cargador disponible |
| Documentación técnica | Disponible |
| Diagramas PlantUML | Fuentes disponibles |
| Pruebas de regresión | Suite disponible |
| Pruebas de integración | Pendientes de confirmación |
| Despliegue en producción | Pendiente de validación |

Los resultados de las comprobaciones estáticas se encuentran en:

```text
documentacion/verificacion.json
```

La disponibilidad del código y la construcción correcta de las
imágenes no garantizan que todas las pruebas funcionales hayan sido
superadas.

El último registro de ejecución conocido presentó un fallo durante
la migración. Es necesario confirmar un arranque completo posterior,
la carga de demostración y el resultado de las pruebas de integración.

---

## Repositorio y contribuciones

### Repositorio

**Gestión Inmobiliaria Modular**

https://github.com/DavidPilaguano/gestion-inmobiliaria-modular

### Flujo de contribución

Para realizar modificaciones, se recomienda trabajar mediante
ramas independientes.

Actualizar la rama principal:

```powershell
git switch main
git pull origin main
```

Crear una rama:

```powershell
git switch -c feature/nueva-funcionalidad
```

Consultar los cambios:

```powershell
git status
```

Agregar únicamente los archivos correspondientes a la modificación:

```powershell
git add ruta/del/archivo
```

Crear el commit:

```powershell
git commit -m "feat: implementar nueva funcionalidad"
```

Subir la rama:

```powershell
git push -u origin feature/nueva-funcionalidad
```

Finalmente, crear un Pull Request desde GitHub.

### Convención de commits recomendada

| Prefijo | Uso |
| --- | --- |
| `feat:` | Nuevas funcionalidades. |
| `fix:` | Corrección de errores. |
| `docs:` | Actualización de documentación. |
| `refactor:` | Mejoras en la estructura del código. |
| `test:` | Incorporación o modificación de pruebas. |
| `style:` | Cambios de estilo o presentación. |
| `chore:` | Tareas de mantenimiento. |
| `security:` | Correcciones relacionadas con seguridad. |

Antes de cada commit, verificar que no se incluyan archivos `.env`,
secretos, documentos privados ni credenciales reales.

---

## Contexto académico

**Universidad de las Fuerzas Armadas ESPE**

**Carrera:** Ingeniería en Software.

**Proyecto:** Gestión Inmobiliaria Modular — SOFI.

**Repositorio:** DavidPilaguano/gestion-inmobiliaria-modular.

---

<div align="center">

### Gestión Inmobiliaria Modular

**Administración inmobiliaria, arquitectura modular y gestión financiera.**

Desarrollado con PHP, JavaScript, PostgreSQL, Nginx y Docker.

[Repositorio](https://github.com/DavidPilaguano/gestion-inmobiliaria-modular)
·
[Documentación](documentacion/indice.md)
·
[Reportar un problema](https://github.com/DavidPilaguano/gestion-inmobiliaria-modular/issues)

</div>
