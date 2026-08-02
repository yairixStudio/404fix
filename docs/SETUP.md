# 404Fix — Development Setup Guide

404Fix 2.0+ is a fully self-contained, free, open-source WordPress plugin (GPL-2.0-or-later). There is **no backend service, no license system, and no telemetry** — the plugin talks only to the AI provider endpoint the site owner configures (BYOK: bring your own key).

## Architecture

```
┌──────────────────────────────┐        ┌──────────────────────────┐
│   WordPress (404fix plugin)  │──────▶ │  Your AI provider        │
│   - URL guard / rate limiter │  HTTPS │  OpenAI / Anthropic /    │
│   - prompt builder           │        │  Gemini / any OpenAI-    │
│   - page renderer / SEO      │        │  compatible endpoint     │
└──────────────────────────────┘        └──────────────────────────┘
```

Everything runs inside WordPress: crypto (`FourOhFourFix_Crypto`), URL guard, rate limiter, provider abstraction (`includes/providers/`), the generation engine (`FourOhFourFix_AI_Generator`), and all admin UI.

## Requirements

- WordPress 6.0+
- PHP 8.0+ (libsodium or OpenSSL for API-key encryption — both ship with standard PHP builds)
- An API key for at least one supported provider, or a local OpenAI-compatible server (Ollama, LM Studio, vLLM, ...)

## Quick start with wp-env

```bash
npm install -g @wordpress/env

cd /path/to/404fix-open
cat > .wp-env.json <<'JSON'
{
  "plugins": [ "./404fix" ]
}
JSON

wp-env start
```

- Site: http://localhost:8888 (admin: `admin` / `password` — wp-env defaults)
- Activate **404Fix** on the Plugins screen, then run the onboarding wizard.

## Quick start with Docker Compose

```yaml
services:
  wordpress:
    image: wordpress:latest
    ports:
      - "8888:80"
    environment:
      WORDPRESS_DB_HOST: db
      WORDPRESS_DB_USER: wordpress
      WORDPRESS_DB_PASSWORD: wordpress
      WORDPRESS_DB_NAME: wordpress
    volumes:
      - ./404fix:/var/www/html/wp-content/plugins/404fix
  db:
    image: mariadb:11
    environment:
      MYSQL_DATABASE: wordpress
      MYSQL_USER: wordpress
      MYSQL_PASSWORD: wordpress
      MYSQL_RANDOM_ROOT_PASSWORD: "1"
```

## Configuring an AI provider

Settings → 404Fix → **AI Provider** tab (or the onboarding wizard):

| Provider | Key source | Default model |
|----------|------------|---------------|
| OpenAI | platform.openai.com | `gpt-4o-mini` |
| Anthropic Claude | console.anthropic.com | `claude-haiku-4-5-20251001` |
| Google Gemini | aistudio.google.com | `gemini-2.5-flash` |
| Custom (OpenAI-compatible) | — | your choice (model name required) |

For local development without spending provider credits, run Ollama and use the Custom provider:

```bash
ollama serve
ollama pull llama3.1
```

Base URL: `http://localhost:11434/v1` — any non-empty API key value works for Ollama. Base URLs are restricted to `http`/`https`; internal/LAN hosts are allowed by design for local LLM servers.

Use the **Test connection** button to verify the key before saving.

## Testing a 404 flow

1. Complete onboarding (provider + key, site context, content selection, display mode).
2. Visit a URL that doesn't exist, e.g. `http://localhost:8888/blue-widget-sale`.
3. Watch the async skeleton page fill in with generated content, or disable async loading (Behavior tab) for synchronous generation.
4. Generated pages appear under **404Fix → Generated Pages** (draft + noindex until approved).

Debugging helpers:

- **404Fix → Help** shows a local debug log and system info.
- Define `FOUROHFOURFIX_DEBUG` as `true` in `wp-config.php` for verbose `error_log()` output.

## Code layout

```
404fix/
├── 404fix.php                  # bootstrap, public AJAX generation endpoint
├── uninstall.php               # full data cleanup on uninstall
├── includes/                   # engine: crypto, guard, rate limiter, providers, generator,
│                               # router, renderer, CPT, SEO, redirects, fuzzy matcher, logger
│   └── providers/              # OpenAI / Anthropic / Gemini (+ custom via OpenAI class)
├── admin/                      # settings, onboarding, dashboard, activity log, help page
├── public/                     # front-end CSS/JS (async loading)
└── templates/                  # 404fix page template
```

## Coding standards

- WordPress coding standards; classes `FourOhFourFix_*`, options `404fix_*`, functions `fourohfourfix_*`.
- Every admin AJAX handler: `manage_options` + nonce. Public generation endpoint: nonce + `FourOhFourFix_Rate_Limiter::check()` before any AI call.
- All user-facing strings translatable, text domain `404fix`.
- Run `php -l` on changed files before submitting a PR. See [../CONTRIBUTING.md](../CONTRIBUTING.md).
