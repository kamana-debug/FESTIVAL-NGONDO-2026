# NGONDO — site WordPress (branche `wordpress-site`)

Cette branche contient le nouveau site WordPress du NGONDO (thème `ngondo`, extension `ngondo-core`, script d'import des contenus et images du magazine *Kalat'a Ngondo*).
Elle est **indépendante de `main`** : la branche `main` reste le site statique actuel, déployé par FTP sur ngondo-officiel.cm. Pousser ici ne modifie pas ce site.

Déploiement sur ngondo-officiel.cm (anciennement nouveau.ngondo-officiel.cm), depuis le terminal cPanel :

    bash ~/ngondo-deploy/git/deploy.sh          # tout : code + contenus
    bash ~/ngondo-deploy/git/deploy.sh --code   # seulement le thème et l'extension

## Revue de presse

- Données : `import/presse.json` (`maj`, `items`, `articles`). Le site relit ce fichier deux fois par jour depuis cette branche ; aucun déploiement n'est nécessaire pour publier une nouvelle revue. Bouton « Actualiser maintenant » dans Outils > Revue de presse.
- `items` : `id`, `date` (AAAA-MM-JJ), `type` (presse, tv, social, partenaire), `media`, `titre`, `url`, `sujet`, `resume_fr`, `resume_en`, `youtube` (identifiant ou vide), `langue`.
- `articles` : `cle` (unique, ne plus changer), `cat` (presse = revue de la semaine, dossiers), `date` (AAAA-MM-JJ HH:MM), `image` (hero, pirogues, foule, danses, jengu), puis `titre_`, `slug_`, `chapo_`, `texte_` en `fr` et `en`.
- Sujets : theme, rites, caravanes, chefs, miss, ndole, kaba, carnaval, pirogues, diplomatie, diaspora, partenariats.
- Règles : résumés rédigés avec nos mots, faits et dates vérifiés dans la source, français et anglais, aucun numéro de téléphone ni photo de presse. Les sujets conflictuels sont signalés au webmaster avant publication.
- Un article mis à la corbeille dans WordPress n'est jamais recréé.
