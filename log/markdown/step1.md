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

Dans le cas d'une rétrogradation dans l'image php utilisé : 
- rebuild container 
- vérifieé / synchronisé ensuite le projet avec cette commandes 
```bash
composer check-platform-reqs
# voici le retour attendu
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Checking platform requirements for packages in the vendor dir
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
ext-dom       20031129   success
ext-filter    8.4.28     success
ext-iconv     8.4.28     success
ext-json      8.4.28     success
ext-libxml    8.4.28     success
ext-mbstring  *          success provided by symfony/polyfill-mbstring
ext-pdo       8.4.28     success
ext-phar      8.4.28     success
ext-session   8.4.28     success
ext-tokenizer 8.4.28     success
ext-xmlwriter 8.4.28     success
php           8.4.28     success
# pour effacer les erreur de Deprecation tapez ceci 
composer self-update

# voici ler résultat attendu 
root@6cbc32e2fcaa:/var/www/html/backend# composer self-update
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Deprecation Notice: Constant E_STRICT is deprecated in phar:///usr/bin/composer/src/Composer/Util/Silencer.php:36
Upgrading to version 2.11.4 (stable channel).

Use composer self-update --rollback to return to version 2.7.9
root@6cbc32e2fcaa:/var/www/html/backend# composer check-platform-reqs
Checking platform requirements for packages in the vendor dir
ext-dom       20031129   success
ext-filter    8.4.28     success
ext-iconv     8.4.28     success
ext-json      8.4.28     success
ext-libxml    8.4.28     success
ext-mbstring  *          success provided by symfony/polyfill-mbstring
ext-pdo       8.4.28     success
ext-phar      8.4.28     success
ext-session   8.4.28     success
ext-tokenizer 8.4.28     success
ext-xmlwriter 8.4.28     success
php           8.4.28     success
```

**commande git pour enlver le suivi de fichier:**
```bash
git rm -r --cached docker-compose.yml docker/ .devcontainer/ backend/vendor/ frontend/node_modules/
```