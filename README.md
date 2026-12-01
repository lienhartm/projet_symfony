# Projet Symfony — Application de gestion de bibliothèque

Application web de gestion d'une bibliothèque développée avec **Symfony 8.1**, **PHP 8.5**, **MariaDB 11.8**, **Apache** et **Docker Compose**.

Ce document décrit l'installation, le démarrage, l'utilisation courante, les environnements de développement et de production locale, les tests, ainsi que les sauvegardes.

> **Périmètre actuel :** l'application est configurée et validée pour une utilisation locale. Le service `web-prod` est un environnement de production local de validation ; aucun déploiement sur un serveur Internet distant n'est inclus.

**Documentations annexes:**

- [Documentation technique](./MEMOIRETECHNIQUE.md)
- [Diagrammes du projet](./DIAGRAMME.md)

---

## 1. Fonctionnalités

L'application permet de gérer :

- **Livres** : création, consultation, recherche, modification et suppression sous conditions.
- **Catégories** : création, consultation, modification et suppression lorsque la catégorie n'est pas utilisée.
- **Adhérents** : inscription, consultation, recherche, modification et historique des emprunts.
- **Emprunts** : création, consultation, retour et historique.
- **Tableau de bord** : nombre de livres, d'adhérents, d'emprunts en cours et en retard, ainsi que les cinq derniers emprunts.
- **Utilisateurs** : authentification et administration des comptes selon les rôles.

### Rôles

- `ROLE_USER` : accès aux fonctionnalités courantes de l'application.
- `ROLE_ADMIN` : accès aux fonctionnalités courantes et à l'administration des utilisateurs.

Les routes et les opérations sensibles sont protégées par les mécanismes de sécurité Symfony, notamment les contrôles d'accès et les jetons CSRF.

---

## 2. Prérequis

Sur la machine hôte :

- Linux ;
- Docker Engine ;
- plugin Docker Compose (`docker compose`) ;
- GPG ;
- une clé USB montée pour effectuer une sauvegarde externe.

Vérifier les outils :

```bash
docker --version
docker compose version
gpg --version
```

---

## 3. Architecture du projet

Le projet est organisé comme suit :

```text
Projet_Symfony/
├── app/                         # Application Symfony
│   ├── config/
│   ├── migrations/
│   ├── public/
│   ├── src/
│   ├── templates/
│   ├── tests/
│   ├── .env
│   ├── .env.dev.local
│   ├── .env.prod.local
│   ├── .env.test
│   └── composer.json
│
├── docker/
│   └── php/
│       ├── Dockerfile
│       ├── php.ini
│       └── apache/
│           ├── 000-default.conf
│           └── servername.conf
│
├── sauvegardes/                 # Sauvegardes locales
├── docker-compose.yaml          # Orchestration Docker
├── first_instal.sh              # Première installation
├── docker_run.sh                # Démarrage / reconstruction
├── docker_stop.sh               # Arrêt
├── docker_remove.sh              # Suppression des conteneurs/réseaux
├── sauvegarde_chiffree_symfony.sh # Sauvegarde chiffrée
├── .env                         # Variables Docker/MariaDB
└── README.md
```

Les répertoires `app/vendor` et `app/var` sont générés ou utilisés à l'exécution. Ils ne sont pas inclus dans l'archive applicative de sauvegarde actuelle.

---

## 4. Services Docker et adresses

| Service Compose | Rôle | Adresse |
|---|---|---|
| `web` | Application Symfony en développement | http://localhost:3000 |
| `web-prod` | Application Symfony en production locale | http://localhost:3002 |
| `phpmyadmin` | Administration MariaDB | http://localhost:3001 |
| `database` | Serveur MariaDB, réseau Docker interne | `database:3306` |

Le volume Docker `database_data` conserve les données MariaDB lorsque les conteneurs sont arrêtés ou supprimés sans l'option `--volumes`.

### Environnements

- **Développement** : service `web`, environnement Symfony `dev`.
- **Production locale** : service `web-prod`, environnement Symfony `prod`, débogage désactivé.
- **Tests** : environnement Symfony `test`, base `symfony_test`.

Les bases applicatives utilisées sont :

- `symfony` : développement ;
- `symfony_prod` : production locale ;
- `symfony_test` : tests.

---

## 5. Première installation

Placer le projet dans le répertoire prévu :

```bash
cd /var/www/html/Studi/Projet_Symfony
```

Rendre les scripts exécutables :

```bash
chmod +x first_instal.sh docker_run.sh docker_stop.sh docker_remove.sh
chmod +x sauvegarde_chiffree_symfony.sh
```

Lancer la première installation :

```bash
./first_instal.sh
```

Le script vérifie notamment si `app/composer.json` existe déjà afin d'éviter de réinstaller inutilement Symfony.

Après l'installation, vérifier la configuration Compose :

```bash
docker compose config --quiet
```

Si cette commande ne renvoie aucune erreur, la configuration Compose est syntaxiquement valide.

---

## 6. Démarrer et arrêter l'application

### Démarrer ou reconstruire les services

```bash
./docker_run.sh
```

Ou directement avec Docker Compose :

```bash
docker compose up -d --build
```

Pour ne reconstruire que le service de production locale :

```bash
docker compose up -d --build web-prod
```

### Vérifier l'état des conteneurs

```bash
docker compose ps
```

Le service MariaDB doit être opérationnel et déclaré `healthy` lorsqu'il est démarré.

### Arrêter les conteneurs

```bash
./docker_stop.sh
```

Ou :

```bash
docker compose stop
```

Cette opération arrête les conteneurs sans supprimer les données.

### Consulter les journaux

Tous les services :

```bash
docker compose logs --tail=100
```

Un service particulier :

```bash
docker compose logs --tail=100 web
docker compose logs --tail=100 web-prod
docker compose logs --tail=100 database
```

Suivre les journaux en direct :

```bash
docker compose logs -f web-prod
```

---

## 7. Utiliser l'application

### Environnement de développement

Ouvrir :

http://localhost:3000

### Production locale

Ouvrir :

http://localhost:3002

La page d'accueil redirige vers la page de connexion si aucune session authentifiée n'est active.

### Compte administrateur de production locale

Le compte administrateur permanent créé et testé pour l'environnement `symfony_prod` est :

| Champ | Valeur |
|---|---|
| Adresse électronique | `admin@bibliotheque.local` |
| Mot de passe | Celui défini lors de la création du compte |
| Rôle | `ROLE_ADMIN` |

Le mot de passe n'est volontairement pas inscrit dans ce fichier. Il doit être conservé dans un gestionnaire de mots de passe.

Les comptes et mots de passe de développement peuvent être différents de ceux de la production locale. Ne pas supposer qu'un compte créé dans une base est automatiquement présent dans les autres.

---

## 8. phpMyAdmin et MariaDB

Ouvrir phpMyAdmin :

http://localhost:3001

Dans phpMyAdmin, utiliser le nom de service Docker comme serveur :

| Champ | Valeur |
|---|---|
| Serveur | `database` |
| Port | `3306` |
| Utilisateur applicatif | Valeur de `MARIADB_USER` dans le fichier `.env` racine |
| Mot de passe applicatif | Valeur de `MARIADB_PASSWORD` dans le fichier `.env` racine |

Pour un accès administrateur MariaDB :

| Champ | Valeur |
|---|---|
| Serveur | `database` |
| Port | `3306` |
| Utilisateur | `root` |
| Mot de passe | Valeur de `MARIADB_ROOT_PASSWORD` dans le fichier `.env` racine |

Les mots de passe doivent être lus dans le fichier `.env` local. **Ne pas recopier de vrais secrets dans ce README, dans un dépôt public ou dans un ticket.**

### Se connecter à MariaDB depuis le conteneur

Afficher les bases :

```bash
docker compose exec database sh -c \
  'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" -e "SHOW DATABASES;"'
```

Ouvrir un client MariaDB interactif :

```bash
docker compose exec database sh -c \
  'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD"'
```

Quitter le client :

```sql
exit;
```

---

## 9. Commandes Symfony utiles

Les commandes suivantes sont à exécuter depuis la racine du projet.

### Console en développement

```bash
docker compose exec web php bin/console about
docker compose exec web php bin/console debug:router
docker compose exec web php bin/console cache:clear
```

### Console en production locale

```bash
docker compose exec web-prod php bin/console about
docker compose exec web-prod php bin/console debug:router --env=prod
docker compose exec --user www-data web-prod php bin/console cache:clear --env=prod
```

### Migrations Doctrine

État des migrations en production locale :

```bash
docker compose exec web-prod php bin/console doctrine:migrations:status --env=prod
```

Appliquer les migrations en production locale :

```bash
docker compose exec web-prod php bin/console doctrine:migrations:migrate --no-interaction --env=prod
```

Valider le schéma :

```bash
docker compose exec web-prod php bin/console doctrine:schema:validate --env=prod
```

Ne lancer une migration qu'après avoir vérifié son contenu et réalisé une sauvegarde adaptée.

---

## 10. Tests automatisés

La suite de tests utilise la base dédiée `symfony_test`.

Exécuter tous les tests :

```bash
docker compose exec web ./vendor/bin/phpunit
```

Exécuter les tests des contrôleurs :

```bash
docker compose exec web ./vendor/bin/phpunit tests/Controller
```

Exécuter un fichier de test précis :

```bash
docker compose exec web ./vendor/bin/phpunit tests/Controller/LivreControllerTest.php
```

Résultat de référence lors de la clôture du projet, le 29 novembre 2026 :

```text
OK (102 tests, 652 assertions)
```

Ce résultat est le bilan de la campagne de validation réalisée à cette date. Après toute modification du code, relancer les tests pour vérifier qu'il reste valable.

---

## 11. Sauvegardes

### Sauvegarde automatisée chiffrée

La sauvegarde automatise :

1. l'export des bases `symfony`, `symfony_prod` et `symfony_test` ;
2. l'archivage des fichiers applicatifs et de configuration ;
3. le chiffrement GPG AES-256 ;
4. la vérification du déchiffrement ;
5. la copie des fichiers chiffrés sur la clé USB ;
6. la génération et le contrôle des empreintes SHA-256 ;
7. la conservation d'une copie chiffrée locale.

Brancher et monter la clé USB, puis vérifier son point de montage :

```bash
lsblk -o NAME,SIZE,FSTYPE,LABEL,MOUNTPOINTS,UUID
```

Le script a été configuré initialement pour le point de montage :

`/run/media/lm/04B6-EAC0`

Lancer la sauvegarde :

```bash
./sauvegarde_chiffree_symfony.sh
```

GPG demande une phrase secrète. Utiliser une phrase robuste et la conserver dans un gestionnaire de mots de passe, séparément de la clé USB.

Le script crée un dossier daté sur la clé USB et conserve les fichiers chiffrés dans `sauvegardes/` à la racine du projet.

### Démonter proprement la clé USB

Après la fin du script, fermer les fenêtres du gestionnaire de fichiers qui utilisent la clé, puis exécuter :

```bash
sync
udisksctl unmount -b /dev/sdb1
```

Le nom du périphérique (`/dev/sdb1`) doit être vérifié avec `lsblk` avant le démontage : il peut changer selon les périphériques connectés.

Ne débrancher la clé qu'après confirmation du démontage.

### Restaurer une sauvegarde

La sauvegarde SQL et l'archive applicative sont chiffrées. Pour les restaurer :

1. copier les fichiers chiffrés depuis le support vers un emplacement de travail privé ;
2. vérifier leurs empreintes SHA-256 ;
3. déchiffrer avec GPG vers un répertoire protégé ;
4. contrôler l'intégrité de l'archive avec `gzip -t` et `tar -tzf` ;
5. restaurer le dump SQL dans une base de destination adaptée ;
6. remettre en place les fichiers de l'application et ses dépendances ;
7. vérifier la configuration, les migrations et le fonctionnement HTTP.

**Ne pas restaurer directement sur les bases de production sans avoir vérifié la destination et réalisé une sauvegarde préalable.** Une restauration peut remplacer ou écraser des données existantes.

### Limite actuelle de l'archive applicative

Le script exclut `app/vendor`, `app/var`, `app/.git` et les répertoires de sauvegarde.

`vendor` peut être reconstruit avec Composer. En revanche, si des documents métier sont stockés ultérieurement dans `app/var/share`, ce répertoire devra être ajouté à une sauvegarde dédiée.

---

## 12. Arrêt et suppression des conteneurs

### Arrêt simple

```bash
./docker_stop.sh
```

Les conteneurs sont arrêtés et les données MariaDB sont conservées.

### Suppression des conteneurs et réseaux

```bash
./docker_remove.sh
```

Cette opération supprime les conteneurs et les réseaux gérés par le script, mais conserve les volumes par défaut.

### Suppression avec les volumes

```bash
./docker_remove.sh --volumes
```

Cette opération demande confirmation et supprime également les volumes Docker.

**ATTENTION : la suppression du volume MariaDB entraîne la perte des bases de données stockées dans ce volume.** Vérifier l'existence et la lisibilité d'une sauvegarde avant de confirmer.

Ne pas supprimer manuellement un volume Docker si l'objectif est simplement d'arrêter ou de reconstruire l'application.

---

## 13. Sécurité et bonnes pratiques

- Ne jamais publier les fichiers `.env`, `.env.*.local` ou les sauvegardes en clair.
- Ne jamais inscrire les mots de passe dans le README.
- Conserver la phrase secrète GPG séparément de la clé USB.
- Ne pas supprimer les sauvegardes locales en clair avant d'avoir vérifié les copies chiffrées et la possibilité de restauration.
- Réaliser une sauvegarde avant toute migration ou opération destructive.
- Réserver `ROLE_ADMIN` aux comptes autorisés.
- Utiliser HTTPS, des cookies Secure et HSTS avant toute exposition sur Internet.
- Réévaluer la CSP si des appels AJAX, Fetch, WebSocket ou de nouvelles ressources externes sont ajoutés.
- Mettre à niveau Symfony avant la fin de maintenance de la version utilisée.
- Vérifier les permissions des fichiers de configuration et des répertoires de cache et de journaux.

---

## 14. Dépannage rapide

### Un service ne démarre pas

```bash
docker compose ps
docker compose logs --tail=100
docker compose config --quiet
```

### Vérifier Apache dans le conteneur de production locale

```bash
docker compose exec web-prod apache2ctl -t
```

Le résultat attendu est :

```text
Syntax OK
```

### Vérifier l'environnement Symfony de production locale

```bash
docker compose exec web-prod php bin/console about
```

Vérifier notamment :

- Environment : `prod` ;
- Debug : `false`.

### Vérifier les réponses HTTP

```bash
curl -I http://localhost:3000/login
curl -I http://localhost:3002/login
```

La page de connexion doit répondre HTTP 200 lorsque les services sont démarrés.

### Vérifier la connexion à la base de production locale

```bash
docker compose exec web-prod php bin/console dbal:run-sql \
"SELECT DATABASE() AS base, CURRENT_USER() AS utilisateur" \
--env=prod
```

La base attendue est `symfony_prod`.

---

## 15. État du projet

État au **29 novembre 2026** :

| Domaine | Résultat |
|---|---|
| Fonctionnalités principales | Développées et validées |
| Authentification et autorisations | Validées |
| Tests automatisés | 102 tests, 652 assertions |
| Doctrine et migrations | Validées |
| Environnement Docker de développement | Opérationnel |
| Production locale `web-prod` | Opérationnelle |
| Contrôles de sécurité locaux | Réalisés sur le périmètre défini |
| Sauvegarde SQL et restauration de contrôle | Réalisées |
| Sauvegarde applicative chiffrée sur USB | Réalisée |
| Script Bash de sauvegarde | Exécuté avec succès |

### Évolutions à prévoir avant un déploiement Internet

- déployer sur un serveur externe ;
- configurer HTTPS et les cookies Secure ;
- activer HSTS après validation du HTTPS ;
- réexaminer la CSP selon les fonctionnalités futures ;
- planifier la mise à niveau de Symfony ;
- intégrer les documents métier à la stratégie de sauvegarde s'ils sont stockés dans `app/var`.

**Statut : clôturé pour le périmètre local validé.**

---

## 16. Informations de référence

| Élément | Valeur |
|---|---|
| Répertoire du projet | `/var/www/html/Studi/Projet_Symfony` |
| Fichier Compose | `docker-compose.yaml` |
| Répertoire Symfony | `app/` |
| Service développement | `web` |
| Service production locale | `web-prod` |
| Service MariaDB | `database` |
| Base de développement | `symfony` |
| Base de production locale | `symfony_prod` |
| Base de tests | `symfony_test` |
| Dossier de sauvegarde local | `sauvegardes/` |
| Script de sauvegarde | `sauvegarde_chiffree_symfony.sh` |
