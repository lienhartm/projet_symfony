# Diagramme du projet_symfony

## 1. Architecture générale

| N° | Diagramme | Contenu |
|---|---|---|
| 1 | [Architecture globale](#1-diagramme-architecture-globale---vue-densemble-de-lapplication) | Vue d'ensemble de l'application |
| 2 | [Architecture Docker](#2-diagramme-architecture-docker---conteneurs-services-et-communications) | Conteneurs, services et communications |
| 3 | [Architecture applicative Symfony](#3-diagramme-architecture-applicative-symfony---controllers-services-entities-repositories-forms-templates) | Controllers, Services, Entities, Repositories, Forms, Templates |
| 4 | [Architecture des environnements](#4-diagramme-architecture-des-environnements---développement-production-locale-et-tests) | Développement, production locale et tests |
| 5 | [Architecture réseau](#5-architecture-réseau---ports-connexions-et-flux-entre-conteneurs) | Ports, connexions et flux entre conteneurs |

---

### 1. Diagramme Architecture globale - Vue d'ensemble de l'application

Il représente les principaux composants du projet, leurs interactions et les trois bases de données utilisées selon l'environnement.
Ce diagramme constitue la vue générale du système. Les diagrammes suivants pourront détailler séparément l'architecture interne Symfony, le modèle de données, les processus métier, la sécurité et l'infrastructure.

```mermaid

flowchart TB
    %% Utilisateur
    U["👤 Utilisateur"]
    NAV["Navigateur web"]

    U --> NAV

    %% Accès HTTP
    subgraph ACCES["Points d'accès locaux"]
        DEV_URL["http://localhost:3000<br/>Environnement développement"]
        PMA_URL["http://localhost:3001<br/>phpMyAdmin"]
        PROD_URL["http://localhost:3002<br/>Environnement production local"]
    end

    NAV --> DEV_URL
    NAV --> PMA_URL
    NAV --> PROD_URL

    %% Infrastructure Docker
    subgraph DOCKER["Infrastructure Docker Compose"]
        
        subgraph DEV["Conteneur web — Développement"]
            DEV_APACHE["Apache"]
            DEV_PHP["PHP 8.5"]
            DEV_SYMFONY["Symfony 8.1<br/>APP_ENV=dev"]
            DEV_APACHE --> DEV_PHP --> DEV_SYMFONY
        end

        subgraph PROD["Conteneur web-prod — Production locale"]
            PROD_APACHE["Apache"]
            PROD_PHP["PHP 8.5"]
            PROD_SYMFONY["Symfony 8.1<br/>APP_ENV=prod<br/>APP_DEBUG=0"]
            PROD_APACHE --> PROD_PHP --> PROD_SYMFONY
        end

        subgraph ADMIN["Conteneur phpMyAdmin"]
            PMA["Interface d'administration<br/>des bases de données"]
        end

        subgraph DATABASE["Conteneur database"]
            MARIA[("MariaDB 11.8")]

            DB_DEV[("symfony<br/>Base développement")]
            DB_PROD[("symfony_prod<br/>Base production locale")]
            DB_TEST[("symfony_test<br/>Base de tests")]

            MARIA --- DB_DEV
            MARIA --- DB_PROD
            MARIA --- DB_TEST
        end

        VOLUME[("Volume Docker<br/>database_data<br/>/var/lib/mysql")]
        MARIA --- VOLUME

        DEV_SYMFONY --> DB_DEV
        PROD_SYMFONY --> DB_PROD
        PMA --> MARIA
    end

    %% Routage
    DEV_URL --> DEV_APACHE
    PROD_URL --> PROD_APACHE
    PMA_URL --> PMA

    %% Code partagé
    SOURCE["Code source Symfony<br/>./app"]
    SOURCE -.-> DEV_SYMFONY
    SOURCE -.-> PROD_SYMFONY

    %% Tests
    TESTS["PHPUnit<br/>102 tests — 652 assertions"]
    TESTS --> DB_TEST

    %% Styles
    classDef user fill:#e8f0fe,stroke:#1a73e8,color:#174ea6
    classDef app fill:#e6f4ea,stroke:#188038,color:#137333
    classDef database fill:#fef7e0,stroke:#f9ab00,color:#8a5700
    classDef infra fill:#f3e8fd,stroke:#9334e6,color:#681da8

    class U,NAV user
    class DEV_SYMFONY,PROD_SYMFONY app
    class MARIA,DB_DEV,DB_PROD,DB_TEST database
    class SOURCE,TESTS,VOLUME infra

```

#### Lecture du diagramme

| Composant | Fonction |
|---|---|
| Navigateur | Interface d'accès à l'application |
| `web` – port 3000 | Exécution Symfony en développement |
| `web-prod` – port 3002 | Exécution Symfony en mode production local |
| phpMyAdmin – port 3001 | Administration des bases MariaDB |
| MariaDB | Système de gestion des bases de données |
| `symfony` | Données de développement |
| `symfony_prod` | Données de production locale |
| `symfony_test` | Données utilisées par PHPUnit |
| `database_data` | Persistance des données MariaDB |
| `./app` | Code source partagé entre les deux conteneurs Symfony |

### 2. Diagramme Architecture Docker - Conteneurs, services et communications

Il détaille l'organisation de ton environnement Docker Compose, les ports exposés, les communications internes et les volumes utilisés.

**Remarque :** ce diagramme représente l'architecture connue du projet. Les communications exactes et les ports publiés restent à confronter au contenu de docker-compose.yaml si celui-ci évolue.

```mermaid
flowchart TB
    CLIENT["👤 Navigateur web / Utilisateur"]

    subgraph HOST["Hôte Ubuntu — Docker Engine"]
        
        subgraph COMPOSE["Docker Compose — Projet Symfony"]
            
            subgraph WEB["Service web — Développement"]
                W_APACHE["Apache HTTP Server"]
                W_PHP["PHP 8.5"]
                W_SYMFONY["Symfony 8.1<br/>APP_ENV=dev"]
                W_APACHE --> W_PHP --> W_SYMFONY
            end

            subgraph WEBPROD["Service web-prod — Production locale"]
                P_APACHE["Apache HTTP Server"]
                P_PHP["PHP 8.5"]
                P_SYMFONY["Symfony 8.1<br/>APP_ENV=prod<br/>APP_DEBUG=0"]
                P_APACHE --> P_PHP --> P_SYMFONY
            end

            subgraph PMA["Service phpMyAdmin"]
                PHPMYADMIN["Interface phpMyAdmin"]
            end

            subgraph DB["Service database"]
                MARIADB[("MariaDB 11.8")]

                DB1[("symfony")]
                DB2[("symfony_prod")]
                DB3[("symfony_test")]

                MARIADB --- DB1
                MARIADB --- DB2
                MARIADB --- DB3
            end

            VOL[("Volume Docker<br/>database_data")]
            
            MARIADB --- VOL

            W_SYMFONY -->|"Réseau Docker<br/>Port MariaDB 3306"| DB
            P_SYMFONY -->|"Réseau Docker<br/>Port MariaDB 3306"| DB
            PHPMYADMIN -->|"Réseau Docker<br/>Port MariaDB 3306"| DB

            CODE["Répertoire partagé<br/>./app:/var/www/html"]

            CODE -.-> W_SYMFONY
            CODE -.-> P_SYMFONY
        end

        PORTS["Ports publiés sur l'hôte"]
    end

    CLIENT -->|"HTTP : 3000"| WEB
    CLIENT -->|"HTTP : 3002"| WEBPROD
    CLIENT -->|"HTTP : 3001"| PMA

    PORTS --- WEB
    PORTS --- WEBPROD
    PORTS --- PMA

    classDef web fill:#e6f4ea,stroke:#188038,color:#137333
    classDef db fill:#fef7e0,stroke:#f9ab00,color:#8a5700
    classDef infra fill:#f3e8fd,stroke:#9334e6,color:#681da8
    classDef client fill:#e8f0fe,stroke:#1a73e8,color:#174ea6

    class W_APACHE,W_PHP,W_SYMFONY,P_APACHE,P_PHP,P_SYMFONY web
    class MARIADB,DB1,DB2,DB3 db
    class VOL,CODE,PORTS infra
    class CLIENT client
```

#### Communications entre les services

| Origine | Destination | Communication | Fonction |
|---|---|---|---|
| Navigateur | `web` | HTTP `localhost:3000` | Application en développement |
| Navigateur | `web-prod` | HTTP `localhost:3002` | Application en production locale |
| Navigateur | `phpMyAdmin` | HTTP `localhost:3001` | Administration MariaDB |
| `web` | `database` | TCP `3306` | Accès à `symfony` |
| `web-prod` | `database` | TCP `3306` | Accès à `symfony_prod` |
| `phpMyAdmin` | `database` | TCP `3306` | Administration des bases |

#### Volumes et persistence

| Élément | Montage | Utilité |
|---|---|---|
| Code source | `./app:/var/www/html` | Partage du code entre les deux conteneurs Symfony |
| `database_data` | `/var/lib/mysql` | Conservation des données MariaDB |
| `app/var` | Répertoire Symfony | Cache, logs et fichiers temporaires |

#### Points importants

- Les conteneurs Symfony communiquent avec MariaDB via le nom du service Docker `database`, et non via `localhost`.
- Le port MariaDB `3306` est utilisé pour les communications internes.
- Les ports HTTP `3000`, `3001` et `3002` permettent l'accès depuis l'hôte.
- Les environnements développement et production locale utilisent deux bases distinctes.
- Le volume `database_data` assure la persistance des données lorsque les conteneurs sont recréés.
- Le code source `./app` est partagé entre `web` et `web-prod`.

### 3. Diagramme Architecture applicative Symfony - Controllers, Services, Entities, Repositories, Forms, Templates

Il représente l'organisation fonctionnelle de ton application de gestion de bibliothèque et les interactions entre les différentes couches Symfony.

**Précision architecturale :** `EmpruntService` centralise les opérations transactionnelles sur les emprunts. Les autres contrôleurs utilisent directement les repositories et les mécanismes Doctrine pour leurs opérations CRUD. Le diagramme distingue donc volontairement la couche métier de la couche de persistance.

```mermaid
flowchart TB

    USER["👤 Utilisateur"]
    BROWSER["Navigateur web"]

    USER --> BROWSER

    subgraph PRESENTATION["Couche présentation"]
        TEMPLATES["Templates Twig<br/><br/>
        base.html.twig<br/>
        home/<br/>
        livre/<br/>
        adherent/<br/>
        categorie/<br/>
        emprunt/<br/>
        utilisateur/<br/>
        security/"]

        FORMS["Formulaires Symfony<br/><br/>
        LivreType<br/>
        AdherentType<br/>
        CategorieType<br/>
        EmpruntType<br/>
        UserType"]
    end

    subgraph CONTROLLERS["Couche contrôle — Controllers"]
        HOME["HomeController"]
        LIVRE_C["LivreController"]
        ADHERENT_C["AdherentController"]
        CATEGORIE_C["CategorieController"]
        EMPRUNT_C["EmpruntController"]
        USER_C["UserController"]
        SECURITY_C["SecurityController"]
    end

    subgraph BUSINESS["Couche métier"]
        SERVICE["EmpruntService<br/><br/>
        Création d'un emprunt<br/>
        Vérification disponibilité<br/>
        Gestion transactionnelle<br/>
        Verrouillage pessimiste<br/>
        Retour d'un livre"]
    end

    subgraph PERSISTENCE["Couche persistance — Doctrine ORM"]
        REPOSITORIES["Repositories<br/><br/>
        LivreRepository<br/>
        AdherentRepository<br/>
        CategorieRepository<br/>
        EmpruntRepository<br/>
        UserRepository"]

        ENTITIES["Entities<br/><br/>
        Livre<br/>
        Adherent<br/>
        Categorie<br/>
        Emprunt<br/>
        User"]
    end

    subgraph DATABASE["Couche données"]
        DB[("MariaDB<br/><br/>
        symfony<br/>
        symfony_prod<br/>
        symfony_test")]
    end

    BROWSER --> CONTROLLERS

    CONTROLLERS --> TEMPLATES
    CONTROLLERS --> FORMS

    FORMS --> ENTITIES

    HOME --> REPOSITORIES
    LIVRE_C --> REPOSITORIES
    ADHERENT_C --> REPOSITORIES
    CATEGORIE_C --> REPOSITORIES
    EMPRUNT_C --> SERVICE
    USER_C --> REPOSITORIES
    SECURITY_C --> ENTITIES

    SERVICE --> REPOSITORIES
    SERVICE --> ENTITIES

    REPOSITORIES --> ENTITIES
    ENTITIES --> DB

    TEMPLATES -->|"HTML rendu"| BROWSER

    classDef presentation fill:#e8f0fe,stroke:#1a73e8,color:#174ea6
    classDef controller fill:#e6f4ea,stroke:#188038,color:#137333
    classDef service fill:#fce8e6,stroke:#d93025,color:#a50e0e
    classDef persistence fill:#fef7e0,stroke:#f9ab00,color:#8a5700
    classDef database fill:#f3e8fd,stroke:#9334e6,color:#681da8

    class TEMPLATES,FORMS presentation
    class HOME,LIVRE_C,ADHERENT_C,CATEGORIE_C,EMPRUNT_C,USER_C,SECURITY_C controller
    class SERVICE service
    class REPOSITORIES,ENTITIES persistence
    class DB database
```

#### Rôle des différentes couches

| Couche | Composants | Responsabilité |
|---|---|---|
| Présentation | Templates Twig | Affichage des pages HTML et des données |
| Présentation | Forms | Construction, validation et traitement des formulaires |
| Contrôle | Controllers | Réception des requêtes HTTP et orchestration des opérations |
| Métier | `EmpruntService` | Application des règles de création et de retour des emprunts |
| Persistance | Repositories | Requêtes et récupération des données |
| Persistance | Entities | Représentation des objets métier et relations Doctrine |
| Données | MariaDB | Stockage persistant des informations |

#### Relations entre les composants

1. **Controllers et Forms**

Les contrôleurs construisent les formulaires Symfony, traitent les soumissions et déclenchent les opérations correspondantes.

2. **Controllers et Services**

`EmpruntController` délègue la création et le retour des livres à `EmpruntService`, afin de centraliser les règles métier et la gestion transactionnelle.

3. **Services et Repositories**

`EmpruntService` utilise les repositories pour récupérer les livres et emprunts concernés, notamment pour vérifier la disponibilité d'un livre.

4. **Repositories et Entities**

Les repositories manipulent les entités Doctrine et exécutent les requêtes nécessaires aux opérations de l'application.

5. **Controllers et Templates**

Les contrôleurs transmettent les données aux templates Twig, qui produisent les pages HTML retournées au navigateur.

### 4. Diagramme Architecture des environnements - Développement, production locale et tests

Il montre la séparation des trois environnements, leurs configurations Symfony, leurs bases de données respectives et les mécanismes de validation.

**Périmètre :** cette architecture décrit trois environnements locaux. La production locale ne constitue pas un déploiement sur un serveur externe accessible sur Internet.

```mermaid
flowchart TB

    SOURCE["Code source partagé<br/>./app"]

    subgraph ENVIRONNEMENTS["Environnements du projet Symfony"]

        subgraph DEV["1. DÉVELOPPEMENT"]
            DEV_URL["http://localhost:3000"]
            DEV_DOCKER["Conteneur Docker : web"]
            DEV_APACHE["Apache + PHP 8.5"]
            DEV_SYMFONY["Symfony 8.1<br/>APP_ENV=dev<br/>APP_DEBUG=1"]
            DEV_DB[("MariaDB<br/>Base : symfony")]

            DEV_URL --> DEV_DOCKER
            DEV_DOCKER --> DEV_APACHE
            DEV_APACHE --> DEV_SYMFONY
            DEV_SYMFONY --> DEV_DB
        end

        subgraph PROD["2. PRODUCTION LOCALE"]
            PROD_URL["http://localhost:3002"]
            PROD_DOCKER["Conteneur Docker : web-prod"]
            PROD_APACHE["Apache + PHP 8.5"]
            PROD_SYMFONY["Symfony 8.1<br/>APP_ENV=prod<br/>APP_DEBUG=0"]
            PROD_CACHE["Cache de production"]
            PROD_SECRET["APP_SECRET<br/>.env.prod.local"]
            PROD_DB[("MariaDB<br/>Base : symfony_prod")]

            PROD_URL --> PROD_DOCKER
            PROD_DOCKER --> PROD_APACHE
            PROD_APACHE --> PROD_SYMFONY
            PROD_SYMFONY --> PROD_CACHE
            PROD_SYMFONY --> PROD_SECRET
            PROD_SYMFONY --> PROD_DB
        end

        subgraph TEST["3. TESTS"]
            TEST_CMD["Commande PHPUnit"]
            TEST_CONFIG["Configuration de test<br/>APP_ENV=test"]
            TEST_RUNNER["PHPUnit 12.5"]
            TEST_DB[("MariaDB<br/>Base : symfony_test")]

            TEST_CMD --> TEST_CONFIG
            TEST_CONFIG --> TEST_RUNNER
            TEST_RUNNER --> TEST_DB
        end
    end

    SOURCE -.-> DEV_SYMFONY
    SOURCE -.-> PROD_SYMFONY
    SOURCE -.-> TEST_RUNNER

    RESULT["Résultat de validation<br/>102 tests — 652 assertions"]
    TEST_RUNNER --> RESULT

    classDef dev fill:#e8f0fe,stroke:#1a73e8,color:#174ea6
    classDef prod fill:#e6f4ea,stroke:#188038,color:#137333
    classDef test fill:#fef7e0,stroke:#f9ab00,color:#8a5700
    classDef data fill:#f3e8fd,stroke:#9334e6,color:#681da8

    class DEV_URL,DEV_DOCKER,DEV_APACHE,DEV_SYMFONY dev
    class PROD_URL,PROD_DOCKER,PROD_APACHE,PROD_SYMFONY,PROD_CACHE,PROD_SECRET prod
    class TEST_CMD,TEST_CONFIG,TEST_RUNNER,RESULT test
    class DEV_DB,PROD_DB,TEST_DB data
```

#### Comparaison des environnements

| Caractéristique | Développement | Production locale | Tests |
|---|---|---|---|
| Conteneur | `web` | `web-prod` | Exécution PHPUnit |
| URL | `localhost:3000` | `localhost:3002` | Aucune |
| `APP_ENV` | `dev` | `prod` | `test` |
| `APP_DEBUG` | Activé | Désactivé | Selon configuration |
| Base de données | `symfony` | `symfony_prod` | `symfony_test` |
| Cache | Développement | Cache optimisé | Environnement de test |
| Objectif | Développement fonctionnel | Validation en conditions de production locale | Vérification automatisée |

#### Séparation des environnements

1. Développement

- Permet de développer et modifier l'application.
- Utilise le conteneur `web`.
- Utilise la base `symfony`.
- Permet le diagnostic et le débogage.

2. Production locale

- Reproduit le fonctionnement d'une application en mode production.
- Utilise le conteneur `web-prod`.
- Utilise la base indépendante `symfony_prod`.
- Désactive le mode debug.
- Utilise un `APP_SECRET` dédié.
- Utilise le cache de production.

3. Tests

- Utilise PHPUnit 12.5.
- Travaille sur la base indépendante `symfony_test`.
- Vérifie les entités, services, contrôleurs et interactions avec la base de données.
- Résultat final connu : **102 tests et 652 assertions réussis**.

#### Règles d'isolation

```mermaid
flowchart LR
    DEV[("symfony")]
    PROD[("symfony_prod")]
    TEST[("symfony_test")]

    DEV -.-|"Aucune base partagée"| PROD
    PROD -.-|"Aucune base partagée"| TEST
    TEST -.-|"Aucune base partagée"| DEV

    NOTE["Trois bases distinctes<br/>dans le même service MariaDB"]

    DEV --- NOTE
    PROD --- NOTE
    TEST --- NOTE
```

**Principe important :** les trois environnements peuvent utiliser le même code source, mais ils ne doivent pas partager leurs données métier. Les opérations de développement et les tests ne doivent pas modifier les données de production locale.

### 5. Architecture réseau - Ports, connexions et flux entre conteneurs

Il détaille les communications entre le poste Ubuntu, les services Docker Compose et MariaDB, en distinguant les ports accessibles depuis l'hôte des ports utilisés sur le réseau Docker interne.

**Attention :** ce diagramme décrit les flux attendus. Il ne constitue pas un relevé de configuration réseau effective. Pour documenter précisément les interfaces d'écoute, les publications de ports et les réseaux Docker, il faudra confronter le schéma à la sortie de `docker compose config`.

```mermaid
flowchart TB

    CLIENT["👤 Poste utilisateur<br/>Ubuntu — Navigateur web"]

    subgraph HOST["HÔTE UBUNTU"]
        HOST_PORTS["Ports publiés"]

        subgraph DOCKER["Réseau Docker Compose"]
            
            subgraph WEB["Service web"]
                APACHE_DEV["Apache<br/>Port conteneur 80"]
                PHP_DEV["PHP 8.5"]
                SYMFONY_DEV["Symfony<br/>APP_ENV=dev"]
                APACHE_DEV --> PHP_DEV --> SYMFONY_DEV
            end

            subgraph WEBPROD["Service web-prod"]
                APACHE_PROD["Apache<br/>Port conteneur 80"]
                PHP_PROD["PHP 8.5"]
                SYMFONY_PROD["Symfony<br/>APP_ENV=prod"]
                APACHE_PROD --> PHP_PROD --> SYMFONY_PROD
            end

            subgraph PHPMYADMIN["Service phpMyAdmin"]
                PMA["phpMyAdmin<br/>Port conteneur 80"]
            end

            subgraph DATABASE["Service database"]
                MARIADB[("MariaDB<br/>Port TCP 3306")]

                DB_DEV[("symfony")]
                DB_PROD[("symfony_prod")]
                DB_TEST[("symfony_test")]

                MARIADB --- DB_DEV
                MARIADB --- DB_PROD
                MARIADB --- DB_TEST
            end

            VOLUME[("Volume persistant<br/>database_data")]
            MARIADB --- VOLUME

            SYMFONY_DEV -->|"TCP 3306<br/>database:3306"| MARIADB
            SYMFONY_PROD -->|"TCP 3306<br/>database:3306"| MARIADB
            PMA -->|"TCP 3306<br/>database:3306"| MARIADB
        end

        HOST_PORTS -->|"3000 → 80"| APACHE_DEV
        HOST_PORTS -->|"3002 → 80"| APACHE_PROD
        HOST_PORTS -->|"3001 → 80"| PMA
    end

    CLIENT -->|"HTTP :3000"| HOST_PORTS
    CLIENT -->|"HTTP :3002"| HOST_PORTS
    CLIENT -->|"HTTP :3001"| HOST_PORTS

    classDef host fill:#e8f0fe,stroke:#1a73e8,color:#174ea6
    classDef web fill:#e6f4ea,stroke:#188038,color:#137333
    classDef database fill:#fef7e0,stroke:#f9ab00,color:#8a5700
    classDef volume fill:#f3e8fd,stroke:#9334e6,color:#681da8

    class CLIENT,HOST_PORTS host
    class APACHE_DEV,PHP_DEV,SYMFONY_DEV,APACHE_PROD,PHP_PROD,SYMFONY_PROD,PMA web
    class MARIADB,DB_DEV,DB_PROD,DB_TEST database
    class VOLUME volume
```

#### 1. Ports et points d'accès

| Service | Port hôte | Port conteneur | Protocole | Destination |
|---|---:|---:|---|---|
| `web` | 3000 | 80 | HTTP | Symfony développement |
| `phpMyAdmin` | 3001 | 80 | HTTP | Interface d'administration |
| `web-prod` | 3002 | 80 | HTTP | Symfony production locale |
| `database` | Non exposé dans le schéma | 3306 | TCP | MariaDB |

Les correspondances HTTP indiquées correspondent à l'architecture décrite précédemment. Il faut vérifier les valeurs exactes dans docker-compose.yaml si les publications de ports ont été modifiées.

#### 2. Flux réseau

| Source | Destination | Port cible | Usage |
|---|---|---:|---|
| Navigateur Ubuntu | `web` | 3000 | Application de développement |
| Navigateur Ubuntu | `web-prod` | 3002 | Application de production locale |
| Navigateur Ubuntu | `phpMyAdmin` | 3001 | Administration des données |
| `web` | `database` | 3306 | Accès à la base `symfony` |
| `web-prod` | `database` | 3306 | Accès à la base `symfony_prod` |
| `phpMyAdmin` | `database` | 3306 | Gestion des bases MariaDB |

#### 3. Fonctionnement du réseau Docker

Les services communiquent entre eux en utilisant le DNS interne Docker Compose.

Par exemple, la connexion à MariaDB depuis Symfony utilise :

`DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@database:3306/symfony"`

Les points importants :

- `database` est le nom DNS du service Docker.
- `3306` est le port TCP interne de MariaDB.
- `localhost` ne doit pas être utilisé comme adresse de MariaDB depuis un conteneur Symfony.
- Les communications entre conteneurs ne nécessitent pas de passer par les ports publiés sur l'hôte.

#### 4. Séparation des flux

```mermaid
flowchart LR

    subgraph EXTERNE["Réseau hôte"]
        BROWSER["Navigateur"]
    end

    subgraph INTERNE["Réseau Docker Compose"]
        DEV["web"]
        PROD["web-prod"]
        PMA["phpMyAdmin"]
        DB[("database<br/>MariaDB :3306")]
    end

    BROWSER -->|"HTTP :3000"| DEV
    BROWSER -->|"HTTP :3002"| PROD
    BROWSER -->|"HTTP :3001"| PMA

    DEV -->|"TCP :3306"| DB
    PROD -->|"TCP :3306"| DB
    PMA -->|"TCP :3306"| DB
```

#### 5. Points de sécurité réseau

- MariaDB doit rester accessible aux seuls services qui en ont besoin.
- Il est préférable de ne pas publier le port `3306` sur toutes les interfaces de l'hôte.
- Les accès aux interfaces web doivent être limités selon les besoins du poste et du réseau local.
- phpMyAdmin constitue une interface d'administration sensible : il ne doit pas être exposé inutilement.
- Les identifiants de connexion doivent rester dans les fichiers de configuration protégés et ne pas apparaître dans les diagrammes ou les dépôts publics.

---

## 2. Modèle de données

| N° | Diagramme | Contenu |
|---|---|---|
| 6 | [MCD](#6-diagramme-mcd---entités-métier-et-associations) | Entités métier et associations |
| 7 | [Diagramme de classes UML](#7-diagramme-de-classes-uml---attributs-et-relations-des-entités) | Attributs et relations des entités |
| 8 | [Diagramme des emprunts](#8-diagramme-des-emprunts---relations-livre-adhérent-et-emprunt) | Relations Livre, Adhérent et Emprunt |
| 9 | [Gestion des catégories](#9-diagramme-gestion-des-catégories---association-entre-catégorie-et-livre) | Association entre Catégorie et Livre |
| 10 | [Gestion des utilisateurs](#10-diagramme-gestion-des-utilisateurs---utilisateurs-rôles-et-droits-daccès) | Utilisateurs, rôles et droits d'accès |

---

### 6. Diagramme MCD - Entités métier et associations

Ce diagramme représente le modèle conceptuel de données de l'application de gestion de bibliothèque. Il présente les cinq entités métier et leurs associations, sans entrer dans les détails techniques des tables SQL.

```mermaid
erDiagram
    CATEGORIE ||--o{ LIVRE : "classe"
    LIVRE ||--o{ EMPRUNT : "concerne"
    ADHERENT ||--o{ EMPRUNT : "effectue"

    CATEGORIE {
        int id
        string nom
        text description
    }

    LIVRE {
        int id
        string titre
        string auteur
        string isbn
        int anneePublication
    }

    ADHERENT {
        int id
        string nom
        string prenom
        string email
        string numeroAdherent
        date dateInscription
    }

    EMPRUNT {
        int id
        datetime dateEmprunt
        date dateRetourPrevue
        date dateRetourEffective
    }
```

#### Lecture des associations et cardinalités

| Association | Cardinalité | Signification |
|---|---|---|
| CATEGORIE — LIVRE | 1,N | Une catégorie peut regrouper plusieurs livres. Chaque livre appartient à une seule catégorie. |
| LIVRE — EMPRUNT | 1,N | Un livre peut faire l'objet de plusieurs emprunts successifs. Chaque emprunt concerne un seul livre. |
| ADHERENT — EMPRUNT | 1,N | Un adhérent peut effectuer plusieurs emprunts. Chaque emprunt est associé à un seul adhérent. |

#### Règles de gestion représentées

1. Une catégorie peut exister sans livre associé.
2. Un livre doit obligatoirement appartenir à une catégorie.
3. Un livre peut ne jamais avoir été emprunté.
4. Un emprunt doit obligatoirement concerner un livre et un adhérent.
5. Un adhérent peut être enregistré sans avoir encore effectué d'emprunt.
6. Un livre peut avoir plusieurs emprunts dans le temps, mais ne peut pas faire l'objet de plusieurs emprunts simultanément.
7. `dateRetourEffective` est facultative : elle reste vide tant que le livre n'est pas retourné.

#### Remarque sur l'entité User

L'entité `User` n'est pas intégrée à ce MCD métier : elle gère les comptes d'accès à l'application et ne possède pas d'association directe avec les entités Livre, Adherent, Categorie ou Emprunt.

Elle sera représentée dans le diagramme UML des classes et dans les diagrammes consacrés à la sécurité.

### 7. Diagramme de classes UML - Attributs et relations des entités

Ce diagramme représente la structure orientée objet des cinq entités Doctrine de l'application Symfony, leurs attributs, leurs types et leurs relations.

Il distingue les attributs métier, les identifiants techniques et les associations entre objets.

**Précision :** ce diagramme est une représentation documentaire fondée sur la structure connue du projet. Les signatures exactes des méthodes et les types Doctrine doivent être confrontés aux fichiers PHP réels avant de le considérer comme une représentation exhaustive du code source.

```mermaid
classDiagram
direction TB

class Categorie {
    -int id
    -string nom
    -text description
    +getId() int
    +getNom() string
    +setNom(string nom) self
    +getDescription() ?string
    +setDescription(?string description) self
    +getLivres() Collection
    +addLivre(Livre livre) self
    +removeLivre(Livre livre) self
}

class Livre {
    -int id
    -string titre
    -string auteur
    -string isbn
    -int anneePublication
    -Categorie categorie
    -Collection emprunts
    +getId() int
    +getTitre() string
    +setTitre(string titre) self
    +getAuteur() string
    +setAuteur(string auteur) self
    +getIsbn() string
    +setIsbn(string isbn) self
    +getAnneePublication() ?int
    +setAnneePublication(?int annee) self
    +getCategorie() Categorie
    +setCategorie(Categorie categorie) self
    +getEmprunts() Collection
}

class Adherent {
    -int id
    -string nom
    -string prenom
    -string email
    -string numeroAdherent
    -DateTimeImmutable dateInscription
    -Collection emprunts
    +getId() int
    +getNom() string
    +setNom(string nom) self
    +getPrenom() string
    +setPrenom(string prenom) self
    +getEmail() string
    +setEmail(string email) self
    +getNumeroAdherent() string
    +setNumeroAdherent(string numero) self
    +getDateInscription() DateTimeImmutable
    +getEmprunts() Collection
}

class Emprunt {
    -int id
    -DateTimeImmutable dateEmprunt
    -DateTimeImmutable dateRetourPrevue
    -DateTimeImmutable dateRetourEffective
    -Livre livre
    -Adherent adherent
    +getId() int
    +getDateEmprunt() DateTimeImmutable
    +getDateRetourPrevue() DateTimeImmutable
    +setDateRetourPrevue(DateTimeImmutable date) self
    +getDateRetourEffective() ?DateTimeImmutable
    +setDateRetourEffective(?DateTimeImmutable date) self
    +getLivre() Livre
    +setLivre(Livre livre) self
    +getAdherent() Adherent
    +setAdherent(Adherent adherent) self
}

class User {
    -int id
    -string email
    -array roles
    -string password
    -string nom
    -string prenom
    +getId() int
    +getEmail() string
    +setEmail(string email) self
    +getUserIdentifier() string
    +getRoles() array
    +setRoles(array roles) self
    +getPassword() string
    +setPassword(string password) self
    +getNom() string
    +setNom(string nom) self
    +getPrenom() string
    +setPrenom(string prenom) self
    +eraseCredentials() void
}

Categorie "1" --> "0..*" Livre : contient
Livre "1" --> "0..*" Emprunt : historique
Adherent "1" --> "0..*" Emprunt : effectue

note for Livre "ISBN unique\nCatégorie obligatoire"
note for Adherent "Email unique\nNuméro adhérent unique"
note for Categorie "Nom unique\nSuppression interdite si livres associés"
note for Emprunt "Retour effectif facultatif\nUn seul emprunt actif par livre"
note for User "Compte applicatif indépendant\nROLE_USER attribué par défaut"
```

#### Lecture des relations

| **Relation** | **Type UML** | **Description** |
|---|---|---|
| Categorie → Livre | OneToMany | Une catégorie regroupe zéro à plusieurs livres. |
| Livre → Categorie | ManyToOne | Chaque livre possède une catégorie obligatoire. |
| Livre → Emprunt | OneToMany | Un livre conserve son historique d'emprunts. |
| Emprunt → Livre | ManyToOne | Chaque emprunt concerne un livre obligatoire. |
| Adherent → Emprunt | OneToMany | Un adhérent peut effectuer plusieurs emprunts. |
| Emprunt → Adherent | ManyToOne | Chaque emprunt appartient à un adhérent obligatoire. |
| User | Aucune relation métier | Le compte utilisateur est indépendant des entités de gestion de la bibliothèque. |

#### Contraintes métier importantes

- `Livre.isbn` : valeur unique.
- `Adherent.email` : valeur unique.
- `Adherent.numeroAdherent` : valeur unique.
- `Categorie.nom` : valeur unique.
- `Emprunt.dateRetourEffective` : nullable tant que le retour n'est pas effectué.
- Un livre ne peut pas avoir deux emprunts en cours simultanément.
- Une catégorie ne peut pas être supprimée tant qu'elle contient des livres.

### 8. Diagramme des emprunts - Relations Livre, Adhérent et Emprunt

Ce diagramme détaille le fonctionnement des emprunts dans l'application Symfony. Il représente les relations entre les livres, les adhérents et les enregistrements d'emprunt, ainsi que les règles de gestion associées.

**Point important :** le diagramme de cycle de vie représente le fonctionnement technique connu de `EmpruntService`. Il ne décrit pas nécessairement toutes les étapes de l'interface utilisateur ou les traitements complémentaires des contrôleurs.


#### 1. Diagramme UML des relations

```mermaid
classDiagram
direction LR

class Livre {
    +int id
    +string titre
    +string auteur
    +string isbn
    +int anneePublication
    +Collection emprunts
}

class Adherent {
    +int id
    +string nom
    +string prenom
    +string email
    +string numeroAdherent
    +DateTimeImmutable dateInscription
    +Collection emprunts
}

class Emprunt {
    +int id
    +DateTimeImmutable dateEmprunt
    +DateTimeImmutable dateRetourPrevue
    +DateTimeImmutable dateRetourEffective
    +Livre livre
    +Adherent adherent
}

Livre "1" --> "0..*" Emprunt : historique des emprunts
Adherent "1" --> "0..*" Emprunt : emprunts effectués

note for Livre "Un livre peut être emprunté\nplusieurs fois successivement."
note for Adherent "Un adhérent peut effectuer\nplusieurs emprunts."
note for Emprunt "Chaque emprunt concerne\nun seul livre et un seul adhérent."
```

#### 2. Diagramme du cycle de vie d'un emprunt

```mermaid
flowchart TD
    A([Début de la demande]) --> B[Sélectionner un livre]
    B --> C[Sélectionner un adhérent]
    C --> D[Saisir la date de retour prévue]

    D --> E{Date de retour prévue\npostérieure à aujourd'hui ?}
    E -- Non --> F[Refuser la demande]
    F --> Z([Fin])

    E -- Oui --> G[Ouvrir une transaction Doctrine]
    G --> H[Verrouillage pessimiste du livre]
    H --> I{Livre déjà emprunté ?}

    I -- Oui --> J[Refuser le nouvel emprunt]
    J --> K[Annuler la transaction]
    K --> Z

    I -- Non --> L[Créer l'enregistrement Emprunt]
    L --> M[Enregistrer en base de données]
    M --> N[Valider la transaction]
    N --> O[Emprunt en cours]

    O --> P[Retour du livre]
    P --> Q[Verrouillage pessimiste de l'emprunt]
    Q --> R{Déjà retourné ?}

    R -- Oui --> S[Refuser le retour en double]
    S --> Z

    R -- Non --> T[Renseigner dateRetourEffective]
    T --> U[Enregistrer le retour]
    U --> V[Emprunt terminé]
    V --> Z
```

#### 3. Règles de gestion des emprunts

| Référence fonctionnelle | Règle de gestion |
|---|---|
| RG-EMPRUNT-01 | Un emprunt concerne obligatoirement un livre. |
| RG-EMPRUNT-02 | Un emprunt concerne obligatoirement un adhérent. |
| RG-EMPRUNT-03 | Un livre ne peut pas avoir plusieurs emprunts en cours simultanément. |
| RG-EMPRUNT-04 | La date de retour prévue doit être postérieure à la date du jour lors de la création. |
| RG-EMPRUNT-05 | La date de retour effective reste vide tant que le livre n'est pas retourné. |
| RG-EMPRUNT-06 | Un emprunt déjà retourné ne peut pas être retourné une seconde fois. |
| RG-EMPRUNT-07 | L'historique des emprunts est conservé. |

#### 4. Gestion technique avec EmpruntService

Le service `EmpruntService` centralise les opérations sensibles liées aux emprunts.

| Opération | Traitement technique |
|---|---|
| Création d'un emprunt | Transaction Doctrine |
| Vérification de disponibilité | `EmpruntRepository::hasEmpruntEnCoursPourLivre()` |
| Protection contre les accès concurrents | Verrouillage pessimiste en écriture sur le livre |
| Enregistrement | `persist()` puis `flush()` |
| Retour d'un livre | Transaction Doctrine |
| Protection du retour | Verrouillage pessimiste en écriture sur l'emprunt |
| Validation du retour | Vérification de l'absence de date de retour effective |

### 9. Gestion des catégories - Association entre Catégorie et Livre

Ce diagramme représente la relation entre les catégories et les livres dans l'application Symfony. Il détaille la structure de l'association, les cardinalités et les règles de gestion qui encadrent la création, la modification et la suppression des catégories.

**Point de vigilance technique :** la suppression conditionnelle doit être protégée dans l'application, idéalement au niveau du contrôleur ou d'un service métier, et renforcée par les contraintes de clé étrangère en base de données.

#### 1. Diagramme UML des relations

```mermaid
classDiagram
direction LR

class Categorie {
    +int id
    +string nom
    +string description
    +Collection livres
}

class Livre {
    +int id
    +string titre
    +string auteur
    +string isbn
    +int anneePublication
    +Categorie categorie
}

Categorie "1" --> "0..*" Livre : contient
Livre "1" --> "1" Categorie : appartient à

note for Categorie "Nom unique\nDescription facultative"
note for Livre "Une catégorie est obligatoire"
```

#### 2. Diagramme du fonctionnement de la gestion des catégories

```mermaid
flowchart TD
    A([Gestion des catégories]) --> B{Action souhaitée}

    B -->|Créer| C[Saisir le nom et la description]
    C --> D{Nom déjà utilisé ?}
    D -->|Oui| E[Refuser la création]
    D -->|Non| F[Enregistrer la catégorie]
    F --> Z([Fin])

    B -->|Modifier| G[Sélectionner une catégorie]
    G --> H[Modifier les informations]
    H --> I{Nom disponible ?}
    I -->|Non| E
    I -->|Oui| J[Enregistrer les modifications]
    J --> Z

    B -->|Supprimer| K[Sélectionner une catégorie]
    K --> L{Des livres sont-ils associés ?}
    L -->|Oui| M[Refuser la suppression]
    L -->|Non| N[Supprimer la catégorie]
    N --> Z

    E --> Z
    M --> Z
```

#### 3. Cardinalités et contraintes

| Élément | Cardinalité / Contrainte | Description |
|---|---|---|
| Catégorie → Livre | 1 à 0..* | Une catégorie peut regrouper plusieurs livres ou aucun. |
| Livre → Catégorie | 1 à 1 | Chaque livre doit obligatoirement appartenir à une catégorie. |
| `Categorie.nom` | Unique | Deux catégories ne peuvent pas porter le même nom. |
| `Categorie.description` | Facultative | La description peut être vide. |
| Suppression d'une catégorie | Conditionnelle | Interdite lorsqu'au moins un livre lui est associé. |

#### 4. Exemple de représentation métier

```mermaid
flowchart TB
    C1["Catégorie : Informatique"]
    C2["Catégorie : Histoire"]
    C3["Catégorie : Romans"]

    C1 --> L1["Livre : PHP et Symfony"]
    C1 --> L2["Livre : Bases de données"]
    C1 --> L3["Livre : Linux"]

    C2 --> L4["Livre : Histoire de France"]

    C3 --> L5["Livre : Roman policier"]
    C3 --> L6["Livre : Roman historique"]
```

*Exemple illustratif : les catégories et les livres présentés ne correspondent pas nécessairement aux données actuellement enregistrées dans la base.*

#### Règles de gestion

| Référence | Règle |
|---|---|
| RG-CAT-01 | Une catégorie possède un identifiant unique. |
| RG-CAT-02 | Le nom d'une catégorie est obligatoire. |
| RG-CAT-03 | Le nom d'une catégorie doit être unique. |
| RG-CAT-04 | La description d'une catégorie est facultative. |
| RG-CAT-05 | Une catégorie peut contenir plusieurs livres. |
| RG-CAT-06 | Chaque livre doit être associé à une catégorie existante. |
| RG-CAT-07 | La suppression d'une catégorie contenant des livres est interdite. |

### 10. Gestion des utilisateurs - Utilisateurs, rôles et droits d'accès

Ce diagramme représente la gestion des comptes utilisateurs et le contrôle des accès dans l'application Symfony.

Il distingue les comptes utilisateurs, les rôles attribués et les fonctionnalités accessibles selon les autorisations définies dans le système de sécurité Symfony.

**Point architectural important :** les utilisateurs de l'application sont indépendants des adhérents de la bibliothèque. Un compte `User` permet d'accéder au logiciel ; un `Adherent` représente une personne inscrite à la bibliothèque. Un adhérent n'a donc pas automatiquement besoin d'un compte utilisateur.

#### 1. Diagramme UML — Utilisateurs et rôles

```mermaid
classDiagram
direction TB

class User {
    -int id
    -string email
    -array roles
    -string password
    -string nom
    -string prenom
    +getId() int
    +getEmail() string
    +setEmail(string email) self
    +getUserIdentifier() string
    +getRoles() array
    +setRoles(array roles) self
    +getPassword() string
    +setPassword(string password) self
    +getNom() string
    +setNom(string nom) self
    +getPrenom() string
    +eraseCredentials() void
}

class ROLE_USER {
    +Accès aux fonctionnalités courantes
    +Consultation des livres
    +Gestion des adhérents
    +Gestion des emprunts
    +Gestion des catégories
}

class ROLE_ADMIN {
    +Gestion des utilisateurs
    +Attribution des rôles
    +Accès aux fonctionnalités administratives
}

User "1" --> "0..*" ROLE_USER : possède
User "1" --> "0..*" ROLE_ADMIN : peut posséder

note for User "Email unique\nMot de passe haché\nROLE_USER attribué par défaut"
note for ROLE_USER "Rôle standard de l'application"
note for ROLE_ADMIN "Rôle administrateur"
```

**Remarque :** `ROLE_USER` et `ROLE_ADMIN` sont des rôles de sécurité Symfony, pas des entités Doctrine indépendantes. Le diagramme les représente comme des éléments logiques pour faciliter la compréhension.

#### 2. Diagramme de contrôle des accès

```mermaid
flowchart TD
    A([Utilisateur]) --> B[Page de connexion]
    B --> C{Authentification valide ?}

    C -->|Non| D[Refuser la connexion]
    D --> B

    C -->|Oui| E[Charger le compte User]
    E --> F[Charger les rôles]
    F --> G{Rôle attribué ?}

    G -->|ROLE_USER| H[Accès aux fonctionnalités courantes]
    G -->|ROLE_ADMIN| I[Accès administrateur]

    H --> J[Consultation et gestion métier]
    I --> K[Gestion des utilisateurs]
    I --> J

    J --> L{Autorisation suffisante ?}
    K --> L

    L -->|Oui| M[Autoriser la requête]
    L -->|Non| N[Refuser l'accès]

    M --> O([Fin])
    N --> O
```

#### 3. Matrice des droits d'accès

Voici une représentation fonctionnelle des autorisations connues du projet.

| Fonctionnalité | ROLE_USER | ROLE_ADMIN |
|---|:---:|:---:|
| Accéder au tableau de bord | Oui | Oui |
| Consulter les livres | Oui | Oui |
| Gérer les livres | Oui | Oui |
| Gérer les adhérents | Oui | Oui |
| Gérer les catégories | Oui | Oui |
| Gérer les emprunts | Oui | Oui |
| Consulter les statistiques | Oui | Oui |
| Consulter les utilisateurs | Non | Oui |
| Créer un utilisateur | Non | Oui |
| Modifier un utilisateur | Non | Oui |
| Supprimer un utilisateur | Non | Oui |
| Attribuer les rôles | Non | Oui |

Cette matrice décrit les droits fonctionnels attendus d'après l'organisation connue de l'application. Les autorisations effectives doivent être vérifiées dans les contrôleurs, les attributs de sécurité et la configuration Symfony.

#### 4. Diagramme du processus d'administration des utilisateurs

```mermaid
flowchart TD
    A([Administrateur connecté]) --> B[Accéder à la gestion des utilisateurs]
    B --> C{Action souhaitée}

    C -->|Créer| D[Saisir les informations du compte]
    D --> E[Définir les rôles]
    E --> F[Hacher le mot de passe]
    F --> G[Enregistrer le compte]

    C -->|Modifier| H[Sélectionner un utilisateur]
    H --> I[Modifier les informations]
    I --> J[Modifier les rôles si nécessaire]
    J --> K[Enregistrer les modifications]

    C -->|Supprimer| L[Sélectionner un utilisateur]
    L --> M[Demander confirmation]
    M --> N[Supprimer le compte]

    G --> O([Fin])
    K --> O
    N --> O
```

#### 5. Sécurité des comptes utilisateurs

| Mécanisme | Fonction |
|---|---|
| Authentification Symfony | Vérification de l'identité de l'utilisateur. |
| Email unique | Identification unique du compte. |
| Mot de passe haché | Stockage sécurisé du mot de passe. |
| `ROLE_USER` | Accès standard à l'application. |
| `ROLE_ADMIN` | Accès aux fonctions d'administration des utilisateurs. |
| Protection CSRF | Protection des formulaires et actions sensibles. |
| Restrictions HTTP | Encadrement des méthodes HTTP autorisées. |
| Contrôle d'accès | Vérification des autorisations avant exécution des actions. |

---

## 3. Fonctionnement métier

| N° | Diagramme | Contenu |
|---|---|---|
| 11 | [Gestion des livres](#11-gestion-des-livres---création-modification-consultation-et-suppression) | Création, modification, consultation et suppression |
| 12 | [Gestion des adhérents](#12-gestion-des-adhérents---cycle-de-vie-dun-adhérent) | Cycle de vie d'un adhérent |
| 13 | [Cycle de vie d'un emprunt](#13-cycle-de-vie-d-un-emprunt---création-validation-et-retour) | Création, validation et retour |
| 14 | [Vérification de disponibilité](#14-vérification-de-disponibilité---contrôle-des-emprunts-actifs) | Contrôle des emprunts actifs |
| 15 | [Tableau de bord](#15-tableau-de-bord---calcul-des-statistiques-et-affichage-des-derniers-emprunts) | Calcul des statistiques et affichage des derniers emprunts |
| 16 | [Administration](#16-administration---gestion-des-utilisateurs-et-des-rôles) | Gestion des utilisateurs et des rôles |

---

### 11. Gestion des livres - Création, modification, consultation et suppression

Ce diagramme présente le cycle de gestion d'un livre dans l'application Symfony : de sa création à sa suppression, en passant par sa consultation et sa modification.

#### 1. Diagramme de cas d'utilisation UML

Il représente les opérations accessibles à un utilisateur authentifié.

```mermaid
flowchart TB
    U([Utilisateur authentifié])

    subgraph G["Gestion des livres"]
        C([Créer un livre])
        L([Consulter la liste des livres])
        D([Consulter le détail d'un livre])
        M([Modifier un livre])
        S([Supprimer un livre])
    end

    U --> C
    U --> L
    U --> D
    U --> M
    U --> S
```

#### 2. Diagramme du processus de gestion des livres

```mermaid
flowchart TD
    A([Gestion des livres]) --> B{Action souhaitée}

    B -->|Créer| C[Afficher le formulaire de création]
    C --> D[Saisir les informations du livre]
    D --> E[Sélectionner une catégorie]
    E --> F{Données valides ?}
    F -->|Non| G[Afficher les erreurs de validation]
    G --> C
    F -->|Oui| H[Enregistrer le livre]
    H --> I[Confirmer la création]

    B -->|Consulter| J[Afficher la liste des livres]
    J --> K{Livre sélectionné ?}
    K -->|Oui| L[Afficher le détail du livre]
    K -->|Non| J

    B -->|Modifier| M[Sélectionner un livre]
    M --> N[Afficher le formulaire de modification]
    N --> O[Modifier les informations]
    O --> P{Données valides ?}
    P -->|Non| Q[Afficher les erreurs]
    Q --> N
    P -->|Oui| R[Enregistrer les modifications]
    R --> S[Confirmer la modification]

    B -->|Supprimer| T[Sélectionner un livre]
    T --> V[Demander confirmation]
    V --> W{Suppression confirmée ?}
    W -->|Non| J
    W -->|Oui| X[Exécuter la suppression]
    X --> Y[Confirmer la suppression]

    I --> Z([Fin])
    L --> Z
    S --> Z
    Y --> Z
```

#### 3. Diagramme de classes UML - Gestion des livres

```mermaid
classDiagram
direction LR

class LivreController {
    +index()
    +show()
    +new()
    +edit()
    +delete()
}

class LivreType {
    +buildForm()
    +configureOptions()
}

class Livre {
    -int id
    -string titre
    -string auteur
    -string isbn
    -int anneePublication
    -Categorie categorie
    -Collection emprunts
}

class LivreRepository {
    +findAll()
    +find(id)
    +findBy(criteria)
    +save(livre)
    +remove(livre)
}

class Categorie {
    -int id
    -string nom
    -string description
    -Collection livres
}

LivreController --> LivreType : utilise
LivreController --> LivreRepository : utilise
LivreController --> Livre : manipule
LivreType --> Livre : formulaire lié à
Livre "0..*" --> "1" Categorie : appartient à
LivreRepository --> Livre : persiste et recherche
```

*Les méthodes du contrôleur et du repository sont représentées de manière fonctionnelle ; leurs signatures exactes sont à vérifier dans le code source.*

#### 4. Informations gérées pour chaque livre

| Attribut | Type | Contrainte |
|---|---|---|
| `id` | Entier | Identifiant unique |
| `titre` | Chaîne de caractères | Obligatoire |
| `auteur` | Chaîne de caractères | Obligatoire |
| `isbn` | Chaîne de caractères | Unique |
| `anneePublication` | Entier | Facultatif |
| `categorie` | Relation Doctrine | Obligatoire |

#### 5. Règles de gestion

| Référence | Règle de gestion |
|---|---|
| RG-LIV-01 | Chaque livre possède un identifiant unique. |
| RG-LIV-02 | Le titre du livre est obligatoire. |
| RG-LIV-03 | L'auteur du livre est obligatoire. |
| RG-LIV-04 | L'ISBN doit être unique. |
| RG-LIV-05 | L'année de publication est facultative. |
| RG-LIV-06 | Chaque livre doit être associé à une catégorie existante. |
| RG-LIV-07 | Un livre conserve son historique d'emprunts. |
| RG-LIV-08 | Un livre déjà emprunté ne peut pas faire l'objet d'un nouvel emprunt simultané. |

**Attention à la suppression :** le comportement exact en cas de suppression d'un livre ayant un historique d'emprunts doit être confirmé dans le mapping Doctrine et les règles de suppression du projet. Il ne faut pas supposer que les emprunts historiques sont automatiquement supprimés.

### 12. Gestion des adhérents - Cycle de vie d'un adhérent

Ce diagramme représente le parcours d'un adhérent depuis sa création jusqu'à sa consultation, sa modification ou sa suppression.

#### 1. Diagramme du cycle de vie

```mermaid
flowchart TD
    A([Début]) --> B[Accéder à la gestion des adhérents]
    B --> C{Choisir une opération}

    C -->|Créer| D[Ouvrir le formulaire]
    D --> E[Saisir les informations]
    E --> F{Données valides ?}
    F -->|Non| G[Afficher les erreurs]
    G --> E
    F -->|Oui| H{Email et numéro adhérent uniques ?}
    H -->|Non| I[Signaler les doublons]
    I --> E
    H -->|Oui| J[Enregistrer l'adhérent]
    J --> K[Afficher la fiche de l'adhérent]

    C -->|Consulter| L[Afficher la liste des adhérents]
    L --> M[Sélectionner un adhérent]
    M --> K

    C -->|Modifier| N[Sélectionner un adhérent]
    N --> O[Charger le formulaire]
    O --> P[Modifier les informations]
    P --> Q{Données valides ?}
    Q -->|Non| R[Afficher les erreurs]
    R --> P
    Q -->|Oui| S[Enregistrer les modifications]
    S --> K

    C -->|Supprimer| T[Sélectionner un adhérent]
    T --> U{Suppression autorisée ?}
    U -->|Non| V[Refuser la suppression]
    U -->|Oui| W[Confirmer la suppression]
    W --> X{Confirmation ?}
    X -->|Non| L
    X -->|Oui| Y[Supprimer l'adhérent]
    Y --> L

    K --> Z([Fin])
    V --> L
    L --> Z
```

#### 2. Diagramme UML - Classe Adherent

```mermaid
classDiagram
    class Adherent {
        -int id
        -string nom
        -string prenom
        -string email
        -string numeroAdherent
        -DateTime dateInscription

        +getId()
        +getNom()
        +setNom(nom)
        +getPrenom()
        +setPrenom(prenom)
        +getEmail()
        +setEmail(email)
        +getNumeroAdherent()
        +setNumeroAdherent(numero)
        +getDateInscription()
        +getEmprunts()
    }

    class Emprunt {
        -int id
        -DateTime dateEmprunt
        -DateTime dateRetourPrevue
        -DateTime dateRetourEffective
    }

    Adherent "1" --> "0..*" Emprunt : possède
```

#### 3. Informations gérés

| Attribut | Description | Contrainte |
|---|---|---|
| `id` | Identifiant technique | Généré automatiquement |
| `nom` | Nom de famille | Obligatoire |
| `prenom` | Prénom | Obligatoire |
| `email` | Adresse électronique | Unique |
| `numeroAdherent` | Numéro d'adhérent | Unique |
| `dateInscription` | Date d'inscription | Enregistrée lors de la création |

#### 4. Règles de gestion représentées

- Un adhérent possède un identifiant unique.
- L'adresse électronique ne peut pas être partagée par plusieurs adhérents.
- Le numéro d'adhérent doit être unique.
- Un adhérent peut posséder plusieurs emprunts successifs.
- Chaque emprunt est associé à un seul adhérent.
- La suppression d'un adhérent ayant des emprunts doit respecter les contraintes de relations définies dans l'application.

**Point à vérifier dans le code :** le comportement exact de suppression d'un adhérent ayant un historique d'emprunts doit être confirmé dans `AdherentController`, `Adherent.php` et les mappings Doctrine. Le diagramme ne présume donc pas que cette suppression est autorisée.

### 13. Cycle de vie d'un emprunt - Création, validation et retour

Ce diagramme représente le fonctionnement d'un emprunt dans l'application Symfony, depuis la sélection du livre et de l'adhérent jusqu'à son retour effectif.

#### 1. Diagramme du cycle de vie

```mermaid
flowchart TD
    A([Début]) --> B[Accéder à la gestion des emprunts]
    B --> C[Créer un nouvel emprunt]
    C --> D[Sélectionner un livre]
    D --> E[Sélectionner un adhérent]
    E --> F[Saisir la date de retour prévue]

    F --> G{Date de retour future ?}
    G -->|Non| H[Afficher une erreur]
    H --> F

    G -->|Oui| I[Ouvrir une transaction Doctrine]
    I --> J[Verrouiller le livre en écriture]
    J --> K{Livre déjà emprunté ?}

    K -->|Oui| L[Refuser la création]
    L --> M[Annuler la transaction]
    M --> N[Afficher un message d'erreur]

    K -->|Non| O[Créer l'emprunt]
    O --> P[Enregistrer en base de données]
    P --> Q[Valider la transaction]
    Q --> R[Afficher l'emprunt créé]

    R --> S{Retour du livre ?}
    S -->|Non| T[Emprunt en cours]
    T --> S

    S -->|Oui| U[Ouvrir une transaction Doctrine]
    U --> V[Verrouiller l'emprunt en écriture]
    V --> W{Déjà retourné ?}

    W -->|Oui| X[Refuser le retour]
    X --> Y[Annuler la transaction]

    W -->|Non| Z[Renseigner la date de retour effective]
    Z --> AA[Enregistrer les modifications]
    AA --> AB[Valider la transaction]
    AB --> AC[Emprunt retourné]

    AC --> AD([Fin])
    Y --> AD
```

#### 2. Diagramme des états d'un emprunt

```mermaid
stateDiagram-v2
    [*] --> Creation

    Creation --> EnCours : Création enregistrée
    Creation --> Refuse : Livre déjà emprunté\nou date invalide

    EnCours --> EnRetard : Date prévue dépassée\nsans retour effectif
    EnCours --> Retourne : Retour enregistré

    EnRetard --> Retourne : Retour enregistré

    Retourne --> [*]
    Refuse --> [*]

    note right of EnCours
        dateRetourEffective = NULL
    end note

    note right of EnRetard
        dateRetourEffective = NULL
        dateRetourPrevue dépassée
    end note

    note right of Retourne
        dateRetourEffective renseignée
    end note
```

#### 3. Diagramme UML - Relations entre les classes

```mermaid
classDiagram
    class Livre {
        -int id
        -string titre
        -string auteur
        -string isbn
        +getEmprunts()
    }

    class Adherent {
        -int id
        -string nom
        -string prenom
        -string email
        -string numeroAdherent
        +getEmprunts()
    }

    class Emprunt {
        -int id
        -DateTime dateEmprunt
        -DateTime dateRetourPrevue
        -DateTime dateRetourEffective
        +getLivre()
        +setLivre(livre)
        +getAdherent()
        +setAdherent(adherent)
        +getDateRetourEffective()
        +setDateRetourEffective(date)
    }

    class EmpruntService {
        +creerEmprunt(livre, adherent, dateRetourPrevue)
        +retournerEmprunt(emprunt)
    }

    Livre "1" --> "0..*" Emprunt : concerne
    Adherent "1" --> "0..*" Emprunt : effectue
    EmpruntService --> Emprunt : gère
    EmpruntService --> Livre : verrouille
```

#### 4. Règles de gestion

| Référence | Règle |
|---|---|
| RG-01 | Un emprunt concerne obligatoirement un livre. |
| RG-02 | Un emprunt est obligatoirement associé à un adhérent. |
| RG-03 | Un livre ne peut pas avoir plusieurs emprunts en cours simultanément. |
| RG-04 | La date de retour prévue doit être postérieure à la date du jour. |
| RG-05 | La création d'un emprunt est réalisée dans une transaction Doctrine. |
| RG-06 | Le livre est verrouillé en écriture pendant la création de l'emprunt. |
| RG-07 | Un emprunt déjà retourné ne peut pas être retourné une seconde fois. |
| RG-08 | Le retour renseigne la date de retour effective. |
| RG-09 | Un emprunt est considéré comme en retard si sa date prévue est dépassée et qu'il n'est pas retourné. |

#### 5. Fonctionnement technique dans Symfony

Le traitement métier est centralisé dans `EmpruntService`.

**Création d'un emprunt :**

1. Ouverture d'une transaction.
2. Verrouillage pessimiste en écriture du livre.
3. Vérification avec `EmpruntRepository::hasEmpruntEnCoursPourLivre($livre)`.
4. Refus si un emprunt est déjà en cours.
5. Création et persistance de l'emprunt.
6. Validation de la transaction.

**Retour d'un emprunt :**

1. Ouverture d'une transaction.
2. Verrouillage pessimiste en écriture de l'emprunt.
3. Vérification que le retour n'a pas déjà été enregistré.
4. Enregistrement de `dateRetourEffective`.
5. Validation de la transaction.

Ces mécanismes limitent les risques de double emprunt et de double retour lors d'opérations concurrentes.

### 14. Vérification de disponibilité - Contrôle des emprunts actifs

Ce diagramme représente le mécanisme de contrôle permettant de déterminer si un livre est disponible avant la création d'un nouvel emprunt.

#### 1. Diagramme de vérification de disponibilité

```mermaid
flowchart TD
    A([Début]) --> B[Demander un emprunt]
    B --> C[Sélectionner un livre]
    C --> D[Transmettre le livre à EmpruntService]
    D --> E[Ouvrir une transaction Doctrine]
    E --> F[Verrouillage pessimiste en écriture du livre]
    F --> G[Interroger EmpruntRepository]
    G --> H[hasEmpruntEnCoursPourLivre]
    H --> I{Emprunt actif trouvé ?}

    I -->|Oui| J[Livre indisponible]
    J --> K[Refuser la création de l'emprunt]
    K --> L[Annuler la transaction]
    L --> M[Afficher un message d'indisponibilité]

    I -->|Non| N[Livre disponible]
    N --> O[Créer le nouvel emprunt]
    O --> P[Enregistrer l'emprunt]
    P --> Q[Valider la transaction]
    Q --> R[Confirmer la création]

    M --> S([Fin])
    R --> S
```

#### 2. Diagramme des états de disponibilité d'un livre

```mermaid
stateDiagram-v2
    [*] --> Disponible

    Disponible --> Controle : Demande d'emprunt

    Controle --> Indisponible : Emprunt en cours trouvé
    Controle --> DisponiblePourEmprunt : Aucun emprunt en cours

    Indisponible --> Disponible : Retour effectif enregistré

    DisponiblePourEmprunt --> Emprunte : Création de l'emprunt validée

    Emprunte --> Disponible : Retour effectif enregistré

    DisponiblePourEmprunt --> Disponible : Création annulée ou échouée

    note right of Indisponible
        Un emprunt actif existe.
        Le nouvel emprunt est refusé.
    end note

    note right of Emprunte
        Un emprunt est enregistré
        et dateRetourEffective est NULL.
    end note
```

#### 3. Diagramme UML - Classes impliquées

```mermaid
classDiagram
    class EmpruntService {
        +creerEmprunt(livre, adherent, dateRetourPrevue)
        +retournerEmprunt(emprunt)
    }

    class EmpruntRepository {
        +hasEmpruntEnCoursPourLivre(livre) bool
    }

    class Livre {
        -int id
        -string titre
        -string auteur
        -string isbn
        +getEmprunts()
    }

    class Emprunt {
        -int id
        -DateTime dateEmprunt
        -DateTime dateRetourPrevue
        -DateTime dateRetourEffective
        +getLivre()
        +getDateRetourEffective()
    }

    EmpruntService --> EmpruntRepository : vérifie
    EmpruntService --> Livre : verrouille
    EmpruntRepository --> Emprunt : recherche
    Emprunt --> Livre : concerne
```

#### 4. Règle de contrôle d'un emprunt actif

Un emprunt est considéré comme actif lorsque :

```date_retour_effective IS NULL```

La recherche doit donc identifier un emprunt associé au livre sélectionné dont la date de retour effective n'est pas renseignée.

| **Situation** | **Résultat** | **Action** |
|---|---|---|
| Aucun emprunt actif | Disponible | Autoriser la création |
| Un emprunt actif | Indisponible | Refuser la création |
| Emprunt retourné | Disponible | Autoriser un nouvel emprunt |
| Plusieurs demandes simultanées | Contrôle séquentiel par verrouillage | Éviter les doubles emprunts |

#### 5. Protection contre les accès concurrents

Le verrouillage pessimiste en écriture du livre est essentiel.

Il permet de protéger le contrôle de disponibilité lorsqu'un utilisateur tente d'emprunter un livre au même moment qu'un autre utilisateur.

Le déroulement attendu est :

1. La première transaction verrouille le livre.
2. Elle vérifie l'absence d'emprunt actif.
3. Elle crée l'emprunt et valide la transaction.
4. La seconde transaction peut ensuite obtenir le verrou.
5. Elle constate l'emprunt actif et refuse la nouvelle demande.

**Point important :** le verrouillage doit être conservé pendant toute la transaction, jusqu'à sa validation ou son annulation.

### 15. Tableau de bord - Calcul des statistiques et affichage des derniers emprunts

Ce diagramme représente le fonctionnement du tableau de bord de l'application Symfony : récupération des données, calcul des indicateurs de gestion et affichage des cinq derniers emprunts.

#### 1. Diagramme de fonctionnement général

```mermaid
flowchart TD
    A([Accès au tableau de bord]) --> B[HomeController]
    B --> C[Interroger les repositories Doctrine]

    C --> D[Compter les livres]
    C --> E[Compter les adhérents]
    C --> F[Compter les emprunts actifs]
    C --> G[Compter les emprunts en retard]
    C --> H[Récupérer les cinq derniers emprunts]

    D --> I[Centraliser les statistiques]
    E --> I
    F --> I
    G --> I
    H --> J[Préparer les données d'affichage]

    I --> K[Transmettre les statistiques au template Twig]
    J --> K

    K --> L[Afficher le tableau de bord]
    L --> M[Afficher le nombre total de livres]
    L --> N[Afficher le nombre total d'adhérents]
    L --> O[Afficher les emprunts actifs]
    L --> P[Afficher les emprunts en retard]
    L --> Q[Afficher les cinq derniers emprunts]

    M --> R([Fin])
    N --> R
    O --> R
    P --> R
    Q --> R
```

#### 2. Diagramme UML - Architecture du tableau de bord

```mermaid
classDiagram
    class HomeController {
        +index()
    }

    class LivreRepository {
        +count()
    }

    class AdherentRepository {
        +count()
    }

    class EmpruntRepository {
        +countEmpruntsEnCours()
        +countEmpruntsEnRetard()
        +findDerniersEmprunts(limit)
    }

    class Livre {
        -int id
        -string titre
        -string auteur
        -string isbn
    }

    class Adherent {
        -int id
        -string nom
        -string prenom
        -string email
    }

    class Emprunt {
        -int id
        -DateTime dateEmprunt
        -DateTime dateRetourPrevue
        -DateTime dateRetourEffective
    }

    class DashboardTwig {
        +afficherStatistiques()
        +afficherDerniersEmprunts()
    }

    HomeController --> LivreRepository : consulte
    HomeController --> AdherentRepository : consulte
    HomeController --> EmpruntRepository : consulte

    LivreRepository --> Livre : compte
    AdherentRepository --> Adherent : compte
    EmpruntRepository --> Emprunt : recherche

    HomeController --> DashboardTwig : transmet les données
```

*Remarque : les noms des méthodes des repositories sont indicatifs lorsqu'ils ne sont pas explicitement confirmés dans le code.*

#### 3. Diagramme de calcul des statistiques

```mermaid
flowchart TD
    A([Début du calcul]) --> B[Compter tous les livres]
    B --> C[Compter tous les adhérents]
    C --> D[Compter les emprunts actifs]

    D --> E[Compter les emprunts en retard]

    E --> F{Emprunt non retourné ?}
    F -->|Non| G[Ne pas compter comme retard]
    F -->|Oui| H{Date de retour prévue dépassée ?}

    H -->|Oui| I[Comptabiliser comme emprunt en retard]
    H -->|Non| J[Comptabiliser comme emprunt actif]

    G --> K[Centraliser les résultats]
    I --> K
    J --> K

    K --> L[Transmettre les indicateurs au tableau de bord]
    L --> M([Fin])
```

#### 4. Indicateurs affichés

| Indicateur | Description | Calcul |
|---|---|---|
| Total des livres | Nombre de livres enregistrés | Comptage des livres |
| Total des adhérents | Nombre d'adhérents enregistrés | Comptage des adhérents |
| Emprunts actifs | Emprunts non encore retournés | `dateRetourEffective IS NULL` |
| Emprunts en retard | Emprunts actifs dont la date prévue est dépassée | `dateRetourEffective IS NULL` et `dateRetourPrevue < aujourd'hui` |
| Derniers emprunts | Historique récent des emprunts | Tri par date d'emprunt décroissante, limite de 5 |

#### 5. Diagramme d'affichage des cinq derniers emprunts

```mermaid
flowchart TD
    A([Demande des derniers emprunts]) --> B[Interroger EmpruntRepository]
    B --> C[Trier par dateEmprunt décroissante]
    C --> D[Limiter les résultats à cinq]
    D --> E[Récupérer les informations associées]

    E --> F[Afficher le livre]
    E --> G[Afficher l'adhérent]
    E --> H[Afficher la date d'emprunt]
    E --> I[Afficher la date de retour prévue]
    E --> J[Afficher la date de retour effective]

    F --> K[Construire le tableau Twig]
    G --> K
    H --> K
    I --> K
    J --> K

    K --> L([Fin])
```

#### 6. Résultat attendu dans l'application

Le tableau de bord regroupe les informations suivantes :

- Nombre total de livres.
- Nombre total d'adhérents.
- Nombre d'emprunts actuellement actifs.
- Nombre d'emprunts en retard.
- Tableau des cinq derniers emprunts avec les informations du livre et de l'adhérent.

**Point de vigilance :** les noms exacts des méthodes de `HomeController` et `EmpruntRepository`, ainsi que les critères de tri, sont à vérifier dans le code source avant de considérer ce diagramme comme une représentation technique définitive.

### 16. Administration - Gestion des utilisateurs et des rôles

Ce diagramme représente le fonctionnement de l'administration des comptes utilisateurs dans l'application Symfony : création, consultation, modification, suppression des comptes et attribution des rôles.

#### 1. Diagramme général - Gestion des utilisateurs

```mermaid
flowchart TD
    A([Début]) --> B[Accéder à l'administration]
    B --> C{Utilisateur administrateur ?}

    C -->|Non| D[Refuser l'accès]
    D --> E[Afficher erreur 403]

    C -->|Oui| F[Afficher la gestion des utilisateurs]
    F --> G{Choisir une opération}

    G -->|Créer| H[Ouvrir le formulaire utilisateur]
    H --> I[Saisir nom, prénom, email et mot de passe]
    I --> J[Attribuer un rôle]
    J --> K{Données valides ?}
    K -->|Non| L[Afficher les erreurs]
    L --> I
    K -->|Oui| M[Hacher le mot de passe]
    M --> N[Enregistrer le compte]
    N --> F

    G -->|Consulter| O[Afficher la liste des utilisateurs]
    O --> P[Consulter une fiche utilisateur]
    P --> F

    G -->|Modifier| Q[Sélectionner un utilisateur]
    Q --> R[Modifier les informations]
    R --> S[Modifier les rôles si nécessaire]
    S --> T{Données valides ?}
    T -->|Non| U[Afficher les erreurs]
    U --> R
    T -->|Oui| V[Enregistrer les modifications]
    V --> F

    G -->|Supprimer| W[Sélectionner un utilisateur]
    W --> X[Demander confirmation]
    X --> Y{Suppression confirmée ?}
    Y -->|Non| F
    Y -->|Oui| Z[Supprimer le compte]
    Z --> F

    E --> AA([Fin])
    F --> AA
```

#### 2. Diagramme UML — Utilisateurs et rôles

Dans cette application, les rôles sont stockés dans l'attribut `roles` de l'entité `User`. Ils ne constituent pas des entités Doctrine indépendantes.

```mermaid
classDiagram
    class User {
        -int id
        -string email
        -array roles
        -string password
        -string nom
        -string prenom
        +getUserIdentifier()
        +getRoles()
        +setRoles(roles)
        +getPassword()
        +setPassword(password)
        +eraseCredentials()
    }

    class UserController {
        +index()
        +new()
        +show()
        +edit()
        +delete()
    }

    class UserType {
        +buildForm()
        +configureOptions()
    }

    class UserRepository {
        +findAll()
        +find(id)
        +save(user)
        +remove(user)
    }

    class SecurityController {
        +login()
        +logout()
    }

    class PasswordHasher {
        +hashPassword(user, password)
    }

    UserController --> UserType : utilise
    UserController --> UserRepository : consulte et modifie
    UserController --> User : gère
    SecurityController --> UserRepository : authentifie
    UserController --> PasswordHasher : sécurise le mot de passe
```

#### 3. Diagramme — Attribution et contrôle des rôles

L'application utilise deux rôles principaux :

- `ROLE_USER` : accès aux fonctionnalités courantes de gestion de la bibliothèque.
- `ROLE_ADMIN` : accès supplémentaire à l'administration des utilisateurs.

```mermaid
flowchart TD
    A([Connexion utilisateur]) --> B[Symfony Security]
    B --> C[Identifier le compte]
    C --> D[Charger les rôles]
    D --> E{Rôle attribué ?}

    E -->|ROLE_USER| F[Accès aux fonctionnalités métier]
    E -->|ROLE_ADMIN| G[Accès aux fonctionnalités métier]
    G --> H[Accès à l'administration]

    F --> I[Tableau de bord]
    F --> J[Gestion des livres]
    F --> K[Gestion des adhérents]
    F --> L[Gestion des catégories]
    F --> M[Gestion des emprunts]

    H --> N[Gestion des utilisateurs]
    H --> O[Attribution des rôles]

    N --> P([Fin])
    O --> P
    I --> P
    J --> P
    K --> P
    L --> P
    M --> P
```

#### 4. Matrice des droits d'accès

| **Fonctionnalité** | **ROLE_USER** | **ROLE_ADMIN** |
|---|:---:|:---:|
| Tableau de bord | ✓ | ✓ |
| Consulter les livres | ✓ | ✓ |
| Gérer les livres | ✓ | ✓ |
| Gérer les adhérents | ✓ | ✓ |
| Gérer les catégories | ✓ | ✓ |
| Gérer les emprunts | ✓ | ✓ |
| Consulter les statistiques | ✓ | ✓ |
| Consulter les utilisateurs | — | ✓ |
| Créer un utilisateur | — | ✓ |
| Modifier un utilisateur | — | ✓ |
| Supprimer un utilisateur | — | ✓ |
| Attribuer des rôles | — | ✓ |

*Cette matrice décrit les droits fonctionnels attendus. Les restrictions effectives doivent être vérifiées dans les contrôleurs, les attributs de sécurité et la configuration Symfony.*

#### 5. Sécurité des comptes utilisateurs

```mermaid
flowchart TD
    A([Création ou modification d'un compte]) --> B[Validation du formulaire]
    B --> C{Email valide et unique ?}
    C -->|Non| D[Refuser l'enregistrement]
    C -->|Oui| E{Mot de passe fourni ?}

    E -->|Oui| F[Hachage sécurisé du mot de passe]
    E -->|Non| G[Conserver le mot de passe existant]

    F --> H[Enregistrer le compte]
    G --> H

    H --> I[Stocker les rôles]
    I --> J[Compte disponible pour authentification]
    J --> K([Fin])
    D --> K
```

Les protections mises en œuvre comprennent notamment :

- Stockage des mots de passe sous forme hachée.
- Utilisation de Symfony Security pour l'authentification.
- Attribution du rôle `ROLE_USER` par défaut dans `getRoles()`.
- Protection des opérations d'administration par `ROLE_ADMIN`.
- Protection CSRF des formulaires et des opérations sensibles.
- Contrôle des méthodes HTTP autorisées.

#### 6. Synthèse du fonctionnement

| **Étape** | **Composant Symfony** | **Responsabilité** |
|---|---|---|
| Authentification | `SecurityController` | Connexion et déconnexion |
| Gestion des comptes | `UserController` | CRUD des utilisateurs |
| Formulaire | `UserType` | Saisie et validation |
| Modèle | `User` | Informations du compte et rôles |
| Persistance | `UserRepository` | Accès aux utilisateurs |
| Sécurité | Symfony Security | Authentification et autorisations |
| Mot de passe | Password Hasher | Hachage sécurisé |

**Point de vigilance :** le diagramme ne suppose pas de protection particulière contre la suppression du dernier administrateur ou contre l'auto-suppression d'un compte. Ces règles doivent être vérifiées dans l'implémentation avant d'être considérées comme garanties.

---

## 4. Sécurité

| N° | Diagramme | Contenu |
|---|---|---|
| 17 | Authentification | Connexion et déconnexion |
| 18 | Autorisation | Contrôle `ROLE_USER` / `ROLE_ADMIN` |
| 19 | Protection CSRF | Validation des formulaires et de la déconnexion |
| 20 | Sécurité HTTP | En-têtes, CSP et restrictions Apache |

---

### 17. Authentification - Connexion et déconnexion

Ce diagramme représente le parcours d'authentification de l'application Symfony : saisie des identifiants, vérification du mot de passe, ouverture de session et déconnexion sécurisée.

#### 1. Diagramme de séquence - Connexion

```mermaid
sequenceDiagram
    autonumber

    actor U as Utilisateur
    participant B as Navigateur
    participant S as Symfony Security
    participant P as UserProvider
    participant DB as MariaDB
    participant H as PasswordHasher
    participant SS as Session

    U->>B: Accède à /login
    B->>S: GET /login
    S-->>B: Affiche le formulaire de connexion

    U->>B: Saisit email et mot de passe
    B->>S: POST /login

    S->>P: Recherche utilisateur par email
    P->>DB: SELECT utilisateur
    DB-->>P: Données utilisateur

    alt Utilisateur introuvable
        P-->>S: Utilisateur non trouvé
        S-->>B: Échec de connexion
        B-->>U: Message d'erreur
    else Utilisateur trouvé
        P-->>S: Retourne l'utilisateur
        S->>H: Vérifie le mot de passe
        H-->>S: Résultat de vérification

        alt Mot de passe incorrect
            S-->>B: Échec de connexion
            B-->>U: Message d'erreur
        else Mot de passe correct
            S->>SS: Initialise la session authentifiée
            S-->>B: Redirection vers le tableau de bord
            B-->>U: Affiche le tableau de bord
        end
    end
```

#### 2. Diagramme de flux – Connexion et déconnexion

```mermaid
flowchart TD
    A([Début]) --> B[Accès à la page de connexion]
    B --> C[Affichage du formulaire]
    C --> D[Saisie de l'adresse email et du mot de passe]
    D --> E[Envoi du formulaire POST]
    E --> F[Recherche de l'utilisateur]
    F --> G{Utilisateur trouvé ?}

    G -- Non --> H[Refus de connexion]
    H --> I[Affichage du message d'erreur]
    I --> C

    G -- Oui --> J[Vérification du mot de passe]
    J --> K{Mot de passe valide ?}

    K -- Non --> H
    K -- Oui --> L[Création de la session authentifiée]
    L --> M[Redirection vers le tableau de bord]
    M --> N[Accès aux fonctionnalités autorisées]

    N --> O{Demande de déconnexion ?}
    O -- Non --> N
    O -- Oui --> P[Envoi POST /logout avec jeton CSRF]
    P --> Q{Jeton CSRF valide ?}

    Q -- Non --> R[Requête refusée - HTTP 403]
    R --> N

    Q -- Oui --> S[Invalidation de la session]
    S --> T[Redirection vers la connexion]
    T --> U([Fin])
```

#### 3. Diagramme UML – Composants de l'authentification

```mermaid
classDiagram
    direction TB

    class Utilisateur {
        -int id
        -string email
        -array roles
        -string password
        -string nom
        -string prenom
        +getUserIdentifier()
        +getRoles()
        +getPassword()
        +eraseCredentials()
    }

    class SecurityController {
        +login()
        +logout()
    }

    class User {
        +getUserIdentifier()
        +getRoles()
        +getPassword()
    }

    class UserProvider {
        +loadUserByIdentifier()
    }

    class PasswordHasher {
        +hashPassword()
        +isPasswordValid()
    }

    class Session {
        +start()
        +invalidate()
    }

    class SymfonySecurity {
        +authenticate()
        +logout()
        +accessControl()
    }

    SecurityController --> SymfonySecurity : utilise
    SymfonySecurity --> UserProvider : recherche
    UserProvider --> User : charge
    User --> Utilisateur : représente
    SymfonySecurity --> PasswordHasher : vérifie
    SymfonySecurity --> Session : gère
```

*Remarque : `Utilisateur` et `User` représentent ici la même entité métier/technique dans le diagramme ; la classe réellement implémentée dans le projet est `User`. Les composants `UserProvider`, `PasswordHasher` et `Session` représentent les mécanismes Symfony, pas nécessairement des classes créées dans ton code.*

#### 4. Règles de sécurité représentées

| **Élément** | **Comportement** |
|---|---|
| Identifiant | Adresse email unique |
| Mot de passe | Stockage sous forme de hash sécurisé |
| Authentification | Vérification par Symfony Security |
| Session | Créée après authentification réussie |
| Rôle par défaut | `ROLE_USER` |
| Administration | `ROLE_ADMIN` |
| Déconnexion | Requête `POST /logout` |
| Protection CSRF | Jeton obligatoire pour la déconnexion |
| Requête sans jeton CSRF | Refus HTTP 403 |
| Fin de session | Invalidation de la session |

**Point de validation :** le comportement de déconnexion a déjà été testé dans ton application : une requête `POST /logout` sans jeton CSRF retourne bien HTTP 403 et ne déconnecte pas l'utilisateur. La déconnexion avec un jeton valide invalide la session.

### 18. Autorisation - Contrôle `ROLE_USER` / `ROLE_ADMIN`

Ce diagramme représente le contrôle des droits d'accès dans l'application Symfony, en fonction du rôle attribué à l'utilisateur authentifié.

#### 1. Diagramme de flux – Vérification des autorisations

```mermaid
flowchart TD
    A([Début]) --> B[Utilisateur authentifié]
    B --> C[Demande d'accès à une fonctionnalité]
    C --> D[Symfony Security récupère les rôles]
    D --> E{Utilisateur possède ROLE_ADMIN ?}

    E -- Oui --> F[Accès aux fonctionnalités utilisateur]
    F --> G[Accès aux fonctionnalités administrateur]
    G --> H[Gestion des comptes utilisateurs]
    H --> I[Création, modification et suppression des utilisateurs]
    I --> J([Accès autorisé])

    E -- Non --> K{Utilisateur possède ROLE_USER ?}
    K -- Oui --> L[Accès aux fonctionnalités courantes]
    L --> M[Gestion des livres]
    M --> N[Gestion des adhérents]
    N --> O[Gestion des catégories]
    O --> P[Gestion des emprunts]
    P --> Q[Consultation du tableau de bord]
    Q --> J

    K -- Non --> R[Accès refusé]
    R --> S[Réponse HTTP 403]
    S --> T([Fin])
```

#### 2. Diagramme de séquence – Contrôle des rôles

```mermaid
sequenceDiagram
    autonumber

    actor U as Utilisateur
    participant B as Navigateur
    participant S as Symfony Security
    participant C as Controller
    participant V as Contrôle des accès

    U->>B: Demande une fonctionnalité
    B->>S: Requête HTTP
    S->>S: Vérifie l'authentification

    alt Utilisateur non authentifié
        S-->>B: Redirection vers /login
    else Utilisateur authentifié
        S->>V: Récupération des rôles

        alt ROLE_ADMIN
            V-->>S: Autorisation administrateur
            S->>C: Exécution de l'action
            C-->>B: Réponse autorisée
        else ROLE_USER
            V->>V: Vérification du rôle requis

            alt Fonctionnalité autorisée
                V-->>S: Autorisation
                S->>C: Exécution de l'action
                C-->>B: Réponse autorisée
            else Fonctionnalité réservée à l'administration
                V-->>S: Accès refusé
                S-->>B: HTTP 403
            end
        end
    end
```

#### 3. Diagramme UML – Gestion des rôles et autorisations

```mermaid
classDiagram
    direction TB

    class User {
        -int id
        -string email
        -array roles
        -string password
        -string nom
        -string prenom
        +getRoles() array
        +getUserIdentifier() string
        +getPassword() string
    }

    class SymfonySecurity {
        +isGranted(role) bool
        +getUser()
        +getUserRoles()
    }

    class AccessControl {
        +checkAuthentication()
        +checkRole()
        +denyAccess()
    }

    class Fonctionnalites {
        +dashboard()
        +gestionLivres()
        +gestionAdherents()
        +gestionCategories()
        +gestionEmprunts()
        +gestionUtilisateurs()
    }

    class ROLE_USER {
        +Acces aux fonctionnalités courantes
    }

    class ROLE_ADMIN {
        +Acces aux fonctionnalités courantes
        +Gestion des utilisateurs
    }

    User --> SymfonySecurity : authentification
    SymfonySecurity --> AccessControl : contrôle
    AccessControl --> Fonctionnalites : autorise ou refuse
    User --> ROLE_USER : rôle par défaut
    User --> ROLE_ADMIN : rôle complémentaire
    ROLE_USER --> Fonctionnalites : accès courant
    ROLE_ADMIN --> Fonctionnalites : accès étendu
```

#### 4. Matrice des droits d'accès

| **Fonctionnalité** | **`ROLE_USER`** | **`ROLE_ADMIN`** |
|---|:---:|:---:|
| Tableau de bord | ✅ | ✅ |
| Consultation des livres | ✅ | ✅ |
| Création / modification des livres | ✅ | ✅ |
| Suppression des livres | ✅ | ✅ |
| Gestion des adhérents | ✅ | ✅ |
| Gestion des catégories | ✅ | ✅ |
| Gestion des emprunts | ✅ | ✅ |
| Consultation des utilisateurs | ❌ | ✅ |
| Création des utilisateurs | ❌ | ✅ |
| Modification des utilisateurs | ❌ | ✅ |
| Suppression des utilisateurs | ❌ | ✅ |

#### 5. Règles de gestion

- RG-AUTH-01 : tout utilisateur authentifié possède au minimum le rôle `ROLE_USER`.
- RG-AUTH-02 : le rôle `ROLE_ADMIN` donne accès aux fonctionnalités courantes et à l'administration des utilisateurs.
- RG-AUTH-03 : un utilisateur `ROLE_USER` ne peut pas accéder à la gestion des comptes.
- RG-AUTH-04 : toute tentative d'accès à une fonctionnalité non autorisée doit être refusée.
- RG-AUTH-05 : les contrôles d'autorisation doivent être réalisés côté serveur, indépendamment de l'affichage des menus.

**Point de vigilance :** la matrice ci-dessus représente le périmètre fonctionnel retenu pour le diagramme. Les autorisations exactes doivent rester cohérentes avec les attributs `IsGranted`, les contrôleurs et la configuration `security.yaml` réellement présents dans le projet. Le rôle `ROLE_ADMIN` hérite fonctionnellement des droits de `ROLE_USER` ; cela ne signifie pas nécessairement qu'une hiérarchie Symfony `role_hierarchy` est configurée.

### 19. Protection CSRF - Validation des formulaires et de la déconnexion

Ce diagramme représente la protection contre les attaques CSRF (Cross-Site Request Forgery) dans l'application Symfony.

Le principe consiste à associer un jeton CSRF à chaque formulaire protégé. Lors de la soumission, Symfony vérifie que le jeton transmis est valide avant d'autoriser le traitement de la requête.

#### 1. Diagramme de flux – Validation d'un formulaire

```mermaid
flowchart TD
    A([Début]) --> B[Utilisateur demande un formulaire]
    B --> C[Symfony génère un jeton CSRF]
    C --> D[Affichage du formulaire avec le jeton]
    D --> E[Utilisateur complète le formulaire]
    E --> F[Soumission HTTP POST]
    F --> G[Réception de la requête par Symfony]
    G --> H{Jeton CSRF présent ?}

    H -- Non --> I[Rejet de la soumission]
    H -- Oui --> J{Jeton CSRF valide ?}

    J -- Non --> I
    J -- Oui --> K[Validation des données du formulaire]
    K --> L{Données valides ?}

    L -- Non --> M[Affichage des erreurs]
    M --> D

    L -- Oui --> N[Exécution du traitement métier]
    N --> O[Enregistrement en base de données]
    O --> P[Redirection vers la page appropriée]
    P --> Q([Fin])

    I --> R[Rejet de la requête]
    R --> S([Fin])
```

#### 2. Diagramme de séquence – Protection CSRF des formulaires

```mermaid
sequenceDiagram
    autonumber

    actor U as Utilisateur
    participant B as Navigateur
    participant C as Controller Symfony
    participant F as Form Component
    participant CSRF as CSRF Protection
    participant DB as MariaDB

    U->>B: Demande un formulaire
    B->>C: GET /fonctionnalite/new
    C->>F: Création du formulaire
    F->>CSRF: Génération du jeton CSRF
    CSRF-->>F: Jeton CSRF
    F-->>B: Formulaire avec jeton
    B-->>U: Affichage du formulaire

    U->>B: Saisit les données
    B->>C: POST avec données et jeton CSRF
    C->>F: Soumission du formulaire
    F->>CSRF: Vérification du jeton

    alt Jeton CSRF invalide ou absent
        CSRF-->>F: Échec de validation
        F-->>C: Formulaire invalide
        C-->>B: Rejet de la soumission
        B-->>U: Affichage d'une erreur
    else Jeton CSRF valide
        CSRF-->>F: Validation réussie
        F->>F: Validation des contraintes
        alt Données invalides
            F-->>C: Erreurs de validation
            C-->>B: Réaffichage du formulaire
        else Données valides
            F-->>C: Formulaire valide
            C->>DB: Enregistrement des données
            DB-->>C: Confirmation
            C-->>B: Redirection
            B-->>U: Affichage du résultat
        end
    end
```

#### 3. Diagramme de séquence – Protection CSRF de la déconnexion

Dans ton projet, la déconnexion utilise une requête `POST /logout` protégée par un jeton CSRF associé à l'identifiant `logout`.

```mermaid
sequenceDiagram
    autonumber

    actor U as Utilisateur
    participant B as Navigateur
    participant S as Symfony Security
    participant CSRF as CSRF Protection
    participant SS as Session

    U->>B: Clique sur Déconnexion
    B->>S: Demande de déconnexion
    S->>CSRF: Vérification du jeton logout

    alt Jeton absent ou invalide
        CSRF-->>S: Validation refusée
        S-->>B: HTTP 403 Forbidden
        Note over SS: Session conservée
        B-->>U: Accès refusé
    else Jeton valide
        CSRF-->>S: Validation réussie
        S->>SS: Invalidation de la session
        SS-->>S: Session invalidée
        S-->>B: Redirection vers /login
        B-->>U: Affichage de la connexion
    end
```

#### 4. Diagramme UML – Composants de protection CSRF

```mermaid
classDiagram
    direction TB

    class Controller {
        +new()
        +edit()
        +delete()
        +logout()
    }

    class FormComponent {
        +createForm()
        +handleRequest()
        +isSubmitted()
        +isValid()
    }

    class CsrfTokenManager {
        +getToken(tokenId)
        +isTokenValid(token)
        +removeToken(tokenId)
    }

    class CsrfToken {
        -string id
        -string value
    }

    class SymfonySecurity {
        +logout()
        +checkCsrfToken()
    }

    class Session {
        +start()
        +invalidate()
    }

    Controller --> FormComponent : utilise
    FormComponent --> CsrfTokenManager : vérifie
    CsrfTokenManager --> CsrfToken : génère et contrôle
    SymfonySecurity --> CsrfTokenManager : vérifie le jeton logout
    SymfonySecurity --> Session : invalide
```

#### 5. Règles de sécurité

| Identifiant | Règle | Comportement attendu |
|---|---|---|
| RG-CSRF-01 | Génération du jeton | Chaque formulaire protégé possède un jeton CSRF. |
| RG-CSRF-02 | Transmission du jeton | Le jeton est transmis avec la soumission du formulaire. |
| RG-CSRF-03 | Vérification | Symfony vérifie le jeton avant le traitement. |
| RG-CSRF-04 | Jeton invalide | La soumission est refusée. |
| RG-CSRF-05 | Déconnexion | La route `/logout` utilise une requête POST protégée. |
| RG-CSRF-06 | Jeton de déconnexion | Le jeton utilise l'identifiant `logout`. |
| RG-CSRF-07 | Session | La session est invalidée après une déconnexion valide. |

#### 6. Vérifications réalisées dans le projet

Les tests suivants ont déjà été effectués :

| Test | Résultat |
|---|---|
| Accès à la page de connexion | HTTP 200 |
| Connexion avec identifiants valides | HTTP 302 |
| Accès au tableau de bord après connexion | HTTP 200 |
| `POST /logout` sans jeton CSRF | HTTP 403 |
| Session après tentative sans jeton | Toujours active |
| Déconnexion avec jeton valide | Session invalidée |
| Redirection après déconnexion | Vers la connexion |

**Point important :** la protection CSRF ne remplace pas la validation métier des données. Elle protège contre les soumissions de requêtes non autorisées ; les contraintes Symfony et les contrôles métier vérifient ensuite la cohérence des données transmises.

### 20. Sécurité HTTP - En-têtes, CSP et restrictions Apache

Ce diagramme représente les protections HTTP configurées dans l'environnement de production locale de ton application Symfony. Il couvre les en-têtes de sécurité, la politique CSP (*Content Security Policy*), les restrictions Apache et la protection des fichiers sensibles.

#### 1. Diagramme de flux – Sécurisation d'une requête HTTP

```mermaid
flowchart TD
    A([Début]) --> B[Navigateur utilisateur]
    B --> C[Envoi d'une requête HTTP]
    C --> D[Serveur Apache]

    D --> E[Application des restrictions Apache]
    E --> F{Fichier ou ressource autorisé ?}

    F -- Non --> G[Refus de l'accès HTTP]
    G --> H[Réponse 403 ou 404]
    H --> Z([Fin])

    F -- Oui --> I[Transmission à PHP]
    I --> J[Exécution de Symfony]
    J --> K[Contrôle de la requête]
    K --> L[Génération de la réponse HTTP]

    L --> M[Ajout des en-têtes de sécurité]
    M --> N[Application de la politique CSP]
    N --> O[Transmission de la réponse]
    O --> P[Navigateur]

    P --> Q{Ressource conforme à la CSP ?}
    Q -- Oui --> R[Affichage de la page]
    Q -- Non --> S[Blocage de la ressource]
    R --> Z
    S --> Z
```

#### 2. Diagramme de séquence – Protection HTTP et Apache

```mermaid
sequenceDiagram
    autonumber

    actor U as Utilisateur
    participant B as Navigateur
    participant A as Apache
    participant PHP as PHP
    participant S as Symfony

    U->>B: Accède à l'application
    B->>A: Requête HTTP

    A->>A: Vérification des restrictions
    alt Accès à un fichier sensible
        A-->>B: HTTP 404
        B-->>U: Ressource inaccessible
    else Ressource autorisée
        A->>PHP: Transmission de la requête
        PHP->>S: Exécution de Symfony
        S->>S: Traitement de la requête
        S-->>PHP: Réponse applicative
        PHP-->>A: Réponse HTTP
        A->>A: Application des en-têtes HTTP
        A-->>B: Réponse sécurisée

        B->>B: Analyse de la politique CSP
        alt Ressources autorisées
            B-->>U: Affichage de la page
        else Ressources interdites
            B-->>U: Blocage des ressources concernées
        end
    end
```

#### 3. Diagramme de composants – Configuration de sécurité HTTP

```mermaid
flowchart TB
    subgraph CLIENT["Client"]
        B[Navigateur Web]
        CSPB[Moteur de contrôle CSP]
    end

    subgraph DOCKER["Docker - Environnement de production locale"]
        subgraph APACHE["Apache HTTP Server"]
            CONF[Configuration Apache]
            RESTR[Restrictions d'accès]
            HEADERS[En-têtes HTTP]
            PHP[PHP 8.5]
        end

        subgraph SYMFONY["Application Symfony"]
            APP[Contrôleurs et services]
            RESP[Réponse HTTP]
        end
    end

    subgraph PROTECTIONS["Mécanismes de protection"]
        P1[ServerTokens Prod]
        P2[ServerSignature Off]
        P3[Protection des fichiers sensibles]
        P4[Content-Security-Policy]
        P5[X-Content-Type-Options]
        P6[X-Frame-Options]
        P7[Referrer-Policy]
        P8[Permissions-Policy]
    end

    B --> CSPB
    CSPB -->|Requête| CONF
    CONF --> RESTR
    RESTR --> PHP
    PHP --> APP
    APP --> RESP
    RESP --> HEADERS
    HEADERS --> B

    CONF --> P1
    CONF --> P2
    RESTR --> P3
    HEADERS --> P4
    HEADERS --> P5
    HEADERS --> P6
    HEADERS --> P7
    HEADERS --> P8
```

#### 4. Politique CSP – Content Security Policy

La politique CSP actuellement configurée dans ton projet est :

```bash
default-src 'self';
script-src 'self' https://cdn.jsdelivr.net;
script-src-attr 'none';
style-src 'self' https://cdn.jsdelivr.net;
style-src-attr 'none';
font-src 'self' https://cdn.jsdelivr.net;
img-src 'self' data:;
connect-src 'none';
base-uri 'self';
form-action 'self';
frame-ancestors 'self';
```

Diagramme de synthèse :

```mermaid
flowchart TD
    A[Content-Security-Policy] --> B[default-src]
    A --> C[script-src]
    A --> D[style-src]
    A --> E[font-src]
    A --> F[img-src]
    A --> G[connect-src]
    A --> H[base-uri]
    A --> I[form-action]
    A --> J[frame-ancestors]

    B --> B1[Origine propre]
    C --> C1[Origine propre et jsdelivr.net]
    D --> D1[Origine propre et jsdelivr.net]
    E --> E1[Origine propre et jsdelivr.net]
    F --> F1[Origine propre et data:]
    G --> G1[Aucune connexion externe]
    H --> H1[Origine propre]
    I --> I1[Formulaires vers origine propre]
    J --> J1[Encadrement limité à origine propre]
```

**Attention :** `connect-src 'none'` interdit notamment les requêtes JavaScript `fetch`, XMLHttpRequest et WebSocket. Cette restriction devra être réévaluée si tu ajoutes des fonctionnalités AJAX.

#### 5. Tableau des en-têtes HTTP de sécurité

| En-tête | Valeur configurée | Fonction |
|---|---|---|
| `X-Content-Type-Options` | `nosniff` | Empêche le navigateur de deviner le type MIME. |
| `X-Frame-Options` | `SAMEORIGIN` | Limite l'intégration de l'application dans une iframe. |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Limite les informations transmises dans le référent HTTP. |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | Désactive certaines fonctionnalités du navigateur. |
| `Content-Security-Policy` | Politique personnalisée | Limite les ressources autorisées. |

#### 6. Restrictions Apache

| Configuration | Valeur | Objectif |
|---|---|---|
| `ServerTokens` | `Prod` | Limite les informations sur le serveur. |
| `ServerSignature` | `Off` | Supprime la signature Apache des pages d'erreur. |
| `ServerName` | `localhost` | Définit le nom du serveur local. |
| `expose_php` | `Off` | Empêche PHP de communiquer sa présence dans les en-têtes. |
| Fichiers sensibles | Accès interdit | Empêche la consultation des fichiers de configuration et journaux. |

Les fichiers suivants ont notamment été vérifiés comme inaccessibles depuis HTTP :

- .env
- .env.prod.local
- composer.json
- composer.lock
- Les fichiers de configuration de sécurité
- prod.log

#### 7. Règles de sécurité

| Identifiant | Règle | Comportement attendu |
|---|---|---|
| RG-HTTP-01 | En-têtes HTTP | Chaque réponse doit comporter les en-têtes de sécurité définis. |
| RG-HTTP-02 | CSP | Les scripts, styles, polices et images doivent respecter la politique définie. |
| RG-HTTP-03 | Ressources externes | Seules les origines explicitement autorisées sont acceptées. |
| RG-HTTP-04 | Apache | Les informations techniques du serveur doivent être limitées. |
| RG-HTTP-05 | Fichiers sensibles | Les fichiers de configuration et journaux ne doivent pas être accessibles par HTTP. |
| RG-HTTP-06 | PHP | La divulgation de la version PHP doit être désactivée. |
| RG-HTTP-07 | Iframes | L'intégration de l'application est limitée à la même origine. |

#### 8. Vérifications réalisées

| Contrôle | Résultat |
|---|---|
| Syntaxe Apache `apache2ctl -t` | ✅ Syntax OK |
| `ServerTokens Prod` | ✅ Configuré |
| `ServerSignature Off` | ✅ Configuré |
| `expose_php=Off` | ✅ Configuré |
| En-têtes HTTP de sécurité | ✅ Vérifiés |
| Politique CSP | ✅ Testée dans le navigateur |
| Fichiers sensibles | ✅ Réponses HTTP 404 |
| Présence de `X-Powered-By` | ✅ Absent |
| Signature serveur détaillée | ✅ Réduite à `Apache` |

**Point important :** ton environnement `web-prod` est une production locale accessible en HTTP. HSTS n'est volontairement pas activé. Pour un déploiement public, il faudra mettre en place HTTPS, adapter les cookies de session (`Secure`) et envisager HSTS après validation du fonctionnement HTTPS.

---

## 5. Infrastructure et maintenance

| N° | Diagramme | Contenu |
|---|---|---|
| 21 | Sauvegarde | Export MariaDB et archivage des fichiers |
| 22 | Chiffrement | Chiffrement GPG et vérification SHA-256 |
| 23 | Restauration | Déchiffrement, restauration et contrôle des données |
| 24 | Cycle de vie Docker | Installation, démarrage, arrêt et suppression |
| 25 | Stratégie de tests | Tests unitaires, intégration et fonctionnels |
| 26 | Déploiement local | Construction et lancement de l'environnement de production |

---

### 21. Sauvegarde - Export MariaDB et archivage des fichiers

Ce diagramme représente le processus de sauvegarde du projet Symfony. Il couvre l'export des bases MariaDB, l'archivage des fichiers de l'application, le chiffrement des sauvegardes et leur vérification avant copie sur le support USB.

Le processus correspond au fonctionnement du script `sauvegarde_chiffree_symfony.sh`.

#### 1. Diagramme de flux – Processus global de sauvegarde

```mermaid
flowchart TD
    A([Début de la sauvegarde]) --> B[Vérification du support USB]
    B --> C{Support USB disponible ?}

    C -- Non --> D[Arrêt de la sauvegarde]
    D --> E[Affichage d'une erreur]
    E --> Z([Fin])

    C -- Oui --> F[Création du répertoire de sauvegarde]
    F --> G[Export des bases MariaDB]

    G --> H[Base symfony]
    G --> I[Base symfony_prod]
    G --> J[Base symfony_test]

    H --> K[Création du fichier SQL]
    I --> K
    J --> K

    K --> L[Archivage des fichiers du projet]
    L --> M[Exclusion des répertoires non nécessaires]
    M --> N[Création de l'archive TAR.GZ]

    N --> O[Chiffrement des fichiers avec GPG AES256]
    O --> P[Vérification par déchiffrement temporaire]

    P --> Q{Vérification réussie ?}
    Q -- Non --> R[Arrêt et signalement de l'erreur]
    R --> Z

    Q -- Oui --> S[Copie des sauvegardes chiffrées sur USB]
    S --> T[Calcul des empreintes SHA-256]
    T --> U[Comparaison des empreintes]

    U --> V{Empreintes identiques ?}
    V -- Non --> W[Échec de la vérification]
    W --> Z

    V -- Oui --> X[Confirmation de la sauvegarde]
    X --> Y[Synchronisation du support USB]
    Y --> AA([Fin - Sauvegarde réussie])
```

#### 2. Diagramme de séquence – Export MariaDB et archivage

```mermaid
sequenceDiagram
    autonumber

    actor U as Administrateur
    participant SH as Script de sauvegarde
    participant USB as Support USB
    participant DB as MariaDB
    participant TAR as Archivage TAR.GZ
    participant GPG as Chiffrement GPG
    participant SHA as SHA-256

    U->>SH: Exécution sauvegarde_chiffree_symfony.sh
    SH->>USB: Vérification du point de montage

    alt Support USB absent
        USB-->>SH: Support indisponible
        SH-->>U: Arrêt avec erreur
    else Support USB disponible
        USB-->>SH: Support disponible

        SH->>DB: Export des bases MariaDB
        DB-->>SH: Dump SQL des trois bases

        Note over SH,DB: symfony, symfony_prod et symfony_test

        SH->>TAR: Archivage des fichiers du projet
        TAR-->>SH: Archive TAR.GZ créée

        SH->>GPG: Chiffrement AES256 du dump SQL
        GPG-->>SH: Fichier SQL chiffré

        SH->>GPG: Chiffrement AES256 de l'archive
        GPG-->>SH: Archive chiffrée

        SH->>GPG: Vérification par déchiffrement
        GPG-->>SH: Vérification réussie

        SH->>USB: Copie des fichiers chiffrés
        USB-->>SH: Copie terminée

        SH->>SHA: Calcul des empreintes SHA-256
        SHA-->>SH: Empreintes calculées

        SH->>USB: Vérification des copies
        USB-->>SH: Fichiers vérifiés

        SH-->>U: Sauvegarde terminée avec succès
    end
```

#### 3. Diagramme d'architecture – Organisation des sauvegardes

```mermaid
flowchart TB
    subgraph PROJET["Projet Symfony"]
        APP[Application Symfony]
        DOCKER[Configuration Docker]
        CONFIG[Configuration du projet]
        SCRIPTS[Scripts et documentation]
    end

    subgraph MARIADB["MariaDB"]
        DB1[(symfony)]
        DB2[(symfony_prod)]
        DB3[(symfony_test)]
    end

    subgraph BACKUP["Script sauvegarde_chiffree_symfony.sh"]
        EXPORT[Export SQL]
        ARCHIVE[Archivage TAR.GZ]
        CRYPTO[Chiffrement GPG AES256]
        VERIFY[Vérification intégrité]
    end

    subgraph LOCAL["Sauvegardes locales"]
        SQL[Dump SQL chiffré]
        TAR[Archive fichiers chiffrée]
    end

    subgraph USB["Support USB - UUID 04B6-EAC0"]
        USBSQL[Sauvegarde SQL chiffrée]
        USBTAR[Archive application chiffrée]
        HASH[Empreintes SHA-256]
    end

    DB1 --> EXPORT
    DB2 --> EXPORT
    DB3 --> EXPORT

    APP --> ARCHIVE
    DOCKER --> ARCHIVE
    CONFIG --> ARCHIVE
    SCRIPTS --> ARCHIVE

    EXPORT --> CRYPTO
    ARCHIVE --> CRYPTO
    CRYPTO --> VERIFY

    VERIFY --> SQL
    VERIFY --> TAR

    SQL --> USBSQL
    TAR --> USBTAR

    USBSQL --> HASH
    USBTAR --> HASH
```

#### 4. Contenu des sauvegardes

**Export MariaDB**

Les trois bases de données sont sauvegardées :

| Base | Utilisation |
|---|---|
| `symfony` | Environnement de développement |
| `symfony_prod` | Environnement de production locale |
| `symfony_test` | Environnement de tests PHPUnit |

Le fichier SQL contient les structures des tables, les données et les informations nécessaires à la restauration.

**Archivage des fichiers**

L'archive contient notamment :

| Élément | Sauvegarde |
|---|---|
| Application Symfony (`app/`) | Oui |
| Configuration Docker (`docker/`) | Oui |
| `docker-compose.yaml` | Oui |
| `.env` | Oui, fichier sensible |
| Scripts de gestion | Oui |
| README et documentation | Oui |
| `vendor/` | Exclu |
| `app/var/` | Exclu |

**Attention :** les fichiers `.env` contiennent des informations sensibles. Leur présence dans l'archive est acceptable ici parce que l'archive est chiffrée et que les fichiers locaux sont protégés par des permissions restrictives.

#### 5. Diagramme de sécurité – Chiffrement et intégrité

```mermaid
flowchart TD
    A[Fichiers de sauvegarde] --> B[Chiffrement GPG AES256]
    B --> C[Fichiers chiffrés]

    C --> D[Déchiffrement de contrôle]
    D --> E{Déchiffrement réussi ?}

    E -- Non --> F[Sauvegarde rejetée]
    E -- Oui --> G[Copie sur support USB]

    G --> H[Calcul SHA-256 local]
    G --> I[Calcul SHA-256 sur USB]

    H --> J[Comparaison des empreintes]
    I --> J

    J --> K{Empreintes identiques ?}
    K -- Non --> L[Erreur d'intégrité]
    K -- Oui --> M[Sauvegarde validée]

    M --> N[Conservation des fichiers chiffrés]
    N --> O[Éjection sécurisée du support USB]
```

#### 6. Règles de gestion de la sauvegarde

| Identifiant | Règle | Comportement attendu |
|---|---|---|
| RG-SAU-01 | Export MariaDB | Les trois bases doivent être exportées. |
| RG-SAU-02 | Archivage | Les fichiers nécessaires à la reconstruction du projet doivent être archivés. |
| RG-SAU-03 | Exclusions | Les répertoires explicitement exclus ne doivent pas être archivés. |
| RG-SAU-04 | Chiffrement | Les sauvegardes doivent être chiffrées avec GPG AES256. |
| RG-SAU-05 | Vérification | Chaque fichier chiffré doit être vérifié avant sa copie. |
| RG-SAU-06 | Copie USB | Les fichiers chiffrés doivent être copiés sur le support USB. |
| RG-SAU-07 | Intégrité | Les empreintes SHA-256 doivent être comparées. |
| RG-SAU-08 | Conservation | Les sauvegardes chiffrées locales doivent être conservées. |
| RG-SAU-09 | Support USB | Le support doit être synchronisé avant son retrait. |

#### 7. Résultats des vérifications réalisées

| Contrôle | Résultat |
|---|---|
| Export des trois bases MariaDB | ✅ Réussi |
| Archivage des fichiers du projet | ✅ Réussi |
| Vérification de l'archive TAR.GZ | ✅ Réussie |
| Chiffrement GPG AES256 | ✅ Réussi |
| Déchiffrement de contrôle | ✅ Réussi |
| Copie sur support USB | ✅ Réussie |
| Comparaison SHA-256 | ✅ Conforme |
| Sauvegarde locale chiffrée | ✅ Conservée |
| Synchronisation et démontage USB | ✅ Réalisés lors du contrôle manuel |

**Important :** le script réalise une sauvegarde et des contrôles d'intégrité. Il ne garantit pas à lui seul la restauration complète de l'application : celle-ci fait l'objet d'une procédure distincte, représentée dans le prochain diagramme de restauration.

### 22. Chiffrement - Chiffrement GPG et vérification SHA-256

Ce diagramme présente la sécurisation des sauvegardes du projet Symfony par chiffrement symétrique GPG (AES-256), puis leur contrôle d'intégrité à l'aide de sommes de contrôle SHA-256.

#### 1. Diagramme de flux – Chiffrement et vérification

```mermaid
flowchart TD
    A([Début du traitement]) --> B[Identifier les fichiers de sauvegarde]
    B --> C{Sauvegardes présentes ?}

    C -- Non --> E[Arrêter le traitement]
    C -- Oui --> D[Préparer le chiffrement GPG]

    D --> F[Demander la phrase secrète GPG]
    F --> G[Chiffrer le dump MariaDB]
    G --> H[Chiffrer l'archive TAR.GZ]

    H --> I{Chiffrement réussi ?}
    I -- Non --> E
    I -- Oui --> J[Produire les fichiers chiffrés]

    J --> K[Déchiffrer les fichiers dans /dev/null]
    K --> L{Vérification GPG réussie ?}

    L -- Non --> E
    L -- Oui --> M[Calculer SHA-256 des fichiers chiffrés]

    M --> N[Copier les fichiers sur le support USB]
    N --> O[Calculer SHA-256 des copies USB]

    O --> P{Empreintes identiques ?}
    P -- Non --> Q[Signaler une erreur d'intégrité]
    P -- Oui --> R[Confirmer l'intégrité des sauvegardes]

    Q --> E
    R --> S([Fin du traitement])
    E --> T([Sauvegarde non validée])
```

#### 2. Diagramme de séquence – Opérations cryptographiques

```mermaid
sequenceDiagram
    actor Admin as Administrateur
    participant Script as Script de sauvegarde
    participant GPG as GPG AES-256
    participant SHA as SHA-256
    participant USB as Support USB

    Admin->>Script: Lancer sauvegarde_chiffree_symfony.sh
    Script->>Script: Vérifier les fichiers sources

    Script->>GPG: Chiffrer le dump MariaDB
    GPG-->>Script: Fichier SQL chiffré

    Script->>GPG: Chiffrer l'archive TAR.GZ
    GPG-->>Script: Archive chiffrée

    Script->>GPG: Déchiffrer vers /dev/null
    GPG-->>Script: Résultat de vérification

    alt Déchiffrement impossible
        Script-->>Admin: Échec de vérification GPG
    else Déchiffrement réussi
        Script->>SHA: Calculer les empreintes locales
        SHA-->>Script: Empreintes SHA-256

        Script->>USB: Copier les fichiers chiffrés
        USB-->>Script: Confirmation de copie

        Script->>SHA: Calculer les empreintes USB
        SHA-->>Script: Empreintes SHA-256 USB

        Script->>Script: Comparer les empreintes

        alt Empreintes différentes
            Script-->>Admin: Échec du contrôle d'intégrité
        else Empreintes identiques
            Script-->>Admin: Sauvegarde chiffrée validée
        end
    end
```

#### 3. Diagramme d'architecture – Protection des sauvegardes

```mermaid
flowchart TB
    subgraph SOURCE["Sources des sauvegardes"]
        DB[(MariaDB)]
        APP["Fichiers du projet Symfony"]
    end

    subgraph CRYPTO["Traitement cryptographique"]
        SCRIPT["sauvegarde_chiffree_symfony.sh"]
        GPG["GPG - AES-256"]
        VERIFY["Vérification par déchiffrement"]
    end

    subgraph LOCAL["Stockage local"]
        SQL["Dump MariaDB chiffré"]
        TAR["Archive application chiffrée"]
        HASH1["Empreintes SHA-256 locales"]
    end

    subgraph USB["Support USB"]
        USBSQL["Dump chiffré copié"]
        USBTAR["Archive chiffrée copiée"]
        HASH2["Empreintes SHA-256 USB"]
    end

    DB --> SCRIPT
    APP --> SCRIPT
    SCRIPT --> GPG

    GPG --> SQL
    GPG --> TAR

    SQL --> VERIFY
    TAR --> VERIFY

    VERIFY --> HASH1
    SQL --> USBSQL
    TAR --> USBTAR

    USBSQL --> HASH2
    USBTAR --> HASH2

    HASH1 --> COMPARE{"Comparaison SHA-256"}
    HASH2 --> COMPARE

    COMPARE -->|Identiques| OK["Intégrité vérifiée"]
    COMPARE -->|Différentes| ERROR["Anomalie détectée"]
```

#### 4. Règles de sécurité

| Référence | Règle | Objectif |
|---|---|---|
| RG-CRYPT-01 | Chiffrer le dump MariaDB avec GPG AES-256. | Confidentialité des données |
| RG-CRYPT-02 | Chiffrer l'archive des fichiers du projet. | Protection du code et de la configuration |
| RG-CRYPT-03 | Protéger la phrase secrète GPG. | Empêcher l'accès non autorisé |
| RG-CRYPT-04 | Vérifier le déchiffrement après chiffrement. | Détecter un fichier chiffré inutilisable |
| RG-CRYPT-05 | Calculer les empreintes SHA-256 des fichiers locaux. | Établir une référence d'intégrité |
| RG-CRYPT-06 | Recalculer les empreintes après copie USB. | Vérifier la copie |
| RG-CRYPT-07 | Comparer les empreintes locales et USB. | Détecter une modification ou corruption |
| RG-CRYPT-08 | Signaler toute différence d'empreinte. | Empêcher la validation d'une sauvegarde incorrecte |

#### 5. Contrôles de validation

| Contrôle | Résultat attendu |
|---|---|
| Chiffrement GPG du dump SQL | Réussi |
| Chiffrement GPG de l'archive TAR.GZ | Réussi |
| Déchiffrement de contrôle | Réussi |
| Calcul SHA-256 local | Réussi |
| Copie sur le support USB | Réussie |
| Calcul SHA-256 sur USB | Réussi |
| Comparaison des empreintes | Identiques |
| Validation finale | Sauvegarde chiffrée validée |

**Point important :** GPG AES-256 assure la confidentialité des fichiers. SHA-256 permet de détecter une différence entre les fichiers locaux et leurs copies USB. En revanche, une empreinte SHA-256 seule ne garantit pas l'authenticité face à un attaquant capable de modifier à la fois le fichier et son empreinte. Pour une vérification d'authenticité indépendante, il faudrait ajouter une signature numérique protégée par une clé privée distincte.

Dans le projet, les opérations de chiffrement, de déchiffrement de contrôle et de comparaison SHA-256 ont été exécutées avec succès.

### 23. Restauration - Déchiffrement, restauration et contrôle des données

Ce diagramme décrit la procédure de restauration du projet Symfony à partir des sauvegardes chiffrées GPG : déchiffrement, import des bases MariaDB, vérification des données et contrôle de cohérence.

#### 1. Diagramme de flux – Procédure complète de restauration

```mermaid
flowchart TD
    A([Début de la restauration]) --> B[Identifier le dossier de sauvegarde]
    B --> C{Fichiers chiffrés présents ?}

    C -- Non --> X[Interrompre la restauration]
    C -- Oui --> D[Vérifier les empreintes SHA-256]

    D --> E{Empreintes conformes ?}
    E -- Non --> X
    E -- Oui --> F[Préparer l'environnement de restauration]

    F --> G[Déchiffrer le dump MariaDB]
    G --> H[Déchiffrer l'archive du projet]

    H --> I{Déchiffrement réussi ?}
    I -- Non --> X
    I -- Oui --> J[Vérifier l'archive TAR.GZ]

    J --> K[Créer les bases de restauration]
    K --> L[Importer le dump SQL]

    L --> M{Import MariaDB réussi ?}
    M -- Non --> X
    M -- Oui --> N[Comparer les nombres d'enregistrements]

    N --> O[Vérifier les versions de migrations]
    O --> P[Vérifier la cohérence des données]

    P --> Q{Contrôles conformes ?}
    Q -- Non --> X
    Q -- Oui --> R[Restaurer les fichiers de l'application]

    R --> S[Configurer les accès et permissions]
    S --> T[Contrôler la connexion Symfony - MariaDB]
    T --> U[Exécuter les tests fonctionnels]

    U --> V{Tests réussis ?}
    V -- Non --> X
    V -- Oui --> W([Restauration validée])

    X --> Y([Restauration non validée])
```

#### 2. Diagramme de séquence – Déchiffrement et import MariaDB

```mermaid
sequenceDiagram
    actor Admin as Administrateur
    participant Script as Procédure de restauration
    participant SHA as SHA-256
    participant GPG as GPG
    participant Archive as Archive TAR.GZ
    participant DB as MariaDB

    Admin->>Script: Sélectionner la sauvegarde
    Script->>SHA: Vérifier les empreintes SHA-256
    SHA-->>Script: Résultat de comparaison

    alt Empreintes incorrectes
        Script-->>Admin: Sauvegarde rejetée
    else Empreintes conformes
        Script->>GPG: Déchiffrer le dump SQL
        GPG-->>Script: Dump SQL restaurable

        Script->>GPG: Déchiffrer l'archive
        GPG-->>Archive: Archive TAR.GZ restaurable

        Script->>Archive: Vérifier le contenu
        Archive-->>Script: Archive vérifiée

        Script->>DB: Créer les bases temporaires
        DB-->>Script: Bases disponibles

        Script->>DB: Importer symfony
        DB-->>Script: Résultat de l'import

        Script->>DB: Importer symfony_prod
        DB-->>Script: Résultat de l'import

        Script->>DB: Importer symfony_test
        DB-->>Script: Résultat de l'import

        Script->>DB: Contrôler les tables et les enregistrements
        DB-->>Script: Résultats des contrôles

        Script-->>Admin: Résultat de la restauration
    end
```

#### 3. Diagramme d'architecture – Environnement de restauration

```mermaid
flowchart TB
    subgraph SUPPORT["Support de sauvegarde"]
        USB1["Dump MariaDB chiffré"]
        USB2["Archive application chiffrée"]
        HASH["Fichier de contrôle SHA-256"]
    end

    subgraph SECURITE["Contrôles de sécurité"]
        VERIFY["Vérification SHA-256"]
        GPG["Déchiffrement GPG"]
    end

    subgraph RESTAURATION["Environnement temporaire de restauration"]
        SQL["Dump SQL déchiffré"]
        TAR["Archive TAR.GZ déchiffrée"]
        DB1[(symfony_restore)]
        DB2[(symfony_prod_restore)]
        DB3[(symfony_test_restore)]
    end

    subgraph CONTROLES["Contrôles après restauration"]
        ROWS["Comparaison des enregistrements"]
        MIG["Vérification des migrations Doctrine"]
        APP["Vérification des fichiers application"]
        TESTS["Tests de connexion et fonctionnels"]
    end

    USB1 --> VERIFY
    USB2 --> VERIFY
    HASH --> VERIFY

    VERIFY --> GPG
    GPG --> SQL
    GPG --> TAR

    SQL --> DB1
    SQL --> DB2
    SQL --> DB3

    DB1 --> ROWS
    DB2 --> ROWS
    DB3 --> ROWS

    DB1 --> MIG
    DB2 --> MIG
    DB3 --> MIG

    TAR --> APP

    ROWS --> TESTS
    MIG --> TESTS
    APP --> TESTS

    TESTS --> RESULT{"Résultat des contrôles"}
    RESULT -->|Conforme| OK["Restauration validée"]
    RESULT -->|Anomalie| NOK["Restauration rejetée"]
```

#### 4. Contrôles de restauration

| Référence | Contrôle | Résultat attendu |
|---|---|---|
| RG-REST-01 | Vérifier la présence des fichiers chiffrés. | Fichiers disponibles |
| RG-REST-02 | Vérifier les empreintes SHA-256. | Empreintes identiques |
| RG-REST-03 | Déchiffrer les fichiers avec GPG. | Déchiffrement réussi |
| RG-REST-04 | Vérifier l'intégrité de l'archive TAR.GZ. | Archive exploitable |
| RG-REST-05 | Créer les bases temporaires. | Bases disponibles |
| RG-REST-06 | Importer les trois bases MariaDB. | Imports sans erreur |
| RG-REST-07 | Comparer les nombres d'enregistrements. | Correspondance avec les bases sources |
| RG-REST-08 | Comparer les versions de migrations Doctrine. | Versions identiques |
| RG-REST-09 | Vérifier les fichiers restaurés. | Archive exploitable et fichiers présents |
| RG-REST-10 | Tester les connexions applicatives. | Connexions fonctionnelles |
| RG-REST-11 | Exécuter les tests de validation. | Tests réussis |

#### 5. Résultats de la restauration déjà réalisée

La restauration de contrôle effectuée le 29 novembre 2026 a permis de vérifier les trois bases dans des bases temporaires distinctes.

| Base d'origine | Base restaurée | Résultat |
|---|---|---|
| `symfony` | `symfony_restore` | Conforme |
| `symfony_prod` | `symfony_prod_restore` | Conforme |
| `symfony_test` | `symfony_test_restore` | Conforme |

Les nombres d'enregistrements ont été comparés et correspondaient :

- `symfony_test` : 4 utilisateurs, 2 catégories, 6 livres, 6 emprunts, 13 adhérents et 2 migrations.
- `symfony` : 2 utilisateurs, 6 catégories, 16 livres, 9 emprunts, 5 adhérents et 2 migrations.
- `symfony_prod` : 1 utilisateur, aucune catégorie, aucun livre, aucun emprunt, aucune adhérente et 2 migrations.

Les versions de migrations Doctrine correspondaient également.

**Résultat :** le déchiffrement, l'import SQL et les contrôles de cohérence des trois bases ont été validés. Cette opération constitue une restauration de contrôle dans des bases temporaires ; elle ne signifie pas que les bases de production courantes ont été remplacées.

**Recommandation :** conserver cette séparation entre restauration temporaire et restauration opérationnelle. Elle permet de tester une sauvegarde sans risquer d'écraser les bases utilisées par l'application.

### 24. Cycle de vie Docker - Installation, démarrage, arrêt et suppression

Ce diagramme représente le cycle de vie de l'environnement Docker du projet Symfony : première installation, construction des conteneurs, démarrage des services, arrêt et suppression de l'environnement.

Il tient compte des scripts présents à la racine du projet :

- `first_instal.sh` : première installation.
- `docker_run.sh` : démarrage.
- `docker_stop.sh` : arrêt.
- `docker_remove.sh` : suppression.

#### 1. Diagramme de flux – Cycle de vie Docker

```mermaid
flowchart TD
    A([Début]) --> B{Docker installé ?}

    B -- Non --> C[Installer Docker et Docker Compose]
    B -- Oui --> D{Projet initialisé ?}
    C --> D

    D -- Non --> E[Exécuter first_instal.sh]
    D -- Oui --> F{Conteneurs disponibles ?}

    E --> G[Construire l'environnement Symfony]
    G --> H[Configurer les services Docker]
    H --> I[Initialiser MariaDB]
    I --> J[Installer les dépendances Symfony]
    J --> F

    F -- Non --> K[Construire les images Docker]
    F -- Oui --> L[Exécuter docker_run.sh]
    K --> L

    L --> M[Démarrer les conteneurs]
    M --> N[Vérifier les services]
    N --> O{Services opérationnels ?}

    O -- Non --> P[Consulter les journaux Docker]
    P --> Q[Corriger les anomalies]
    Q --> L

    O -- Oui --> R[Utiliser l'application Symfony]

    R --> S{Action souhaitée ?}

    S -- Continuer --> R
    S -- Arrêter --> T[Exécuter docker_stop.sh]
    T --> U[Arrêter les conteneurs]
    U --> V([Environnement arrêté])

    S -- Supprimer --> W[Exécuter docker_remove.sh]
    W --> X[Supprimer les conteneurs et ressources prévues]
    X --> Y([Environnement supprimé])
```

#### 2. Diagramme de séquence – Commandes Docker

```mermaid
sequenceDiagram
    actor Admin as Administrateur
    participant Scripts as Scripts du projet
    participant Compose as Docker Compose
    participant Web as Symfony / Apache
    participant DB as MariaDB

    Admin->>Scripts: first_instal.sh
    Scripts->>Compose: Vérifier et construire les services
    Compose->>Web: Construire l'image PHP / Apache
    Compose->>DB: Initialiser MariaDB
    DB-->>Compose: Service initialisé
    Web-->>Scripts: Environnement préparé
    Scripts-->>Admin: Installation terminée

    Admin->>Scripts: docker_run.sh
    Scripts->>Compose: docker compose up -d
    Compose->>Web: Démarrer web et web-prod
    Compose->>DB: Démarrer database
    Compose-->>Scripts: État des conteneurs
    Scripts-->>Admin: Services démarrés

    Admin->>Scripts: docker_stop.sh
    Scripts->>Compose: docker compose stop
    Compose->>Web: Arrêter les services Web
    Compose->>DB: Arrêter MariaDB
    Compose-->>Admin: Environnement arrêté

    Admin->>Scripts: docker_remove.sh
    Scripts->>Compose: Suppression selon le script
    Compose-->>Admin: Ressources ciblées supprimées
```

#### 3. Diagramme d'architecture – Services Docker

```mermaid
flowchart TB
    ADMIN["Administrateur"]

    subgraph HOST["Machine hôte Ubuntu"]
        subgraph COMPOSE["Docker Compose"]
            WEB["web<br/>Symfony développement<br/>Port 3000"]
            PROD["web-prod<br/>Symfony production locale<br/>Port 3002"]
            PMA["phpMyAdmin<br/>Port 3001"]
            DB[("database<br/>MariaDB 11.8")]
        end

        CODE["Code source partagé<br/>./app"]
        VOLUME[("Volume persistant<br/>database_data")]
    end

    ADMIN --> WEB
    ADMIN --> PROD
    ADMIN --> PMA

    WEB --> DB
    PROD --> DB
    PMA --> DB

    CODE --> WEB
    CODE --> PROD
    DB --> VOLUME
```

#### 4. États du cycle de vie Docker

```mermaid
stateDiagram-v2
    [*] --> NonInstalle

    NonInstalle --> Installation: first_instal.sh
    Installation --> Arrete: Installation réussie

    Arrete --> Demarrage: docker_run.sh
    Demarrage --> Actif: Services opérationnels
    Demarrage --> Erreur: Échec démarrage

    Erreur --> Arrete: Correction des anomalies

    Actif --> Arrete: docker_stop.sh
    Arrete --> Demarrage: Redémarrage

    Actif --> Suppression: docker_remove.sh
    Arrete --> Suppression: docker_remove.sh

    Suppression --> NonInstalle: Ressources supprimées
    NonInstalle --> [*]
```

#### 5. Rôle des quatre scripts

| Script | Fonction | Opération Docker associée |
|---|---|---|
| `first_instal.sh` | Préparer et installer le projet pour la première utilisation. | Construction et initialisation |
| `docker_run.sh` | Démarrer les services. | `docker compose up -d` |
| `docker_stop.sh` | Arrêter les services sans supprimer les conteneurs. | `docker compose stop` |
| `docker_remove.sh` | Supprimer les ressources Docker prévues par le script. | Suppression des conteneurs et ressources ciblées |

#### 6. Précautions concernant les données

| Ressource | Comportement attendu |
|---|---|
| Conteneurs Docker | Peuvent être supprimés et reconstruits. |
| Images Docker | Peuvent être reconstruites à partir des Dockerfiles. |
| Code source `./app` | Conservé sur la machine hôte. |
| Volume `database_data` | Conserve les données MariaDB si le volume n'est pas supprimé. |
| Sauvegardes | Conservées indépendamment des conteneurs. |
| Fichiers `.env` | Conservés dans le projet, sous réserve des opérations de suppression effectuées. |

**Attention :** `docker compose down -v` supprime les volumes déclarés dans le projet, ce qui peut entraîner la perte des données MariaDB. Il ne faut donc pas assimiler l'arrêt des conteneurs à la suppression de l'environnement et de ses données.

Les diagrammes décrivent le fonctionnement attendu du cycle de vie. Pour garantir une correspondance exacte avec les scripts, les commandes de suppression doivent être vérifiées dans `docker_remove.sh`, notamment concernant les volumes et les images.

### 25. Stratégie de tests - Tests unitaires, intégration et fonctionnels

Ce diagramme présente la stratégie de validation de l'application Symfony. Elle repose sur trois niveaux de tests complémentaires : les tests unitaires, les tests d'intégration et les tests fonctionnels.

L'objectif est de vérifier séparément les composants, leurs interactions avec la base de données et le comportement de l'application dans son ensemble.

#### 1. Diagramme de flux – Organisation de la stratégie de tests

```mermaid
flowchart TD
    A([Début de la campagne de tests]) --> B[Préparer l'environnement de test]
    B --> C[Configurer APP_ENV=test]
    C --> D[Utiliser la base symfony_test]

    D --> E[Exécuter les tests unitaires]
    E --> F{Tests unitaires réussis ?}

    F -- Non --> G[Analyser et corriger les anomalies]
    G --> E

    F -- Oui --> H[Exécuter les tests d'intégration]
    H --> I{Tests d'intégration réussis ?}

    I -- Non --> J[Analyser les interactions et la persistance]
    J --> H

    I -- Oui --> K[Exécuter les tests fonctionnels]
    K --> L{Tests fonctionnels réussis ?}

    L -- Non --> M[Analyser les contrôleurs et les parcours]
    M --> K

    L -- Oui --> N[Exécuter la suite complète PHPUnit]
    N --> O{Résultat global conforme ?}

    O -- Non --> P[Identifier les régressions]
    P --> G

    O -- Oui --> Q[Enregistrer les résultats]
    Q --> R([Campagne de tests validée])
```

#### 2. Diagramme de séquence – Exécution PHPUnit

```mermaid
sequenceDiagram
    actor Dev as Développeur
    participant PHPUnit
    participant Symfony as Application Symfony
    participant Doctrine
    participant DB as MariaDB - symfony_test

    Dev->>PHPUnit: Lancer la suite de tests
    PHPUnit->>Symfony: Initialiser l'environnement test
    Symfony->>Doctrine: Initialiser les services Doctrine
    Doctrine->>DB: Connexion à symfony_test
    DB-->>Doctrine: Connexion établie

    Note over PHPUnit,Symfony: Niveau 1 - Tests unitaires
    PHPUnit->>Symfony: Tester les entités et la logique isolée
    Symfony-->>PHPUnit: Résultats unitaires

    Note over PHPUnit,DB: Niveau 2 - Tests d'intégration
    PHPUnit->>Doctrine: Tester la persistance et les transactions
    Doctrine->>DB: Exécuter les opérations SQL
    DB-->>Doctrine: Résultats SQL
    Doctrine-->>PHPUnit: Résultats d'intégration

    Note over PHPUnit,DB: Niveau 3 - Tests fonctionnels
    PHPUnit->>Symfony: Simuler les requêtes HTTP
    Symfony->>Doctrine: Exécuter les opérations nécessaires
    Doctrine->>DB: Lire ou modifier les données
    DB-->>Doctrine: Résultats
    Doctrine-->>Symfony: Résultats applicatifs
    Symfony-->>PHPUnit: Réponse HTTP

    PHPUnit-->>Dev: Rapport de tests
```

#### 3. Diagramme d'architecture – Pyramide de tests

```mermaid
flowchart TB
    subgraph FONCTIONNELS["Niveau 3 - Tests fonctionnels"]
        F1["Contrôleurs Symfony"]
        F2["Routes et réponses HTTP"]
        F3["Authentification et autorisations"]
        F4["Formulaires et CSRF"]
    end

    subgraph INTEGRATION["Niveau 2 - Tests d'intégration"]
        I1["Doctrine ORM"]
        I2["Repositories"]
        I3["Persistance MariaDB"]
        I4["Transactions et services"]
    end

    subgraph UNITAIRES["Niveau 1 - Tests unitaires"]
        U1["Entités"]
        U2["Getters et setters"]
        U3["Règles métier isolées"]
        U4["Validations"]
    end

    FONCTIONNELS --> INTEGRATION
    INTEGRATION --> UNITAIRES

    DB[("Base de test<br/>symfony_test")]
    INTEGRATION --> DB
    FONCTIONNELS --> DB
```

#### 4. Détail des trois niveaux de tests

##### 4.1 Tests unitaires

Les tests unitaires vérifient le comportement individuel des composants sans dépendre d'une infrastructure complète.

| Élément testé | Objectif |
|---|---|
| Entité Livre | Vérifier les attributs et leurs accès. |
| Entité Adherent | Vérifier les informations de l'adhérent. |
| Entité Categorie | Vérifier les attributs de catégorie. |
| Entité Emprunt | Vérifier les dates et les relations. |
| Entité User | Vérifier les informations et les rôles. |
| EmpruntService | Vérifier les règles métier isolées. |

**Résultat déjà obtenu :**

- 48 tests unitaires.
- 121 assertions.

##### 4.2 Tests d'intégration

Les tests d'intégration vérifient la communication entre plusieurs composants, notamment Doctrine et MariaDB.

| Élément testé | Objectif |
|---|---|
| Persistance des entités | Vérifier les insertions et modifications. |
| Repositories | Vérifier les recherches en base. |
| Relations Doctrine | Vérifier les associations entre entités. |
| EmpruntService | Vérifier les opérations transactionnelles. |
| Verrouillage pessimiste | Vérifier la protection contre les emprunts concurrents. |
| Migrations Doctrine | Vérifier la structure de la base. |

##### 4.3 Tests fonctionnels

Les tests fonctionnels vérifient les comportements de l'application à travers les requêtes HTTP et les composants Symfony.

| Fonctionnalité | Objectif |
|---|---|
| Authentification | Vérifier la connexion et la déconnexion. |
| Gestion des livres | Tester les opérations CRUD. |
| Gestion des adhérents | Tester les opérations CRUD. |
| Gestion des catégories | Tester les opérations CRUD. |
| Gestion des emprunts | Tester la création et le retour. |
| Gestion des utilisateurs | Vérifier les droits administrateur. |
| Autorisations | Vérifier ROLE_USER et ROLE_ADMIN. |
| Protection CSRF | Vérifier le rejet des requêtes invalides. |
| Tableau de bord | Vérifier les statistiques affichées. |

#### 5. Diagramme de couverture fonctionnelle

```mermaid
flowchart TD
    A["Application Symfony"] --> B["Gestion documentaire"]
    A --> C["Gestion des utilisateurs"]
    A --> D["Gestion des emprunts"]
    A --> E["Sécurité"]

    B --> B1["Livres"]
    B --> B2["Adhérents"]
    B --> B3["Catégories"]

    C --> C1["Création utilisateur"]
    C --> C2["Modification utilisateur"]
    C --> C3["Gestion des rôles"]

    D --> D1["Création emprunt"]
    D --> D2["Contrôle disponibilité"]
    D --> D3["Retour du livre"]

    E --> E1["Authentification"]
    E --> E2["Autorisation"]
    E --> E3["Protection CSRF"]

    B1 --> T["Campagne PHPUnit"]
    B2 --> T
    B3 --> T
    C1 --> T
    C2 --> T
    C3 --> T
    D1 --> T
    D2 --> T
    D3 --> T
    E1 --> T
    E2 --> T
    E3 --> T

    T --> R["Rapport de validation"]
```

#### 6. Bilan de la campagne de tests

Les résultats consolidés de la suite PHPUnit du projet sont les suivants :

| Indicateur | Résultat |
|---|---:|
| Tests exécutés | 102 |
| Assertions | 652 |
| Tests réussis | 102 |
| Tests en échec | 0 |
| Statut global | OK |

**Répartition connue**

| Catégorie | Tests | Assertions |
|---|---:|---:|
| Tests unitaires des entités | 48 | 121 |
| Tests des contrôleurs | 42 | 458 |
| Tests du service EmpruntService | 6 | 43 |
| Autres tests et intégrations | Inclus dans le total | Inclus dans le total |
| **Total consolidé** | **102** | **652** |

*Les catégories détaillées ne constituent pas une répartition exhaustive des 102 tests : les autres tests et intégrations complètent le total.*

### 7. Critères de validation

| Référence | Critère | Condition de validation |
|---|---|---|
| RG-TEST-01 | Tests unitaires | Tous les tests réussissent. |
| RG-TEST-02 | Tests d'intégration | Les interactions entre composants sont conformes. |
| RG-TEST-03 | Tests fonctionnels | Les parcours applicatifs sont opérationnels. |
| RG-TEST-04 | Isolation des tests | Utilisation de `symfony_test`. |
| RG-TEST-05 | Non-régression | Les fonctionnalités existantes restent opérationnelles. |
| RG-TEST-06 | Rapport PHPUnit | Résultats exploitables et reproductibles. |
| RG-TEST-07 | Validation globale | Aucun test en échec. |

**Conclusion :** la campagne de tests du projet Symfony est validée sur le périmètre actuellement testé, avec **102 tests réussis et 652 assertions**. Cette validation démontre le bon fonctionnement des scénarios couverts, sans constituer une preuve exhaustive de l'absence de défauts.

### 26. Déploiement local - Construction et lancement de l'environnement de production

Ce diagramme décrit la construction de l'image Docker de production, la configuration de Symfony en mode `prod`, le raccordement à la base MariaDB `symfony_prod` et le démarrage de l'application sur le port **3002**.

#### 1. Diagramme de flux – Construction et lancement

```mermaid
flowchart TD
    A([Début du déploiement local]) --> B[Vérifier Docker et Docker Compose]
    B --> C{Environnement disponible ?}

    C -- Non --> D[Installer ou démarrer Docker]
    D --> B

    C -- Oui --> E[Vérifier docker-compose.yaml]
    E --> F[Vérifier les variables de production]
    F --> G[Contrôler APP_ENV=prod]
    G --> H[Contrôler APP_DEBUG=0]
    H --> I[Vérifier APP_SECRET]
    I --> J[Vérifier DATABASE_URL]
    J --> K[Construire l'image web-prod]

    K --> L{Construction réussie ?}
    L -- Non --> M[Analyser les erreurs de construction]
    M --> K

    L -- Oui --> N[Démarrer le service web-prod]
    N --> O[Connexion au service database]
    O --> P[Connexion à symfony_prod]
    P --> Q[Vérifier les migrations Doctrine]
    Q --> R[Charger le cache Symfony prod]
    R --> S[Vérifier Apache]

    S --> T{Services opérationnels ?}
    T -- Non --> U[Consulter les journaux Docker]
    U --> V[Corriger la configuration]
    V --> N

    T -- Oui --> W[Tester http://localhost:3002]
    W --> X{Application accessible ?}

    X -- Non --> Y[Analyser les erreurs HTTP et applicatives]
    Y --> V

    X -- Oui --> Z[Tester la page de connexion]
    Z --> AA[Tester l'authentification]
    AA --> AB[Contrôler le tableau de bord]
    AB --> AC([Déploiement local validé])
```

#### 2. Diagramme de séquence – Construction et démarrage

```mermaid
sequenceDiagram
    actor Admin as Administrateur
    participant Docker as Docker Compose
    participant Build as Construction image
    participant Prod as Conteneur web-prod
    participant Apache as Apache
    participant Symfony as Symfony prod
    participant DB as MariaDB

    Admin->>Docker: docker compose up -d --build web-prod
    Docker->>Build: Construire l'image de production
    Build-->>Docker: Image construite
    Docker->>Prod: Créer et démarrer le conteneur

    Prod->>Apache: Démarrer Apache
    Apache->>Symfony: Initialiser l'application

    Symfony->>Symfony: Charger APP_ENV=prod
    Symfony->>Symfony: Désactiver APP_DEBUG
    Symfony->>Symfony: Charger la configuration de production
    Symfony->>DB: Connexion database:3306
    DB-->>Symfony: Connexion à symfony_prod

    Symfony->>Symfony: Vérifier le cache de production
    Symfony-->>Apache: Application initialisée
    Apache-->>Prod: Service HTTP opérationnel

    Admin->>Prod: Accéder à localhost:3002
    Prod-->>Admin: Page de connexion HTTP 200
    Admin->>Prod: S'authentifier
    Prod-->>Admin: Redirection vers le tableau de bord
```

#### 3. Diagramme de composants – Environnement de production locale

```mermaid
flowchart TB
    subgraph HOTE["Machine hôte Ubuntu"]
        NAV["Navigateur Web"]

        subgraph DOCKER["Docker Compose"]
            subgraph WEBPROD["Service web-prod"]
                AP["Apache 2.4"]
                PHP["PHP 8.5"]
                SYM["Symfony 8.1"]
                CACHE["Cache Symfony prod"]
                AP --> PHP
                PHP --> SYM
                SYM --> CACHE
            end

            subgraph DATABASE["Service database"]
                MDB["MariaDB 11.8"]
                DBPROD[("Base symfony_prod")]
                VOL[("Volume database_data")]
                MDB --> DBPROD
                MDB --> VOL
            end

            PHPMY["phpMyAdmin"]
        end

        CODE["Répertoire partagé ./app"]
        ENV["app/.env.prod.local"]
    end

    NAV -->|"HTTP : 3002"| AP
    SYM -->|"DATABASE_URL"| MDB
    CODE -.->|"Code partagé"| SYM
    ENV -.->|"Configuration et secret"| SYM
    PHPMY -->|"Administration SQL"| MDB
```

#### 4. Diagramme d'état – Cycle de vie du service web-prod

```mermaid
stateDiagram-v2
    [*] --> NonConstruit

    NonConstruit --> Construction : docker compose build
    Construction --> ImageDisponible : Construction réussie
    Construction --> Erreur : Échec de construction

    Erreur --> Construction : Correction et reconstruction

    ImageDisponible --> Demarrage : docker compose up
    Demarrage --> Initialisation : Conteneur démarré

    Initialisation --> Verification : Symfony et Apache initialisés
    Initialisation --> Erreur : Échec d'initialisation

    Verification --> Operationnel : Tests réussis
    Verification --> Erreur : Tests échoués

    Operationnel --> Arret : docker compose stop
    Arret --> Demarrage : Redémarrage

    Operationnel --> Reconstruction : Modification de l'image
    Reconstruction --> Construction

    Operationnel --> [*] : Suppression du conteneur
```

#### 5. Paramètres techniques de production

| Élément | Configuration |
|---|---|
| Service Docker | `web-prod` |
| Conteneur | `symfony_web_prod` |
| Serveur HTTP | Apache 2.4 |
| Version PHP | PHP 8.5 |
| Framework | Symfony 8.1 |
| Environnement | `APP_ENV=prod` |
| Débogage | `APP_DEBUG=0` |
| Base de données | `symfony_prod` |
| Serveur SQL | MariaDB |
| Réseau SQL interne | `database:3306` |
| Port HTTP local | `3002` |
| Cache | Cache Symfony de production |
| Secret | `app/.env.prod.local` |

#### 6. Commandes de construction et de vérification

Depuis la racine du projet : `cd /var/www/html/Studi/Projet_Symfony`

**Vérifier la configuration Docker Compose :** `docker compose config --quiet`

**Construire et démarrer la production locale :** `docker compose up -d --build web-prod`

**Vérifier Apache :** `docker compose exec web-prod apache2ctl -t`

**Vérifier l'environnement Symfony :** `docker compose exec web-prod php bin/console about --env=prod`

**Vérifier les migrations :** `docker compose exec web-prod php bin/console doctrine:migrations:status --env=prod`

**Vérifier le schéma Doctrine :** `docker compose exec web-prod php bin/console doctrine:schema:validate --env=prod`

**Consulter les journaux :** `docker compose logs --tail=100 web-prod`

**Accéder à l'application :** `http://localhost:3002`

#### 7. Critères de validation du déploiement

| ID | Contrôle | Résultat attendu |
|---|---|---|
| DEP-01 | Configuration Docker Compose | Valide |
| DEP-02 | Construction de l'image | Réussie |
| DEP-03 | Démarrage de `web-prod` | Opérationnel |
| DEP-04 | Configuration Symfony | `APP_ENV=prod` |
| DEP-05 | Mode debug | Désactivé |
| DEP-06 | Connexion MariaDB | `symfony_prod` accessible |
| DEP-07 | Migrations Doctrine | À jour |
| DEP-08 | Validation du schéma | Mapping et base valides |
| DEP-09 | Configuration Apache | `Syntax OK` |
| DEP-10 | Page de connexion | HTTP 200 |
| DEP-11 | Authentification | Fonctionnelle |
| DEP-12 | Tableau de bord | Accessible après connexion |

**État du projet :** les contrôles de production locale déjà réalisés ont confirmé notamment la syntaxe Apache, la configuration de production, l'accès à la page de connexion et le fonctionnement du tableau de bord administrateur. Ce déploiement reste un environnement local, et non une mise en production sur un serveur Internet.

---

## 6. Parcours utilisateurs

| N° | Diagramme | Contenu |
|---|---|---|
| 27 | Parcours utilisateur | Connexion et navigation dans l'application |
| 28 | Parcours administrateur | Accès aux fonctions d'administration |
| 29 | Parcours d'un emprunt | Interaction entre utilisateur, contrôleur, service et base de données |
| 30 | Parcours de retour | Enregistrement et clôture d'un emprunt |

---

### 27. Parcours utilisateur - Connexion et navigation dans l'application

Ce diagramme représente le parcours d'un utilisateur de la bibliothèque depuis l'ouverture de l'application jusqu'à sa navigation dans les différentes fonctionnalités, en tenant compte de son authentification et de ses droits d'accès.

#### 1. Diagramme de flux – Parcours général de l'utilisateur

```mermaid
flowchart TD
    A([Ouverture de l'application]) --> B[Accéder à l'application]
    B --> C{Utilisateur authentifié ?}

    C -- Non --> D[Afficher la page de connexion]
    D --> E[Saisir adresse e-mail et mot de passe]
    E --> F[Soumettre le formulaire]
    F --> G{Identifiants valides ?}

    G -- Non --> H[Afficher un message d'erreur]
    H --> D

    G -- Oui --> I[Créer la session authentifiée]
    I --> J[Charger les rôles et permissions]

    C -- Oui --> J

    J --> K[Afficher le tableau de bord]
    K --> L{Choisir une fonctionnalité}

    L --> M[Gestion des livres]
    L --> N[Gestion des adhérents]
    L --> O[Gestion des catégories]
    L --> P[Gestion des emprunts]
    L --> Q[Consultation des statistiques]
    L --> R[Administration des utilisateurs]
    L --> S[Déconnexion]

    M --> T{Autorisation accordée ?}
    N --> T
    O --> T
    P --> T
    Q --> T
    R --> T

    T -- Non --> U[Accès refusé HTTP 403]
    U --> K

    T -- Oui --> V[Afficher la fonctionnalité]
    V --> W[Effectuer une opération]
    W --> X{Continuer la navigation ?}

    X -- Oui --> K
    X -- Non --> S

    S --> Y[Envoyer la requête POST avec jeton CSRF]
    Y --> Z{Jeton CSRF valide ?}

    Z -- Non --> AA[Rejeter la déconnexion HTTP 403]
    AA --> K

    Z -- Oui --> AB[Invalider la session]
    AB --> AC[Rediriger vers la connexion]
    AC --> AD([Fin de session])
```

#### 2. Diagramme de séquence – Connexion et navigation

```mermaid
sequenceDiagram
    actor Utilisateur
    participant Navigateur
    participant Apache
    participant Symfony as Symfony Security
    participant Provider as UserProvider
    participant DB as MariaDB
    participant Controller as Contrôleur
    participant Twig as Templates Twig

    Utilisateur->>Navigateur: Ouvrir l'application
    Navigateur->>Apache: GET /
    Apache->>Symfony: Transmettre la requête
    Symfony->>Symfony: Vérifier l'authentification

    alt Utilisateur non authentifié
        Symfony-->>Navigateur: Redirection vers /login
        Navigateur->>Apache: GET /login
        Apache->>Symfony: Afficher le formulaire
        Symfony-->>Navigateur: Page de connexion
        Utilisateur->>Navigateur: Saisir identifiants
        Navigateur->>Apache: POST /login
        Apache->>Symfony: Traiter les identifiants
        Symfony->>Provider: Rechercher l'utilisateur
        Provider->>DB: Requête sur User
        DB-->>Provider: Informations utilisateur
        Provider-->>Symfony: Utilisateur trouvé
        Symfony->>Symfony: Vérifier le mot de passe

        alt Identifiants valides
            Symfony->>Symfony: Créer la session
            Symfony-->>Navigateur: Redirection vers le tableau de bord
        else Identifiants invalides
            Symfony-->>Navigateur: Erreur d'authentification
        end
    end

    Utilisateur->>Navigateur: Sélectionner une rubrique
    Navigateur->>Apache: Requête HTTP
    Apache->>Symfony: Transmettre la requête
    Symfony->>Symfony: Vérifier authentification et autorisations

    alt Accès autorisé
        Symfony->>Controller: Exécuter l'action
        Controller->>DB: Lire ou modifier les données
        DB-->>Controller: Résultat
        Controller->>Twig: Préparer la vue
        Twig-->>Navigateur: Page HTML
    else Accès refusé
        Symfony-->>Navigateur: HTTP 403
    end

    opt Déconnexion
        Utilisateur->>Navigateur: Cliquer sur Déconnexion
        Navigateur->>Apache: POST /logout avec CSRF
        Apache->>Symfony: Vérifier le jeton CSRF
        Symfony->>Symfony: Invalider la session
        Symfony-->>Navigateur: Redirection vers /login
    end
```

#### 3. Diagramme de navigation – Rubriques de l'application

```mermaid
flowchart TB
    LOGIN["Page de connexion"]
    DASH["Tableau de bord"]

    LIV["Gestion des livres"]
    ADH["Gestion des adhérents"]
    CAT["Gestion des catégories"]
    EMP["Gestion des emprunts"]
    STAT["Statistiques"]
    USER["Administration des utilisateurs"]

    LOGIN --> DASH

    DASH --> LIV
    DASH --> ADH
    DASH --> CAT
    DASH --> EMP
    DASH --> STAT
    DASH --> USER

    LIV --> LIV1["Liste des livres"]
    LIV1 --> LIV2["Consulter un livre"]
    LIV1 --> LIV3["Créer un livre"]
    LIV2 --> LIV4["Modifier un livre"]
    LIV2 --> LIV5["Supprimer un livre"]

    ADH --> ADH1["Liste des adhérents"]
    ADH1 --> ADH2["Consulter un adhérent"]
    ADH1 --> ADH3["Créer un adhérent"]
    ADH2 --> ADH4["Modifier un adhérent"]
    ADH2 --> ADH5["Supprimer un adhérent"]

    CAT --> CAT1["Liste des catégories"]
    CAT1 --> CAT2["Créer une catégorie"]
    CAT1 --> CAT3["Modifier une catégorie"]
    CAT1 --> CAT4["Supprimer une catégorie"]

    EMP --> EMP1["Liste des emprunts"]
    EMP1 --> EMP2["Créer un emprunt"]
    EMP1 --> EMP3["Consulter un emprunt"]
    EMP3 --> EMP4["Enregistrer un retour"]

    USER --> USER1["Liste des utilisateurs"]
    USER1 --> USER2["Créer un utilisateur"]
    USER1 --> USER3["Modifier un utilisateur"]
    USER1 --> USER4["Supprimer un utilisateur"]

    DASH --> LOGOUT["Déconnexion"]
    LOGOUT --> LOGIN
```

#### 4. Diagramme de navigation selon les rôles

```mermaid
flowchart TD
    A([Utilisateur connecté]) --> B[Charger les rôles]
    B --> C{Rôle de l'utilisateur}

    C -->|ROLE_USER| D[Accès aux fonctionnalités courantes]
    C -->|ROLE_ADMIN| E[Accès aux fonctionnalités courantes et administration]

    D --> F[Tableau de bord]
    E --> F

    F --> G[Livres]
    F --> H[Adhérents]
    F --> I[Catégories]
    F --> J[Emprunts]
    F --> K[Statistiques]

    E --> L[Administration des utilisateurs]

    D -.-> M[Gestion des droits]
    L --> M

    M --> N{Permission accordée ?}
    N -->|Oui| O[Exécuter l'action]
    N -->|Non| P[Accès refusé HTTP 403]
```

**Remarque :** cette représentation reprend les rôles fonctionnels connus du projet. Les droits effectifs sur chaque route restent déterminés par la configuration Symfony et les contrôles d'autorisation des contrôleurs.

#### 5. Règles de gestion du parcours utilisateur

| Référence | Règle | Comportement attendu |
|---|---|---|
| PAR-01 | Authentification obligatoire | Un utilisateur non connecté est redirigé vers la connexion. |
| PAR-02 | Identification | L'utilisateur saisit son adresse e-mail et son mot de passe. |
| PAR-03 | Vérification | Symfony vérifie les identifiants avant de créer une session. |
| PAR-04 | Session | Une session authentifiée permet de naviguer dans l'application. |
| PAR-05 | Navigation | L'utilisateur accède aux fonctionnalités autorisées. |
| PAR-06 | Contrôle des rôles | Les droits dépendent des rôles attribués. |
| PAR-07 | Administration | La gestion des utilisateurs est réservée à `ROLE_ADMIN`. |
| PAR-08 | Refus d'accès | Une action non autorisée renvoie une réponse HTTP 403. |
| PAR-09 | Déconnexion | La déconnexion utilise une requête POST protégée par CSRF. |
| PAR-10 | Fin de session | Une déconnexion valide invalide la session et redirige vers `/login`. |

#### 6. Synthèse du parcours

Le parcours utilisateur repose sur cinq étapes :

1. **Accès :** ouverture de l'application et affichage de la connexion si nécessaire.
2. **Authentification :** vérification des identifiants et création de la session.
3. **Navigation :** accès au tableau de bord et aux rubriques de gestion.
4. **Autorisation :** contrôle des rôles avant l'accès aux fonctionnalités protégées.
5. **Déconnexion :** validation CSRF, invalidation de la session et retour à la page de connexion.

### 28. Parcours administrateur - Accès aux fonctions d'administration

Ce diagramme représente le parcours d'un administrateur disposant du rôle `ROLE_ADMIN`. Il décrit son authentification, l'accès à l'administration des utilisateurs, les opérations de gestion et les contrôles de sécurité associés.

#### 1. Diagramme de flux – Parcours administrateur

```mermaid
flowchart TD
    A([Ouverture de l'application]) --> B[Accéder à la page de connexion]
    B --> C[Saisir adresse e-mail et mot de passe]
    C --> D[Soumettre le formulaire]
    D --> E{Identifiants valides ?}

    E -- Non --> F[Afficher une erreur]
    F --> B

    E -- Oui --> G[Créer la session authentifiée]
    G --> H[Charger les rôles utilisateur]
    H --> I{ROLE_ADMIN présent ?}

    I -- Non --> J[Accéder au tableau de bord utilisateur]
    J --> K[Tentative d'accès à l'administration]
    K --> L[Refuser l'accès HTTP 403]

    I -- Oui --> M[Afficher le tableau de bord administrateur]
    M --> N[Accéder à l'administration des utilisateurs]
    N --> O[Afficher la liste des utilisateurs]

    O --> P{Opération souhaitée ?}

    P --> Q[Créer un utilisateur]
    P --> R[Consulter un utilisateur]
    P --> S[Modifier un utilisateur]
    P --> T[Supprimer un utilisateur]

    Q --> U[Afficher et valider le formulaire]
    R --> V[Afficher les informations]
    S --> W[Modifier les informations et les rôles]
    T --> X[Demander confirmation et vérifier la requête]

    U --> Y{Données valides ?}
    Y -- Non --> U
    Y -- Oui --> Z[Enregistrer en base]

    W --> Y
    X --> AA{Suppression autorisée ?}
    AA -- Non --> AB[Refuser la suppression]
    AA -- Oui --> AC[Supprimer l'utilisateur]

    Z --> AD[Actualiser la liste]
    V --> O
    AC --> AD
    AB --> O

    AD --> AE{Continuer l'administration ?}
    AE -- Oui --> O
    AE -- Non --> AF[Déconnexion avec jeton CSRF]

    L --> AF
    AF --> AG{Jeton CSRF valide ?}
    AG -- Non --> AH[HTTP 403 - Session conservée]
    AH --> M

    AG -- Oui --> AI[Invalider la session]
    AI --> AJ[Rediriger vers la connexion]
    AJ --> AK([Fin de session])
```

#### 2. Diagramme de séquence – Authentification et accès administrateur

```mermaid
sequenceDiagram
    actor Admin as Administrateur
    participant Browser as Navigateur
    participant Security as Symfony Security
    participant Provider as UserProvider
    participant DB as MariaDB
    participant Controller as UserController
    participant Form as UserType
    participant Hasher as UserPasswordHasherInterface

    Admin->>Browser: Saisir les identifiants
    Browser->>Security: POST /login
    Security->>Provider: Rechercher l'utilisateur
    Provider->>DB: Requête utilisateur
    DB-->>Provider: Données utilisateur
    Provider-->>Security: Utilisateur chargé
    Security->>Security: Vérifier le mot de passe

    alt Authentification réussie
        Security->>Security: Initialiser la session
        Security->>Security: Charger les rôles
        Security-->>Browser: Redirection tableau de bord

        Admin->>Browser: Accéder à la gestion des utilisateurs
        Browser->>Security: Requête HTTP
        Security->>Security: Contrôler ROLE_ADMIN

        alt ROLE_ADMIN autorisé
            Security->>Controller: Exécuter l'action
            Controller->>DB: Charger les utilisateurs
            DB-->>Controller: Résultats
            Controller-->>Browser: Liste des utilisateurs

            opt Création ou modification
                Admin->>Browser: Soumettre le formulaire
                Browser->>Controller: POST avec jeton CSRF
                Controller->>Form: Valider les données
                Form-->>Controller: Données valides
                Controller->>Hasher: Hasher le mot de passe si nécessaire
                Hasher-->>Controller: Mot de passe haché
                Controller->>DB: Enregistrer les modifications
                DB-->>Controller: Confirmation
                Controller-->>Browser: Redirection vers la liste
            end

            opt Suppression
                Admin->>Browser: Demander une suppression
                Browser->>Controller: POST avec jeton CSRF
                Controller->>Controller: Vérifier la requête
                Controller->>DB: Supprimer l'utilisateur si autorisé
                DB-->>Controller: Confirmation
                Controller-->>Browser: Redirection vers la liste
            end

        else ROLE_ADMIN absent
            Security-->>Browser: HTTP 403 - Accès refusé
        end

    else Authentification échouée
        Security-->>Browser: Erreur de connexion
    end
```

#### 3. Diagramme de composants – Administration des utilisateurs

```mermaid
flowchart TB
    ADMIN["Administrateur"]

    subgraph SECURITY["Couche sécurité Symfony"]
        AUTH["Authentification"]
        ROLE["Contrôle ROLE_ADMIN"]
        CSRF["Protection CSRF"]
    end

    subgraph CONTROLLER["Couche contrôleur"]
        UC["UserController"]
        SC["SecurityController"]
    end

    subgraph FORM["Couche formulaires"]
        UT["UserType"]
        VALID["Validation des données"]
    end

    subgraph SERVICE["Services Symfony"]
        HASH["UserPasswordHasherInterface"]
    end

    subgraph PERSISTENCE["Couche persistance"]
        UR["UserRepository"]
        USER["Entité User"]
        MDB[("MariaDB")]
    end

    ADMIN --> AUTH
    AUTH --> ROLE
    ROLE -->|Autorisé| UC
    ROLE -->|Déconnexion| SC

    UC --> CSRF
    UC --> UT
    UT --> VALID
    UC --> HASH
    UC --> UR
    UR --> USER
    USER --> MDB
```

#### 4. Diagramme UML – Structure de l'administration

```mermaid
classDiagram
    class UserController {
        +index()
        +new()
        +show()
        +edit()
        +delete()
    }

    class UserType {
        +buildForm()
        +configureOptions()
    }

    class UserRepository {
        +findAll()
        +find(id)
        +save(user)
        +remove(user)
    }

    class User {
        -id
        -email
        -roles
        -password
        -nom
        -prenom
        +getRoles()
        +getUserIdentifier()
        +getPassword()
    }

    class UserPasswordHasherInterface {
        +hashPassword(user, plainPassword)
        +isPasswordValid(user, plainPassword)
    }

    class SymfonySecurity {
        +isGranted(attribute)
        +getUser()
    }

    UserController --> UserType : utilise
    UserController --> UserRepository : utilise
    UserController --> UserPasswordHasherInterface : utilise
    UserController --> SymfonySecurity : contrôle accès
    UserRepository --> User : manipule
```

*Les noms de méthodes CRUD du diagramme sont représentatifs de l'organisation attendue ; ils ne constituent pas une affirmation sur les signatures exactes du code.*

#### 5. Matrice des droits d'accès

| Fonctionnalité | ROLE_USER | ROLE_ADMIN |
|---|:---:|:---:|
| Connexion à l'application | Oui | Oui |
| Tableau de bord | Oui | Oui |
| Gestion des livres | Oui | Oui |
| Gestion des adhérents | Oui | Oui |
| Gestion des catégories | Oui | Oui |
| Gestion des emprunts | Oui | Oui |
| Consultation des statistiques | Oui | Oui |
| Consultation des utilisateurs | Non | Oui |
| Création d'utilisateurs | Non | Oui |
| Modification des utilisateurs | Non | Oui |
| Suppression des utilisateurs | Non | Oui |
| Déconnexion | Oui | Oui |

Cette matrice représente les droits fonctionnels définis pour le projet. Leur application effective dépend des règles de sécurité configurées dans Symfony.

#### 6. Règles de gestion et sécurité

| Référence | Règle | Comportement attendu |
|---|---|---|
| ADM-01 | Authentification | L'administrateur doit être connecté. |
| ADM-02 | Autorisation | Le rôle `ROLE_ADMIN` est obligatoire pour administrer les utilisateurs. |
| ADM-03 | Création | Les données utilisateur doivent être valides. |
| ADM-04 | Identifiant | L'adresse e-mail doit être unique. |
| ADM-05 | Mot de passe | Le mot de passe est haché avant stockage. |
| ADM-06 | Attribution des rôles | Les rôles sont enregistrés dans l'entité User. |
| ADM-07 | Modification | Les modifications doivent être validées avant enregistrement. |
| ADM-08 | Suppression | La suppression doit respecter les contrôles applicatifs et CSRF. |
| ADM-09 | Protection | Un utilisateur non autorisé reçoit une réponse HTTP 403. |
| ADM-10 | Déconnexion | La déconnexion nécessite un jeton CSRF valide. |

**Points de vigilance :**

- Le projet garantit que `ROLE_USER` est toujours inclus dans les rôles retournés par `User::getRoles()`.
- `ROLE_ADMIN` donne accès aux fonctions d'administration.
- La protection contre la suppression du dernier administrateur et l'auto-suppression ne doit pas être considérée comme acquise sans vérification du code.
- Les mots de passe ne doivent jamais être enregistrés en clair.

#### 7. Synthèse du parcours administrateur

Le parcours comprend six étapes :
1. Authentification avec les identifiants personnels.
2. Chargement des rôles et vérification de `ROLE_ADMIN`.
3. Accès au tableau de bord et à l'administration des utilisateurs.
4. Exécution des opérations de création, consultation, modification et suppression.
5. Validation des formulaires, contrôle CSRF et hachage des mots de passe.
6. Déconnexion sécurisée et invalidation de la session.

### 29. Parcours d'un emprunt - Interaction entre utilisateur, contrôleur, service et base de données

Ce diagramme représente le cycle de création d'un emprunt dans l'application Symfony. Il détaille les interactions entre l'utilisateur, le `EmpruntController`, le `EmpruntService`, les repositories Doctrine et MariaDB, notamment les contrôles de disponibilité et la gestion transactionnelle.

#### 1. Diagramme de flux – Création d'un emprunt

```mermaid
flowchart TD
    A([Début]) --> B[Utilisateur connecté]
    B --> C[Accéder à la gestion des emprunts]
    C --> D[Demander la création d'un emprunt]
    D --> E[Afficher le formulaire EmpruntType]
    E --> F[Sélectionner un livre]
    F --> G[Sélectionner un adhérent]
    G --> H[Saisir la date de retour prévue]
    H --> I[Soumettre le formulaire]

    I --> J{Jeton CSRF valide ?}
    J -- Non --> K[Rejeter la requête HTTP 403]
    J -- Oui --> L{Données du formulaire valides ?}

    L -- Non --> M[Afficher les erreurs du formulaire]
    M --> E

    L -- Oui --> N[Appeler EmpruntService]
    N --> O[Ouvrir une transaction]
    O --> P[Verrouiller le livre en écriture]
    P --> Q{Livre disponible ?}

    Q -- Non --> R[Refuser la création]
    R --> S[Annuler la transaction]
    S --> T[Afficher un message d'indisponibilité]

    Q -- Oui --> U{Date de retour future ?}
    U -- Non --> V[Refuser la création]
    V --> S

    U -- Oui --> W[Créer l'entité Emprunt]
    W --> X[Définir dateEmprunt]
    X --> Y[Définir dateRetourEffective à NULL]
    Y --> Z[Associer Livre et Adhérent]
    Z --> AA[Persister et flush]
    AA --> AB[Valider la transaction]
    AB --> AC[Rediriger vers la liste des emprunts]
    AC --> AD([Fin])
```

#### 2. Diagramme de séquence – Interaction entre les composants

```mermaid
sequenceDiagram
    actor User as Utilisateur
    participant Browser as Navigateur
    participant Controller as EmpruntController
    participant Form as EmpruntType
    participant Service as EmpruntService
    participant ER as EmpruntRepository
    participant LR as LivreRepository
    participant DB as MariaDB

    User->>Browser: Demander un nouvel emprunt
    Browser->>Controller: GET /emprunt/new
    Controller->>Form: Construire le formulaire
    Form-->>Controller: Formulaire disponible
    Controller-->>Browser: Afficher le formulaire

    User->>Browser: Sélectionner livre, adhérent et date
    Browser->>Controller: POST /emprunt/new avec CSRF
    Controller->>Form: Soumettre et valider

    alt Formulaire invalide
        Form-->>Controller: Erreurs de validation
        Controller-->>Browser: Réafficher le formulaire
    else Formulaire valide
        Form-->>Controller: Données validées
        Controller->>Service: Créer l'emprunt

        Service->>DB: Début de transaction
        Service->>LR: Charger et verrouiller le livre
        LR->>DB: SELECT avec verrouillage pessimiste
        DB-->>LR: Livre chargé
        LR-->>Service: Livre verrouillé

        Service->>ER: hasEmpruntEnCoursPourLivre(livre)
        ER->>DB: Vérifier les emprunts actifs
        DB-->>ER: Résultat de disponibilité
        ER-->>Service: Disponible ou indisponible

        alt Livre déjà emprunté
            Service->>DB: Annuler la transaction
            Service-->>Controller: Refus de création
            Controller-->>Browser: Afficher l'indisponibilité
        else Livre disponible et date valide
            Service->>Service: Créer l'entité Emprunt
            Service->>DB: Persister et flush
            DB-->>Service: Enregistrement effectué
            Service->>DB: Valider la transaction
            Service-->>Controller: Emprunt créé
            Controller-->>Browser: Redirection vers les emprunts
        else Date de retour invalide
            Service->>DB: Annuler la transaction
            Service-->>Controller: Refus de création
            Controller-->>Browser: Afficher l'erreur
        end
    end
```

#### 3. Diagramme de composants – Architecture du traitement

```mermaid
flowchart TB
    USER["Utilisateur"]

    subgraph PRESENTATION["Couche présentation"]
        BROWSER["Navigateur Web"]
        CTRL["EmpruntController"]
        FORM["EmpruntType"]
        TWIG["Templates Twig"]
    end

    subgraph BUSINESS["Couche métier"]
        SERVICE["EmpruntService"]
        CHECK["Contrôle de disponibilité"]
        LOCK["Verrouillage pessimiste"]
        TRANS["Transaction Doctrine"]
    end

    subgraph PERSISTENCE["Couche persistance"]
        ER["EmpruntRepository"]
        LR["LivreRepository"]
        AR["AdherentRepository"]
        ORM["Doctrine ORM"]
    end

    subgraph DATABASE["Base de données"]
        DB[("MariaDB")]
        LIVRE[("Table livre")]
        ADHERENT[("Table adherent")]
        EMPRUNT[("Table emprunt")]
    end

    USER --> BROWSER
    BROWSER --> CTRL
    CTRL --> FORM
    CTRL --> SERVICE
    CTRL --> TWIG

    SERVICE --> CHECK
    SERVICE --> LOCK
    SERVICE --> TRANS

    SERVICE --> ER
    SERVICE --> LR
    CTRL --> AR

    ER --> ORM
    LR --> ORM
    AR --> ORM

    ORM --> DB
    DB --> LIVRE
    DB --> ADHERENT
    DB --> EMPRUNT
```

#### 4. Diagramme UML – Classes impliquées dans un emprunt

```mermaid
classDiagram
    class EmpruntController {
        +new(Request request)
        +index()
        +show(id)
        +return(id)
    }

    class EmpruntType {
        +buildForm()
        +configureOptions()
    }

    class EmpruntService {
        +createEmprunt(livre, adherent, dateRetourPrevue)
        +retournerEmprunt(emprunt)
    }

    class EmpruntRepository {
        +hasEmpruntEnCoursPourLivre(livre) bool
    }

    class LivreRepository {
        +find(id)
    }

    class Livre {
        -id
        -titre
        -auteur
        -isbn
    }

    class Adherent {
        -id
        -nom
        -prenom
        -email
        -numeroAdherent
    }

    class Emprunt {
        -id
        -dateEmprunt
        -dateRetourPrevue
        -dateRetourEffective
    }

    EmpruntController --> EmpruntType : utilise
    EmpruntController --> EmpruntService : délègue
    EmpruntController --> EmpruntRepository : consulte
    EmpruntService --> EmpruntRepository : vérifie
    EmpruntService --> LivreRepository : verrouille
    EmpruntService --> Emprunt : crée et modifie
    Emprunt --> Livre : concerne
    Emprunt --> Adherent : appartient à
```

*Les noms de méthodes du contrôleur et du service sont indicatifs lorsqu'ils ne correspondent pas à une signature vérifiée dans le code source.*

#### 5. Diagramme de séquence – Retour d'un livre

Le retour est également traité par `EmpruntService`, avec une transaction et un verrouillage pessimiste sur l'emprunt.

```mermaid
sequenceDiagram
    actor User as Utilisateur
    participant Browser as Navigateur
    participant Controller as EmpruntController
    participant Service as EmpruntService
    participant DB as MariaDB

    User->>Browser: Demander le retour d'un livre
    Browser->>Controller: POST /emprunt/{id}/return
    Controller->>Controller: Vérifier la requête et le CSRF
    Controller->>Service: Retourner l'emprunt

    Service->>DB: Début de transaction
    Service->>DB: Charger l'emprunt avec verrou pessimiste
    DB-->>Service: Emprunt chargé

    alt Emprunt déjà retourné
        Service->>DB: Annuler la transaction
        Service-->>Controller: Refuser le retour
        Controller-->>Browser: Afficher le message d'erreur
    else Emprunt non retourné
        Service->>Service: Définir dateRetourEffective
        Service->>DB: Persister et flush
        DB-->>Service: Mise à jour effectuée
        Service->>DB: Valider la transaction
        Service-->>Controller: Retour enregistré
        Controller-->>Browser: Redirection vers les emprunts
    end
```

#### 6. Structure des données enregistrées

| Table | Données principales | Rôle |
|---|---|---|
| `livre` | id, titre, auteur, isbn | Livre concerné |
| `adherent` | id, nom, prenom, email | Emprunteur |
| `emprunt` | id, date_emprunt, date_retour_prevue, date_retour_effective | Historique de l'emprunt |

Relations :

- Un livre peut avoir plusieurs emprunts successifs.
- Un adhérent peut avoir plusieurs emprunts.
- Un emprunt concerne un seul livre.
- Un emprunt appartient à un seul adhérent.

#### 7. Règles de gestion et contrôles

| Référence | Contrôle | Résultat attendu |
|---|---|---|
| EMP-PAR-01 | Utilisateur authentifié | Accès à la gestion des emprunts |
| EMP-PAR-02 | Protection CSRF | Rejet d'une requête invalide |
| EMP-PAR-03 | Validation du formulaire | Données conformes |
| EMP-PAR-04 | Date de retour prévue | Strictement postérieure à aujourd'hui |
| EMP-PAR-05 | Verrouillage du livre | Protection contre les emprunts concurrents |
| EMP-PAR-06 | Vérification de disponibilité | Un seul emprunt actif par livre |
| EMP-PAR-07 | Transaction | Cohérence de l'enregistrement |
| EMP-PAR-08 | Création | `dateRetourEffective = NULL` |
| EMP-PAR-09 | Retour | Enregistrement de la date effective |
| EMP-PAR-10 | Double retour | Opération refusée |
| EMP-PAR-11 | Historique | Conservation des emprunts précédents |

#### 8. Synthèse du traitement

Le parcours d'un emprunt repose sur les responsabilités suivantes :

1. **Utilisateur :** sélectionne le livre, l'adhérent et la date de retour.
2. **EmpruntController :** reçoit la requête et contrôle le formulaire.
3. **EmpruntService :** exécute les règles métier dans une transaction.
4. **Repositories Doctrine :** chargent les données et vérifient la disponibilité.
5. **MariaDB :** applique les verrouillages et enregistre les données.
6. **Contrôleur :** retourne le résultat à l'utilisateur.

**Point technique important :** le verrouillage pessimiste du livre et la vérification de l'existence d'un emprunt actif permettent d'éviter que deux utilisateurs créent simultanément un emprunt pour le même livre. La transaction garantit la cohérence de l'opération.

### 30. Parcours de retour - Enregistrement et clôture d'un emprunt

Ce diagramme représente le processus de retour d'un livre : identification de l'emprunt en cours, contrôle de son état, enregistrement de la date effective de retour et clôture de l'emprunt dans la base MariaDB.

Il reprend le fonctionnement validé de `EmpruntService` : transaction Doctrine, verrouillage pessimiste de l'emprunt et refus d'un second retour sur un emprunt déjà clôturé.

#### 1. Diagramme de flux – Étapes du retour

```mermaid
flowchart TD
    A([Début du retour]) --> B[Utilisateur connecté]
    B --> C[Accéder à la liste des emprunts]
    C --> D[Sélectionner l'emprunt à retourner]
    D --> E[Afficher les informations de l'emprunt]
    E --> F[Confirmer le retour du livre]
    F --> G[Envoyer la requête POST avec jeton CSRF]

    G --> H{Jeton CSRF valide ?}
    H -- Non --> I[Rejeter la requête]
    I --> Z([Fin])

    H -- Oui --> J[Appeler EmpruntService]
    J --> K[Ouvrir une transaction Doctrine]
    K --> L[Verrouiller l'emprunt en écriture]
    L --> M{Emprunt déjà retourné ?}

    M -- Oui --> N[Refuser le retour]
    N --> O[Annuler la transaction]
    O --> Z

    M -- Non --> P[Définir dateRetourEffective]
    P --> Q[Enregistrer les modifications]
    Q --> R[Exécuter flush]
    R --> S[Valider la transaction]
    S --> T[Clôturer l'emprunt]
    T --> U[Afficher la confirmation du retour]
    U --> V[Actualiser la liste des emprunts]
    V --> W([Fin du retour])
```

#### 2. Diagramme de séquence – Interaction des composants

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant B as Navigateur
    participant C as EmpruntController
    participant S as EmpruntService
    participant R as EmpruntRepository
    participant D as Doctrine / MariaDB

    U->>B: Sélectionner un emprunt
    B->>C: GET /emprunt
    C->>R: Rechercher les emprunts
    R->>D: SELECT emprunts
    D-->>R: Résultats
    R-->>C: Liste des emprunts
    C-->>B: Afficher la liste

    U->>B: Confirmer le retour
    B->>C: POST retour + jeton CSRF

    C->>C: Vérifier le jeton CSRF

    alt Jeton CSRF invalide
        C-->>B: HTTP 403 Forbidden
    else Jeton CSRF valide
        C->>S: Enregistrer le retour
        S->>D: BEGIN TRANSACTION
        S->>R: Charger et verrouiller l'emprunt
        R->>D: SELECT ... FOR UPDATE
        D-->>R: Emprunt verrouillé
        R-->>S: Objet Emprunt

        alt Emprunt déjà retourné
            S-->>C: Refuser le retour
            S->>D: ROLLBACK
            C-->>B: Afficher un message d'erreur
        else Emprunt encore en cours
            S->>S: Définir dateRetourEffective
            S->>D: UPDATE emprunt
            S->>D: COMMIT
            S-->>C: Retour enregistré
            C-->>B: Redirection avec confirmation
            B-->>U: Afficher le retour confirmé
        end
    end
```

#### 3. Diagramme d'activité – Traitement métier

```mermaid
flowchart TD
    A([Début]) --> B[Recevoir la demande de retour]
    B --> C[Identifier l'emprunt]
    C --> D[Début de transaction]
    D --> E[Verrouillage pessimiste de l'emprunt]
    E --> F[Charger l'emprunt depuis MariaDB]
    F --> G{Emprunt existant ?}

    G -- Non --> H[Signaler un emprunt introuvable]
    H --> I[Annuler la transaction]

    G -- Oui --> J{dateRetourEffective renseignée ?}

    J -- Oui --> K[Signaler un retour déjà effectué]
    K --> I

    J -- Non --> L[Définir la date effective du retour]
    L --> M[Persister la modification]
    M --> N[Doctrine flush]
    N --> O[Valider la transaction]
    O --> P[Emprunt clôturé]

    I --> Q([Fin])
    P --> Q
```

#### 4. Diagramme UML – Relations entre les composants

```mermaid
classDiagram
    class EmpruntController {
        +index()
        +retour(id)
    }

    class EmpruntService {
        +retournerEmprunt(emprunt)
    }

    class EmpruntRepository {
        +find(id)
    }

    class Emprunt {
        -id: int
        -dateEmprunt: DateTime
        -dateRetourPrevue: DateTime
        -dateRetourEffective: DateTime
        +getDateRetourEffective()
        +setDateRetourEffective(date)
    }

    class Livre {
        -id: int
        -titre: string
        -auteur: string
        -isbn: string
    }

    class Adherent {
        -id: int
        -nom: string
        -prenom: string
        -email: string
    }

    class Doctrine {
        +beginTransaction()
        +flush()
        +commit()
        +rollBack()
    }

    EmpruntController --> EmpruntService : utilise
    EmpruntController --> EmpruntRepository : consulte
    EmpruntService --> EmpruntRepository : charge l'emprunt
    EmpruntService --> Doctrine : transaction
    EmpruntRepository --> Emprunt : retourne
    Emprunt "0..*" --> "1" Livre : concerne
    Emprunt "0..*" --> "1" Adherent : appartient à
```

*Remarque : les signatures de méthodes présentées dans ce diagramme UML sont indicatives. Elles ne constituent pas une transcription garantie des signatures exactes du code source.*

#### 5. Diagramme d'états – Cycle de vie d'un emprunt

```mermaid
stateDiagram-v2
    [*] --> EnCours : Création de l'emprunt

    EnCours --> EnRetard : Date prévue dépassée
    EnCours --> Retourne : Retour enregistré

    EnRetard --> Retourne : Retour enregistré

    Retourne --> [*] : Emprunt clôturé

    note right of EnCours
        dateRetourEffective = NULL
    end note

    note right of EnRetard
        dateRetourEffective = NULL
    end note

    note right of Retourne
        dateRetourEffective renseignée
        Emprunt clôturé
    end note
```

#### 6. Règles de gestion associées

| Référence | Règle de gestion |
|---|---|
| RET-01 | Seul un emprunt existant peut être retourné. |
| RET-02 | Le retour est déclenché par une requête POST protégée par CSRF. |
| RET-03 | Le traitement utilise une transaction Doctrine. |
| RET-04 | L'emprunt est verrouillé en écriture pendant le traitement. |
| RET-05 | Un emprunt déjà retourné ne peut pas être retourné une seconde fois. |
| RET-06 | La date effective du retour est enregistrée dans `dateRetourEffective`. |
| RET-07 | La modification est persistée avant la validation de la transaction. |
| RET-08 | La transaction est annulée en cas d'échec du traitement. |
| RET-09 | Un emprunt retourné est considéré comme clôturé. |
| RET-10 | La clôture rend le livre disponible pour un nouvel emprunt, sous réserve qu'aucun autre emprunt actif ne le concerne. |

#### 7. Résultat attendu dans la base MariaDB

Exemple illustratif avant et après le retour :

| Champ | Avant le retour | Après le retour |
|---|---|---|
| `id` | 12 | 12 |
| `livre_id` | 5 | 5 |
| `adherent_id` | 3 | 3 |
| `dateEmprunt` | 2026-11-25 | 2026-11-25 |
| `dateRetourPrevue` | 2026-11-30 | 2026-11-30 |
| `dateRetourEffective` | `NULL` | 2026-11-30 |

**Conclusion :** le retour est enregistré par `EmpruntService`. La date effective est renseignée, la transaction est validée et l'emprunt passe de l'état `EnCours` ou `EnRetard` à l'état `Retourne`. La traçabilité du prêt est conservée dans la base de données : l'enregistrement de l'emprunt n'est pas supprimé.

---
<div align="center">
  <sub>© 2026–2027 — Michael Lienhart | <a href="https://lienhartm.github.io/lm/">WebSite LM</a></sub>
</div>
