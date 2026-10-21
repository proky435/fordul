#!/bin/sh
# Render Docker-szolgáltatásnál a $PORT env-re kell hallgatni (alap: 10000).
# Lokális compose-ban nincs PORT beállítva -> 80 marad.
PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
exec apache2-foreground
