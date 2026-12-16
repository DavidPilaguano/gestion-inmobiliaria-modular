FROM nginx:1.28-alpine
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/proxy.conf /etc/nginx/sofi-proxy.conf
COPY index.html /usr/share/nginx/html/index.html
COPY estilos/ /usr/share/nginx/html/estilos/
COPY imagenes/ /usr/share/nginx/html/imagenes/
COPY paginas/ /usr/share/nginx/html/paginas/
COPY script/ /usr/share/nginx/html/script/

COPY documentacion/public/ /usr/share/nginx/html/documentacion/
