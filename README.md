# Projet Docker - PHP + MySQL

## Structure du projet

```
docker-project/
├── Dockerfile           # Image Docker pour PHP
├── docker-compose.yaml  # Orchestration des services
├── secrets/
│   └── db_password.txt  # Mot de passe MySQL (secret)
└── app/
    └── index.php        # Application PHP
```

## Installation rapide

### 1. Installer Docker Desktop (Windows)
- Télécharge: https://www.docker.com/products/docker-desktop
- Installe et redémarre ton PC

### 2. Ouvrir le projet dans VSCode

```bash
# Dans VSCode, ouvre le terminal (Ctrl+`)
# Navigue dans le dossier du projet
cd C:\Users\chris\Desktop\docker-project
```

### 3. Démarrer l'application

```bash
docker-compose up
```

Ou avec rebuild de l'image:
```bash
docker-compose up --build
```

### 4. Accéder à l'application

Ouvre ton navigateur et va à: **http://localhost:8080**

## Commandes utiles

### Voir les logs en direct
```bash
docker-compose logs -f
```

### Arrêter les services
```bash
docker-compose down
```

### Arrêter et supprimer les volumes
```bash
docker-compose down -v
```

### Exécuter une commande dans un conteneur
```bash
# Accéder à MySQL
docker-compose exec database mysql -u root -p myapp

# Exécuter du code PHP
docker-compose exec web php -r "phpinfo();"
```

### Voir les conteneurs en cours d'exécution
```bash
docker-compose ps
```

## Comment ça fonctionne

**Dockerfile**: Crée une image personnalisée basée sur PHP 8.2 avec Apache et les extensions MySQL.

**docker-compose.yaml**: 
- `web`: Conteneur PHP/Apache (port 8080)
- `database`: Conteneur MySQL (port 3306)
- Connectés via le réseau `app_network`
- Mot de passe stocké dans `secrets/`

**Secrets**: Le mot de passe MySQL est lu depuis un fichier, pas hardcodé.

**Volumes**:
- `./app:/var/www/html` → Modification des fichiers = mise à jour en direct
- `db_data:/var/lib/mysql` → Les données MySQL persistent

## Modificationner l'application

Édite les fichiers dans `app/` (index.php) → Actualise ton navigateur, c'est dynamique!

## Passer de PHP à Node.js/Python

Pour changer l'image dans `docker-compose.yaml`:
```yaml
web:
  image: node:18        # ou python:3.11, etc.
```

## Besoin d'aide?

```bash
# Voir les images
docker images

# Voir tous les conteneurs (actifs et inactifs)
docker ps -a

# Supprimer une image
docker rmi nom_image

# Nettoyer les images inutilisées
docker image prune
