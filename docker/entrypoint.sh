#!/usr/bin/env sh
set -eu

PORT="${PORT:-10000}"

cat <<EOF > /etc/apache2/ports.conf
Listen ${PORT}
EOF

cat <<EOF > /etc/apache2/sites-available/000-default.conf
<VirtualHost *:${PORT}>
    DocumentRoot /var/www/html/public
    <Directory /var/www/html/public>
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog /dev/stderr
    CustomLog /dev/stdout combined
</VirtualHost>
EOF

mkdir -p /var/www/html/storage/app/public/products

# Git に退避したダミー商品画像を再デプロイ時も復元（既存ファイルは上書きしない）
if [ -d /var/www/html/database/seeders/assets/products ]; then
    for f in /var/www/html/database/seeders/assets/products/*.svg; do
        [ -e "$f" ] || continue
        dest="/var/www/html/storage/app/public/products/$(basename "$f")"
        [ -e "$dest" ] || cp "$f" "$dest"
    done
fi

php artisan storage:link --force || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan migrate --force

# 初回のみ自動シード（2回目以降は Brand::exists() でスキップ）
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
    HAS_BRANDS="$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\Brand::exists() ? "1" : "0";')"
    if [ "$HAS_BRANDS" = "0" ]; then
        php artisan db:seed --force
    fi
fi

# artisan コマンド群で root 所有になったファイルを含めて Apache 実行ユーザーへ渡す
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

exec "$@"