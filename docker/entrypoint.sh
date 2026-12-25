#!/bin/sh
set -e

cd /var/www/html

# Asegurar permisos de escritura en storage y bootstrap/cache
mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache
chmod -R 777 storage bootstrap/cache || true

# Si el volumen nativo de vendor está vacío (primer arranque), instalar dependencias en disco Linux (10x-20x más rápido que Windows bind mount)
if [ ! -f vendor/autoload.php ] && [ -f composer.json ]; then
    echo "Instalando vendor en volumen nativo Linux para máximo rendimiento..."
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# Crear symlink de storage si no existe
if [ ! -L public/storage ] && [ -f artisan ]; then
    php artisan storage:link || true
fi

# Cachear configuración, rutas, eventos y vistas en producción
if [ -f artisan ] && [ -f vendor/autoload.php ]; then
    php artisan optimize || true
fi

# Asegurar que www-data sea propietario de storage/framework (en volumen Linux nativo) para evitar touch(): Utime failed
chown -R www-data:www-data storage/framework storage/logs bootstrap/cache || true
chmod -R 775 storage/framework storage/logs bootstrap/cache || true

exec "$@"
