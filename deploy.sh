#!/bin/bash
# Déploiement du site WordPress du NGONDO depuis la branche GitHub « wordpress-site ».
# Sur le serveur : bash ~/ngondo-deploy/git/deploy.sh   (fait git pull puis installe)
#   option --code : copie seulement le thème et l'extension (sans relancer l'import des contenus)
set -e
HOST=${NGONDO_HOST:-ngondo-officiel.cm}
SITE=${NGONDO_SITE:-~/public_html/ngondo-officiel.cm}
G=~/ngondo-deploy/git
K=~/ngondo-deploy
cd $G && git fetch -q origin wordpress-site && git reset -q --hard origin/wordpress-site && echo "Version : $(git log -1 --format='%h %s')"
cp -r $G/ngondo/. $SITE/wp-content/themes/ngondo/
cp -r $G/ngondo-core/. $SITE/wp-content/plugins/ngondo-core/
wp --path=$SITE option update blog_public 1 >/dev/null 2>&1 || true
if [ "$1" = "--code" ]; then wp --path=$SITE cache flush >/dev/null 2>&1 || true; echo DEPLOY_CODE_OK; exit 0; fi
cp $G/import/import.php $G/import/import-mag.php $G/import/import-miss.php $G/import/content.json $G/import/presse.json $K/ngondo-wp/
rm -rf $K/ngondo-wp/magazine $K/ngondo-wp/miss && cp -r $G/import/magazine $G/import/miss $K/ngondo-wp/
# Magazine : pages en images pour la liseuse (public), PDF rangé hors du dossier web (non téléchargeable directement)
mkdir -p $SITE/wp-content/uploads/magazine/pages ~/ngondo-private
cp $G/import/magazine-pages/*.jpg $SITE/wp-content/uploads/magazine/pages/
[ -f $G/import/kalata-ngondo-decembre-2026.pdf ] && cp $G/import/kalata-ngondo-decembre-2026.pdf ~/ngondo-private/ || true
chmod 700 ~/ngondo-private
rm -f $SITE/wp-content/uploads/magazine/*.pdf
printf '<FilesMatch "\\.pdf$">\nRequire all denied\n</FilesMatch>\nOptions -Indexes\n' > $SITE/wp-content/uploads/magazine/.htaccess
cd $SITE
WP_CLI_PHP_ARGS='-d memory_limit=1024M -d max_execution_time=0' wp eval-file $K/ngondo-wp/import.php $K/repo $K/ngondo-wp/content.json $K/photos 2>&1 | grep -v "Image absente" | tail -6
grep -q 'BEGIN WordPress' .htaccess || printf '\n# BEGIN WordPress\n<IfModule mod_rewrite.c>\nRewriteEngine On\nRewriteBase /\nRewriteRule ^index\\.php$ - [L]\nRewriteCond %%{REQUEST_FILENAME} !-f\nRewriteCond %%{REQUEST_FILENAME} !-d\nRewriteRule . /index.php [L]\n</IfModule>\n# END WordPress\n' >> .htaccess
wp cache flush >/dev/null 2>&1 || true
for u in / cantons/ magazine/ miss-ngondo/ revue-de-presse/ en/press-review/ espace-presse/ contact/; do curl -s -o /dev/null -w "$u %{http_code}\n" "https://$HOST/$u?nc=$RANDOM"; done
echo DEPLOY_OK
