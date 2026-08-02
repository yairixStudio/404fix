# Contributing to 404Fix

Thanks for your interest in contributing! 404Fix is a free, open-source, fully self-contained WordPress plugin (GPL-2.0-or-later).

## Ground rules

- **No backend, no telemetry.** The plugin must never call any central service. The only external HTTP traffic allowed is to the AI provider endpoint the site owner configured.
- **No licensing/tier logic.** Everything is unlocked for everyone.
- **Security first.** Every admin AJAX/REST handler needs a capability check (`manage_options`) and a nonce. Sanitize all input, escape all output, run AI-generated HTML through `wp_kses_post()`.
- **WordPress coding standards.** Prefix classes `FourOhFourFix_*`, options `404fix_*`, functions `fourohfourfix_*`. All user-facing strings must be translatable with the `404fix` text domain.
- **Compatibility:** WordPress 6.0+, PHP 8.0+.

## Development setup

See [docs/SETUP.md](docs/SETUP.md) for a local environment walkthrough (wp-env or Docker + your own AI provider key).

## Submitting changes

1. Fork the repository and create a feature branch.
2. Make your change, keeping it focused and minimal.
3. Run `php -l` on every PHP file you touched.
4. If you changed behavior, update the relevant doc under `docs/`.
5. Open a pull request describing what changed and why.

## Reporting bugs

Open a [GitHub issue](https://github.com/yairixStudio/404fix/issues) with:

- WordPress and PHP versions
- The AI provider and model you use
- Steps to reproduce, expected vs. actual behavior
- Any relevant entries from the plugin's Help page debug log (never include your API key)

## Reporting security issues

Please do not open public issues for security vulnerabilities. Report them privately via GitHub security advisories on the repository.
