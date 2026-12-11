# LittleStep

**A Learner Progress Monitoring System for Barangay Balite Day Care Center**

LittleStep replaces handwritten ECCD (Early Childhood Care and Development) records with a web and mobile system. Teachers record checklist evaluations, a rule-based expert system computes the official Philippine ECCD Checklist scores, and guardians follow their child's progress on their phone.

Undergraduate capstone project (BS Information Technology), New Era University — College of Informatics and Computing Studies, 2026.
Authors: Aljun B. Dalman, Christoper Jul P. Francisco, Michelle P. Llander.

## Features

| | Teacher web portal | Guardian mobile app |
|---|---|---|
| **Accounts** | Register, verify email, sign in | Sign in with a teacher-created, email-verified account; optional secure "Remember me" |
| **Children & guardians** | Register, edit, archive and restore guardians and children | View your own children only |
| **ECCD checklist** | Record ✓ / — results across all 7 domains for up to 3 evaluation rounds, plus observation notes | View progress, domain scores and interpretation per round |
| **Scoring** | Automatic age, raw, scaled and standard scores, and interpretation | Same results, read-only |
| **Reports** | Child's Record 2–style PDF progress report | Dashboard summary |
| **Other** | Audit log of teacher actions | Light / dark / system display mode, responsive on phones, tablets and web |

### ECCD expert system

Scoring follows the official ECCD Technical Manual. It is deterministic and rule-based, not machine learning:

1. **Age at test date:** each month counts as 30 days, with no rounding.
2. **Raw score:** the number of ✓ items in each of the 7 domains (gross motor, fine motor, self-help, receptive language, expressive language, cognitive, social-emotional).
3. **Scaled score:** looked up per domain and age band.
4. **Sum of scaled scores, then standard score:** the 7 scaled scores are added and the total is converted to a standard score.
5. **Interpretation:** the standard score is mapped to the official developmental bands.

## Repository structure

```
LittleStep/
├── README.md
├── .github/workflows/deploy.yml   Runs the backend tests, then deploys the portal to Wasmer Edge
├── .githooks/                     Git hooks that keep .env settings in sync
│
├── backend/                       Laravel 13 (PHP 8.3): teacher web portal, guardian JSON API, ECCD expert system
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── AuthController.php        Teacher register, login, password reset, email verification
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── GuardianController.php    Guardians, link and unlink child
│   │   │   │   ├── ChildrenController.php
│   │   │   │   ├── ProgressController.php    Evaluations, observations, PDF report, live score preview
│   │   │   │   ├── ChecklistController.php   Edit checklist wording
│   │   │   │   ├── ArchiveController.php     Restore archived guardians and children
│   │   │   │   ├── LogsController.php        System Logs and CSV export
│   │   │   │   ├── SettingsController.php    Profile, password, display, help
│   │   │   │   └── Api/V1/
│   │   │   │       ├── AuthController.php      Guardian login, logout, change password
│   │   │   │       └── GuardianController.php  Children, dashboard, domains, insights, photo
│   │   │   ├── Middleware/           ApiAuthenticate, Teacher, Guardian, SecurityHeaders (CSP)
│   │   │   └── Requests/             Validation for search, filter and settings forms
│   │   ├── Models/                   User, Teacher, Guardian, Child, ProgressRecord, Domain, DomainResult,
│   │   │                             DomainObservation, DomainScore, EccdChecklistItem, Log
│   │   ├── Casts/                    Capitalized (consistent capital letters on saving)
│   │   ├── Services/
│   │   │   ├── EccdExpertSystem.php        Scoring engine
│   │   │   ├── ChildsRecord2Report.php     20-page official Child's Record 2 PDF
│   │   │   ├── DashboardInsightsService.php
│   │   │   ├── EvaluationProgressService.php
│   │   │   ├── ActivityLogService.php
│   │   │   ├── ChildProfileSummary.php
│   │   │   └── TeacherPasswordService.php
│   │   ├── Support/                  FormRules, Capitalize, SafeMail, TemporaryPassword, AuditLog, TeacherRegistration,
│   │   │                             GuardianAppLink, Search, DisplayTheme
│   │   ├── Notifications/            Verify-email and password-changed emails
│   │   └── helpers.php               recordLog() audit helper
│   ├── bootstrap/app.php             Routing, middleware aliases, trusted proxies
│   ├── config/                       Laravel config and littlestep.php
│   ├── database/
│   │   ├── migrations/               All tables, log request context, must_change_password
│   │   ├── seeders/                  ECCDChecklistSeeder (109 items), DatabaseSeeder (dev data)
│   │   └── factories/
│   ├── resources/
│   │   ├── views/                    Blade pages: auth, dashboard, guardians, children, progress (+ pdf/report),
│   │   │                             checklist, archives, logs, settings, emails, privacy, components/
│   │   ├── pdf/childs-record-2/      Official form page images (page-01.jpg to page-20.jpg)
│   │   ├── css/                      app.css, theme-dark.css (Tailwind CSS v4)
│   │   └── js/app.js
│   ├── routes/
│   │   ├── web.php                   Teacher portal routes
│   │   └── api.php                   /api/v1/guardian/* routes
│   ├── tests/Feature/                PHPUnit feature tests
│   ├── deploy/                       Ubuntu scripts (setup-server, deploy, backup) and wasmer/
│   ├── composer.json, package.json, vite.config.js, phpunit.xml, .env.example
│   └── README.md
│
└── mobile/                        Expo SDK 58 / React Native (TypeScript): guardian app for Android, iOS and web
    ├── App.tsx                       Stack navigator, deep links, session restore
    ├── screens/
    │   ├── SplashScreen, WelcomeScreen, LoginScreen
    │   ├── SelectStudentScreen, DashboardScreen
    │   ├── ECCDChecklistScreen, DomainScreen, InsightsScreen
    │   ├── ChildDetailsScreen, GuardianDetailsScreen, DisplayScreen
    │   └── profile/                  Profile, PersonalInformation, ChangePassword, Notification, Language, ContactUs
    ├── services/
    │   ├── guardianApi.ts            The only API layer (token, timeout, response validation)
    │   └── device-preferences.ts, format.ts, privacy-policy.ts
    ├── hooks/                        use-app-theme, use-api-resource
    ├── constants/                    eccd-domains.ts, theme.ts
    ├── components/                   screen-state, password-reminder, read-only-field
    ├── app.json, eas.json, package.json, tsconfig.json, .env.example
    ├── PLAY_STORE.md                 Publishing steps and Data safety draft
    └── README.md
```

| Layer | Technology |
|---|---|
| Teacher portal | Laravel Blade, Tailwind CSS, DomPDF |
| API | Laravel REST API (`/api/v1`) with Sanctum bearer tokens |
| Mobile | Expo SDK 58, React Native, React Navigation |
| Database | MySQL (SQLite for local development and tests) |

## Getting started

Each app has its own setup guide:

- **[Backend setup →](backend/README.md)**: install, configure `.env`, migrate and seed, run tests, plus the guardian API reference.
- **[Mobile setup →](mobile/README.md)**: install, point `EXPO_PUBLIC_API_URL` at the backend, run on a device, emulator or the web.

Quick start:

```bash
# Backend
cd backend
composer setup
php artisan migrate:fresh --seed
composer dev

# Mobile (in a second terminal)
cd mobile
npm install
cp .env.example .env    # then set EXPO_PUBLIC_API_URL
npx expo start
```

## Security

- Role-based access: teachers and guardians only ever see the children linked to them.
- Login, registration and password reset are rate-limited.
- Guardian accounts require email verification.
- Child photos are stored privately and served only to the authenticated teacher or guardian.
- The web portal sends a strict Content-Security-Policy.
- Secrets (`.env`), databases and uploaded photos are excluded from the repository by `.gitignore`.
