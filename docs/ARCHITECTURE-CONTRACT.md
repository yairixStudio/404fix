# 404Fix Open — Refactor Contract (v2.0.0)

This document is the single source of truth for the decentralization refactor.
Every agent working on this repo MUST follow it exactly. File ownership is strict:
only edit files assigned to you.

## Mission

Turn 404Fix into a **fully self-contained, free, open-source WordPress plugin (GPL-2.0+)**:

- **No central backend.** Zero calls to `FOUROHFOURFIX_BACKEND_URL` / vercel / 404fix.com APIs. The constant itself is removed.
- **No licensing / tiers / monetization.** No license keys, no free/pro/business, no limits on selected products/posts/pages, no upgrade/upsell UI, no pricing links. Everything is unlocked for everyone.
- **BYOK (bring your own key).** The site owner enters their own AI provider API key. All AI calls go directly from the WordPress server to the provider.
- **Feature parity or better** with the old proxy mode: full prompt logic (content length, tone, stealth/error modes, integrate_content, custom instructions, must-show priorities), URL abuse/uninterpretable guard, AI relevance check, improve-text, brand-instructions, site scan — all implemented locally in PHP.
- **No telemetry, no phone-home** of any kind.

## Target audience & versions

- Plugin slug/text domain: `404fix`. Version: `2.0.0`. Requires WP 6.0+, PHP 8.0+.
- Prefix conventions unchanged: classes `FourOhFourFix_*`, options `404fix_*`, functions `fourohfourfix_*`.
- WordPress coding standards, all user-facing strings translatable with text domain `404fix`.

## New architecture (includes/)

### `includes/class-404fix-crypto.php` — `FourOhFourFix_Crypto`
- `public static function encrypt( string $plaintext ): string` — returns `'v2:' . base64(nonce . ciphertext)`.
- `public static function decrypt( string $stored ): string` — handles `v2:` format; ALSO transparently decrypts the legacy v1 format (base64(iv . AES-256-CBC), key = `wp_salt('auth')`) for migration; returns `''` on failure.
- v2 uses libsodium `sodium_crypto_secretbox` when available (key = `sodium_crypto_generichash( wp_salt('auth') . wp_salt('secure_auth'), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES )`), else falls back to openssl AES-256-GCM (`'v2g:'` prefix, tag appended).
- Never log or echo decrypted keys.

### `includes/providers/` — provider abstraction
`includes/class-404fix-ai-provider.php` — `abstract class FourOhFourFix_AI_Provider`:
- `abstract public function chat( string $system_prompt, string $user_prompt, array $opts ): array|WP_Error`
  - `$opts`: `max_tokens` (int), `temperature` (float), `json_mode` (bool).
  - Success return: `array( 'content' => string, 'model' => string, 'input_tokens' => int, 'output_tokens' => int )`.
- `abstract public function validate_key(): array` → `array( 'valid' => bool, 'error' => string|null )` (cheap call).
- `public static function get_instance(): FourOhFourFix_AI_Provider|WP_Error` — factory reading `404fix_ai_provider` option; WP_Error if no key configured.
- Shared helper for robust JSON extraction from model output (strip ```json fences, find first `{`…last `}`).
- All HTTP via `wp_remote_post`, timeout 60s.

Concrete providers (each own file in `includes/providers/`):
- `FourOhFourFix_Provider_OpenAI` — `POST {base_url}/chat/completions`, default base `https://api.openai.com/v1`, `Authorization: Bearer`, `response_format: json_object` when json_mode. Default model `gpt-4o-mini`. Honors `404fix_ai_base_url` option → this same class powers "Custom (OpenAI-compatible)" provider choice (Ollama, LM Studio, OpenRouter, etc.).
- `FourOhFourFix_Provider_Anthropic` — `POST https://api.anthropic.com/v1/messages`, headers `x-api-key`, `anthropic-version: 2023-06-01`, `content-type: application/json`. Default model `claude-haiku-4-5-20251001`. No native JSON mode → append strict "Respond with ONLY a valid JSON object" instruction to system prompt when json_mode, then use shared JSON extractor. usage fields: `usage.input_tokens` / `usage.output_tokens`. validate_key: minimal 1-token messages call.
- `FourOhFourFix_Provider_Gemini` — `POST https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent` with `x-goog-api-key` header. Default model `gemini-2.5-flash`. json_mode → `generationConfig.responseMimeType = 'application/json'`. usage: `usageMetadata.promptTokenCount` / `candidatesTokenCount`.

### `includes/class-404fix-url-guard.php` — `FourOhFourFix_URL_Guard`
Ports backend logic (see `docs/PARITY-SPEC.json` produced by the mapping phase):
- `public static function check( string $url ): array` — pattern checks: abusive patterns (script-injection chars, executable extensions, admin paths, system paths, traversal), uninterpretable patterns (long hex, long random alnum, digits-only, no letters, too short ≤2 chars). Returns `array( 'ok' => bool, 'code' => 'ABUSIVE_URL'|'UNINTERPRETABLE_URL'|null, 'reason' => string )`.
- `public static function check_relevance( string $url ): array` — only when `404fix_check_url_relevance` option on AND site context ≥10 chars; asks provider (json_mode, max_tokens 100, temp 0.1) "is this URL relevant to this site" — reject only when `relevant=false && confidence>=80` → code `OFF_TOPIC_URL`. **Fail open** on any error.

### `includes/class-404fix-rate-limiter.php` — `FourOhFourFix_Rate_Limiter`
Local (transient-based) limiter for the public AJAX generation endpoint:
- `public static function check( string $ip ): true|WP_Error` — enforces existing options `404fix_rate_limit_minute` (default 10), `404fix_rate_limit_hour` (100), `404fix_rate_limit_day` (500), block duration `404fix_block_duration` minutes (default 30) after a limit is tripped. Also a site-wide daily cap `404fix_global_daily_limit` (default 1000, 0 = unlimited).
- Hash the IP (`wp_hash`) for transient keys; never store raw IPs.

### `includes/class-404fix-ai-generator.php` — `FourOhFourFix_AI_Generator` (rewritten)
Single local engine, replaces proxy mode AND old own-key mode:
- `public static function generate( $url, $referrer = '' ): array|WP_Error` — pipeline: URL_Guard::check → optional check_relevance → build prompts (**port the richer backend prompt builder**: display_mode stealth/error_page, content_length short/medium/long token+word targets, tone map, integrate_content weaving instructions, custom instructions, site context, selected products/posts/pages with must_show/ai_decides priorities and indices) → provider->chat (json_mode) → parse/validate → return the SAME shape the plugin already consumes: `title, subtitle, meta_description, content, image_keywords, products (indices), posts (indices), ai_model, tokens_used{input,output}, generation_time`. Guard errors return `WP_Error` with codes `404fix_abusive_url` / `404fix_uninterpretable_url` / `404fix_off_topic_url` + `fallback_action` data — keep `is_fallback_error()` / `get_fallback_action()` API.
- `public static function improve_text( string $text ): array|WP_Error` — ports backend improve-text system prompt (rich site-description writer, same language as input). Returns `array( 'improved_text' => ..., 'tokens_used' => ... )`.
- `public static function generate_brand_instructions( string $prompt ): array|WP_Error`.
- `public static function site_scan(): array|WP_Error` — fully local: collect site signals (bloginfo name/description, top-level pages, recent posts, WooCommerce product categories if present), ask provider to write a comprehensive site-context paragraph; returns suggested `site_context` (+ detected language, suggested tone). This replaces the backend "AI scan" premium feature — now free.
- `public static function validate_api_key(): array` — delegates to provider.
- `public static function encrypt_api_key( $key )` — kept API, now delegates to `FourOhFourFix_Crypto` (writes v2 format).
- Local usage stats: `public static function track_usage( array $tokens_used, string $model ): void` records into option `404fix_usage_stats` (rolling: per-day totals for last 60 days: requests, input_tokens, output_tokens) + `public static function get_usage_stats(): array`. No cost estimates against remote services; optional simple cost estimate table is fine.

### Deleted files
- `includes/class-404fix-api-client.php` — DELETE (grep-verify zero references remain).
- `includes/class-404fix-license-manager.php` — DELETE (all call sites updated: selection limits removed → unlimited; `has_feature` → treat everything as available).

## Options schema

Kept: `404fix_api_key` (encrypted, v2), `404fix_site_context`, `404fix_site_language`, `404fix_display_mode`, `404fix_content_length`, `404fix_ai_tone`, `404fix_integrate_content`, `404fix_ai_custom_instructions`, `404fix_selected_{products,posts,pages}`, `404fix_{product,post,page}_priorities`, `404fix_check_url_relevance`, `404fix_rate_limit_{minute,hour,day}`, `404fix_block_duration`, `404fix_debug_mode`, `404fix_onboarding_complete`, personality options used by Page_Renderer.

New: `404fix_ai_provider` (`openai`|`anthropic`|`gemini`|`custom`; default `openai`), `404fix_ai_model` (string, empty = provider default), `404fix_ai_base_url` (custom provider only), `404fix_global_daily_limit`, `404fix_usage_stats`, `404fix_cover_image_mode` (see below).

Removed everywhere (and deleted in uninstall.php + activator no longer sets them): `404fix_license_key`, `404fix_license_tier`, `404fix_license_expires`, `404fix_ai_mode`, license transients.

## Cover images

`source.unsplash.com` is DEAD (service shut down). Replace `get_cover_image_url()`:
- `404fix_cover_image_mode`: `generated` (default) | `library` | `none`.
- `generated`: build a local inline SVG data-URI / CSS gradient derived deterministically from the image keywords (hash → pleasant 2-color gradient + subtle pattern). No external requests.
- `library`: a media-library image chosen in settings (`404fix_cover_image_id`).
- Keep the `image_keywords` field flowing through (used for the gradient seed + alt text).

## Security requirements (all agents)

- Every admin AJAX/REST handler: capability `manage_options` + nonce check. Public generation endpoint: nonce + `FourOhFourFix_Rate_Limiter::check` BEFORE any AI call.
- Sanitize all input (`sanitize_text_field`, `esc_url_raw`, …), escape all output (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post` for AI HTML content).
- API key: stored encrypted only; when redisplayed in settings show a mask (`sk-…last4`); never include the key in `wp_localize_script` or any frontend payload; posting an unchanged mask must NOT overwrite the stored key.
- AI-generated HTML runs through `wp_kses_post` before save/render.
- No external HTTP calls except the configured AI provider endpoint.

## UI copy

- Replace "License" tab with "AI Provider" (provider select, API key with Test button, model, base URL for custom). Show local usage stats.
- Support page → "Help" page: local debug log viewer (keep existing local logging), system info, links to GitHub README/issues (`https://github.com/yairixStudio/404fix`). Ticket system removed entirely.
- Onboarding wizard: Welcome → AI Provider + key (+test) → Site context (with local Improve with AI + Site Scan) → Content selection (no limits) → Display mode → Done.
- No tier badges, no "upgrade", no counters of remaining items. English UI strings (translatable).

## File ownership (strict)

| Agent | Files |
|---|---|
| B1 engine | `includes/class-404fix-ai-generator.php`, delete `class-404fix-api-client.php` + `class-404fix-license-manager.php`, new: `class-404fix-crypto.php`, `class-404fix-url-guard.php`, `class-404fix-rate-limiter.php`, `class-404fix-ai-provider.php`, `providers/*` |
| B2 settings | `admin/class-404fix-settings-page.php`, `admin/css/404fix-admin.css` |
| B3 onboarding | `admin/class-404fix-onboarding.php`, `admin/class-404fix-content-selector.php`, `admin/class-404fix-meta-box.php` |
| B4 admin misc | `admin/class-404fix-support-page.php`, `admin/class-404fix-activity-log.php`, `admin/class-404fix-admin-menu.php`, `admin/class-404fix-pages-list-table.php` |
| B5 core | `404fix.php`, `includes/class-404fix-router.php`, `class-404fix-page-renderer.php`, `class-404fix-suggestions-page.php`, `class-404fix-activator.php`, `class-404fix-logger.php`, `class-404fix-cpt-manager.php`, `class-404fix-seo.php`, `class-404fix-redirect-manager.php`, `class-404fix-fuzzy-matcher.php`, `templates/`, `public/` |
| B6 packaging | `README.md`, `404fix/readme.txt`, `LICENSE`, `CONTRIBUTING.md`, `.gitignore`, `404fix/uninstall.php`, `docs/*` |

Cross-boundary needs (e.g. B2 needs an AJAX action that B1's engine serves) are resolved by THIS contract: B1 exposes exactly the public methods listed above; every consumer codes against them. AJAX action names for new features: `404fix_test_api_key`, `404fix_improve_text`, `404fix_site_scan`, `404fix_generate_brand_instructions` (all admin-only: `manage_options` + nonce `404fix_nonce`).
