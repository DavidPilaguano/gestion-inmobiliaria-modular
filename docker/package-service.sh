#!/bin/sh
set -eu
cd /var/www/html/server
# Build artifacts contain only controllers and domain implementations in use.
case "$1" in
  auth) api=''; auth='login logout verificar_sesion'; services=''; repos='Usuario'; internal=1 ;;
  propiedades) api='propiedades'; auth='propiedades'; services='Propiedad'; repos='Propiedad HistorialModalidad Contrato'; internal=0 ;;
  contratos) api='contratos'; auth=''; services='Contrato'; repos='Contrato Propiedad HistorialModalidad'; internal=0 ;;
  inventario) api='inventario'; auth=''; services='Inventario'; repos='Inventario Propiedad HistorialModalidad'; internal=0 ;;
  movimientos) api='movimientos'; auth=''; services='Movimiento'; repos='Movimiento Propiedad HistorialModalidad'; internal=0 ;;
  dashboard) api='dashboard'; auth=''; services=''; repos=''; internal=0 ;;
  finanzas) api='finanzas'; auth=''; services='Finanzas'; repos=''; internal=0 ;;
  *) echo 'SERVICE_NAME inv�lido' >&2; exit 1 ;;
esac
for file in api/*.php; do name=$(basename "$file" .php); case " $api " in *" $name "*) ;; *) rm "$file" ;; esac; done
for file in auth/*.php; do name=$(basename "$file" .php); case " $auth " in *" $name "*) ;; *) rm "$file" ;; esac; done
for file in services/*.php; do name=$(basename "$file" Service.php); case " $services " in *" $name "*) ;; *) rm "$file" ;; esac; done
for file in repositories/*Repository.php; do
  name=$(basename "$file" Repository.php)
  case "$name" in Postgres) continue ;; esac
  case " $repos " in *" $name "*) ;; *) rm "$file" ;; esac
done
if [ "$internal" != 1 ]; then rm -f internal/sesion.php utils/crear_administrador.php utils/LoginThrottle.php; fi
rm -rf storage/data
