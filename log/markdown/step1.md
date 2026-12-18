# lancement de l'ensemble de la structure  (pour moi uniquement)
cd /var/www/html/backend
```bash
composer create-project flightphp/skeleton /tmp/flight-temp --no-install
cp -rn /tmp/flight-temp/* /var/www/html/backend/
cp -rn /tmp/flight-temp/.[!.]* /var/www/html/backend/ 2>/dev/null || true
rm -rf /tmp/flight-temp
composer install
```

une fois ces créations effectuer , changé le propriétaire pour éviter les problèmes de propriétaire(faire de même pour la base de donnée si c'est sqlite)   
```bash
chown -R www-data:www-data /var/www/html/backend/app/cache /var/www/html/backend/app/log
```