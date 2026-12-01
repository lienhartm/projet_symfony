# MÉMOIRE TECHNIQUE
# Conception, développement, sécurisation et validation d'une application web de gestion de bibliothèque avec Symfony

**Projet :** Projet_Symfony  
**Période :** 28 au 29 novembre 2026  
**Statut :** Clôturé pour le périmètre de production locale  
**Environnement :** Ubuntu – Docker – PHP – Symfony – MariaDB

---

# 1. Présentation générale du projet

## 1.1. Contexte

Le projet consiste à concevoir et développer une application web de gestion d'une bibliothèque à l'aide du framework Symfony.

L'objectif est de disposer d'une application permettant de centraliser et de gérer les principales activités d'une bibliothèque :

- gestion des livres ;
- gestion des adhérents ;
- gestion des catégories ;
- gestion des emprunts et des retours ;
- suivi des emprunts en cours et en retard ;
- administration des comptes utilisateurs ;
- contrôle des accès ;
- consultation d'un tableau de bord présentant les indicateurs de l'activité.

Au-delà du développement fonctionnel, le projet a intégré une démarche de qualité technique comprenant les tests automatisés, la sécurisation de l'application, la préparation d'un environnement de production local et la mise en place d'une stratégie de sauvegarde et de restauration.

## 1.2. Objectifs

Les objectifs principaux étaient les suivants :

1. Concevoir une application structurée selon les principes de Symfony.
2. Mettre en place une base de données relationnelle MariaDB.
3. Développer les fonctionnalités CRUD nécessaires.
4. Garantir la cohérence des opérations métier.
5. Mettre en place une authentification sécurisée.
6. Séparer les droits des administrateurs et des utilisateurs.
7. Tester les fonctionnalités à plusieurs niveaux.
8. Configurer un environnement de production distinct du développement.
9. Renforcer la sécurité HTTP et applicative.
10. Garantir la sauvegarde et la possibilité de restauration des données.

---

# 2. Environnement technique

## 2.1. Poste de développement

Le développement a été effectué sur un poste Dell Latitude 5480 fonctionnant sous Linux Ubuntu.

Le projet est installé dans :

`/var/www/html/Studi/Projet_Symfony`

Le choix de Docker permet de séparer les différents composants techniques et de faciliter leur exploitation.

## 2.2. Technologies utilisées

| Technologie | Utilisation |
|---|---|
| Ubuntu | Système d'exploitation |
| Docker | Conteneurisation |
| Docker Compose | Orchestration des services |
| PHP 8.5.13 | Langage serveur |
| Symfony 8.1.13 | Framework applicatif |
| Apache 2.4.71 | Serveur HTTP |
| MariaDB 11.8.x | Système de gestion de base de données |
| Doctrine ORM | Mapping objet-relationnel |
| Doctrine Migrations | Gestion des évolutions du schéma |
| Twig | Moteur de templates |
| Bootstrap 5.3.3 | Interface utilisateur |
| Bootstrap Icons 1.11.3 | Icônes |
| PHPUnit 12.5.45 | Tests automatisés |
| Monolog 3.13.0 | Journalisation |
| GPG | Chiffrement des sauvegardes |

## 2.3. Architecture Docker

L'environnement repose sur plusieurs services.

| Service | Fonction | Port |
|---|---|---|
| web | Application Symfony en développement | 3000 |
| web-prod | Application Symfony en production locale | 3002 |
| database | Serveur MariaDB | Interne Docker |
| phpMyAdmin | Administration de MariaDB | 3001 |

Les deux services web partagent les fichiers de l'application, mais disposent de configurations d'exécution différentes.

L'environnement de développement utilise notamment :

- `APP_ENV=dev`
- `APP_DEBUG=1`

L'environnement de production locale utilise :

- `APP_ENV=prod`
- `APP_DEBUG=0`

Cette séparation permet de tester l'application dans des conditions proches de la production sans interrompre l'environnement de développement.

---

# 3. Conception fonctionnelle

## 3.1. Modèle de données

L'application repose principalement sur cinq entités.

### Entité Livre

Elle représente les ouvrages enregistrés dans la bibliothèque.

Les principales informations sont :

- titre ;
- auteur ;
- ISBN ;
- année de publication ;
- catégorie.

La disponibilité d'un livre est déterminée en fonction de ses emprunts actifs.

### Entité Adherent

Elle représente les personnes inscrites à la bibliothèque.

Les informations gérées sont :

- nom ;
- prénom ;
- adresse électronique ;
- numéro d'adhérent ;
- date d'inscription.

### Entité Categorie

Elle permet de classer les ouvrages.

Les règles implémentées comprennent :

- nom obligatoire ;
- longueur maximale de 100 caractères ;
- unicité du nom ;
- description facultative ;
- relation avec plusieurs livres.

Une catégorie associée à des livres ne peut pas être supprimée.

### Entité Emprunt

Elle représente une opération d'emprunt.

Elle relie un livre à un adhérent et contient :

- date d'emprunt ;
- date de retour prévue ;
- date de retour effective.

Les emprunts permettent de suivre les prêts en cours, les retards et les retours effectués.

### Entité User

Elle représente les comptes permettant d'accéder à l'application.

Les comptes sont utilisés pour l'authentification et l'application des autorisations.

## 3.2. Relations entre les entités

Le modèle relationnel repose notamment sur les associations suivantes :

- une catégorie peut contenir plusieurs livres ;
- un livre peut être associé à plusieurs emprunts successifs ;
- un adhérent peut effectuer plusieurs emprunts ;
- chaque emprunt concerne un livre et un adhérent.

Les relations sont gérées par Doctrine ORM.

Les contraintes d'intégrité sont également appliquées au niveau de MariaDB lorsque cela est nécessaire.

## 3.3. Fonctionnalités développées

### Gestion des livres

L'application permet :

- d'afficher la liste des livres ;
- de rechercher et filtrer les ouvrages ;
- de consulter le détail d'un livre ;
- de créer un livre ;
- de modifier ses informations ;
- de supprimer un livre lorsque son historique le permet.

### Gestion des adhérents

Les fonctionnalités comprennent :

- affichage des adhérents ;
- recherche sur les différents champs ;
- création ;
- consultation des informations ;
- modification ;
- consultation de l'historique des emprunts ;
- affichage des statistiques de prêt ;
- suppression lorsque les contraintes métier l'autorisent.

### Gestion des catégories

L'application permet :

- de créer une catégorie ;
- de consulter la liste des catégories ;
- de modifier une catégorie ;
- de supprimer une catégorie sans livres associés.

Les doublons de noms sont refusés.

### Gestion des emprunts

Les fonctionnalités comprennent :

- création d'un emprunt ;
- consultation des emprunts en cours ;
- affichage du détail d'un emprunt ;
- enregistrement d'un retour ;
- consultation de l'historique complet.

Le service métier `EmpruntService` centralise les opérations de création et de retour.

Les opérations sensibles utilisent des transactions Doctrine et un verrouillage pessimiste afin de limiter les risques d'incohérence lors d'accès concurrents.

### Historique des emprunts

Une page dédiée permet de consulter tous les emprunts, classés du plus récent au plus ancien.

Elle affiche notamment :

- le livre concerné ;
- l'adhérent ;
- la date d'emprunt ;
- la date de retour prévue ;
- la date de retour effective ;
- le statut de l'emprunt.

Les statuts affichés sont notamment :

- En cours ;
- Terminé.

### Tableau de bord

Le tableau de bord présente les principaux indicateurs :

- nombre total de livres ;
- nombre d'adhérents ;
- nombre d'emprunts en cours ;
- nombre d'emprunts en retard.

Il affiche également les cinq derniers emprunts.

Le calcul des retards tient compte de la date de retour prévue et de la date courante.

---

# 4. Authentification et gestion des autorisations

## 4.1. Authentification

Le système de sécurité repose sur le composant Security de Symfony.

Les fonctionnalités comprennent :

- connexion par adresse électronique et mot de passe ;
- vérification des identifiants ;
- gestion de session ;
- déconnexion ;
- protection contre les accès non autorisés.

Le système utilise le mécanisme de hachage de mots de passe de Symfony.

## 4.2. Gestion des rôles

Deux niveaux principaux d'autorisation sont utilisés :

**ROLE_USER**

Ce rôle permet d'accéder aux fonctionnalités courantes de gestion de la bibliothèque.

**ROLE_ADMIN**

Ce rôle autorise notamment l'accès à la gestion des comptes utilisateurs.

L'accès à `/utilisateurs` est réservé aux administrateurs.

## 4.3. Protection des opérations

Les opérations de modification et de suppression sont protégées.

Les mesures comprennent :

- protection CSRF ;
- limitation des méthodes HTTP ;
- contrôle des autorisations ;
- validation des formulaires ;
- refus des suppressions incompatibles avec l'historique métier.

La déconnexion utilise une requête POST protégée par un jeton CSRF.

Les tests ont notamment confirmé qu'une déconnexion sans jeton valide est refusée avec une réponse HTTP 403 et que la session reste active.

Une déconnexion avec un jeton valide entraîne l'invalidation de la session.

---

# 5. Stratégie de tests et validation fonctionnelle

Une démarche de tests automatisés a été mise en place progressivement.

## 5.1. Infrastructure PHPUnit

L'environnement de test repose sur :

- PHPUnit 12.5.45 ;
- Symfony PHPUnit Bridge ;
- BrowserKit ;
- CSS Selector ;
- une base de données dédiée `symfony_test`.

La configuration utilise un environnement indépendant de celui du développement et de la production.

## 5.2. Tests unitaires des entités

Les tests ont couvert les principales entités :

| Classe | Tests | Assertions |
|---|---:|---:|
| CategorieTest | 7 | 16 |
| LivreTest | 10 | 26 |
| AdherentTest | 10 | 26 |
| EmpruntTest | 11 | 31 |
| UserTest | 10 | 22 |
| Total | 48 | 121 |

Ces tests vérifient notamment les propriétés, les validations et les comportements des entités.

## 5.3. Tests des services

Le service `EmpruntService` a fait l'objet de six tests représentant 43 assertions.

Ils vérifient les opérations métier d'emprunt et de retour.

## 5.4. Tests d'intégration

Les tests d'intégration ont notamment porté sur :

- la persistance Doctrine ;
- les relations entre les entités ;
- la persistance des emprunts ;
- les opérations du service d'emprunt.

Résultat de cette étape : 60 tests et 194 assertions cumulés.

## 5.5. Tests fonctionnels HTTP

Les contrôleurs ont été testés à travers des requêtes HTTP simulées.

Les tests couvrent notamment :

- accès aux pages ;
- authentification ;
- autorisations ;
- création ;
- modification ;
- suppression ;
- recherche ;
- validation des formulaires ;
- protection CSRF ;
- consultation des historiques ;
- affichage des statistiques.

Les tests fonctionnels ont notamment vérifié les contrôleurs Livre, Adherent, Categorie, Emprunt et Home.

## 5.6. Résultat final PHPUnit

La suite complète a été exécutée avec succès :

**102 tests et 652 assertions.**

Résultat :

`OK (102 tests, 652 assertions)`

Une correction a été apportée à un sélecteur de test du contrôleur des emprunts, devenu trop générique après l'introduction du formulaire de déconnexion dans la barre de navigation.

Le test a ensuite été corrigé et l'ensemble de la suite a réussi.

---

# 6. Contrôles de qualité Symfony et Doctrine

Plusieurs contrôles complémentaires ont été effectués.

## 6.1. Validation du schéma Doctrine

La commande :

`doctrine:schema:validate`

a confirmé :

- Mapping [OK] ;
- Database [OK].

Le schéma de la base est conforme aux mappings des entités.

## 6.2. Migrations

Deux migrations Doctrine sont présentes.

La dernière version exécutée est :

`DoctrineMigrations\Version20261128174059`

Les trois bases principales disposent de leurs deux migrations.

La commande `doctrine:migrations:up-to-date` a confirmé :

`Up-to-date! No migrations to execute.`

## 6.3. Routes

L'inventaire des routes Symfony a permis de vérifier 26 routes.

Les routes des différents contrôleurs sont enregistrées avec leurs méthodes HTTP attendues.

## 6.4. Dépréciations

Les contrôles ont confirmé :

- aucune dépréciation Symfony dans les journaux contrôlés ;
- aucune dépréciation PHPUnit ;
- aucune erreur de validation du conteneur de services en production.

## 6.5. Composer

Les contrôles ont confirmé :

- `composer.json` valide ;
- métadonnées du projet cohérentes ;
- dépendances installées ;
- aucun avis de vulnérabilité retourné par `composer audit`.

---

# 7. Configuration de la production locale

## 7.1. Base de données dédiée

Une base distincte a été créée pour la production locale :

`symfony_prod`

Un utilisateur MariaDB dédié :

`symfony_prod`

dispose des privilèges nécessaires sur cette base.

Les identifiants sont conservés dans le fichier de configuration local de production.

La connexion a été vérifiée depuis Symfony.

## 7.2. Configuration du service web-prod

Un second service Docker a été ajouté pour séparer la production locale du développement.

L'application est accessible sur :

`http://localhost:3002`

Les contrôles ont confirmé :

- environnement `prod` ;
- mode debug désactivé ;
- cache de production ;
- serveur Apache opérationnel ;
- accès à la page de connexion ;
- redirection vers la connexion pour un utilisateur non authentifié.

## 7.3. Configuration Apache

Le serveur Apache a été configuré avec :

- `ServerName localhost` ;
- réduction des informations exposées ;
- désactivation de la signature détaillée ;
- `ServerTokens Prod` ;
- désactivation de l'exposition de la version PHP.

L'en-tête HTTP a finalement été réduit à :

`Server: Apache`

L'en-tête `X-Powered-By` est absent.

## 7.4. Journalisation Monolog

Le bundle Monolog a été installé.

La configuration de production utilise des journaux JSON envoyés vers `stderr`, ce qui facilite leur consultation depuis Docker.

Le service de journalisation Symfony a été vérifié.

Les erreurs de commande ont permis de confirmer le fonctionnement du formatter JSON.

---

# 8. Renforcement de la sécurité HTTP

## 8.1. En-têtes HTTP

Les en-têtes suivants ont été configurés dans le VirtualHost Apache :

| En-tête | Valeur |
|---|---|
| X-Content-Type-Options | nosniff |
| X-Frame-Options | SAMEORIGIN |
| Referrer-Policy | strict-origin-when-cross-origin |
| Permissions-Policy | camera=(), microphone=(), geolocation=() |

Les vérifications ont été effectuées sur une réponse HTTP 200 et une réponse HTTP 404.

## 8.2. Content Security Policy

Une politique CSP a d'abord été testée en mode Report-Only.

Les tests ont mis en évidence la présence d'attributs JavaScript inline dans les templates.

Ces attributs ont été remplacés par un mécanisme externe.

Le fichier :

`public/js/app.js`

centralise désormais les confirmations de formulaires.

Le mécanisme utilise un attribut `data-confirm`.

Les styles inline ont également été supprimés au profit d'une classe CSS externe.

Après correction, la politique CSP a été activée en mode effectif.

Les principales directives sont :

- `default-src 'self'` ;
- `script-src 'self' https://cdn.jsdelivr.net` ;
- `script-src-attr 'none'` ;
- `style-src 'self' https://cdn.jsdelivr.net` ;
- `style-src-attr 'none'` ;
- `font-src 'self' https://cdn.jsdelivr.net` ;
- `img-src 'self' data:` ;
- `connect-src 'none'` ;
- `base-uri 'self'` ;
- `form-action 'self'` ;
- `frame-ancestors 'self'`.

Les pages de l'application ont ensuite été contrôlées dans Firefox et leur fonctionnement a été confirmé.

La directive `connect-src 'none'` est volontairement restrictive pour le périmètre actuel. Si des fonctionnalités AJAX, Fetch ou Symfony UX sont ajoutées, cette directive devra être réévaluée.

## 8.3. Protection des fichiers sensibles

Les contrôles HTTP ont confirmé que les ressources suivantes ne sont pas accessibles directement :

- `.env` ;
- `.env.prod.local` ;
- `composer.json` ;
- `composer.lock` ;
- fichiers de configuration sensibles ;
- journaux de production.

Les requêtes correspondantes ont retourné HTTP 404.

## 8.4. Cookies et sessions

La configuration Symfony utilise notamment :

- `HttpOnly` ;
- `SameSite=Lax` ;
- `cookie_secure: auto`.

Le cookie Secure n'est pas activé sur l'environnement local HTTP.

Il devra être imposé dans le cadre d'un déploiement HTTPS.

HSTS n'a pas été activé, ce qui est cohérent avec l'utilisation actuelle de localhost en HTTP.

---

# 9. Sauvegarde et restauration

La sauvegarde a constitué une phase importante de la clôture du projet.

## 9.1. Inventaire des bases

Trois bases applicatives principales ont été identifiées :

- `symfony` ;
- `symfony_prod` ;
- `symfony_test`.

Le volume Docker utilisé est :

`projet_symfony_database_data`

## 9.2. Sauvegarde SQL

Une sauvegarde MariaDB a été réalisée avec les options :

- `--single-transaction` ;
- `--routines` ;
- `--triggers` ;
- `--events` ;
- `--hex-blob`.

Le fichier produit est :

`mariadb-2026-11-29.sql`

Le dump contient les trois bases et 18 tables.

L'empreinte SHA-256 initiale a été enregistrée.

## 9.3. Test de restauration

Une restauration a été réalisée dans trois bases temporaires :

- `symfony_restore` ;
- `symfony_prod_restore` ;
- `symfony_test_restore`.

Les comparaisons ont confirmé l'identité des nombres de lignes des tables entre les bases originales et les bases restaurées.

Les versions de migration ont également été comparées.

Un compte temporaire limité à la lecture a permis de vérifier la connexion à la base restaurée.

Ce compte a ensuite été supprimé.

Cette opération constitue une vérification concrète de la capacité de restauration de la sauvegarde SQL.

## 9.4. Sauvegarde des fichiers applicatifs

Une archive des fichiers nécessaires à la reconstruction de l'application a été créée.

Elle comprend notamment :

- code applicatif ;
- templates ;
- configuration ;
- migrations ;
- tests ;
- fichiers Docker ;
- fichiers Composer ;
- fichiers d'environnement ;
- documentation et scripts du projet.

Les répertoires `vendor`, `var`, `.git` et les sauvegardes elles-mêmes ont été exclus.

L'exclusion de `app/var` devra être réévaluée si des documents métier sont ultérieurement stockés dans ce répertoire.

## 9.5. Chiffrement GPG

Les sauvegardes sont chiffrées avec GPG en AES-256.

Deux fichiers chiffrés sont produits :

- `mariadb-2026-11-29.sql.gpg` ;
- `fichiers-application-2026-11-29.tar.gz.gpg`.

Le déchiffrement de contrôle a été exécuté avec une sortie dirigée vers `/dev/null`.

Aucune donnée déchiffrée n'a été écrite sur la clé USB.

## 9.6. Copie USB

Une clé USB de 58,6 Go, formatée en FAT32, a été utilisée.

Les deux fichiers chiffrés ont été copiés sur la clé.

Les empreintes SHA-256 locales et USB ont été comparées.

Les résultats ont confirmé l'identité des copies.

Le démontage du périphérique a ensuite été réalisé proprement.

---

# 10. Automatisation des sauvegardes

Un script Bash nommé :

`sauvegarde_chiffree_symfony.sh`

a été créé pour automatiser la procédure.

Il réalise les opérations suivantes :

1. vérification de l'environnement ;
2. vérification de la présence de la clé USB ;
3. export des bases MariaDB ;
4. création de l'archive applicative ;
5. chiffrement GPG AES-256 ;
6. vérification du déchiffrement ;
7. copie sur la clé USB ;
8. génération des empreintes SHA-256 ;
9. vérification des copies ;
10. conservation des fichiers chiffrés localement.

Le script ne copie pas les fichiers en clair sur la clé USB.

Il ne supprime pas les sauvegardes existantes.

La première exécution a été réalisée avec succès le 29 novembre 2026 à 18 h 36.

Le résultat a confirmé :

`SUCCÈS : sauvegarde chiffrée terminée.`

---

# 11. Chronologie synthétique du projet

Les conversations du projet ont été nommées successivement « Créer application Symfony », avec une numérotation croissante.

La chronologie technique reconstituée est la suivante.

| Période | Travaux réalisés |
|---|---|
| 28 novembre 2026 | Mise en place de l'environnement Docker et du socle Symfony |
| 28 novembre 2026 | Configuration PHP, Apache et MariaDB |
| 28 novembre 2026 | Mise en place du modèle de données et des fonctionnalités métier |
| 28 novembre 2026 | Développement des contrôleurs, formulaires et templates |
| 28 novembre 2026 | Authentification et gestion des rôles |
| 28-29 novembre 2026 | Mise en place des tests unitaires et d'intégration |
| 29 novembre 2026 | Tests fonctionnels HTTP et validation des contrôleurs |
| 29 novembre 2026 | Contrôles de qualité Symfony, Doctrine et Composer |
| 29 novembre 2026 | Configuration de la production locale sur le port 3002 |
| 29 novembre 2026 | Renforcement de la sécurité HTTP et CSP |
| 29 novembre 2026 | Tests de sécurité et validation de la déconnexion CSRF |
| 29 novembre 2026 | Sauvegarde SQL et restauration sur bases temporaires |
| 29 novembre 2026 | Archivage des fichiers applicatifs |
| 29 novembre 2026 | Chiffrement GPG et copie USB |
| 29 novembre 2026 | Création et exécution du script automatisé de sauvegarde |
| 30 novembre 2026 | Création de la documentation README.md |
| 30 novembre 2026 | Création de la documentation MEMOIRETECHNIQUE.md |
| 30 novembre 2026 | Création de la documentation DIAGRAMME.md |

Cette chronologie synthétise les grandes phases identifiables. Elle ne prétend pas restituer le contenu exact de chaque conversation intermédiaire.

---

# 12. Points restant à prévoir

La clôture concerne le périmètre local validé.

Certains sujets pourront faire l'objet d'une évolution ultérieure.

## 12.1. Déploiement externe

Aucun déploiement sur un serveur Internet distant n'a été réalisé.

L'environnement `web-prod` constitue une production locale de validation.

## 12.2. HTTPS

Un déploiement externe devra intégrer :

- certificat TLS ;
- redirection HTTP vers HTTPS ;
- cookies Secure ;
- HSTS après validation du fonctionnement HTTPS.

## 12.3. Évolution Symfony

Le projet utilise Symfony 8.1.13.

La maintenance de cette version étant prévue jusqu'en janvier 2027, une mise à niveau devra être planifiée avant sa fin de maintenance.

## 12.4. Sauvegarde des documents métier

Le répertoire `app/var` est exclu de l'archive actuelle.

Si des documents ou fichiers métier y sont stockés, une sauvegarde spécifique devra être intégrée.

## 12.5. Politique de conservation

Le script automatise la création des sauvegardes, mais ne met pas en œuvre une politique de rotation ou de suppression automatique.

Une stratégie de conservation devra être définie si les sauvegardes deviennent quotidiennes ou hebdomadaires.

---

# 13. Conclusion générale

Le projet a permis de concevoir, développer et sécuriser une application web de gestion de bibliothèque reposant sur Symfony, PHP, Docker et MariaDB.

Les fonctionnalités métier principales ont été développées et testées.

L'authentification, les autorisations et les protections des opérations sensibles ont été mises en place.

Une démarche de qualité logicielle a été menée à travers les tests unitaires, les tests d'intégration, les tests fonctionnels HTTP et les contrôles de configuration.

La production locale a été isolée de l'environnement de développement et renforcée par plusieurs mesures de sécurité.

Enfin, une stratégie de sauvegarde a été mise en œuvre, comprenant :

- export des bases ;
- archivage applicatif ;
- restauration sur bases temporaires ;
- chiffrement AES-256 ;
- copie sur support USB ;
- vérification des empreintes ;
- automatisation par script Bash.

Le bilan final des tests est de **102 tests réussis et 652 assertions**.

Les opérations de sauvegarde et de restauration ont également été contrôlées.

En conséquence, le projet peut être considéré comme clôturé pour son périmètre fonctionnel et technique local.

**Décision de clôture :**

**PROJET_SYMFONY — CLÔTURÉ POUR LE PÉRIMÈTRE LOCAL**

**Date : 29 novembre 2026**

Un éventuel déploiement sur un serveur externe, la mise en place du HTTPS et les futures évolutions fonctionnelles constitueront des travaux complémentaires distincts.

---
<div align="center">
  <sub>© 2026–2027 — Michael Lienhart | <a href="https://lienhartm.github.io/lm/">WebSite LM</a></sub>
</div>
