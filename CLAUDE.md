# PKBM Academic Information System (Rapor Site)

Laravel 13 + Filament 5 admin panel for PKBM (Paket A/B/C equivalency programs). **Not a greenfield project** — the admin panel is fully built with 20 Resources, 23 Pages, 12 Widgets, and a custom Dashboard.

## Stack

| Tool | Version |
|------|---------|
| PHP | 8.3+ (prod), 8.5 (env) |
| Laravel | 13 |
| Filament | 5 |
| Tailwind CSS | 4 |
| Pest | 4 |
| Pint | 1 |
| Vite | 8 |
| DB (dev) | MySQL, database `rapor_site` |
| DB (test) | SQLite `:memory:` |

## Commands

| Purpose | Command |
|---------|---------|
| Initial setup | `composer run setup` (copies `.env`, generates key, migrates, installs npm, builds) |
| Dev server | `composer run dev` (runs `php artisan serve` + queue:listen + `npm run dev` concurrently) |
| Run all tests | `php artisan test --compact` or `composer run test` |
| Single test | `php artisan test --compact --filter=testName` |
| Create a test | `php artisan make:test --pest SomeFeatureTest` |
| Format PHP | `vendor/bin/pint --dirty --format agent` |
| Build frontend | `npm run build` |
| Route list | `php artisan route:list` |

## Key Config & Structure

- **`.env`** — APP_KEY set, DB MySQL, session/queue/cache use `database` driver
- **`phpunit.xml`** — testing uses SQLite in-memory with `RefreshDatabase`
- **`vite.config.js`** — Tailwind v4 plugin + Bunny Fonts (Instrument Sans)
- **`resources/css/app.css`** — Tailwind v4 `@import 'tailwindcss'` syntax (NOT v3 `@tailwind` directives)
- **Routes**: `routes/web.php` (minimal), `routes/console.php` (`inspire` and `backup:run`)
- **Filament Panel**: `app/Providers/Filament/AdminPanelProvider.php` — custom nav groups, colors, font, sidebar width
- **Dashboard**: `app/Filament/Pages/Dashboard.php` — 12-col grid (`xl:12`), role-based widgets, filter form
- **Widgets**: `app/Filament/Widgets/` — WelcomeWidget, AdminStatsCardsWidget, ProgressNilaiWidget, ProgressAbsensiWidget, GradeDistributionChart, AdminCharts, RecentActivityWidget, QuickActionsWidget, TutorStatsOverview
- **Resources**: 20 Filament Resources under `app/Filament/Resources/`; `ClassLearnerResource` and `HomeroomTeacherResource` are hidden and managed from `ClassesResource`
- **Pages**: 23 custom Pages under `app/Filament/Pages/` (Reports, Imports, Management)
- **Models**: Under `app/Models/` with relationships, scopes, accessors
- **Services**: `app/Services/DashboardService.php` — stats, charts, progress logic

## Navigation Groups (sidebar order)

1. **AKADEMIK** — Grades, Attendances, LearnerExtracurriculars, HomeroomNotes, PromotionWizard, CetakRapot
2. **MASTER DATA** — Programs, AcademicYears, Semesters, Tutors, Learners, Classes, Subjects, SubjectGroups, Extracurriculars, Phases, ExploreClasses
3. **LAPORAN** — ReportTutors, ReportLearners, ReportGrades, ReportAttendances, ReportExtracurriculars, ReportPromotions
4. **SISTEM** — Users, AuditLogs, BackupHistories, GradePredicates, ManageSchoolProfile, ManageGradingSettings

Hidden from sidebar: `ClassLearnerResource`, `HomeroomTeacherResource`, all `Import*` pages, `ExportGrade`, and `RestoreBackup`. There is no `PromotionMappings` menu; mappings live in `PromotionWizard`.

## App-Specific Notes

- **Filament 5** is installed (not v4 as old docs said)
- **Spatie Laravel Permission** is installed and used (roles: `admin`, `tutor`)
- Domain skills in `.agents/skills/`, `.claude/skills/`, `.cursor/skills/` — activate when working in those domains
- Expected architecture: Service Class Pattern, Laravel Policies, Eloquent API Resources
- Use `laravel-boost` MCP tools for DB queries, schema inspection, URL resolution, docs search
- **Always run Pint** before finalizing PHP changes: `vendor/bin/pint --dirty --format agent`

## Testing Conventions

- Pest 4 with `tests/Feature/` and `tests/Unit/`
- Use `RefreshDatabase` trait (SQLite in-memory)
- Use model factories for test data; check for custom states first
- Feature tests preferred over unit tests
- Test file naming: `SomeFeatureTest.php` (no suite directory in name)

## Frontend Quirks

- Tailwind v4 syntax only (`@import 'tailwindcss'`)
- If Vite manifest error: run `npm run build` or `npm run dev`
- Instrument Sans font via Bunny Fonts

## Git

- Remote: `origin` → `https://github.com/Jouhar-e/rapor-site.git`
- Branch: `main`
- Commit after each change set (user preference)

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.5
- filament/filament (FILAMENT) - v5
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- livewire/livewire (LIVEWIRE) - v4
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- pestphp/pest (PEST) - v4
- phpunit/phpunit (PHPUNIT) - v12
- tailwindcss (TAILWINDCSS) - v4

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

</laravel-boost-guidelines>
