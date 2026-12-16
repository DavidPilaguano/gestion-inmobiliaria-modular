# Operaci�n y migraci�n de SOFI 0.2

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
