# CLAUDE.md — AI working guide for `padosoft/laravel-rebel-bot-protection`

> Working on this package with an AI agent (Claude Code, Cursor, Copilot, Codex)? Read this first.
> It's the "batteries" that make vibe-coding here land on the first try. Plain Markdown — every
> tool can read it.

## What this package is
A pluggable anti-bot / CAPTCHA gate for Laravel Rebel. It implements the core
`Padosoft\Rebel\Core\Contracts\BotProtection` contract (`passes(SecurityContext, ?string $token): bool`)
with swappable drivers: **Cloudflare Turnstile**, **Google reCAPTCHA v3**, **hCaptcha**, and an
explicit no-op **always-pass** driver for local dev. Each real driver verifies the client token
server-side against the provider's `siteverify` endpoint and records the decision in the Rebel
audit trail.

Part of the **Laravel Rebel** suite — an enterprise authentication control plane over Laravel
Fortify. The shared language (value objects, contracts, the audit trail) lives in
`padosoft/laravel-rebel-core`; this package builds on it. Any Rebel package that depends on the
`BotProtection` contract (Channels, email-OTP, step-up…) automatically picks up the driver the host
app selects via `rebel-bot-protection.driver`.

## Non-negotiable conventions
- `declare(strict_types=1);` in every PHP file; `final` classes; constructor property promotion.
- **PHPStan level max** must stay green. Do NOT add `@phpstan-ignore`, baseline entries, or
  `assert()`/inline `@var` to silence errors — fix the root cause. Common recipes:
  - narrow `mixed` before casting: `is_scalar($x) ? (string) $x : null`;
  - `json_decode($s, true)` / `$response->json()` is `array<array-key, mixed>` — check keys with
    `array_key_exists()` and `is_numeric()`/`is_string()` before using values.
- **Tests:** Pest, Testbench. Cover happy path, fail-closed, and the audit/telemetry assertions.
- **Style:** Pint (`composer pint`). **Docs/comments in English.**
- Package wiring uses `spatie/laravel-package-tools` (`configurePackage`).

## Security & telemetry rules (suite-wide)
- **Never log the raw CAPTCHA token or the provider secret.** Audit metadata only carries a coarse
  `reason` (and, for reCAPTCHA, the numeric `score`). The request IP/User-Agent are already
  **keyed HMACs** on the `SecurityContext` (`ipHmac` / `userAgentHash`) — record those, never
  cleartext.
- **Fail closed by default.** On any provider/transport error (unreachable, 5xx, malformed JSON,
  missing secret) `passes()` returns `false`. `rebel-bot-protection.fail_open=true` flips that for
  availability-over-security setups.
- **Telemetry completeness:** every check records through the core `AuditLogger` contract
  (`bot.check.passed` / `bot.check.failed`, persisted to `rebel_auth_events`, with `provider`,
  `ip_hmac`, `purpose`, `guard`). Even the always-pass driver records (`reason: disabled`) so the
  panel honestly shows the gate ran but was not enforcing — never hide a check.

## How to extend it
- **The HTTP seam:** `Contracts\CaptchaVerifier` is the seam over the provider `siteverify` call.
  Production goes through `Gateway\HttpCaptchaVerifier` (wraps `Illuminate\Http\Client\Factory`);
  tests bind `Testing\FakeCaptchaVerifier` or fake the HTTP client — no network in the suite.
- **The drivers:** `Providers\AbstractCaptchaBotProtection` holds the shared verify → fail-policy →
  audit flow; `Turnstile`/`Hcaptcha` use the plain boolean verdict, `Recaptcha` overrides
  `isHuman()` to enforce `min_score`. Add a provider by subclassing the abstract and wiring a
  `match` arm + config block in the service provider.
- **Driver selection:** `RebelBotProtectionServiceProvider::makeDriver()` reads
  `rebel-bot-protection.driver` and binds `BotProtection::class`. Both the verifier and the contract
  binding are guarded (`! $app->bound(...)`) so a test or another package can override them first.

## Definition of Done (per change)
1. Red→green with Pest; `composer phpstan` (max) + `composer pint -- --test` clean.
2. One feature branch, one PR to `main`. CI matrix **PHP 8.3/8.4/8.5 × Laravel 12/13** must be green.
3. Update `README.md` + `CHANGELOG.md`. Squash-merge.
4. **Release:** `git tag vX.Y.Z && git push origin vX.Y.Z` + `gh release create`. Stay in `0.1.x`
   (Composer `^0.1` excludes `0.2.0` and would break dependents).

## Skills
This repo ships invocable skills under `.claude/skills/` — at least `rebel-package-dev` (the dev
loop + PHPStan-max recipes). Invoke it before non-trivial work.

---

> **Operational rules (Italian):** see **`AGENTS.md`** for the full workflow contract (branching,
> Definition of Done, local loop + GitHub gates, guardrails, didactic READMEs, design-lock).
