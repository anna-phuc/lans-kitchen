# Lan's Kitchen

Restaurant maintenance and redesign case study – before/after audit, Elementor custom widgets.

Portfolio demo website – not a real business. All people and companies on the site are fictional.

- **Live static preview (Vercel):** _add the link after the first deploy_
- **Full case study, features and screenshots:** [sites/lans-kitchen/README.md](sites/lans-kitchen/README.md)

## What is in this repository

| Path | Content |
| --- | --- |
| `sites/lans-kitchen/wp-content/themes/` | Child theme written for this site |
| `sites/lans-kitchen/wp-content/plugins/` | Plugin(s) written for this site (data, blocks/widgets, forms, settings) |
| `sites/lans-kitchen/seed/` | Idempotent WP-CLI seed that builds the whole site from scratch |
| `sites/lans-kitchen/handoff/` | Plan, design, build log, QA and review reports of the AI agent team |
| `static/lans-kitchen/` | Static export of the WordPress site, deployed to Vercel (Root Directory) |
| `scripts/`, `shared/` | Local tooling: install, serve, WP-CLI wrapper, static export |
| `qa/` | Playwright, axe and Lighthouse checks |

## Run it locally

Needs the PHP 8.2 + WP-CLI bundled with LocalWP (no Docker, no MySQL – SQLite).

```bash
bash scripts/setup-site.sh lans-kitchen
bash scripts/serve.sh lans-kitchen
```

Then rebuild the static copy with `cd sites/lans-kitchen && bash ../../scripts/static-export.sh lans-kitchen`.
