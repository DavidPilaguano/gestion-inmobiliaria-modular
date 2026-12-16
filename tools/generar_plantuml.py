"""Genera fuentes PlantUML de los diagramas de SOFI y las publica en documentaci�n."""
from pathlib import Path
import re

ROOT = Path(__file__).resolve().parents[1]
DIAG = ROOT / 'documentacion/diagramas'
PUBLIC = ROOT / 'documentacion/public'
STYLE = '''skinparam backgroundColor #F4F7FC
skinparam shadowing false
skinparam defaultFontName Arial
skinparam ArrowColor #52677B
skinparam defaultFontColor #17324D
'''
sources = {
'DD-01_Despliegue': r'''title SOFI - Despliegue y l�mites de datos
top to bottom direction
actor Navegador
node "Docker Compose" {
  node "gateway: Nginx\n127.0.0.1:8080" as G
  node "auth: PHP / Apache" as A
  node "Servicios PHP / Apache" {
    component Propiedades as P
    component Contratos as C
    component Inventario as I
    component Movimientos as M
    component Dashboard as D
    component Finanzas as F
  }
  database "PostgreSQL 17\npgdata\nRoles SQL por dominio" as DB
  artifact "migrate\nTarea administrativa" as MIG
  folder "sessions\nSolo auth" as S
  folder "Documentos de contratos\nMontaje exclusivo" as VC
  folder "Comprobantes\nMontaje exclusivo" as VM
}
Navegador --> G : HTTP
G --> A : /server/auth/*
G --> P
G --> C
G --> I
G --> M
G --> D
G --> F
P ..> A : introspecci�n
C ..> A
I ..> A
M ..> A
D ..> A
F ..> A
A --> S
A --> DB : identidad y asignaciones
P --> DB
C --> DB
I --> DB
M --> DB
D --> DB : solo lectura
F --> DB
C --> VC
M --> VM
MIG --> DB : esquema, roles y permisos
note bottom of DB
  Base f�sica compartida.
  Escrituras separadas por dominio.
  Lecturas cruzadas expl�citas.
end note
''',
'MER-01_Datos': r'''title SOFI - Modelo de datos principal
hide circle
skinparam linetype ortho
entity usuarios {
  * id : SERIAL <<PK>>
  --
  email : VARCHAR <<UK>>
  password_hash : TEXT
  rol : VARCHAR
  activo : BOOLEAN
}
entity propiedades {
  * id : SERIAL <<PK>>
  --
  codigo : VARCHAR <<UK>>
  usuario_id : INTEGER <<FK>>
  modalidad : VARCHAR
  estado : VARCHAR
}
entity usuario_propiedades {
  * usuario_id : INTEGER <<PK,FK>>
  * propiedad_id : INTEGER <<PK,FK>>
}
entity historial_modalidades {
  * id : SERIAL <<PK>>
  --
  propiedad_id : INTEGER <<FK>>
  modalidad : VARCHAR
  fecha_desde : TIMESTAMP
  fecha_hasta : TIMESTAMP
}
entity contratos {
  * id : SERIAL <<PK>>
  --
  propiedad_id : INTEGER <<FK>>
  numero_contrato : VARCHAR <<UK>>
  fecha_inicio : DATE
  fecha_fin : DATE
  canon : NUMERIC(12,2)
  comision : NUMERIC(5,2)
  estado : VARCHAR
}
entity contrato_documentos {
  * id : SERIAL <<PK>>
  --
  contrato_id : INTEGER <<FK,UK>>
  ruta : TEXT <<UK>>
  sha256 : CHAR(64)
}
entity inventario_items {
  * id : SERIAL <<PK>>
  --
  propiedad_id : INTEGER <<FK>>
  cantidad : INTEGER
  precio_unitario : NUMERIC(12,2)
}
entity movimientos {
  * id : SERIAL <<PK>>
  --
  propiedad_id : INTEGER <<FK>>
  usuario_id : INTEGER <<FK>>
  tipo : VARCHAR
  categoria : VARCHAR
  fecha : DATE
  periodo : CHAR(7)
  monto : NUMERIC(12,2)
}
entity comprobantes_pago {
  * id : SERIAL <<PK>>
  --
  movimiento_id : INTEGER <<FK,UK>>
  ruta : TEXT <<UK>>
  sha256 : CHAR(64)
}
entity cierres_mensuales {
  * id : SERIAL <<PK>>
  --
  propiedad_id : INTEGER <<FK>>
  periodo : CHAR(7)
  estado : VARCHAR
  cerrado_por : INTEGER <<FK>>
  resumen : JSONB
  snapshot_sha256 : CHAR(64)
}
entity informes_mensuales {
  * id : SERIAL <<PK>>
  --
  propiedad_id : INTEGER <<FK>>
  periodo : CHAR(7)
  presentado_por : INTEGER <<FK>>
  contenido : TEXT
}
entity auth_limites {
  * clave : CHAR(64) <<PK>>
  --
  fallos : INTEGER
  inicio : TIMESTAMPTZ
}
entity auth_eventos {
  * id : BIGSERIAL <<PK>>
  --
  cuenta_hash : CHAR(64)
  ip : INET
  resultado : VARCHAR
  fecha : TIMESTAMPTZ
}
usuarios ||--o{ usuario_propiedades
propiedades ||--o{ usuario_propiedades
usuarios |o--o{ propiedades : responsable
propiedades ||--o{ historial_modalidades
propiedades ||--o{ contratos
contratos ||--o| contrato_documentos
propiedades ||--o{ inventario_items
propiedades ||--o{ movimientos
usuarios |o--o{ movimientos : registra
movimientos ||--o| comprobantes_pago
propiedades ||--o{ cierres_mensuales
usuarios |o--o{ cierres_mensuales : cierra
propiedades ||--o{ informes_mensuales
usuarios ||--o{ informes_mensuales : presenta
note bottom of historial_modalidades
  Una modalidad abierta por propiedad.
end note
note bottom of cierres_mensuales
  UNIQUE(propiedad_id, periodo)
  Snapshot cerrado inmutable.
end note
note bottom of informes_mensuales
  UNIQUE(propiedad_id, periodo)
end note
note bottom of auth_eventos
  Auditor�a por hash de cuenta.
  Sin FK ni correo en claro.
end note
''',
'DA-01_Documentos': '''title SOFI - Carga de documentos y compensaci�n
start
:Validar sesi�n, propiedad y CSRF;
:BEGIN y bloqueo por propiedad;
:Validar tipo, tama�o y carga del archivo;
:Guardar archivo privado;
:Insertar registro y metadatos;
if (�Transacci�n confirmada?) then (S�)
  :Conservar archivo;
  :Responder con el resultado;
else (No)
  :ROLLBACK;
  :Eliminar archivo guardado;
  if (�Fall� la eliminaci�n?) then (S�)
    :Registrar fallo de limpieza;
  endif
  :Responder error;
endif
stop
'''
}
# Preserve the alternatives and message order of the existing sequence diagrams.
for name in ['DS-01_Inventario','DS-02_Cierre','DS-03_Permisos']:
    output=['title SOFI - '+name.replace('_',' ')]
    for raw in (DIAG/(name+'.mmd')).read_text(encoding='utf-8-sig').splitlines():
        line=raw.strip()
        if not line or line=='sequenceDiagram': continue
        match=re.match(r'participant (\w+) as (.+)',line)
        if match:
            output.append(f'participant "{match[2]}" as {match[1]}'); continue
        match=re.match(r'Note over (\w+),(\w+): (.+)',line,re.I)
        if match:
            output.extend([f'note over {match[1]}, {match[2]}',match[3],'end note']); continue
        line=line.replace('-->>','-->').replace('->>','->')
        output.append(line)
    sources[name]='\n'.join(output)+'\n'

for name,body in sources.items():
    text='@startuml '+name+'\n'+STYLE+body+'@enduml\n'
    assert text.count('@startuml')==1 and text.count('@enduml')==1
    for directory in [DIAG,PUBLIC]:
        (directory/(name+'.puml')).write_bytes(text.encode('utf-8'))

portal=PUBLIC/'index.html'
html=portal.read_text(encoding='utf-8-sig')
for name in sources:
    link=f'<a href="{name}.puml">Fuente PlantUML</a>'
    if link not in html:
        html=html.replace(f'<a href="{name}.mmd">Fuente Mermaid</a>',link+f' � <a href="{name}.mmd">Mermaid</a>')
portal.write_bytes(html.encode('utf-8'))
print('Se generaron seis archivos .puml y sus enlaces en el portal de documentaci�n.')
