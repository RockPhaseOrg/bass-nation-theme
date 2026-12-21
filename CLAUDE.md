# Bass Nation theme — workflow conventions

Remote: `git@github.com:mcirami/bass-nation-theme.git`

## Branches
- `staging` — what the client (bass player) tests against. Hostinger auto-deploys this branch to the staging site (`staging.daricbennett.com`).
- `live_branch` — production. Hostinger auto-deploys this branch to the live site (`daricbennett.com`).
- `main` — not actively deployed; stale/diverged, ignore for deploy purposes.

## Change workflow
When asked to make a change on the client's behalf (staging) or a production fix (live_branch):
1. Create a new branch off the target branch (`staging` or `live_branch`) named for the change.
2. Make the change.
3. Test: run `php -l` on every changed PHP file at minimum (no automated test suite exists in this repo yet). Call out explicitly if something needs visual/manual verification Claude can't do itself.
4. If the change looks good, merge the branch into the target branch and push to `origin`.
5. Report what changed and that it's pushed — Hostinger's auto-deploy picks it up from there, no manual deploy step needed.

Default target is `staging` unless the request is explicitly a production fix.

## Hostinger deploy quirks
- The **staging** website's PHP config has `proc_open` disabled, so Composer can never run there. Hostinger's auto-deploy pipeline runs `composer install` unconditionally whenever it sees a `composer.json` in the repo root (even if `vendor/` is already committed), which fails and blocks the deploy on that site.
- Fix in place **on `staging` only**: `composer.json`/`composer.lock` are renamed to `composer.json.dist`/`composer.lock.dist` so Hostinger never detects them there. `vendor/` (built with `composer install --no-dev --optimize-autoloader`) is committed directly instead.
- **`live_branch`/production's website does NOT have this restriction** — `proc_open` works fine there and `composer install` succeeds normally during its auto-deploy. Do not apply the `.dist` rename workaround to `live_branch` — it still uses a real `composer.json`/`composer.lock`, no `vendor/` committed. Confirmed via a successful `live_branch` deploy log (commit 1d56ecc, "Installing completed").
- To run Composer locally on `staging`: `cp composer.json.dist composer.json && cp composer.lock.dist composer.lock`, run composer commands, regenerate `vendor/` with `--no-dev --optimize-autoloader`, then re-copy the lock file back to `.dist` and rename `composer.json` back to `.dist` before committing — never commit a real `composer.json` to `staging`.
- If merging staging-only commits into `live_branch` (or vice versa), watch for the composer.json/.dist rename and vendor/ commit/gitignore state diverging between branches — don't blindly carry one branch's composer setup into the other.
