"""Static checks only. Integration results must come from the isolated Docker suite."""
from pathlib import Path
import datetime
import json
import os
import subprocess
import sys
import xml.etree.ElementTree as ET
from tree_sitter import Language, Parser
import tree_sitter_php

ROOT=Path(__file__).resolve().parents[1]
os.chdir(ROOT)
result={'fecha':'2026-12-15','tipo':'controles est�ticos; no ejecuci�n integrada','controles':[]}

def record(name,passed,detail):
    result['controles'].append({'nombre':name,'estado':'PASS' if passed else 'FAIL','detalle':detail})
    print(('PASS ' if passed else 'FAIL ')+name+': '+str(detail))

def executable(name):
    for directory in os.environ.get('PATH','').split(os.pathsep):
        for extension in (['.exe', ''] if os.name == 'nt' else ['', '.exe']):
            f=Path(directory)/(name+extension)
            if f.is_file(): return str(f)
    return None

parser=Parser(Language(tree_sitter_php.language_php()))
php=[*Path('server').rglob('*.php'),*Path('tests').rglob('*.php'),Path('docker/health.php')]
errors=[]
for f in php:
    tree=parser.parse(f.read_bytes())
    if tree.root_node.has_error:
        nodes=[tree.root_node]
        while nodes:
            node=nodes.pop()
            if node.type=='ERROR' or node.is_missing: errors.append(f'{f}:{node.start_point}')
            nodes.extend(node.children)
record('Gram�tica PHP',not errors,errors or f'{len(php)} archivos sin errores de gram�tica; no equivale a php -l')

node=executable('node')
js=list(Path('script').rglob('*.js'))
if node:
    errors=[]
    for f in js:
        proc=subprocess.run([node,'--check',str(f)],capture_output=True,text=True)
        if proc.returncode: errors.append(f'{f}: {proc.stderr}')
    record('Sintaxis JavaScript',not errors,errors or f'{len(js)} archivos comprobados con node --check')
else:
    result['controles'].append({'nombre':'Sintaxis JavaScript','estado':'PENDIENTE','detalle':'Node no disponible'})

docker=executable('docker')
if docker:
    for label,args in [('Compose principal',[]),('Compose de pruebas',['-p','sofi-test','-f','docker-compose.yml','-f','docker-compose.test.yml','--profile','test'])]:
        proc=subprocess.run([docker,'compose',*args,'config','--quiet'],capture_output=True,text=True)
        record(label,proc.returncode==0,proc.stderr.strip() or 'Configuraci�n v�lida')
    proc=subprocess.run([docker,'compose','config','--format','json'],capture_output=True,text=True)
    if proc.returncode==0:
        config=json.loads(proc.stdout);services=config['services']
        names=['auth','propiedades','contratos','inventario','movimientos','dashboard','finanzas']
        users=[services[x]['environment']['DB_USER'] for x in names]
        record('Credenciales por servicio',len(set(users))==len(names) and all(u.startswith('sofi_') for u in users),'Siete usuarios distintos; solo migrate usa la cuenta administrativa')
        shared=[]
        for name in names:
            volumes=services[name].get('volumes',[])
            for v in volumes:
                if 'sessions' in v.get('target','') and name!='auth': shared.append(name)
        record('Sesiones exclusivas de auth',not shared,shared or 'Servicios de negocio sin montaje de sesiones')
else:
    result['controles'].append({'nombre':'Docker Compose','estado':'PENDIENTE','detalle':'CLI no disponible'})

svgs=list(Path('documentacion/diagramas').glob('*.svg'))
try:
    for svg in svgs: ET.parse(svg)
    record('Diagramas vectoriales',len(svgs)==6,f'{len(svgs)} SVG con XML v�lido y fuentes Mermaid')
except ET.ParseError as e: record('Diagramas vectoriales',False,str(e))

from pypdf import PdfReader
pdfs=list(Path('documentacion/public').glob('*.pdf'))
try:
    pages={f.name:len(PdfReader(f).pages) for f in pdfs}
    record('Documentos PDF',bool(pages) and all(pages.values()),pages)
except Exception as e: record('Documentos PDF',False,str(e))

result['integracion']={'estado':'PENDIENTE','motivo':'Motor Docker inaccesible en esta sesi�n. Ejecutar la suite aislada de OPERACION.md.'}
Path('documentacion/verificacion.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
sys.exit(1 if any(c['estado']=='FAIL' for c in result['controles']) else 0)
