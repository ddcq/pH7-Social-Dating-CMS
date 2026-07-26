# Frontend — AI Reference

## Tech Stack (Exact Versions)

| Dep | Version | Import As | Notes |
|-----|---------|-----------|-------|
| astro | 7.x | `astro/config` | Static mode only |
| tailwindcss | 3.x | `tailwindcss` | Via PostCSS |
| daisyui | 4.x | `daisyui` | Theme: `valentine` |
| umbrellajs | 3.x | `import u from 'umbrellajs'` | jQuery alternative |
| autoprefixer | 10.x | PostCSS plugin | |
| concurrently | 10.x | CLI only | For dev:all script |

## File Locations

```
_frontend/src/
├── layouts/base.astro          # Root HTML: <html>, <head>, <body>, lucide init
├── components/navbar.astro     # Two modes: landing (glass) or app (sticky)
├── components/footer.astro     # Site footer
├── pages/                      # One .astro = one route
│   ├── index.astro             # /
│   ├── login.astro             # /login
│   ├── signup.astro            # /signup
│   ├── profile.astro           # /profile (view + edit)
│   ├── browse.astro            # /browse
│   ├── mail.astro              # /mail
│   ├── hot-or-not.astro        # /hot-or-not
│   ├── photo-gallery.astro     # /photo-gallery
│   ├── add-album.astro         # /add-album
│   ├── free-chat-room.astro    # /free-chat-room
│   └── profile-view/[id].astro # /profile-view/{id} (dynamic)
├── lib/
│   ├── api.js                  # apiFetch, apiGet, apiPost, apiPut, apiPostForm
│   ├── dom.js                  # $, show, hide, timeAgo, formatDate*, debounce, etc.
│   ├── pagination.js           # renderPagination(container, page, total, callback)
│   └── scroll-reveal.js        # initScrollReveal() — IntersectionObserver
├── css/
│   ├── main.css                # @tailwind base/components/utilities
│   ├── valentine.css           # Design tokens, glass, shadows, glow
│   ├── animations.css          # Keyframes, scroll reveal, transitions
│   ├── navbar.css              # Pill animation, drawer
│   ├── chat.css                # Chat room styles
│   └── photo-gallery.css       # Photo grid styles
├── astro.config.mjs            # outDir: ../_static, Vite proxy /api → :8080
├── tailwind.config.mjs         # Colors, fonts, daisyui theme
└── package.json                # npm scripts: dev, build, dev:all
```

## Page Template (Copy This Pattern)

```astro
---
import BaseLayout from '../layouts/base.astro';
import Navbar from '../components/navbar.astro';
import Footer from '../components/footer.astro';
import '../css/main.css';
---

<BaseLayout title="Page Title" description="SEO description">
<Navbar />

<main class="...">
  <!-- HTML with TailwindCSS + DaisyUI classes -->
</main>

<Footer />

<script>
  import { apiPost } from '../lib/api.js';
  import u from 'umbrellajs';

  document.addEventListener('DOMContentLoaded', () => {
    // DOM manipulation here
  });
</script>
</BaseLayout>
```

## Critical: UmbrellaJS API

UmbrellaJS wraps DOM elements. The internal array is `.nodes`, NOT `.elements`.

```js
import u from 'umbrellajs';

// Get first DOM node
u('#email').first().value;                    // ✓
u('#email').nodes[0].value;                   // ✓ also works
u('#email').elements[0].value;                // ✗ UNDEFINED → TypeError

// Get all matched nodes
u('input:checked').nodes;                     // ✓ array of DOM nodes
[...u('input:checked').nodes].map(c => c.value); // ✓ spread to array

// Check if any match
u('#missing').length;                         // 0 (falsy)
u('#exists').length;                          // 1 (truthy)

// DOM manipulation
u('#el').text('hello');                       // set text
u('#el').html('<b>hi</b>');                   // set innerHTML
u('#el').addClass('hidden');                  // add class
u('#el').removeClass('hidden');               // remove class
u('#el').attr('disabled', true);              // set attribute
u('#el').on('submit', handler);               // add event listener
u('#el').css('color', 'red');                 // set style
```

## Client-Side JS Utilities

### api.js — API Calls

```js
import { apiFetch, apiGet, apiPost, apiPut, apiPostForm } from '../lib/api.js';

// GET (session cookie sent automatically)
const data = await apiGet('/oauth2/user/profile');

// POST JSON
const data = await apiPost('/oauth2/user/register', {
  email, username, password, sex, match_sex: [...], birth_date: 'YYYY-MM-DD'
});

// PUT JSON
const data = await apiPut('/oauth2/user/update-profile', {
  firstName, lastName, description, sex, matchSex: [...]
});

// POST FormData (for file uploads)
const fd = new FormData();
fd.append('avatar', fileInput.files[0]);
const data = await apiPostForm('/oauth2/user/update-avatar', fd);
```

**Error handling**: `apiFetch` throws `Error` with server message on non-2xx. On 401 → redirects to `/login`.

### dom.js — DOM Helpers

```js
import { $, show, hide, timeAgo, formatDateLong, debounce } from '../lib/dom.js';

const el = $('#myId');           // document.getElementById shorthand
show('myId');                    // removes 'hidden' class
hide('myId');                    // adds 'hidden' class
timeAgo('2024-01-15T10:30:00'); // "3 months ago"
debounce(fn, 300);              // debounce utility
```

### pagination.js — Pagination

```js
import { renderPagination } from '../lib/pagination.js';

renderPagination('#pagination-container', currentPage, totalPages, (page) => {
  // Called when user clicks page number
  loadData(page);
});
```

### scroll-reveal.js — Scroll Animations

```js
import { initScrollReveal } from '../lib/scroll-reveal.js';
initScrollReveal(); // Observes .anim-reveal and .anim-stagger elements
```

## Navbar Modes

The `navbar.astro` component accepts a `landing` prop:

- `landing={true}`: Glass effect navbar with pill animation, mobile drawer. Used on index page.
- `landing={false}`: Simple sticky nav with dropdown menus. Used on app pages (browse, profile, mail, etc.).

```astro
<Navbar landing={true} />   <!-- Landing page -->
<Navbar />                  <!-- App page (default landing={false}) -->
```

## CSS Architecture

- `main.css` — TailwindCSS directives (`@tailwind base/components/utilities`)
- `valentine.css` — Design tokens: colors, glass effects, shadows, gradients
- `animations.css` — Keyframes: scroll reveal, stagger, blob float, shimmer, spring
- `navbar.css` — Pill animation, drawer slide, overlay fade

**Rule**: Add new visual utilities to `valentine.css`, animations to `animations.css`, navbar-specific to `navbar.css`.

## TailwindCSS Config

Colors are defined in `_frontend/tailwind.config.mjs`:

```js
colors: {
  bg:      '#FFF9F8',   // Page background (warm pale rose)
  primary: '#F46A84',   // Primary accent, CTAs
  hover:   '#E5526F',   // Button hover state
  dark:    '#2C3550',   // Headings, body text
  gray:    '#687180',   // Secondary text
  border:  '#F1E9E7',   // Borders, dividers
}
```

DaisyUI theme: `valentine` (configured in tailwind.config.mjs).

## Adding a New Page (Steps)

1. Create `_frontend/src/pages/{name}.astro`
2. Import BaseLayout, Navbar, Footer, main.css
3. Write HTML with TailwindCSS/DaisyUI classes
4. Add `<script>` block for client-side JS (import from `../lib/`)
5. Add route to `router.php` `$staticRoutes` array:
   ```php
   '/{name}' => '{name}.html',
   ```
6. Run `npm run build` (compiles to `_static/{name}.html`)
7. Test: `npm run dev` (Astro dev server at :4321)

## Adding a New API Endpoint (Steps)

1. Add method to controller: `_protected/app/system/modules/oauth2/controllers/{Name}Controller.php`
2. Add XML route to: `_protected/app/configs/routes/en.xml`
   ```xml
   <route url="oauth2/{new-route}" path="system/modules"
           module="oauth2" controller="{name}" action="{method}" />
   ```
3. Frontend: call from `.astro` page script:
   ```js
   const data = await apiPost('/oauth2/{new-route}', { field: value });
   ```

## Field Naming Convention

**Frontend uses camelCase** for some JS variables but **snake_case for API fields**:

```js
// Frontend variable: camelCase
const matchSex = ['male'];
const birthDate = '1960-01-15';

// API field: snake_case
await apiPost('/oauth2/user/register', {
  match_sex: matchSex,     // ← snake_case
  birth_date: birthDate,   // ← snake_case
});

// Profile update API: camelCase fields
await apiPut('/oauth2/user/update-profile', {
  matchSex: matchSex,      // ← camelCase (different endpoint!)
  firstName: 'John',
});
```

**This inconsistency exists in the PHP backend** — `register` uses `match_sex`/`birth_date`, `updateProfile` uses `matchSex`. Always check the controller code for exact field names.

## Legacy Lit Components

`_static/components/*.js` are old Lit web components being replaced by Astro pages. They are scanned by TailwindCSS for class names:

```js
// tailwind.config.mjs
content: ['./src/**/*.{astro,html,js,ts}', '../_static/components/*.js']
```

Do not add new Lit components. Use Astro pages + vanilla JS instead.
