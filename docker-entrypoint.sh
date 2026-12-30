#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Update Apache to listen on Render's assigned PORT
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
