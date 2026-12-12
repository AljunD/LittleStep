# LittleStep — Backend

Laravel 13 (PHP 8.3) backend for LittleStep, an ECCD (Early Childhood Care and Development) progress-tracking system.

It serves two audiences:

| Audience  | Interface                          | Auth                         | Routes            |
|-----------|------------------------------------|------------------------------|-------------------|
| Teachers  | Server-rendered Blade web app      | Session + verified email     | `routes/web.php`  |
| Guardians | JSON API used by the `mobile/` app | Sanctum bearer token (12 h, or 30 days with Remember me) | `routes/api.php` → `/api/v1/...` |

Teachers register guardians and children, record ECCD checklist assessments over up to three evaluations (1st, 2nd and 3rd), write observation notes, and download PDF progress reports. Guardians have read-only access to their own children's profiles and progress.

## Requirements

- PHP 8.4+ and Composer. The committed `composer.lock` pins Symfony 8.1 packages that need PHP 8.4.1 or newer. On PHP 8.3, `composer install` refuses to run, so the PDF report library (`barryvdh/laravel-dompdf`) is never installed and "Download PDF" fails with `Class "Barryvdh\DomPDF\Facade\Pdf" not found`. In Laragon, add PHP 8.4 under `bin/php`, select it in the tray menu (PHP → Version), and reopen the terminal before running `composer install`.
- Node.js + npm (Vite / Tailwind CSS v4)
- MySQL (Laragon) or SQLite

## Setup

```bash
cd backend
composer setup
```

`composer setup` installs PHP and JS dependencies, creates `.env` from `.env.example`, generates the app key, runs migrations, and builds front-end assets.

Next, edit `.env` for your environment:

- **Database:** `.env.example` defaults to SQLite (`database/database.sqlite`). For Laragon MySQL, set `DB_CONNECTION=mysql` and fill in the `DB_*` values.
- **Mail:** `MAIL_MAILER=log` writes emails, including verification links, to `storage/logs/laravel.log`. Configure SMTP to send real mail.
- **Teacher registration code:** `TEACHER_REGISTRATION_CODE` is the code the sign-up page (`/auth/register`) asks for, as on the live site. See or change it here in `.env`; the next page load uses the new value (run `php artisan config:clear` first if you cached the config). Leave it empty to sign up without a code, which works only outside production. Tests ignore your value: `phpunit.xml` empties it.
- **`SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`:** these need the database to be reachable.

Seed the ECCD checklist and the development data:

```bash
php artisan migrate:fresh --seed
```

`DatabaseSeeder` always seeds the ECCD checklist items. Outside production, it also creates a sample teacher, guardian, child, and progress record. See `database/seeders/DatabaseSeeder.php` for the accounts. Seeded users are **not** email-verified, and both the web dashboard and the guardian API require a verified email. Verify them through the emailed link or by setting `email_verified_at` (e.g. in `php artisan tinker`).

## Running

With Laragon, the app is served at `http://localhost/LittleStep/backend/public`. Run `npm run dev` for hot-reloaded assets, or `npm run build` once.

Without Laragon:

```bash
composer dev   # artisan serve + queue worker + log tail (pail) + Vite, together
```

## Staying up to date after `git pull`

The repo ships git hooks in `.githooks/`. They run after `git pull` (including VS Code Sync and GitHub Desktop), `git pull --rebase`, and switching branches, so a fresh pull never leaves the app broken or unstyled. Only the steps the new commits need run:

| When the pull changes… | The hook runs |
|---|---|
| `backend/.env.example` gains settings | adds the missing ones to `.env` with their example values (existing values are kept) |
| `composer.json` / `composer.lock` | `composer install` |
| backend `package.json` / lock | `npm install` |
| `resources/`, Vite or Tailwind setup | `npm run build` |
| `database/migrations/` | `php artisan migrate` |
| `config/`, `.env*`, `routes/` | `config:clear` / `route:clear` |
| `mobile/package.json` / lock | `npm install` in `mobile/` |

- **Turning it on:** `composer install`, `npm install` in `backend/`, or `npm install` in `mobile/` runs `git config core.hooksPath .githooks`, so every clone turns it on during setup. To turn it on by hand, run that command from the repo root.
- **Failures:** a step that fails, e.g. `migrate` while MySQL is stopped, prints the command to run and never blocks the pull.
- **Line endings:** `.gitattributes` keeps the hook files on Unix line endings so they run on Windows too.
- **To turn it off on one computer:** `git config --unset core.hooksPath`.

## Deployment (production server)

`deploy/` holds scripts for a fresh **Ubuntu 24.04** server (Oracle Cloud, RackNerd, a Hostinger VPS, ...). Point a domain at the server first.

| Script | What it does |
|---|---|
| `deploy/setup-server.sh` | One-time setup: Nginx, PHP 8.3, MySQL, Node 22, the code, a production `.env` (random DB password and app key, debug off, secure cookies), migrations, the ECCD checklist seed, free HTTPS (Let's Encrypt), the scheduler cron and nightly backups. Adds a swap file on servers under 2 GB of memory. Safe to run again. |
| `deploy/deploy.sh` | Updates to the latest `main`: maintenance page, `git pull`, dependencies, `npm run build`, migrations, `artisan optimize`. The site comes back up even if a step fails. |
| `deploy/backup.sh` | Nightly at 02:30 (from `/etc/cron.d/littlestep`): the database and the private child photos to `/var/backups/littlestep`, kept 14 days. Copy them off the server regularly. |

```bash
curl -fsSL https://raw.githubusercontent.com/AljunD/LittleStep/main/backend/deploy/setup-server.sh -o setup-server.sh
sudo DOMAIN=littlestep.example.com EMAIL=you@example.com bash setup-server.sh
```

After setup, set `MAIL_*`, `TEACHER_REGISTRATION_CODE` and the `PRIVACY_*` values in `/var/www/littlestep/backend/.env`, then run `sudo -u www-data php artisan optimize`. Artisan commands on the server run as `www-data`, which owns the writable `storage/` and `bootstrap/cache/`. Open ports 80 and 443 in the provider's own firewall too (Oracle: the VCN Security List).

### Wasmer Edge (free hosting, current live site)

The live teacher portal runs at **https://littlestep.wasmer.app** on Wasmer Edge's free plan. The config is in `deploy/wasmer/`:
- **`wasmer.toml`:** PHP 8.3 and its built-in web server on port 8080.
- **`app.yaml`:** a MySQL database and a `/data` volume holding Laravel's `storage/` (`LARAVEL_STORAGE_PATH`). No SSH: Wasmer allows it only on its Pro and Enterprise plans.
- **`php-config/php.ini`:** PHP settings.

Secrets (`APP_KEY`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `TEACHER_REGISTRATION_CODE`) are set with `wasmer app secrets create --app aljund/littlestep NAME VALUE`, never in files. Without `TEACHER_REGISTRATION_CODE`, the live site doesn't accept new teacher accounts. One more secret, `POST_DEPLOY_TOKEN`, is set by every deploy itself; don't set it by hand.

To see or change a secret, such as the live registration code, open the app on wasmer.io → **Settings → Environment Vars** (called Secrets in some versions). The eye button shows a value, and **Edit** → **Save and Redeploy** changes it. Or use the CLI:

```bash
wasmer app secrets reveal --app aljund/littlestep TEACHER_REGISTRATION_CODE            # show it
wasmer app secrets update --app aljund/littlestep TEACHER_REGISTRATION_CODE NEW-CODE   # change it
wasmer app secrets delete --app aljund/littlestep TEACHER_REGISTRATION_CODE            # remove it: closes teacher sign-up
```

The live site uses a changed secret only after the next deploy. After a CLI change, run Actions → Test and deploy → Run workflow.

- **Automatic deploys:** `.github/workflows/deploy.yml` runs the tests on PHP 8.3 for every pull request and push. After a push or merge to `main`, it deploys only if the tests pass. It needs the repository secret `WASMER_TOKEN` (from wasmer.io → Settings → Access tokens). You can also start it by hand under Actions → Test and deploy → Run workflow.
- **Manual deploys:** run `bash deploy/wasmer/build.sh --deploy`, which needs `wasmer login`, `openssl` and `curl` (Git Bash has both).
- **What a deploy does:** it packages only committed files, so `.env` never leaves your computer. It also builds the guardian **web app** from `mobile/` (`expo export --platform web`, API URL = `APP_URL` from `app.yaml`) into `public/app`, so iPhone users can open **https://littlestep.wasmer.app/app** in Safari and add it to their home screen. PHP serves those files directly, on the same origin as the API.
- **Finishing a deploy:** the live app still needs `migrate --force`, `db:seed --force` and `view:cache`. The free plan has no SSH, and Wasmer's own post-deployment jobs ran against a separate, temporary database. So before deploying, `build.sh` saves a new random `POST_DEPLOY_TOKEN` as an app secret (`openssl rand -hex 32`). Once the new version is live, it sends `POST /api/post-deploy` with that token, and the app runs the three commands itself (`PostDeployController`), even on a brand-new database. Without the right token the address answers 404. Each token works once: a second call only reports that the work is done, and a call while an earlier one is still running gets 409. `build.sh` tries again every 10 seconds, for about 5 minutes, while the old version still answers (404) or an earlier try is still running (409). The response lists each command's output. A failed command isn't tried again: the response names it and the error type, never the error message, because the GitHub log is public (the full error is in the app's logs on wasmer.io), and the deploy fails with an error saying the new version is live but unfinished.
- **Data:** only code is deployed. The live database and photos are separate from any local Laragon data.

## Testing and formatting

```bash
composer test                                            # full suite
php artisan test tests/Feature/ProgressObservationTest.php
php artisan test --filter=test_guardian_mobile_login_requires_email_verification
vendor/bin/pint                                          # format PHP
```

Tests use in-memory SQLite (configured in `phpunit.xml`), so no database server is needed.

## Project structure

```
app/
  Http/Controllers/          Teacher web controllers (Guardian, Children, Progress, Archive, Logs, ...)
  Http/Controllers/Api/V1/   Guardian mobile API (AuthController, GuardianController)
  Http/Middleware/           ApiAuthenticate, TeacherMiddleware, GuardianMiddleware, SecurityHeaders
  Models/                    User, Teacher, Guardian, Child, ProgressRecord, Domain*, EccdChecklistItem, Log
  Services/EccdExpertSystem.php   ECCD scoring engine
  helpers.php                recordLog() audit helper (autoloaded)
database/migrations/         Single migration defining all tables
resources/views/             Blade views, incl. progress/pdf/report (DomPDF)
resources/pdf/childs-record-2/  Official Child's Record 2 pages used as the PDF background
```

## Key concepts

**Users and roles.** There is one `users` table with a `role` of `teacher` or `guardian`. Profile details live in `teachers` / `guardians`. The `teacher` and `guardian` middleware aliases are registered in `bootstrap/app.php`. Teachers self-register at `/auth/register`. Guardian accounts are created by teachers.

**Ownership.** A teacher owns a child through that child's progress record (`progress_records.teacher_id`). Scope teacher queries with `Teacher::ownedChildren()` / `ownedGuardians()`. Scope guardian API queries with `$user->guardian->children()`.

**ECCD scoring.** `EccdExpertSystem` takes the checklist results for a round across 7 domains (gross motor, fine motor, self-help, receptive language, expressive language, cognitive, social-emotional). From the child's age at the test date it computes raw, scaled, and standard scores and an interpretation, then stores them in `domain_scores`.

The standard-score table (manual p. 22) lists sums of scaled scores from 29 to 98 only. A sum outside it gets no number, because the manual gives none, but its interpretation is certain:
- **Below 29:** recorded as "below 37", "Suggest significant delay in overall development" (`monitor_3m`).
- **Above 98:** recorded as "above 138", "Suggest highly advanced development" (`highly_advanced`).

`standard_score` stays `null` for such a sum. `standard_score_label` (`"97"`, `"below 37"` or `"above 138"`) is what every page, the PDF and the guardian API show. The interpretation code is saved, so those children count in Class Insights and the Monitoring Schedule. The migration `2026_12_10_000000_rescore_sums_outside_the_standard_score_table` re-scored rounds saved before this rule.

**Interactive expert system.** The same engine also explains and previews its results for both teachers and guardians. The scoring rules, age bands and interpretation codes are unchanged.

- **The explanation:** `explain()` / `explainRound()` give a step-by-step account of a round:
  - age in 30-day months, then the age band
  - each domain's answered items, raw score, scaled score and Table 6 interpretation
  - the sum of scaled scores and the standard score
  - warnings, e.g. unanswered items, or an age outside 3y1m–5y11m (which leaves the scaled scores blank)
- **Where it shows:**
  - **Teachers:** the progress record page's **How Was This Computed?** section has, in order:
    - **The ECCD Scoring Procedure:** the manual's six scoring steps, in its words. They cover the 30-day months and its age example, ✓ / — marking and raw scores (with the number of items per domain), the scaled score's mean of 10 and SD of 3, the theoretical sum of 7–133, the standard score's mean of 100 and SD of 15, and plotting.
    - **Each Evaluation, Step by Step:** one panel per round with a date. Each has the engine's steps and warnings, the age subtraction as a Year / Month / Day table with every borrow written out (from `ageSubtraction()`), each domain's raw score with the table row it was found in, and the sum written out → standard score → interpretation → where it is charted.
    - the **Score Conversion Tables** (below), then **Focus Items for the Next Evaluation**.
  - **Guardians:** `GET /guardian/children/{id}/insights`, shown on the mobile **Why This Result?** screen.
- **Skills to practise:** `skillsToPractice()` lists the official checklist items marked — in the latest round of each domain.
  - **Teachers:** shown as **Focus Items for the Next Evaluation**.
  - **Guardians:** shown as "Things to try at home".
- **Conversion tables:** inside **How Was This Computed?**, the progress record page shows **Score Conversion Tables**. These are the manual's tables, each with the manual's instructions for reading it:
  - the Scaled Score Equivalent of Raw Scores Table for each age band
  - Table 6 (interpretation of scaled scores)
  - the Standard Score Equivalent of Sums of Scaled Scores Table
  - the Interpretation of Standard Score table

  Each evaluation's scores are highlighted with a 1st/2nd/3rd tag, and the tables for the age bands the child was tested in open by default. The table names in the instruction above the summary link to them.
  - The data comes from `conversionTables()`, which uses `scaledScoreTable()` and `standardScoreTable()`. These are the same tables the engine scores with, so the page cannot disagree with the scores.
  - A sum of scaled scores outside 29–98 has no row in the table. A note gives its "below 37" or "above 138" result and interpretation. The interpretation table's first and last sum ranges are open-ended ("51 and below", "93 and above").
  - The tables are not in the PDF, which stays the official form.
- **Standard Scores chart:** on the record page, as on the official form and in the PDF, each x goes in the column for the child's age in years at that test (3 years & 1 month, 4 years, 5 years), not one column per evaluation. Two evaluations at the same age sit side by side in that column, with their dates under it.
- **Evaluation form:** each item has a large ✓ and — button for the evaluation being filled in, with the other evaluations' saved marks beside them. On screens of 1280 px and wider it's a table like the official form. Narrower ones (tablets, phones) show one card per item.
- **Live preview:** while a teacher marks ✓/— on the evaluation form, `POST /progress/preview` re-scores the page without saving anything.
  - The page shows the domain's answered items, raw score, scaled score and interpretation, the standard score once all 7 domains are scored, and the warnings.
  - The preview goes through `computeFromAnswers()`, the same code that scores saved results, so it always matches what saving produces.
  - The route is teacher-only, scoped to the teacher's own children, and limited to 120 requests per minute.
  - New Tailwind classes need `npm run build`.

Domain interpretations follow the Technical Manual's Table 6 wording, e.g. "Suggest slight delay" or "Average development".

**Archiving.** Most models use soft deletes. "Archive" in the UI soft-deletes a record, and `/archive` restores it. The Archives page has Guardians and Children tabs: `?tab=children` opens the children list. Pagination links and child restores keep the right tab open.

**Success and error messages.** All web pages use the same two Blade components, so messages look and behave the same everywhere:

- `<x-flash-messages />` is rendered once by both layouts (`components.app`, `components.auth`). Controllers flash `success` (or Laravel's `status`) and `error`, e.g. `redirect()->route('children.index')->with('success', 'Child archived successfully.')`. It shows a dismissible green or red banner with the right screen-reader role. Pages must not render these session keys themselves.
- `<x-validation-errors />` shows a red summary of `$errors` at the top of a form. It can sit next to inline `@error` messages under fields. When validation fails, the form stays visible with the user's input kept.
- Every create, update, archive and restore on the Guardians and Children pages is a normal form submit. The controller redirects with a flash message, so the banner looks the same on every page. Confirmations use `data-confirm="..."` on the `<form>`; the layouts handle it. There are no per-page result panels, AJAX result screens or browser `alert()` messages.

| Action | Banner shown on |
|--------|-----------------|
| Register guardian + child, edit guardian, archive guardian, link child | Guardians list |
| Archive a linked child (Guardians → Unlink Child) | Unlink Child page, or the Guardians list if that was the guardian's last active child |
| Edit child | Child profile |
| Archive child | Children list |
| Restore guardian / child | Archives (Guardians / Children tab) |

`tests/Feature/FlashMessagesTest.php` follows each main action through its redirects and checks that its message appears exactly once on the page the teacher lands on. Run `npm run build` after changing these components so Tailwind picks up their classes.

**Buttons and action menus.** Every button in the teacher portal and on the sign-in pages comes from a shared Blade component, so all buttons are the same size and style. Each is 40px tall with the same corners, font and keyboard focus ring.

- **`<x-button>`:** a button, or a link when it has `href`. Pass `type="submit"` inside forms.
  - Variants: `primary` (save or main action), `secondary` (cancel, back, neutral) and `danger`.
  - An optional `icon` adds one of the icons from `<x-icon>`.
- **`<x-action-menu>`:** a ⋮ button that keeps a row's or record's actions out of sight until it is clicked. The menu holds `<x-action-menu.item>` links, or submit items placed inside their form (archive/restore forms keep `data-confirm`).
  - **Where it's used:** list rows on Guardians, Children, Progress Records and Archives, plus the Unlink Child page, and the record actions on the guardian profile, child profile and progress record pages.
  - **How it behaves:** the layout script opens one menu at a time next to its button, so tables that scroll sideways can't clip it. It follows the button when the page scrolls and closes on an outside click, Escape or Tab. Arrow keys move through the items.
Form actions (Save/Cancel, wizard steps, Search, Add Guardian) stay visible. Run `npm run build` after adding new button classes.

**Logo.** `public/images/littlestep-logo.png` is the mobile app's `assets/images/logo.png` (full logo with the wordmark), shown at the top of the sidebar and above the form on the sign-in, registration and password pages (`components/auth.blade.php`). `public/images/littlestep-mark.png` is a 256×256 crop of just the footprint-and-clipboard mark, used as the browser-tab icon, in the mobile top bar and on Help & About. In dark mode the views swap in `littlestep-logo-dark.png` / `littlestep-mark-dark.png`, copies with the navy wordmark and arrow recolored to a light tone, so the transparent logo sits directly on the dark background. If the app logo changes, replace all four files (regenerate the `-dark` copies by recoloring the navy pixels and keeping the alpha). `public/images/logo.png` is the Barangay Balite seal on the sign-in page, not the LittleStep logo.

**Teacher portal design.** The portal uses a light, minimal look with the Nunito font, a white sidebar (pastel icon per section, active section highlighted) and white rounded cards on a warm off-white background. Index pages (Guardians, Children, Progress Records, Archives, System Logs) and the dashboard are built from the same components, so they look and behave the same:

- **`<x-page-header title description>`:** page title and subtitle. Header actions (e.g. Add Guardian) go in the slot.
- **`<x-search-bar placeholder :keep>`:** a GET search form with a Search button and a Clear link when filters are active. Filter controls go in its slot. `:keep` carries query values across searches (Archives keeps `tab`).
- **`<x-filter-field name label>`:** a select when given `:options` (it submits on change), otherwise an input such as `type="date"`.
- **`<x-table :columns :paginator empty>`:** the shared table card. Rows go in the slot, and a right-aligned actions column is added unless `:actions="false"`. It shows the `empty` message when there are no rows, and the pagination footer when a paginator is passed.
- **Pagination:** `AppServiceProvider` sets `pagination.littlestep` as the default view, so every `$paginator->links()` renders the same "Showing 1–10 of 23" summary with numbered pages. Index paginators use `withQueryString()`, so search and filters survive page changes.
- **`<x-photo-field label child>`:** chooses a child's photo to upload, with a preview (see Forms and validation).
- **`<x-child-photo child>`:** a child's photo, or their initials (`<x-initials name>`) when they have none. It fills the box it's placed in.
- **`<x-person name subtitle>`**, **`<x-badge color>`**, **`<x-status-badge status>`** (Pending / In Progress / Completed), **`<x-log-action action>`:** the name cell with initials, and the shared colored badges.

**Dashboard insights.** Next to Needs Attention, the dashboard's Class Insights card (built by `App\Services\DashboardInsightsService`) summarizes the saved `domain_scores` of each child's **latest round with an overall result** (all 7 domains scored). Starting the next evaluation doesn't blank it out: the finished one stays in use until the new one is finished too. A child with no finished evaluation yet counts with the domains scored so far. Only the teacher's own records are included, and archived records and children are left out.

- **Overall Development:** how many children fall in each interpretation code (`monitor_3m` … `highly_advanced`), shown as a stacked bar with counts.
- **Domains to Focus On:** for each of the 7 domains, the average scaled score and how many children score in the delay range (`EccdExpertSystem::scaledScoreSuggestsDelay()`, scaled ≤ 6, as in Table 6). The domains with the most children needing support are listed first.
- **Monitoring Schedule:** children whose latest result is `monitor_3m` or `monitor_6m`, with the re-check date (3 or 6 months after that round's evaluation date). Overdue checks are flagged and listed first. Each row links to the progress record. The 5 most urgent are shown.

Recent account activity is on the System Logs page (`/logs`), not the dashboard.

**Dashboard links.** The dashboard goes by each child's evaluations (`App\Services\EvaluationProgressService`), not by `progress_records.status` and `evaluation_number`. The stat cards open Guardians, Children, and Progress Records filtered to Completed or Unfinished records (`progress.index?status=completed|unfinished`, validated by `ProgressIndexRequest`; also selectable on the Progress Records page). **Completed** counts the children with at least one finished evaluation (all 7 domains done), even after the next one is started, and its list shows each child's latest finished evaluation. **Unfinished** counts the children whose current evaluation isn't finished. So a child with evaluation 1 done and evaluation 2 in progress is in both. Needs Attention items open the evaluation (pending) or the record (in progress). An in-progress item shows the child's current evaluation number and how many of its 7 domains are completed. A child whose current evaluation is completed is left out until the next evaluation is started. The Progress pages and the child profile use the same service. Each Recent Evaluations row has a ⋮ menu (View Record, Child Profile, Add Evaluation).

**Routing rules.**

- `/` (`home`) redirects to the dashboard when signed in, otherwise to the sign-in page.
- The sign-in, registration, forgot-password and reset-password pages use the `guest` middleware, so a signed-in teacher is sent to the dashboard. Signing in redirects to the intended page or `dashboard`.
- **Registration code.** To create an account, a teacher enters the code from `TEACHER_REGISTRATION_CODE` at the top of the registration form. On the live site it's a Wasmer secret (see *Wasmer Edge* above for seeing or changing it); on a local install it's the line in `.env`. Spaces around it and letter case are ignored. Without a code, registration is open on a local install and closed in production: the page says so and the POST returns 403 (`App\Support\TeacherRegistration`). Changing the code doesn't affect existing accounts, so change it whenever it may have spread too far.
- **Sign-in errors.** A failed sign-in shows an alert card above the form, matching the mobile app. AuthController flashes `login_alert`, and `auth/login.blade.php` turns it into a title, an icon and a next step. A wrong email or password shows a red card and outlines both fields. A guardian account trying the web portal also gets a red card. An unverified email gets an amber card. Too many attempts (`throttle:5,1`) also gets an amber card: the `ThrottleRequestsException` handler in `bootstrap/app.php` redirects back to the login page instead of showing a bare 429 page. The password field has a show/hide (eye) button (`data-password-toggle`, script in `components/auth.blade.php`). The password is hidden again before the form submits.
- Progress pages opened without their id (`progress.show`, `progress.edit`, `progress.select-domain`, `progress.create`, `progress.add-observation`) redirect to Progress Records with an error message. `progress.show/{id}` takes a progress record id only (unknown ids are a 404). The PDF report is `progress.download-pdf`.

**Child profile.** `children.show` (`ChildrenController::show` + `App\Services\ChildProfileSummary`) shows a child the teacher owns:

- **Header:** full name, sex, latest overall result, birth date and the linked guardian. View Progress (or Start Evaluation) is a button; Edit, Evaluate, Add Observation and Archive are in the ⋮ menu.
- **Quick facts:** age today in 30-day months with its ECCD age band, evaluations completed (of 3), the latest standard score and the number of skills to practice (`skillsToPractice()`).
- **ECCD Progress:** the current evaluation's number, status and completed domains (`EvaluationProgressService`, as on the Progress pages and the dashboard), one tile per evaluation (date, age at test, standard score, domains completed, result), then the scaled score and Table 6 wording per domain. An evaluation with nothing saved yet says "Not yet tested", although registering a child already dates the 1st one.
- **Which results are shown:** the overall result, standard score and domain results come from the latest finished evaluation, and stay until the next one is finished too. A child with no finished evaluation shows the latest scored one. Scores come from `EccdExpertSystem::compute()`, so they match the progress record page. Only the teacher's active record is used; an archived record shows "not evaluated yet".
- **Details:** personal details, address, education, observation notes (`domain_observations`, escaped), guardian with email-verification status, father, mother and record dates.

Viewing the page is logged as `viewed` on the `Child`.

**Settings.** The sidebar's Settings link opens `/settings`, which redirects to the Profile tab (`settings.profile`, `SettingsController`). Views live in `resources/views/settings/`. `settings/layout.blade.php` is the two-column shell: the tab list on the left and the selected tab's `@section('settings')` on the right. On large screens the right panel scrolls on its own, so long tabs such as Profile don't scroll the whole page. Phones keep the normal page scroll. The Profile tab shows the signed-in teacher's personal details, contact details and account info (role, email status, member since). Passwords and tokens are never shown.

**Edit profile (Profile tab).** The Profile tab's Edit Profile button opens `settings.profile.edit`, which saves through `PUT /settings/profile` (`settings.profile.update`).

- **Fields:** first, middle and last name, sex, contact number and address. They are validated by `UpdateTeacherProfileRequest` with `FormRules::teacherProfile()`, the same rules teacher registration uses.
- **Email:** shown read-only and never submitted. Any email value sent to the endpoint is ignored.
- **Saving:** a real change is logged as `updated` on the `Teacher`, listing the changed field names, and shows "Your profile has been updated." Saving without changes logs nothing and shows "No changes to save."
- **Shared field component:** the form fields use `<x-settings-field>`: label, input, `textarea`, or select with `:options`, plus a hint, the validation message and `aria-invalid`. It never renders a value for a password field.

**Help & About tab.** `settings.help` gives a short description of LittleStep and the 7 ECCD domains, read from `EccdExpertSystem::DOMAIN_LABELS`. It has collapsible guides (plain `<details>`, no script) on registering guardians, recording evaluations, how scores are computed, reports, archiving, and account privacy, plus who to contact for help. The scoring guide follows `EccdExpertSystem::explain()` and doesn't list interpretation bands; the progress record page's "How Was This Computed?" section shows those for each child.

**Change password (Profile tab).** The Change Password form sends `PUT /settings/password` (`settings.password.update`), throttled to 5 per minute like the auth forms.

- **Validation:** `UpdatePasswordRequest` requires the correct current password (`current_password` rule). The new password follows `FormRules::password()` (12–72 characters, confirmed) and must differ from the current one.
- **Password fields:** they are never refilled after an error, and Laravel does not flash password inputs.
- **What happens on save:** `App\Services\TeacherPasswordService` saves the new hash and rotates the remember token, which voids "remember me" cookies. It revokes the account's API tokens and, with the database session driver (the Laragon default), deletes the account's other sessions. The current session gets a new ID and stays signed in.
- **Afterwards:** the change is logged as `password_changed`, and the teacher sees a success message on the Profile tab.
- **Confirmation email:** `PasswordChangedNotification` (view `emails/password-changed`) emails the teacher the time of the change and a "Reset Password" link to the forgot-password page. The link is built from `APP_URL`, and the email never contains the password. It is sent through `SafeMail::attempt()`, so if the mail server is unreachable, the new password stays saved and a red warning appears instead of a 500 error.

To add a tab, add its route under the `settings` prefix (same `auth`, `verified`, `teacher` middleware), add it to `$settingsTabs` in the layout, and create a view that extends `settings.layout`.

**Display (light / dark theme).** The Display tab (`settings.display`) lets the teacher choose Light (the default), Dark or System. Saving is a plain `PUT settings.display.update`, validated by `UpdateDisplayRequest`. It stores the choice in the encrypted `littlestep_theme` cookie for this browser, logs `updated`, and flashes "Display preference saved." `App\Support\DisplayTheme` holds the cookie name and options and reads the current value, falling back to Light for unknown values.

- **How it applies:** `components/app.blade.php` renders `<html class="dark">` for Dark. For System, a small nonce'd head script toggles `.dark` from `prefers-color-scheme` and follows device changes. The sign-in pages always stay light.
- **How the styles work:** `resources/css/theme-dark.css` redefines Tailwind's color variables under `.dark`. White becomes the card surface, the gray scale inverts, and light tints become translucent with lighter text, so every page switches without `dark:` classes. `dark:` utilities are also available for one-off fixes, and `.text-white` stays white on colored buttons.
- **Text, hovers and focus rings:** mid-tone text (`text-blue-600`, `text-red-600`, `text-green-600`, etc.) switches to the 400 shade so links stay readable on dark cards. Because shade 700 becomes a light tint, solid buttons that darken on hover also need a `dark:hover:` shade (see `<x-button>`: `dark:hover:bg-blue-500`). Focus rings use the card color for their offset instead of a white halo. Avoid hard-coded hex colors (`bg-[#…]`) outside `keep-light` content; they don't switch.
- **Keep the official form light:** add `keep-light` to content that must match the printed form. The progress record page (Child's Record 2) uses it, so it stays light in dark mode.
- **Adding a color family:** the values in `theme-dark.css` were copied from `node_modules/tailwindcss/theme.css`. To use a new family, add its lines in both blocks with the same pattern. Under `.dark`, shades 50/100/200 become translucent mixes of its 500 shade and 700/800/900 take its 300/200/100 values. Under `.keep-light` they get their original values. Run `npm run build` afterwards.

**ECCD Checklist tab.** The sidebar's Checklist link (between Progress and Archives) opens `checklist.index` (`ChecklistController`). It lists the official `eccd_checklist_items` in Child's Record 2 order (`EccdChecklistItem::inOfficialOrder()`: domains as in `EccdExpertSystem::DOMAIN_LABELS`, then item number). You can search the activity and materials text and filter by domain (`ChecklistIndexRequest`).

- **Official wording:** `ECCDChecklistSeeder` holds the item names and Material/Procedure text exactly as printed on the official Child's Record 2, credit rules included. Each line of the form's Material/Procedure column is its own line, and the assessment pages show the lines with `nl2br`. `ChecklistSeederTest` checks the 109 items, their order and the full wording. To put the official text back on an existing database, run `php artisan db:seed --class=ECCDChecklistSeeder`. It updates the same rows (matched by domain and item number), so scores and results are untouched.
- **Editing wording only:** each row's ⋮ menu has **Edit Wording** (`checklist.edit` / `PUT checklist.update`). `UpdateChecklistItemRequest` accepts only `activity` (required, up to 255 characters) and `materials_and_procedure` (optional, up to 5000). Domain and item number are shown read-only and ignored if posted.
- **Why there's no create or delete:** scoring counts every item per domain against the official tables, and the PDF places items by number, so adding or removing items would break scores and the report.
- **Saving:** a real change is logged as `updated` on `ChecklistItem` with the domain, item number and changed fields. An unchanged form shows "No changes to save." Archived (soft-deleted) items return 404.
- **Who sees edits:** the checklist is shared, so an edit applies to every teacher right away: evaluation forms, progress records, the expert-system explanation and the guardian app. The Child's Record 2 PDF keeps the official printed wording. Seeding again replaces edits with the official text, and the Wasmer deploy seeds after every deploy, so an edit on the live site lasts only until the next deploy.

**Search and filters.** Searching runs on the server through `App\Support\Search::apply($query, $term, $columns)`. Every word of the term has to match one of the columns, so "casey guardian" finds Casey Guardian. `relation.column` searches a related model, and `%`/`_` are matched literally. Queries stay scoped through `Teacher::ownedChildren()` / `ownedGuardians()`. Input is validated by `App\Http\Requests\IndexSearchRequest` (`search`, max 100 characters), with `ChildIndexRequest` adding `sex` and `LogIndexRequest` adding the log filters.

| Page | Searches | Filters |
| --- | --- | --- |
| Guardians | name, email, contact number, relationship | — |
| Children | child name, guardian name | sex |
| Progress Records | child name | — |
| Archives | guardian and child names, guardian email | active tab is kept |
| System Logs | details | action, entity, from/to date (actions and entities listed from your own logs) |

**Forms and validation.** The teacher forms share their rules through `App\Support\FormRules`, so a field is accepted or rejected the same way everywhere:

- **Names** (people, parents, relationship): letters including ñ and accents, spaces, periods, apostrophes and hyphens, up to 255 characters, e.g. `Ma. Peña-O'Neil`.
- **Contact numbers** (teacher and guardian): 11 digits starting with `09`. Every contact field has `data-digits-only`, and the script in `resources/js/app.js` (loaded by both layouts) blocks letters and symbols as they're typed and strips them from pasted or autofilled text. The server still validates the format.
- **Capital letters:** text is saved consistently, however it was typed (`App\Support\Capitalize`, applied by the models' `App\Casts\Capitalized` casts). Names become `Juan Dela Cruz III`. Addresses, schools, occupations and relationships become `Brgy. San Jose`, with acronyms such as `CALABARZON` and `OFW` kept. Comments and notes only get a capital first letter. The official checklist wording is never touched. Fields with `autocapitalize="words"` also show the capitals as soon as you leave them. The migration `2026_12_11_000000_capitalize_saved_text` fixed what was saved before.
- **Relationship to child:** a dropdown (`<x-relationship-select>`, `FormRules::RELATIONSHIPS`) whose last choice, **Others**, opens a box to type another one.
- **Addresses:** Barangay, Municipality / City, Province and Region are joined into one `address` column (`FormRules::joinAddress()`). A blank part keeps its place and a comma typed inside a part becomes a space, so `splitAddress()` puts each part back in its own field. Use `formatAddress()` to show an address as text. All four are required for teachers. Addresses saved with a blank part before this change still show in the wrong fields, so check them when editing.
- **Editing a guardian:** required fields can't be left blank; the middle name and address can be cleared.
- **Passwords:** 12–72 characters.
- **Child profile:**
  - The date of birth can't be in the future.
  - Handedness is required.
  - Parents' age must be 10–120, siblings 0–30, birth order 1–31.
  - Parents' education comes from a fixed list (`<x-education-select>`). An older stored value stays selectable when editing.
  - The photo must be a JPG, PNG or GIF of at most 2 MB, stored under `photos/children`. `<x-photo-field>` (`resources/js/photo-field.js`) turns the chosen picture into a JPG of at most 1200 px before it's sent, so any phone photo fits. A file the browser can't open as a picture is refused right away.
- **Browser hints:** inputs carry matching `maxlength`/`min`/`max`/`pattern` attributes, but the server rules are the authority.
- **Staying signed in:** teachers are signed out after 30 minutes without activity (`SESSION_LIFETIME`), but nothing they typed is lost (`resources/js/session-guard.js`).
  - Typing, clicking and scrolling count as activity: while a page is being used, it calls `GET /session` (`session.check`) every few minutes.
  - Before a form is sent from a page left open for 10 minutes or more, it checks first. If the teacher was signed out or the server can't be reached, a dialog (`<x-session-dialog>`) says so and the form stays as it is. After signing in again in another tab, saving works.
  - Any other form that expired, such as the sign-in page's, goes back with a message instead of a bare "Page Expired" (`bootstrap/app.php`).
- **Double submits:** the teacher layout blocks double submits of POST forms, so a double-click can't create duplicates.
- **Progress comments:** a progress comment needs a ✓/— response before it can be saved. This applies on both the create and edit forms.
- **Evaluation dates:** a new evaluation starts on today's date. (Registering a child also stores that day as the 1st evaluation's date, so it's ignored until something is marked: until then the record page, the PDF and the guardian app show no date or age. `EccdExpertSystem::compute()` applies this, so read its `evaluation_date`, not the record's column.) An evaluation can't be dated before the one before it, and one with answers can't lose its date.
- **Which evaluation a form saves:** the one it shows. A finished domain can be corrected until all 7 are done and the next evaluation opens; after that, use Edit Record. An empty form isn't saved, and taking every mark out again puts the evaluation back to Pending.

**Temporary guardian passwords.** On Guardians → Add Guardian the password is optional.
- **Left empty:** the account gets a random temporary password such as `k7mq-p2rw-z9tx` (`App\Support\TemporaryPassword`), with no look-alike characters such as `l`/`1` or `o`/`0`. It is shown once, in the success banner on the Guardians list, so give it to the guardian then. It is never emailed or logged.
- **Change reminder:** any password a teacher sets, typed or generated, sets `users.must_change_password`. The login response passes it on, and the mobile app asks the guardian to choose their own password in Profile → Change Password. Changing it there (`PUT /api/v1/guardian/password`) or through a forgot-password email clears the flag.
- **Reset Password** (guardian's ⋮ menu): creates a new temporary password for a guardian who lost theirs, shown the same way. The old password stops working and the guardian is signed out of the app. It is logged as `password_reset` and limited to 6 per minute. Like editing, it is refused for a guardian whose children also belong to another teacher.
- **Older accounts:** there is no shared default password any more. The `add_must_change_password` migration flags guardians still using the old default `Password123@`. Reset those from the ⋮ menu.

**Changing a guardian's email.** Saving a new email marks the account unverified, signs the guardian out of the mobile app, and sends a verification link to the new address. This also fixes typos in the original registration email.

**Opening the app after verification.** When a guardian taps the link in the verification email, the server verifies the address through the signed link. The confirmation page then shows **Open LittleStep App**, a deep link to the mobile app's Login screen.

- **What opens it:**
  - On a phone, the page opens the app automatically, right after verifying only. Reloading or revisiting the page doesn't reopen it.
  - Desktop browsers just show the page.
- **What the link carries:** no token, password or email, only `verified=1`. The app then says the email is verified, and the guardian logs in with their own password.
- **Where the link comes from:** `GUARDIAN_APP_LOGIN_URL` (`config/littlestep.php`).
  - **Installed app builds:** `littlestep://login` (default).
  - **Expo Go:** `exp://<your-LAN-IP>:8081/--/login`.
  - **Safety check:** `App\Support\GuardianAppLink` accepts only `littlestep`, `exp`, `exps` and `https` links without credentials or fragments. Anything else, or an empty value, hides the button.
- **The email link itself:** verification links are built from `APP_URL`, not from the address the teacher's browser used. Opened on the guardian's phone, a `localhost` link would point at the phone.
  - **Testing on a phone:** set `APP_URL` to the address the phone uses for the API, e.g. `http://192.168.100.19/LittleStep/backend/public`, the same host as the app's `EXPO_PUBLIC_API_URL`.
  - **The tests:** they pin `APP_URL` in `phpunit.xml`, so a local `.env` never affects them.
- **After a password reset:** a guardian who used the forgot-password page (the app's **Forgot password?** opens it) lands on `/guardian/password/changed`, which says to log in in the app and has the same button, with the plain login link. Teachers go to the sign-in page, which would turn guardians away.
- **Tests:** `tests/Feature/GuardianAppLinkTest.php`.

**When email can't be sent.** If the mail server can't be reached (no internet, wrong SMTP settings), the action still completes and nothing is lost.

- **What happens:** `App\Support\SafeMail::attempt()` logs the error to `storage/logs/laravel.log`, and the page shows a red warning next to the success message instead of a 500 error.
- **Where it applies:** registering or editing a guardian, teacher sign-up, resending the teacher's verification link, forgot password, and the "account verified" email.
  - The forgot-password reply stays the same either way, so it never reveals which emails have accounts.
- **Resending:** while a guardian's email is unverified, their ⋮ menu on the Guardians list has **Resend Verification Email**. It is limited to 6 per minute and logged.
- **Working offline:** set `MAIL_MAILER=log` to write emails to the log instead of sending them.

**Evaluation status.** The Progress Records list and the progress record page both use `<x-progress-status>`:

- **The evaluation shown:** the highest round with any answers.
- **The status:** green Completed (all 7 domains), amber In Progress, or gray Pending, with "n/7 domains completed".
- **The date:** that round's assessment date.

Both pages get this from `ProgressController::currentRoundProgress()`, so they always agree.

**Editing a progress record.** The edit form (`/progress/edit/{id}`) covers the assessment dates, every round's ✓/— marks and comments, and the observation notes. Teachers reach it in three ways:

- **Edit Record** next to **Download PDF Report** at the top of the progress record page.
- **Edit** next to **View** on each row of the Progress Records list. The row buttons are always visible, so they also work on touch screens and with the keyboard.
- A small **Edit** link on each section of the record page (Computation of the Child's Age, each domain table, Notes). It opens the form at the matching section: `#assessment-dates`, `#domain-{domain_key}` or `#observation-notes`.

**PDF download (Child's Record 2).** On a progress record, **Download PDF Report** (`/progress/{id}/download-pdf`) produces the official ECCD Checklist, Child's Record 2: 20 US Letter pages, filled in.

- **How it's built:**
  - Every page uses the official form as its background (`resources/pdf/childs-record-2/page-01.jpg` … `page-20.jpg`, rendered at 150 dpi from the official Child's Record 2 PDF).
  - `App\Services\ChildsRecord2Report` places the record's data at positions measured on that form, in PDF points.
  - The view `progress/pdf/report` only paints what the service returns.
- **What gets filled in, page by page:**
  - **Page 1:** the Sociodemographic Profile, with the handedness and studying boxes ticked.
  - **Page 2:** date tested, date of birth and the age in 30-day months for each assessment, plus the examiner.
  - **Pages 4–16:** ✔ / — in the 1st/2nd/3rd Eval columns of every checklist item, the teacher's comments, and each domain's TOTAL SCORE.
  - **Page 17:** the examiner's notes, written on the ruled lines.
  - **Page 18:** raw and scaled scores, sum, standard score and interpretation.
  - **Pages 19–20:** the scaled-score and standard-score charts, with each score marked × and the marks connected.
- **Long text:** text that doesn't fit its box is shrunk until it does (`fit()`), so nothing is cut off. Notes stay on the form's ruled lines: smaller text goes two or three lines to a rule. Very long text gets too small to read on paper, so keep comments under about 200 characters and each note under about 1,000.
- **File name:** named after the child, such as `ECCD-Checklist-Juan-Dela-Cruz.pdf` (`filename()`).
- **Changing the layout:** the measured positions are constants at the top of the service. If the template images are ever replaced, re-measure them.
- **File size:** a download is about 4 MB.
- **Ownership:** only the record's teacher can download it.

**Audit log and System Logs.** Actions are recorded with `recordLog($action, $entityType, $entityId = null, $details = null, $userId = null)`. It calls `App\Support\AuditLog::record()`, which also stores the request's IP address and browser/device (`ip_address`, `user_agent`, added by migration `2026_10_19_000000_add_request_context_to_logs_table`). Pass `null` as the entity id when there is no single record; don't use `0`.

- **What's logged:**
  - **Web sign-in:** successful, failed and blocked sign-ins, sign-outs and registration. Failed attempts are attributed to the targeted account so its owner sees them; attempts on unknown emails are stored without a user and without the typed email.
  - **Guardian app:** sign-in, failed and blocked sign-in, and sign-out.
  - **Account:** email verification, password change and reset.
  - **Records:** create, update, archive and restore of guardians, children, progress records and checklist items.
  - **Views and downloads:** viewing records and photos, PDF downloads, and log exports.
  - **Not logged:** dashboard visits.
- **Catalog:** `AuditLog::ACTIONS` gives each action its label (e.g. `deleted` shows as "Archived"), category (Sign-in & Security, Changes, Views & Downloads) and badge color, used by `<x-log-action>`. `AuditLog::ENTITY_LABELS` names the record types. Add new actions there.
- **Append-only:** `App\Models\Log` throws if an entry is updated or deleted through Eloquent. The only removal is the optional retention prune.
- **System Logs page** (`/logs`, `LogsController` + `App\Services\ActivityLogService`):
  - **Your own entries only:** a teacher sees only entries where they are the user. Another user's entry id returns 404.
  - **Summary:** 30-day counts (sign-ins, failed sign-ins, changes, views and downloads) and the previous sign-in with its device and IP.
  - **Security alert:** a red banner appears when there were failed or blocked sign-ins in the last 7 days. It has two buttons:
    - **Change Password**, for when the attempts weren't the teacher's.
    - **This was me** (`POST /logs/confirm-sign-ins`), for when they were. It logs a `sign_in_confirmed` entry ("Confirmed it was me") and clears the banner. The entry's record id is the newest attempt the banner showed, so it covers only that attempt and the ones before it. An attempt made after the banner loaded, or any new failed attempt later, brings the banner back. The 30-day "Failed sign-ins" count doesn't change.
  - **Filtering:** category tabs, search in details, filters for action, record type and date range, plus Today / 7 days / 30 days shortcuts. Validated by `LogIndexRequest`.
  - **Table:** each row shows when, the action badge, the record, details and device/IP. The record links to its page only while you still own it and it isn't archived.
- **Entry page** (`/logs/{id}`): the full details, IP address and raw browser string, plus a Change Password prompt on failed sign-ins.
- **Export CSV** (`/logs/export`): the current filters as a UTF-8 CSV, throttled to 10 per minute and logged as `exported`. Cells starting with `= + - @` are prefixed with `'` so spreadsheet apps don't run them as formulas.
- **Retention:** set `AUDIT_LOG_RETENTION_DAYS` to delete entries older than that many days. The scheduled daily `model:prune` does it, so `php artisan schedule:work` (or the system scheduler) must run. Empty, the default, keeps logs forever.

**Security.**
- `SecurityHeaders` adds a nonce-based Content-Security-Policy, so inline `<script>`/`<style>` tags need `nonce="{{ request()->attributes->get('cspNonce') }}"`. In production it also redirects to HTTPS and sends HSTS.
- Login, registration, and password-reset POSTs are throttled to 5 per minute. Adding a guardian and saving a guardian's edits can send email from the center's account, so each is limited to 10 per minute per teacher.
- **Visitor IP:** `bootstrap/app.php` trusts `X-Forwarded-For` only from loopback addresses. Wasmer Edge's proxy connects from one, so rate limits and System Logs see each visitor's own IP instead of the proxy's. `X-Forwarded-Host` and `X-Forwarded-Proto` are not trusted, because a forwarded host would let a request change the links in password-reset emails. Behind a different proxy, add its address there.
- Child photos are stored on the private `local` disk and served only through authenticated, ownership-checked routes.

**Privacy policy.** `/privacy` (`privacy.blade.php`, route `privacy`) is public. It explains what LittleStep stores, why, who can see it, how it is protected and kept, and parents' rights under the Data Privacy Act of 2012, with a short child-friendly summary (NPC Advisory 2024-03).
- **Where it's linked:** under every sign-in page (`components/auth.blade.php`), from the mobile app's Login and Profile screens, and from the Google Play listing.
- **Settings:** the organization name and contact details come from `PRIVACY_CONTROLLER_NAME`, `PRIVACY_CONTACT_EMAIL` and `PRIVACY_CONTACT_PHONE` (`config/littlestep.php`). Empty contact values are hidden.
- **Keeping it accurate:** when the app starts storing or sharing new data, update the page and `PRIVACY_POLICY_UPDATED`.

## Guardian API (v1)

All endpoints are under `/api/v1`. Everything except login requires `Authorization: Bearer <token>` and a verified guardian account.

| Method | Path                                      | Description                              |
|--------|-------------------------------------------|------------------------------------------|
| POST   | `/guardian/login`                         | Body: `email`, `password` and optionally `remember`. Returns `{ token, guardian, expires_at, must_change_password }`. The token lasts 12 hours, or 30 days with `remember: true` (the app's **Remember me**). `must_change_password` is true while the guardian still has a password their teacher set (`users.must_change_password`) |
| POST   | `/guardian/logout`                        | Revokes the current token                |
| PUT    | `/guardian/password`                      | Change password. Body: `current_password`, `password`, `password_confirmation`. Same rules as the web forms (12–72 characters), and the new password must differ from the current one. Wrong current password → 422 on `current_password`. On success, clears `must_change_password`, signs out the guardian's other devices (this token stays valid) and logs `password_changed`. Throttled to 5 per minute |
| GET    | `/guardian/profile`                       | Guardian's name, account email, sex, contact number, relationship to child and address (barangay/municipality/province/region are stored joined in `address`) |
| GET    | `/guardian/contacts`                      | Each of the guardian's children with the teacher handling them (name and contact number only; `null` until a teacher starts a progress record) |
| GET    | `/guardian/children`                      | Guardian's children                      |
| GET    | `/guardian/children/{id}`                 | Child details: name, sex, birthday, address, handedness, schooling, parents' name/age/occupation/education, siblings and birth order, and `photo_url` (explicit fields only, no storage paths) |
| GET    | `/guardian/children/{id}/dashboard`       | Progress summary, raw/scaled scores for all 7 domains per round, each round's `standard_score`, `standard_score_label`, overall `interpretation` and `last_updated_at` (when the teacher last marked or commented on an item in it), and `recent_activity` (domains ordered by when the teacher last updated them, newest first; `last_updated_at` is `null` for a domain with nothing recorded) |
| GET    | `/guardian/children/{id}/domains/{domain}`| One domain's checklist: each item's ✓/— result and teacher comment per round, plus raw/scaled score, scaled-score `interpretation` and assessed-item count per round, and `skills_to_practice` (items marked — in the latest round, or `null`). `{domain}` is one of the 7 domain keys (`gross_motor`, `fine_motor`, `self_help`, `receptive_language`, `expressive_language`, `cognitive`, `social_emotional`); anything else returns 404 |
| GET    | `/guardian/children/{id}/photo`           | Child photo (authenticated image)        |
| GET    | `/guardian/children/{id}/insights`        | "Why this result?": for every round with something marked, the expert system's explanation (age and band, per-domain answered/raw/scaled/interpretation, sum, `standard_score` and `standard_score_label`, steps, warnings), plus `skills_to_practice` per domain. Empty `rounds` until the first evaluation has something marked |

Every endpoint returns explicitly listed fields. Never return Eloquent models or their relations directly: that would also send internal columns, such as the teacher's home address, user ids and photo storage paths (`GuardianProfileApiTest` checks there is no such endpoint).
