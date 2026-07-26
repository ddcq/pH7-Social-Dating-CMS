# Domain Docs

How the engineering skills should consume this repo's domain documentation when exploring the codebase.

## Before exploring, read these

- **`AGENTS.md`** at the repo root — project overview, commands, directory layout, pitfalls
- **`docs/architecture.md`** — system architecture, file locations, routing mechanics
- **`docs/frontend.md`** — Astro frontend patterns, UmbrellaJS API, CSS architecture
- **`docs/api.md`** — OAuth2 API endpoint contracts (request/response JSON)
- **`docs/dev-workflow.md`** — dev server setup, commands, how to add features
- **`docs/adr/`** — read ADRs that touch the area you're about to work in

## File structure

```
/
├── AGENTS.md                      # Agent guide (start here)
├── docs/
│   ├── architecture.md            # System architecture
│   ├── frontend.md                # Frontend (Astro + JS) reference
│   ├── api.md                     # API endpoint contracts
│   ├── dev-workflow.md            # Dev environment & commands
│   ├── adr/                       # Architecture Decision Records
│   │   └── 0001-astro-static-frontend.md
│   └── agents/
│       ├── domain.md              # This file
│       └── issue-tracker.md       # GitHub issues via gh CLI
├── DESIGN-SYSTEM.md               # UI design system (colors, components)
├── _frontend/                     # Astro frontend source
├── _protected/                    # PHP backend
└── _static/                       # Build output (Astro → HTML)
```

## Use the glossary's vocabulary

When your output names a domain concept (in an issue title, a refactor proposal, a hypothesis, a test name), use the term as defined in the codebase. Don't drift to synonyms.

## Flag ADR conflicts

If your output contradicts an existing ADR, surface it explicitly rather than silently overriding.
