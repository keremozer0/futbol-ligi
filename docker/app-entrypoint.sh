#!/bin/sh
set -e

# MySQL bağlantı bilgileri (compose environment'tan gelir; yedek olarak varsayılan)
: "${DB_HOST:=mysql}"
: "${DB_PORT:=3306}"
: "${DB_DATABASE:=futbol_ligi}"
: "${DB_USERNAME:=laravel}"
: "${DB_PASSWORD:=secret}"

# 1) MySQL ayağa kalkana kadar bekle.
#    (compose'daki healthcheck + depends_on zaten bekletiyor; bu ek güvence.)
echo "MySQL ($DB_HOST:$DB_PORT) bağlantısı bekleniyor..."
until php -r "new PDO('mysql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');" >/dev/null 2>&1; do
    echo "  MySQL henüz hazır değil; 2 sn sonra tekrar denenecek..."
    sleep 2
done
echo "MySQL hazır."

# 1.5) Host bind-mount'tan gelen eski config cache compose env'ini gölgeleyebilir;
#      temizle ki DB_HOST=mysql gibi değerler her zaman geçerli olsun.
php artisan config:clear >/dev/null 2>&1 || true

# 2) DB ilk kez mi kuruluyor? 'teams' tablosu doluysa veriyi koru, boşsa kur+seed et.
INITIALIZED=$(php -r "
try {
    \$pdo = new PDO('mysql:host=${DB_HOST};port=${DB_PORT};dbname=${DB_DATABASE}', '${DB_USERNAME}', '${DB_PASSWORD}');
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    \$n = \$pdo->query('SELECT COUNT(*) FROM teams')->fetchColumn();
    echo \$n > 0 ? 'yes' : 'no';
} catch (Throwable \$e) {
    echo 'no';
}
")

if [ "$INITIALIZED" = "yes" ]; then
    echo "Veritabanı dolu; bekleyen migration'lar uygulanıyor (veri korunuyor)."
    php artisan migrate --force
else
    echo "Veritabanı boş; migrate:fresh --seed çalıştırılıyor."
    php artisan migrate:fresh --force --seed
fi

# 3) Host proje dizini bind-mount edildiğinden storage/bootstrap-cache host
#    sahipliğiyle gelir; php-fpm (www-data) yazabilsin diye sahipliği devret.
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# 4) Asıl süreci (php-fpm) çalıştır.
exec "$@"
