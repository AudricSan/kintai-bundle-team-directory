# kintai-bundle-team-directory

Bundle officiel **annuaire de l'équipe** de Kintai (slug `team-directory`) : une fiche enrichie par employé (présentation,
compétences, langues parlées, loisirs) et une page annuaire des collègues par magasin. Contrat `kintai` 1, révision 6.

## Fonctionnement

- **Ma fiche** (`/extensions/team-directory/ma-fiche`) : chacun n'édite que la sienne. L'utilisateur est celui de la session ;
  aucun identifiant n'est lu dans la requête. Cases : apparaître dans l'annuaire (oui par défaut), partager mon e-mail (non par défaut).
  Longueurs : présentation 1000, compétences 500, langues 255, loisirs 255 caractères.
- **Annuaire** (`/extensions/team-directory/`) et fiche d'un collègue (`/{id}`) : un collègue est un compte actif, membre actif d'un
  magasin non supprimé où l'on est soi-même membre actif. La permission `users.view` du noyau élargit : globale, toute
  l'organisation ; limitée à des magasins, ces magasins en plus. Les noms de magasins affichés sont ceux du périmètre du lecteur.
- **Visibilité** : une fiche masquée n'est vue que par son titulaire ; l'e-mail n'apparaît que s'il est partagé.
  Compte inconnu, inactif, hors périmètre ou masqué : la même réponse 404 (aucune fuite sur l'existence d'un compte).
- **Section de profil** (`sectionsProfil()`, clé `annuaire`, vue `section-profil`) : résumé de la visibilité et lien vers l'édition,
  autonome (n'attend aucune variable). **Le noyau n'appelle pas encore `sectionsProfilPour()` dans la page Profil** : tant qu'il ne
  le fait pas, la section n'y apparaît pas (suivi dans PARITE-SUIVI).
- **Photo** : celle du noyau (avatar, route `avatars.show`, accès contrôlé par le noyau) ; initiales si absente. Rien n'est dupliqué.
- Libre-service : aucune permission propre, entrée de menu pour tout utilisateur connecté.

## Données

Table `team_directory_fiches` (une ligne par utilisateur, sans clé étrangère vers `users`). Le bundle lit `users`, `stores`,
`store_user` et les rôles du noyau par requêtes (couplage au schéma, comme planning-check) ; il n'écrit que sa table.

## Non porté

Téléphone et mobile partagés (aucune colonne dans le noyau), couleur de la pastille, édition de la fiche d'un autre employé,
API REST, journal et webhooks, reprise des anciennes colonnes `bio`, `skills`, `languages_spoken`, `hobbies` de `users`.

## Tests

`../kintai-app/vendor/bin/phpunit` depuis le dépôt (ou `KINTAI_APP_PATH`).

## Analyse statique

PHPStan niveau 6, sans baseline (config `phpstan.neon`, extension larastan de l'application hôte). Depuis la racine du bundle :

```
KINTAI_APP_PATH=D:/audri/Xamp/htdocs/kintai-app ../kintai-app/vendor/bin/phpstan analyse -c phpstan.neon --no-progress --memory-limit=1G
```
