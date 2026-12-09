#!/bin/bash
# Bascule unique : le site WordPress passe de nouveau.ngondo-officiel.cm à ngondo-officiel.cm.
# L'ancien site statique est mis de côté (non supprimé) dans ~/sauvegarde-ancien-site-ngondo-<date>.
set -e
OLD=~/public_html/ngondo-officiel.cm
NEW=~/public_html/nouveau.ngondo-officiel.cm
[ -f $NEW/wp-config.php ] || { echo "WordPress introuvable dans $NEW (déjà basculé ?)"; exit 1; }
B=~/sauvegarde-ancien-site-ngondo-$(date +%Y%m%d-%H%M)
mkdir -p $B
cd $OLD && shopt -s dotglob && for f in *; do [ "$f" = ".well-known" ] || mv "$f" $B/; done
cd $NEW && for f in *; do [ "$f" = ".well-known" ] || mv "$f" $OLD/; done
shopt -u dotglob
cd $OLD
wp search-replace 'https://nouveau.ngondo-officiel.cm' 'https://ngondo-officiel.cm' --all-tables --skip-columns=guid | tail -1
wp search-replace 'nouveau.ngondo-officiel.cm' 'ngondo-officiel.cm' --all-tables --skip-columns=guid | tail -1
{ printf 'DirectoryIndex index.php index.html\n'; grep -v '^DirectoryIndex' .htaccess; } > .htaccess.n && mv .htaccess.n .htaccess
printf 'RewriteEngine On\nRewriteRule ^(.*)$ https://ngondo-officiel.cm/$1 [R=301,L]\n' > $NEW/.htaccess
wp rewrite flush >/dev/null 2>&1 || true
wp cache flush >/dev/null 2>&1 || true
echo "Ancien site sauvegardé dans : $B"
for u in / cantons/ magazine/ miss-ngondo/ contact/; do curl -s -o /dev/null -w "$u %{http_code}\n" "https://ngondo-officiel.cm/$u?nc=$RANDOM"; done
echo MIGRATION_OK
