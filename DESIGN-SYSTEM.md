# ddSeekYou — Design System

Ce document décrit le design system complet du site ddSeekYou (landing page `/_static/index.html`). Il sert de **référence unique** pour redessiner toutes les pages du CMS (login, signup, profil, dashboard, messagerie, etc.) en conservant une cohérence visuelle parfaite.

> **IMPORTANT** : Toutes les pages doivent être des fichiers HTML statiques autonomes (`/_static/*.html`). Pas de React, Next.js, Lit, ni aucun framework JS. Utiliser TailwindCSS CDN + DaisyUI + Lucide + vanilla JS uniquement.

---

## 1. Stack technique

```
- HTML5 sémantique, lang="fr", data-theme="valentine"
- TailwindCSS 3.x via CDN (tailwindcss.com)
- DaisyUI 4.12.14 via CDN (full.min.css)
- Lucide icons via CDN (unpkg.com/lucide@latest/dist/umd/lucide.min.js)
- Google Fonts : Inter (weights 300, 400, 500, 600, 700)
- Vanilla JS (aucune dépendance)
```

### Boilerplate `<head>` — copier/coller tel quel

```html
<!DOCTYPE html>
<html lang="fr" data-theme="valentine">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ddSeekYou – [Titre de la page]</title>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.14/dist/full.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        bg:      '#FFF9F8',
                        primary: '#F46A84',
                        hover:   '#E5526F',
                        dark:    '#2C3550',
                        gray:    '#687180',
                        border:  '#F1E9E7',
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <link rel="stylesheet" href="/_static/css/valentine.css">
    <link rel="stylesheet" href="/_static/css/navbar.css">
    <link rel="stylesheet" href="/_static/css/animations.css">
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
```

### `<body>` — classes systématiques

```html
<body class="bg-bg text-dark font-sans antialiased">
```

### Fin de page — script minimal requis

```html
<script>
    document.addEventListener('DOMContentLoaded', () => {
        lucide.createIcons();

        /* Scroll reveal (IntersectionObserver) */
        const revealEls = document.querySelectorAll('.anim-reveal, .anim-stagger');
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach(e => {
                    if (e.isIntersecting) {
                        e.target.classList.add('visible');
                        io.unobserve(e.target);
                    }
                });
            }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
            revealEls.forEach(el => io.observe(el));
        } else {
            revealEls.forEach(el => el.classList.add('visible'));
        }
    });
</script>
```

---

## 2. Palette de couleurs

| Token        | Hex          | Usage                                      |
|--------------|--------------|--------------------------------------------|
| `bg`         | `#FFF9F8`    | Fond de page (rose pâle très chaud)        |
| `primary`    | `#F46A84`    | Couleur principale, CTA, accents            |
| `hover`      | `#E5526F`    | Hover state des boutons primary             |
| `dark`       | `#2C3550`    | Titres, texte principal                     |
| `gray`       | `#687180`    | Texte secondaire, descriptions              |
| `border`     | `#F1E9E7`    | Bordures cards, séparateurs, avatars        |
| `white`      | `#FFFFFF`    | Fond des cards, navbar, modals              |
| `#FDFBFA`    | —            | Fond de sections alternées (légèrement plus rose que bg) |
| `#F7F0EC`    | —            | Fond décoratif beige (hero image backdrop)  |
| `#D94468`    | —            | Guillemets de témoignages, accents forts    |

### Opacités fréquentes

```text
primary/[0.04]   →  blobs décoratifs, gradients très subtils
primary/[0.06]   →  blobs, hover background nav
primary/[0.07]   →  fond des badges étapes, CTA section
primary/[0.08]   →  fond des icônes cercle, drawer hover
primary/[0.10]   →  badges pill (ex: "Nos recommandations")
primary/10       →  (= primary/[0.10], syntaxe Tailwind)
primary/20       →  guillemets témoignages variantes
primary/[0.20]   →  border hover sur conseils
```

### Dégradés

```css
/* Gradient primary (boutons, texte) */
linear-gradient(135deg, #F46A84 0%, #E5526F 50%, #D94468 100%)

/* Gradient border subtil (hover cards) */
linear-gradient(135deg, rgba(244,106,132,0.18), rgba(244,106,132,0.04), rgba(244,106,132,0.12))

/* Gradient section divider */
linear-gradient(90deg, transparent, rgba(244,106,132,0.12), transparent)

/* Gradient footer accent line */
linear-gradient(to right, transparent, rgba(244,106,132,0.20), transparent)

/* Gradient CTA section background */
linear-gradient(to bottom right, rgba(244,106,132,0.07), rgba(244,106,132,0.04), transparent)

/* Radial body texture (fixe, derrière tout) */
radial-gradient(ellipse 80% 60% at 20% 10%, rgba(244,106,132,0.03) 0%, transparent 60%),
radial-gradient(ellipse 60% 50% at 85% 80%, rgba(244,106,132,0.025) 0%, transparent 55%)
```

---

## 3. Typographie

| Élément          | Taille mobile      | Taille desktop         | Font         | Poids   |
|------------------|--------------------|------------------------|--------------|---------|
| H1 hero          | `text-[2.2rem]`    | `lg:text-[3.4rem]`     | Inter        | 700     |
| H2 section       | `text-2xl` (1.5rem)| `md:text-4xl` (2.25rem)| Inter        | 700     |
| H3 card          | `text-base`        | `sm:text-lg`           | Inter        | 600     |
| Body             | `text-[0.85rem]` — `text-base` | —            | Inter        | 400     |
| Body large       | `text-base`        | `md:text-xl`           | Inter        | 400     |
| Small / metadata | `text-[0.82rem]`   | `sm:text-sm`           | Inter        | 400     |
| Button           | `text-[0.9rem]` — `text-lg` | —               | Inter        | 600     |
| Badge pill       | `text-sm`          | —                      | Inter        | 600     |

### Règles de leading

- Titres H1 : `leading-[1.12]`
- Titres H2 : line-height par défaut (Tailwind)
- Corps de texte : `leading-relaxed` (1.625)
- Petits textes : `leading-relaxed`

### Tracking

- H1 hero : `tracking-tight`
- Tout le reste : default

---

## 4. Espacement & Layout

### Conteneurs

```html
<!-- Page width (hero, sections principales) -->
<div class="max-w-7xl mx-auto px-6 lg:px-10">

<!-- Page width étroit (témoignages, conseils) -->
<div class="max-w-6xl mx-auto px-6">

<!-- Centré, max étroit (CTA final) -->
<div class="max-w-4xl mx-auto px-6">

<!-- Carte flottante -->
<div class="max-w-5xl mx-auto px-6">
```

### Padding vertical sections

```html
<!-- Section standard -->
class="py-16 md:py-20 lg:py-28"

<!-- Section avec plus d'air (hero, comment ça marche) -->
class="py-16 md:py-24 lg:py-32"

<!-- Section légère (CTA final) -->
class="py-16 md:py-24"

<!-- Footer -->
class="py-6 md:py-8"
```

### Gaps dans les grilles

```html
<!-- Grille 4 colonnes (comment ça marche) -->
gap-10 sm:gap-8 lg:gap-8

<!-- Grille 2 colonnes (conseils) -->
gap-5 sm:gap-6

<!-- Grille témoignages -->
gap-6 sm:gap-7

<!-- Hero grid -->
gap-10 lg:gap-8
```

### Breakpoints

```text
sm  = 640px    (petit tablette)
md  = 768px    (tablette / desktop small)
lg  = 1024px   (desktop)
```

---

## 5. Composants

### 5.1 Navbar

**Desktop** : fixe en haut, hauteur `h-[90px]`, glass effect, centrée.

```html
<nav id="navbar" class="anim-nav fixed top-0 inset-x-0 z-50 h-[90px] glass
     shadow-[0_1px_3px_rgba(0,0,0,0.04)] transition-shadow duration-300
     flex items-center px-[clamp(1rem,4vw,3rem)]">
```

- **Logo** : SVG coeur 24x24 `text-primary` + texte `ddSeekYou` en `font-bold text-[1.35rem] text-dark`
- **Liens nav** : `rounded-full`, `text-[0.925rem] font-medium text-gray`, hover → `text-primary hover:bg-primary/[0.06]`
- **Pill animée** : `.navbar__pill` (border rose, fond rose très pâle, animée via JS left/width)
- **CTA desktop** : `btn-spring btn-shimmer glow-primary`, `rounded-full`, `px-5 py-2.5`

**Mobile** : hamburger → drawer droite (`w-[min(320px,85vw)]`) + overlay sombre.

**Scroll** : ajoute `shadow-premium` quand `scrollY > 10`.

### 5.2 Boutons

#### Bouton primaire CTA (grand)

```html
<a href="/signup"
   class="btn-elevated btn-spring btn-shimmer glow-primary
          inline-flex items-center justify-center gap-2.5
          px-9 py-4 bg-primary text-white rounded-[2rem]
          text-lg font-semibold no-underline">
    <i data-lucide="heart" class="w-5 h-5"></i>
    Texte du bouton
</a>
```

#### Bouton primaire (moyen, navbar)

```html
<a href="/login"
   class="inline-flex items-center gap-1.5 px-5 py-2.5
          bg-primary text-white rounded-full
          text-[0.9rem] font-semibold no-underline shrink-0
          btn-spring btn-shimmer glow-primary hover:bg-hover">
    Se connecter
</a>
```

#### Bouton secondaire (outline)

```html
<a href="/login"
   class="inline-flex items-center gap-2 px-6 py-3
          rounded-full border border-border bg-white
          text-dark font-medium no-underline
          transition-all duration-300
          hover:border-primary/30 hover:shadow-md hover:-translate-y-0.5">
    Se connecter
</a>
```

#### Classe d'icône dans un cercle (mini-bouton)

```html
<span class="shrink-0 w-7 h-7 rounded-full bg-primary/10
             flex items-center justify-center">
    <i data-lucide="heart" class="w-3.5 h-3.5 text-primary"></i>
</span>
```

### 5.3 Cards

#### Card blanche standard (floating card)

```html
<div class="bg-white rounded-[24px] md:rounded-[30px]
            shadow-premium p-6 sm:p-8 md:p-10 card-hover">
    <!-- contenu -->
</div>
```

#### Card avec bordure + hover gradient (témoignages)

```html
<div class="testimonial-hover group flex flex-col items-center text-center
            p-6 sm:p-7 rounded-[24px] bg-white border border-border
            gradient-border card-glow">
    <!-- contenu -->
</div>
```

#### Card conseil (icône + texte, horizontal)

```html
<div class="flex gap-4 sm:gap-5 p-5 sm:p-6 rounded-2xl
            border border-border bg-bg card-hover
            hover:border-primary/20">
    <div class="shrink-0 w-11 h-11 sm:w-12 sm:h-12 rounded-xl
                bg-primary/10 flex items-center justify-center">
        <i data-lucide="camera" class="w-5 h-5 sm:w-6 sm:h-6 text-primary"></i>
    </div>
    <div>
        <h3 class="text-[0.95rem] sm:text-base font-semibold text-dark mb-1">Titre</h3>
        <p class="text-gray text-[0.82rem] sm:text-sm leading-relaxed">Description.</p>
    </div>
</div>
```

#### Card fonctionnalité (icône cercle + texte, vertical)

```html
<div class="flex items-start gap-3 sm:gap-4">
    <div class="shrink-0 w-11 h-11 sm:w-14 sm:h-14 rounded-full
                bg-primary/[0.08] flex items-center justify-center">
        <i data-lucide="shield-check" class="w-5 h-5 sm:w-6 sm:h-6 text-primary"></i>
    </div>
    <div>
        <h3 class="font-semibold text-dark text-base sm:text-lg mb-1">Titre</h3>
        <p class="text-gray text-[0.82rem] sm:text-sm leading-relaxed">Description.</p>
    </div>
</div>
```

### 5.4 Icônes

```html
<!-- Icône Lucide standard -->
<i data-lucide="nom-de-licone" class="w-5 h-5 text-primary"></i>

<!-- Tailles fréquentes -->
w-3.5 h-3.5   →  mini (dans un cercle petit)
w-4 h-4       →  petit (bouton)
w-5 h-5       →  standard
w-6 h-6       →  moyen (dans une card)
w-7 h-7       →  grand (steps mobile)
w-9 h-9       →  grand (steps desktop)
w-10 h-10     →  very grand (CTA icon)
w-12 h-12     →  hero CTA icon
```

**Icônes disponibles** (utilisées dans le projet) :
`heart`, `shield-check`, `user-check`, `user-plus`, `search-heart`, `message-circle`, `sparkles`, `camera`, `pencil`, `message-square`, `quote`, `lightbulb`, `home`, `circle-question`, `log-in`, `menu`, `x`

### 5.5 Badges / Pills

```html
<!-- Badge texte -->
<span class="inline-block px-4 py-1.5 mb-4 rounded-full
             bg-primary/10 text-primary text-sm font-semibold">
    Nos recommandations
</span>

<!-- Step number badge -->
<span class="step-number">1</span>
<!-- (positionné absolute top-right de l'icone cercle) -->
```

### 5.6 Séparateurs

```html
<!-- Ligne gradient douce (entre sections) -->
<div class="section-divider max-w-3xl mx-auto my-2"></div>

<!-- Ligne accent footer -->
<div class="absolute top-0 left-0 right-0 h-[2px]
            bg-gradient-to-r from-transparent via-primary/20 to-transparent"></div>

<!-- Underline titre section -->
<span class="inline-block w-12 h-1 rounded-full bg-primary"></span>
```

### 5.7 Témoignages (composant spécifique)

```html
<!-- Avatar -->
<div class="testimonial-avatar w-24 h-24 sm:w-28 sm:h-28 rounded-full
            overflow-hidden border-4 border-border mb-5 sm:mb-6">
    <img src="URL" alt="Nom" class="w-full h-full object-cover">
</div>

<!-- Guillemet ouvrant -->
<span class="absolute -left-0.5 sm:-left-1 -top-2 sm:-top-2.5
             text-[2.2rem] sm:text-[2.8rem] leading-none font-black
             text-[#D94468] select-none">&ldquo;</span>

<!-- Texte -->
<p class="text-gray text-[0.85rem] sm:text-[0.9rem] leading-relaxed italic
          pl-4 sm:pl-5">
    Citation...
</p>

<!-- Nom + age -->
<p class="mt-4 sm:mt-5 font-semibold text-dark">Marie</p>
<p class="text-gray text-sm">62 ans</p>
```

### 5.8 Sections CTA (appel à l'action)

```html
<section class="py-16 md:py-24">
    <div class="max-w-4xl mx-auto px-6 text-center">
        <div class="anim-reveal p-8 sm:p-10 md:p-16 rounded-3xl
                    bg-gradient-to-br from-primary/[0.07] via-primary/[0.04] to-transparent
                    border border-primary/10 shadow-premium relative overflow-hidden">
            <!-- Glow décoratif -->
            <div class="absolute top-0 left-1/2 -translate-x-1/2
                        w-[400px] h-[400px] bg-primary/[0.06] rounded-full
                        blur-3xl pointer-events-none -translate-y-1/2"></div>
            <div class="relative">
                <!-- Icone, titre, sous-titre, bouton -->
            </div>
        </div>
    </div>
</section>
```

### 5.9 Formulaires (à créer pour login/signup)

> Pas encore implémenté. Voici les conventions à suivre :

```html
<!-- Input standard -->
<div class="flex flex-col gap-1.5">
    <label for="email" class="text-sm font-medium text-dark">Adresse email</label>
    <input type="email" id="email" placeholder="vous@exemple.fr"
           class="w-full px-4 py-3 rounded-xl border border-border bg-white
                  text-dark text-[0.95rem]
                  outline-none transition-all duration-300
                  focus:border-primary focus:ring-2 focus:ring-primary/10
                  placeholder:text-gray/50">
</div>

<!-- Select -->
<select class="w-full px-4 py-3 rounded-xl border border-border bg-white
               text-dark text-[0.95rem]
               outline-none transition-all duration-300
               focus:border-primary focus:ring-2 focus:ring-primary/10">
    <option value="">Choisir...</option>
</select>

<!-- Checkbox / Radio -->
<label class="flex items-center gap-3 cursor-pointer">
    <input type="checkbox" class="w-5 h-5 rounded-lg border-border text-primary
                                  focus:ring-primary/20 accent-primary">
    <span class="text-sm text-dark">Accepter les conditions</span>
</label>

<!-- Error state -->
<input class="... border-red-400 focus:border-red-400 focus:ring-red-400/10">
<p class="text-red-500 text-xs mt-1">Champ requis.</p>
```

---

## 6. Animations & Transitions

### Courbes d'accélération

```text
Principal (lent, élégant) :  cubic-bezier(0.22, 1, 0.36, 1)
Spring (rebond) :            cubic-bezier(0.34, 1.56, 0.64, 1)
Standard ( rapide) :         ease / ease-in-out
Drawer mobile :              cubic-bezier(0.4, 0, 0.2, 1)
```

### Classes d'animation disponibles

| Classe              | Usage                                  | Durée   |
|---------------------|----------------------------------------|---------|
| `anim-nav`          | Entrée navbar (fadeInDown)             | 0.8s    |
| `anim-hero-title`   | Titre hero (fadeInUp, delay 0.15s)     | 1s      |
| `anim-hero-subtitle`| Sous-titre hero (fadeInUp, 0.35s)      | 1s      |
| `anim-hero-list`    | Liste hero (fadeInUp, 0.55s)           | 1s      |
| `anim-hero-cta`     | CTA hero (fadeInUp, 0.75s)             | 1s      |
| `anim-hero-image`   | Image hero (fadeInRight, 0.3s)         | 1.1s    |
| `anim-reveal`       | Scroll reveal fade-up (via JS)         | 0.9s    |
| `anim-stagger`      | Stagger children (via JS, +0.1s each)  | 0.8s    |
| `anim-float-in`     | Entrée carte flottante                 | 0.9s    |
| `anim-blob`         | Flottement blob décoratif 1            | 8s loop |
| `anim-blob-2`       | Flottement blob décoratif 2            | 10s loop|

### Classes d'interaction

| Classe              | Effet                                  |
|---------------------|----------------------------------------|
| `btn-elevated`      | Hover: translateY(-2px) + shadow rose  |
| `btn-spring`        | Hover: translateY(-3px) scale(1.01), Active: scale(0.98) |
| `btn-shimmer`       | Hover: vague de lumière sur le bouton  |
| `glow-primary`      | Ombre rose diffuse (base)              |
| `glow-primary-lg`   | Ombre rose diffuse (forte)             |
| `card-hover`        | Hover: translateY(-6px) + shadow       |
| `testimonial-hover` | Hover: translateY(-8px) + avatar scale + glow ring |
| `gradient-border`   | Hover: border gradient rose apparaît   |
| `card-glow`         | Hover: radial glow interne             |
| `icon-pulse`        | Hover parent: scale pulse sur l'icône  |
| `step-icon-ring`    | Hover: ring expanding + scale          |
| `link-underline`    | Hover: underline slide-in par en dessous |

### `prefers-reduced-motion`

Toutes les animations sont désactivées :
```css
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
```

---

## 7. Patterns responsive

### Mobile-first — règles générales

1. **Un seul contenu** sur mobile, 2 colonnes sur tablette, 3-4 sur desktop
2. **Image hero** : `order-first lg:order-last` (image au-dessus sur mobile)
3. **Navbar** : hamburger → drawer sur `< md`
4. **Grilles** : `grid-cols-1 sm:grid-cols-2 lg:grid-cols-4`
5. **Texte** : H1 mobile `text-[2.2rem]`, desktop `lg:text-[3.4rem]`
6. **Cards** : padding réduit `p-5 sm:p-6 sm:p-7 sm:p-8 md:p-10`
7. **Icônes** : tailles `w-5 sm:w-6` ou `w-7 sm:w-9`

### Padding horizontal

```html
px-6                  →  mobile (24px)
px-6 lg:px-10         →  hero, sections larges
px-[clamp(1rem,4vw,3rem)]  →  navbar (fluid)
```

---

## 8. Décorations visuelles

### Blobs flottants (hero)

```html
<div class="anim-blob absolute -top-24 -right-24 w-[420px] h-[420px]
            rounded-full bg-primary/[0.06] blur-3xl pointer-events-none"></div>
<div class="anim-blob-2 absolute -bottom-32 -left-32 w-[350px] h-[350px]
            rounded-full bg-primary/[0.04] blur-3xl pointer-events-none"></div>
```

### Overlay radial gradient (sections)

```html
<div class="absolute inset-0
            bg-[radial-gradient(ellipse_70%_50%_at_50%_0%,rgba(244,106,132,0.04),transparent_70%)]
            pointer-events-none"></div>
```

### Glow décoratif (CTA sections)

```html
<div class="absolute top-0 left-1/2 -translate-x-1/2
            w-[400px] h-[400px] bg-primary/[0.06] rounded-full
            blur-3xl pointer-events-none -translate-y-1/2"></div>
```

### Fond beige décalé (hero image)

```html
<div class="absolute inset-0 m-auto w-[88%] h-[88%]
            rounded-[2.5rem] bg-[#F7F0EC] rotate-3 pointer-events-none"></div>
```

---

## 9. Ombres

```text
shadow-premium :
    0 1px 2px rgba(44,53,80,0.04),
    0 4px 12px rgba(44,53,80,0.04),
    0 16px 40px rgba(44,53,80,0.06)

shadow-premium-lg :
    0 2px 4px rgba(44,53,80,0.03),
    0 8px 24px rgba(44,53,80,0.05),
    0 24px 60px rgba(44,53,80,0.08)

glow-primary :
    0 4px 14px rgba(244,106,132,0.25),
    0 0 0 1px rgba(244,106,132,0.08)

glow-primary-lg :
    0 8px 30px rgba(244,106,132,0.3),
    0 0 0 1px rgba(244,106,132,0.1),
    0 0 60px rgba(244,106,132,0.06)

Navbar hover :
    shadow-[0_2px_12px_rgba(0,0,0,0.06)]

Drawer mobile :
    shadow-[-4px_0_24px_rgba(0,0,0,0.08)]
```

---

## 10. Border-radius

```text
rounded-full     →  boutons, avatars, pills, badges
rounded-[2rem]   →  CTA grand bouton
rounded-3xl      →  CTA section card
rounded-[24px]   →  cards standards (mobile)
rounded-[30px]   →  cards standards (desktop)
rounded-2xl      →  cards conseils
rounded-xl       →  inputs, drawer items
rounded-lg       →  hamburger, boutons petits
rounded-[2.5rem] →  backdrop hero image
```

---

## 11. Principes de design

1. **Chaleur** : Le rose pâle (`#FFF9F8`) crée une atmosphère accueillante et douce, pas froid ni corporate
2. **Confiance** : Ombres subtiles multi-couches, jamais agressives. Les `shadow-premium` donnent un effet flottant élégant
3. **Clarté** : Hiérarchie stricte — H1 bold, H2 bold, H3 semibold, body regular, small gray
4. **Douceur** : Toutes les transitions utilisent `cubic-bezier(0.22, 1, 0.36, 1)` (ease-out smooth). Pas de transitions brusques
5. **Discrétion** : Les animations sont lentes (0.8-1s), les blobs sont très transparents (4-6% opacity), les gradients sont presque invisibles
6. **Accessibilité** : `prefers-reduced-motion` respecté, contraste texte/fond suffisant, `aria-label` sur les boutons icon-only
7. **Mobile-first** : Chaque composant est conçu pour mobile d'abord, puis étendu aux breakpoints supérieurs
8. **Espacement généreux** : Les sections ont beaucoup d'air (`py-16 md:py-24 lg:py-28`). La respiration est un luxe

---

## 12. Fichiers CSS existants

| Fichier                           | Contenu                                          |
|-----------------------------------|--------------------------------------------------|
| `/_static/css/valentine.css`      | Variables DaisyUI, Import Inter, utilitaires premium (glass, shadows, glow, gradient-border, card-glow, step-number, section-divider) |
| `/_static/css/navbar.css`         | Pill animée, drawer slide, overlay fade           |
| `/_static/css/animations.css`     | Keyframes, scroll reveal, stagger, btn hover, card hover, blob float, shimmer, spring, link underline, icon pulse |

> **Règle** : Ajouter les nouvelles classes dans le fichier CSS existant correspondant. `valentine.css` pour les utilitaires visuels, `animations.css` pour les animations/transitions, `navbar.css` uniquement pour la navbar.

---

## 13. Checklist par page

Pour chaque nouvelle page, vérifier :

- [ ] Boilerplate `<head>` complet (Tailwind config + 3 CSS + Lucide)
- [ ] `<body class="bg-bg text-dark font-sans antialiased">`
- [ ] Navbar (desktop + mobile drawer) — copier depuis `index.html`
- [ ] Footer — copier depuis `index.html`
- [ ] Scroll reveal (`anim-reveal` / `anim-stagger`) sur les sections
- [ ] `lucide.createIcons()` dans le script final
- [ ] `prefers-reduced-motion` déjà géré dans `animations.css`
- [ ] Tous les inputs ont un `focus:border-primary focus:ring-2 focus:ring-primary/10`
- [ ] Tous les boutons CTA utilisent `btn-spring btn-shimmer glow-primary`
- [ ] Toutes les cards utilisent `shadow-premium` ou `card-hover`
- [ ] Responsive : `grid-cols-1 sm:grid-cols-2 ...` et tailles adaptatives
- [ ] Pas de `<!-- TODO -->`, pas de placeholder visible
- [ ] `alt=""` sur toutes les images
- [ ] `aria-label=""` sur tous les boutons sans texte visible
