# ADR-0001: Migrer le frontend statique vers Astro (composants compilés en HTML pur)

## Status

Proposed

## Context

Le frontend `_static/` contient 8 pages HTML statiques avec TailwindCSS/DaisyUI et des composants Lit pour les parties dynamiques. Problèmes actuels :

- **Duplication** : navbar, footer, boilerplate `<head>`, config Tailwind — copiés dans chaque fichier HTML
- **Pas de build** : tout via CDN, pas de purge CSS, pas de minification
- **Incohérence** : `DESIGN-SYSTEM.md` interdit les frameworks JS, mais Lit est déjà utilisé

## Decision

Migrer vers **Astro en mode statique** (`output: 'static'`) :

1. **Composants `.astro`** pour le layout partagé (navbar, footer, head) et les pages — compiles en HTML pur
2. **Lit reste en islands** — les parties dynamiques (profile, mail, hot-or-not, browse) restent en Lit, hydratées côté client via `client:load`
3. **TailwindCSS buildé localement** — npm deps, purge au build, CSS compilé (plus de CDN)
4. **PHP = API REST uniquement** — les vues PHP ne sont plus servies aux utilisateurs
5. **Output dans `_static/`** — même répertoire, même routing Nginx, zéro changement déploiement

## Architecture

```
_frontend/                          # Source Astro (à créer)
  src/
    layouts/
      base.astro                    # Layout racine : <head>, Tailwind, footer
    components/
      navbar.astro                  # Navbar partagée (server-rendered)
      footer.astro                  # Footer partagé
      head.astro                    # <head> avec meta, CSS, fonts
    pages/
      index.astro                   # Landing page
      login.astro                   # Login (shell statique + vanilla JS)
      signup.astro                  # Inscription
      profile.astro                 # Profil (Lit island)
      profile-view.astro            # Voir profil (Lit island)
      mail.astro                    # Messages (Lit island)
      hot-or-not.astro              # Hot or Not (Lit island)
      browse.astro                  # Parcourir (Lit island)
    css/
      valentine.css                 # Design tokens, utilities
      animations.css                # Keyframes, effects
      navbar.css                    # Navbar styles
      ...                           # Autres CSS spécifiques
  public/
    img/                            # Images statiques (copiées telles quelles)
  astro.config.mjs
  package.json
  tailwind.config.mjs

_static/                            # BUILD OUTPUT (généré par Astro)
  *.html                            # HTML compilé (remplace les .html actuels)
  components/                       # Lit components (INCHANGÉS, pas dans le build Astro)
  _astro/                           # CSS compilé + assets traités
  img/                              # Copié depuis public/
```

## Key Choices

- **Lit islands** : garder les composants Lit existants, pas de réécriture vanilla JS pour l'instant
- **Même `_static/`** : le build Astro output directement dans `_static/`, Nginx sert le même répertoire
- **TailwindCSS local** : npm deps + purge au build (fin du CDN tailwindcss.com)
- **CSS files** : déplacés vers `_frontend/src/css/`, importés dans les layouts Astro, traités par le pipeline

## Lit + TailwindCSS purge

Les composants Lit utilisent des classes Tailwind dans leurs `html` template literals. Astro/TailwindCSS ne les scanne pas par défaut. Solution : ajouter le chemin des composants Lit au `content` du `tailwind.config.mjs` :

```js
content: ['./_frontend/src/**/*.{astro,html}', './_static/components/*.js']
```

## Consequences

- **Avant** : 8 fichiers HTML dupliqués, CDN, pas de build
- **Après** : composants DRY, CSS compilé & purgé, HTML statique optimisé
- **Migration** : peut se faire page par page (Astro supporte les pages statiques mixtes)
- **Déploiement** : inchangé (Nginx sert `_static/`)
- **Git** : `_frontend/` tracké, `_static/` potentiellement gitignoré en tant que build artifact
