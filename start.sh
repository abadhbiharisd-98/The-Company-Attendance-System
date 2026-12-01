#!/bin/bash
set -e

PORT="${PORT:-10000}"

# Configure Apache to listen dynamically on Render's assigned $PORT
echo "Listen ${PORT}" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Enforce reverse proxy safety so Apache never appends internal :10000 in redirects
cat <<EOF > /etc/apache2/conf-available/render-proxy.conf
ServerName localhost
UseCanonicalName Off
UseCanonicalPhysicalPort Off
EOF
a2enconf render-proxy >/dev/null 2>&1 || true

# Ensure AllowOverride All is enabled for .htaccess
sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
