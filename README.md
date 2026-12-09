# NGONDO — site WordPress (branche `wordpress-site`)

Cette branche contient le nouveau site WordPress du NGONDO (thème `ngondo`, extension `ngondo-core`, script d'import des contenus et images du magazine *Kalat'a Ngondo*).
Elle est **indépendante de `main`** : la branche `main` reste le site statique actuel, déployé par FTP sur ngondo-officiel.cm. Pousser ici ne modifie pas ce site.

Déploiement sur ngondo-officiel.cm (anciennement nouveau.ngondo-officiel.cm), depuis le terminal cPanel :

    bash ~/ngondo-deploy/git/deploy.sh          # tout : code + contenus
    bash ~/ngondo-deploy/git/deploy.sh --code   # seulement le thème et l'extension
