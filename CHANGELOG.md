# Changelog

All notable changes to `padosoft/laravel-rebel-bot-protection` are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-06-04

### Added
- **Pluggable bot-protection drivers** implementing the core `BotProtection` contract:
  - `TurnstileBotProtection` — Cloudflare Turnstile.
  - `RecaptchaBotProtection` — Google reCAPTCHA v3 (enforces a configurable `min_score`).
  - `HcaptchaBotProtection` — hCaptcha.
  - `AlwaysPassBotProtection` — explicit no-op opt-out for local dev (the safe default).
- **HTTP seam** (`CaptchaVerifier` + `HttpCaptchaVerifier` over `Illuminate\Http\Client\Factory`)
  so every provider verifies the token against the real `siteverify` endpoint in production and
  stays fully offline in tests. A `FakeCaptchaVerifier` ships for the suite.
- **Fail-closed by default**: any provider/transport error (unreachable, 5xx, malformed JSON,
  missing secret) blocks the request; `rebel-bot-protection.fail_open=true` flips it. Providers
  never throw.
- **Audit telemetry**: each check records a `bot.check.passed` / `bot.check.failed` event through
  the core `AuditLogger` (with `provider`, the request `ip_hmac`, `purpose`, `guard`, and a coarse
  `reason` / reCAPTCHA `score`) — never the raw token or the secret.
- **Driver selection** from `rebel-bot-protection.driver`, binding `BotProtection::class` so
  Channels / email-OTP / step-up pick it up automatically. Unknown drivers fall back to always-pass.
- **Config file** (`config/rebel-bot-protection.php`) with per-provider `secret` / `site_key` /
  `endpoint` overrides, reCAPTCHA `min_score`, and the global `fail_open` switch.
- **Live test suite** (`tests/Live`, opt-in via `REBEL_BOT_LIVE=1`) that hits a real `siteverify`
  endpoint using Cloudflare's documented "always passes" testing keys; self-skips otherwise.
- CI matrix (PHP 8.3/8.4/8.5 × Laravel 12/13), Pest suite, PHPStan level max, Pint, and the AI
  "batteries" (`CLAUDE.md`, `AGENTS.md`, `.claude/skills/`).

[Unreleased]: https://github.com/padosoft/laravel-rebel-bot-protection/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/padosoft/laravel-rebel-bot-protection/releases/tag/v0.1.0
