# VCC Laravel

Production foundation for the VCC application, built on **Laravel 13** and **PHP 8.5**.
No business features exist yet. This repository sets the structure, tooling and the
**mandatory TDD workflow** that every feature and bug fix must follow.

---

## Requirements

| Tool | Version |
|---|---|
| PHP | 8.5.x (extensions: `mbstring`, `xml`/`dom`, `intl`, `bcmath`, `zip`, `curl`, `pdo_sqlite`, plus `pdo_mysql`/`pdo_pgsql` if you use those databases) |
| Composer | 2.8 or newer |
| Database | SQLite (default for local and tests), or MySQL 8+/MariaDB 10.6+/PostgreSQL 14+ |
| Node.js (optional) | 20+, only if you build front-end assets with Vite |

Check your versions:

```bash
php -v
composer -V
php artisan --version
```

## Installation

```bash
git clone <repository-url> vcc-laravel
cd vcc-laravel

composer install
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

## Environment configuration

All configuration is read from environment variables. `.env` is git-ignored and must never
be committed. `.env.example` lists every variable the app expects, with safe defaults.

Key variables:

| Variable | Purpose |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | Application identity. Set `APP_ENV=production` and `APP_DEBUG=false` in production. |
| `APP_KEY` | Encryption key, created by `php artisan key:generate`. Keep it secret. |
| `DB_CONNECTION`, `DB_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection (see below). |
| `LOG_CHANNEL`, `LOG_STACK`, `LOG_LEVEL` | Logging (Monolog, PSR-3). |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Use the database by default. |

Always read configuration through `config('...')` in application code, never `env()`
outside the `config/` directory, so `php artisan config:cache` works in production.

## Database setup

The application connects to the existing **VCC MariaDB database**, which the live .NET
portal also uses. That database is the source of truth.

1. Put the connection details in your local `.env`. It is git-ignored, and credentials
   must never go anywhere else:

   ```dotenv
   DB_CONNECTION=mariadb
   DB_HOST=...
   DB_PORT=3306
   DB_DATABASE=...
   DB_USERNAME=...
   DB_PASSWORD="..."
   DB_PROTECTED=true
   ```

2. Check the connection with read-only commands:

   ```bash
   php artisan db:show --counts      # server, version, tables, row counts
   php artisan db:table users        # columns, indexes, foreign keys of one table
   ```

**Safety rules**

- `DB_PROTECTED=true` (the default) makes Artisan refuse `migrate`, `migrate:install`,
  `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe` and
  `db:seed`. This is covered by `tests/Feature/Foundation/ProductionDatabaseSafetyTest.php`.
- Never run migrations or seeders against the shared database. Propose every schema change
  as reviewed SQL and have it approved before anyone applies it.
- Sessions, cache and queue use `file`/`sync`, so Laravel needs no tables of its own in the
  shared database.
- Tests always run on in-memory SQLite. `phpunit.xml` forces this, and a test checks it.
- Use a database user with only the privileges the app needs (read-only while you
  analyse). Avoid `root`.

## Running the application

```bash
php artisan serve                # http://localhost:8000
```

Health check: `GET /up` returns HTTP 200 when the app boots.

Optional extras: `composer dev` runs the server, queue worker, log tail and Vite together.
`npm install && npm run build` builds front-end assets.

## Quality tooling

| Command | What it does |
|---|---|
| `composer test` | Runs the Pest suite: Unit, Feature and Architecture tests. Extra arguments are passed through, e.g. `composer test -- --filter=Health`. |
| `composer analyse` | PHPStan + Larastan at level `max`. |
| `composer format` | Formats code with Laravel Pint (PER-CS preset plus strict-types rules). |
| `composer format:check` | Checks formatting without changing files. |
| `composer check` | The CI gate: `format:check`, then `analyse`, then `test`. Run it before every push. |

You can also call the tools directly: `vendor/bin/pest`, `vendor/bin/phpstan analyse`,
`vendor/bin/pint`. CI (`.github/workflows/ci.yml`) runs `composer check` on every push
and pull request.

### Coding standards

- **PER-CS** for coding style, enforced by Pint (`pint.json`). PER-CS 3.1 is the current
  PHP-FIG version. PHP-CS-Fixer, which Pint runs on, does not have a 3.1 rule set yet, so
  the `per` preset applies PER-CS 3.0. Follow the 3.1 additions by hand until the tooling
  supports them: `clone($x)` with parentheses, the `|>` spacing and line-break rules,
  `{}` for empty closure bodies, and `private` for non-public enum constants.
- **PSR-1** basic coding standard, and **PSR-4** autoloading (`App\` → `app/`,
  `Database\Factories\`, `Database\Seeders\`, `Tests\`).
- **PSR-3** logging: in Actions and Infrastructure, inject `Psr\Log\LoggerInterface`.
  An architecture test blocks the `Log` facade in those layers.
- `declare(strict_types=1);` in every PHP file. Pint adds it, and an architecture test
  checks it.
- Use typed properties, explicit return types, constructor property promotion,
  `readonly` classes or properties, and backed enums where they make the code clearer.

---

## Architecture

The standard Laravel structure stays in place. Extra layers live under `app/` and are
only filled in when they add real value.

```
app/
├── Domain/
│   └── Shared/              Framework-agnostic building blocks: value objects, enums, domain exceptions
├── Application/
│   ├── Actions/             One business operation (use case) per class, exposing handle()
│   ├── DTOs/                final readonly data carriers between layers
│   └── Contracts/           Interfaces for replaceable implementations (gateways, clients)
├── Infrastructure/
│   ├── Persistence/         Database-specific implementations (complex queries, read models)
│   └── ExternalServices/    HTTP clients and third-party integrations implementing Contracts
├── Http/
│   ├── Controllers/         Coordinate request → Action → response. No business logic.
│   ├── Requests/            Form Requests: validation (rules()) and authorization (authorize())
│   └── Resources/           API Resources: the shape of every JSON response
├── Models/                  Eloquent models: persistence, relationships, casts
├── Policies/                Authorization policies, auto-discovered by Laravel
└── Providers/               Service container bindings and application bootstrapping
```

### Dependency rules (enforced by `tests/Arch/ArchitectureTest.php`)

- **Domain** depends on nothing in the app and nothing from HTTP, the database or facades.
- **Application** never depends on `Http` or `Infrastructure`. It talks to the outside world
  through `Contracts`, which follows the Dependency Inversion Principle.
- **Http** never uses `Infrastructure` directly. Controllers never use the `DB` facade.
- **Contracts** are interfaces. **DTOs** are `final readonly`. **Actions** are `final` and
  expose `handle()`.
- Pest's `php`, `security` and `laravel` presets also block debug calls (`dd`, `dump`,
  `ray`), unsafe functions (`eval`, `md5`, `unserialize`, ...) and naming-convention drift.

### How a typical feature flows

```
Route → Controller → FormRequest (validate + authorize)
                   → Action::handle(DTO)  ── uses Models / Contracts
                   → JsonResource (response)
```

- Controllers get Actions through constructor or method injection from Laravel's container.
- Wrap multi-step writes in `DB::transaction(...)` inside the Action.
- Bind `Contract => Implementation` in `AppServiceProvider::$bindings`, and only when there
  is a real implementation to swap (a third-party gateway, for example).

### Avoid over-engineering

- No repository layer over Eloquent by default. Models and query scopes are enough.
  `Infrastructure/Persistence` is for queries that are truly complex or specific to one database.
- Only create an interface when you have, or clearly expect, more than one implementation,
  or when you need a test double at an external boundary.
- Write simple CRUD with standard Laravel. Add an Action once logic is reused or grows
  beyond basic coordination.

### Security defaults

- `Model::shouldBeStrict()` outside production makes lazy loading, missing attributes and
  silently discarded non-fillable attributes throw exceptions.
- Mass assignment uses explicit `#[Fillable]` lists. Never call `Model::unguard()`.
- `DB::prohibitDestructiveCommands()` in production blocks `migrate:fresh`, `db:wipe` and
  similar commands.
- Dates are immutable (`CarbonImmutable`).
- Validate input in Form Requests. Authorize with Policies. Use Eloquent or the query
  builder with bound parameters, and never interpolate input into raw SQL.
- Sensitive attributes such as `password` and `remember_token` are hidden from
  serialization.

---

## Test-Driven Development (mandatory)

Every feature and every bug fix follows **RED → GREEN → REFACTOR**. No exceptions.

1. **RED**: Write a Pest test that describes the behaviour. Run it
   (`composer test -- --filter=...`) and **confirm it fails for the expected reason**:
   an assertion failure or a missing class/route, not a typo or setup error.
2. **GREEN**: Write the **minimum** code that makes the test pass. Run it again and
   confirm it passes.
3. **REFACTOR**: Improve names, extract Actions or DTOs, apply SOLID, and remove
   duplication while the tests stay green. Then run the relevant suite, and
   `composer check` before you push.

Rules:

- Never write production code without a failing test that needs it.
- Never write a whole feature first and add tests afterwards.
- **Bug fixes** start with a regression test that reproduces the bug and fails. Only then
  fix it.
- Test **behaviour** (HTTP responses, database state, events and jobs dispatched, return
  values), not implementation details such as private methods or which collaborators were
  called.

### Where tests go

| Suite | Location | Use for |
|---|---|---|
| Feature | `tests/Feature` | HTTP endpoints, Actions that touch the database, integration with Laravel. Boots the app and runs with `RefreshDatabase` on in-memory SQLite. |
| Unit | `tests/Unit` | Pure logic: value objects, enums, DTOs, calculations. Does not boot the framework. |
| Arch | `tests/Arch` | Structural rules for the codebase. Extend these as new conventions emerge. |

Use **factories** (`database/factories`) to build test data, and Laravel fakes
(`Http::fake()`, `Queue::fake()`, `Event::fake()`, `Mail::fake()`) at external boundaries.

Example RED test for a future endpoint:

```php
it('creates a customer', function (): void {
    $this->postJson('/api/customers', ['name' => 'Acme'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Acme');

    $this->assertDatabaseHas('customers', ['name' => 'Acme']);
});
```

---

## Modules

### Authentication (migrated from .NET `LoginController` / `Admin/Index` / `LogoutController`)

| Behaviour | .NET portal | Laravel |
|---|---|---|
| Lookup | `users.username` (first match) | Case- and space-insensitive; the oldest match wins (`VccUserProvider`) |
| Portal passwords | AES "encryption" (`Helpers/Crypto.cs`) | `LegacyPasswordHasher` reads and writes the same format while .NET shares the table. Set `LEGACY_PASSWORD_WRITE=false` after .NET is retired: new passwords become bcrypt and old ones upgrade on login |
| LDAP accounts | AD bind as `DOMAIN\\user`; changed AD password copied to `users.password` and Pentaho | Same (`DirectoryAuthenticator`, `CompleteLogin`). Empty passwords are rejected before any bind |
| Directory-only users | Signed in to Tools | Shown a clear message (there is no Tools module yet) |
| Post-login rules | Multi-site default site; a System Admin without a site gets the first site | Same (`CompleteLogin`) |
| Session | `login_sessions` row + cookie, sliding 4h | Laravel session, sliding 240 min, regenerated on login, invalidated on logout |
| Return URL | `?r=` redirect to any URL (open redirect) | `redirect()->intended()` (same site only) |
| Errors | "Username not found" / "Invalid password" | One generic message (no username enumeration) |
| Brute force | None | 5 attempts per username+IP, then a lockout |
| Logout | GET | POST with CSRF |

### System Users (migrated from .NET `Admin/SystemAdmins`, `AddSystemAdmin`, `EditSystemAdmin`, `DeleteSystemAdmin`)

Covers System Admin accounts (`users.type = 3`). Site Admins and client users are separate modules, still to come.

- **Access:** a System Admin who holds the *System Admins* permission (`UserPolicy`). The root account (id 1) and non-admin accounts return 404, as .NET hid them.
- **List:** search (name, username, email), sign-in filter, sorting, and 25 per page. Selects only the columns it needs, in a constant number of queries.
- **Create:** first/last name, email, unique username (case- and space-insensitive), portal password (min 8, confirmed) or network (LDAP), and the four permissions. Saves `type=3, account='0'` and provisions the Pentaho user plus roles (`Answernet Default` plus each site).
- **Edit:** the username is locked (as in .NET). The password is optional. You can't remove your own *System Admins* permission.
- **Delete:** POST/DELETE with a confirmation dialog. You can't delete yourself. The Pentaho user is removed too.

Fixes over .NET: server-side validation (.NET only validated in JavaScript), CSRF-safe deletes, a random placeholder password for LDAP accounts (.NET used the fixed `answernet`), Pentaho XML escaping, and failures logged instead of silently swallowed.

### Site Admins (migrated from .NET `Admin/SiteAdmins`, `AddSiteAdmin`, `EditSiteAdmin`, `DeleteSiteAdmin`)

Site Admins are `users.type = 2` accounts, each tied to one site. Access needs a System Admin with the *Site Admins* permission.

- **List:** search, site filter and the site badge. Sites are eager-loaded; .NET lazy-loaded one site per row.
- **Create:** saves `type=2, account='0', site, siteList=site`. Supports a portal password or network (LDAP) sign-in. Pentaho roles are `Answernet Default` plus that one site.
- **Edit:** the site, details, sign-in method and password can change; the username is locked. Fixes over .NET:
  - the Pentaho roles now follow a site change (the old site's role used to stay);
  - `siteList` stays in step with the site (legacy lists with several entries are left untouched).
- **Delete:** confirmation, CSRF-safe, removes the Pentaho user.

### Multisite Clients (migrated from .NET `Admin/MultisiteClientUsers`, `AddMultisiteClientUser`, `EditMultisiteClientUser`)

Multisite Clients are client accounts (`type = 1, multiSite = 1`) that see several site/account pairs. As in .NET, any System Admin can manage them.

- **Site accounts:** stored in the legacy parallel columns `siteList` ("6,28") and `account` ("TAC-5735,1915…"), with the first site as the default `site` (`SiteAccountList`). Account suggestions come from the replication server's `accountList()` procedure (`SiteAccountDirectory`, cached for 10 minutes). If that server is unreachable, you can still type an account number.
- **Permissions:** call logs, segment log, recordings (requires call logs), reports, on-call, agents and dispatch (`ClientPermission`).
- **Reports:** Pentaho roles starting with `PUB - ` are stored in `reportList` ("…|…") and synced as the user's exact Pentaho roles.
- **Dispatch call types:** read from each site's OpenAnswer database, through a runtime connection built from the `sites` row; the OA password is decrypted with `LegacyCipher`. They are stored in `callTypes` ("account:id|…") and validated against the chosen accounts.
- **Fixes over .NET:**
  - The Pentaho user is no longer deleted and re-created on every save; its roles are synced in place.
  - SQL uses bound parameters.
  - No `SET GLOBAL` on the shared server.
  - Report roles and call types are cleared when their permission is off.

### Client Users (migrated from .NET `ClientUsersController`: `Index`, `Add`, `Edit`, `Delete`, `GetCalltypes`)

Site Admins and System Admins manage the client logins of their **current site** (`/client-users`). As in .NET, it is in the site menu (between Reports and Tools), not under Administration.

- Stored as .NET did: `type` 1, `multiSite` off, `site` and `siteList` = the site, `account` = comma-separated account numbers (up to 2,000; one production client has 1,308). Report roles and dispatch call types as for Multisite Clients.
- Shares its validation with Multisite Clients (`ClientAccessRequest`) and reuses the account picker, `ListCallTypes` and `DescribeClientAccess` (now for both kinds, via `User::clientSiteAccounts()`; call type titles are only looked up for accounts with selected call types).
- The username can't be changed after creation (as in .NET). The two existing network (LDAP) clients keep network sign-in; new clients get portal passwords.
- **Security fixes over .NET:** .NET's Delete removed any non-multisite account of the site by id, Site Admins included, via a GET link. Here only client accounts of the admin's current site can be opened, changed or deleted (others are 404), deletes are POST/DELETE with CSRF, and the account lookup for the form only serves the admin's own site to Site Admins.

### Sites (migrated from .NET `Admin/Sites`, `AddSite`, `EditSite`, `DeleteSite`)

System Admins with the **Edit Sites** permission manage the `sites` table: site number and name, Motion flag, and the XCally, OpenAnswer and replication connection details.

- **Passwords** (`xcallyPass`, `oaPass`) are stored with the legacy cipher (`SecretCipher` → `LegacyCipher`), so .NET can still read them. They are never sent to the browser. Leave the box blank to keep the current one.
- **URLs** get a trailing `/` automatically. A blank alternate recording URL means "same as the XCally URL", as in .NET.
- **Delete** asks you to type the site number. It is refused while any client, Site Admin or Multisite Client still uses the site. System Admins on the site move to the first remaining site.
- **Reporting roles:** after a save or delete, `SyncReportingRoles` re-provisions System Admins (all sites) and that site's Site Admins in Pentaho. It runs after the response is sent.
- **Fixes over .NET:**
  - .NET deleted every user on the site without warning; Laravel refuses instead.
  - Decrypted passwords were placed in the edit page; they no longer are.
  - A blank password field wiped the stored password; now it keeps it.
  - The Add Site POST skipped the Edit Sites permission check; it is enforced now.

### Manuals (migrated from .NET `Admin/Manuals`, `AddManual`, `EditManual`, `ManualCategories`, `ViewDocController`)

System Admins with the **Manage Manuals** permission upload PDF manuals (`manuals`) and order their categories (`manuals_category`).

- **Files** live on the private `manuals` disk. Set `MANUALS_PATH` to the folder holding the .NET `_Docs` PDFs; the default is `storage/app/manuals`. File names come from the title (`Client_Portal_Guide.pdf`), and `_2`, `_3`… is added instead of overwriting another manual's file. Only PDFs up to 20 MB are accepted.
- **Opening** `/manuals/{id}` follows the ViewDoc audience rules:
  - Clients: Clients and Everyone.
  - Site Admins: Internal and Everyone.
  - System Admins: Internal, Everyone and Leadership.
  - Manual managers can preview every manual.
  - Files are served inline as `application/pdf` with `nosniff`.
- **Categories** can be renamed, moved up or down (legacy `NULL` or duplicate sort values are renumbered), and deleted only when empty.
- **Fixes over .NET:**
  - Any file type was accepted, and a file with the same title was overwritten; both are fixed.
  - Replaced files were left on disk; they are now removed when no other manual uses them.
  - Apostrophes were rewritten to backticks; they are kept now.
  - Adding the first category crashed; it works now.
  - Deleting a category that had manuals failed silently; it now shows an error.

### Current site

Every account works in one site at a time, stored in `users.site` as in .NET (`Admin/SetSite`). System Admins (any site) and Multisite Clients (their site list) switch it from the sidebar. Site Admins and single-site clients stay on their own site.

### Calls (migrated from .NET `CallsController`: `Index`, `loadCalls`, `loadCallCount`, `loadPatches`, `loadSegments`, `ViewMessage`, `GetComment`, `SaveComment`, `getRecUrl`, `DownLoad`)

The call log for the current site. Site Admins and System Admins see every account. Clients need **Call logs** and see only their own accounts at that site.

- **Data:** `ReplicationCallLog` replaces the procedures `getCallLogs`, `getCallLogCount`, `getChildCalls` and `getSegmentLogs`:
  - it reads `call_data` / `call_segments` (savcc), `voice_recordings` (Motion) and the OpenAnswer manual entries on the replication server;
  - the rules are the same: parent calls only, answered or patched (all calls on "node" databases), last 30 days unless you search or pick dates;
  - the database returns one page instead of copying every match into a temp table, and each source is counted with a plain `COUNT(*)`. On 150,000 test calls a page went from about 1.4 s to about 30 ms.
- **Search:**
  - text matches unique ID, DID/DOD, caller ID and agent;
  - a typed date or time (`12/01/2026`, `12/01/2026 2:00 PM`) finds calls in that day, hour or minute; this was broken in .NET;
  - you can also give a from/to range, an account and a time zone; times are shown and filtered in the chosen zone (`CallTimeZones`). The .NET "Eastern account" rule (OA account 775 stored in Central time) is kept: `VCC_CALLS_EASTERN_ACCOUNT_ID`.
- **Row actions:**
  - transferred legs and the segment log (needs **Call segment logs** for clients);
  - the OpenAnswer message, read from the site's live OA database;
  - recordings (needs **Recordings** for clients), streamed through Laravel with seeking;
  - a comment per call (`call_comments`).
- **Security fixes over .NET:**
  - .NET pasted the search text, account and dates into dynamic SQL (SQL injection); every value is now a bound parameter, and database names from `sites` must be plain identifiers.
  - .NET trusted the account sent by the browser, so a client could see every account; the account is now checked on the server.
  - In .NET, any signed-in user could open any message, recording, segment log or Call Scripter data; now each one checks the call's account.
  - The browser is no longer given database names, the XCally URL, or unescaped HTML.
- **Verify against .NET:** `php artisan calls:compare 062` (options `--account`, `--search`, `--from`, `--to`, `--rows`) runs the old procedures and the new query on the replication server and lists every difference. It is read-only.
- **Not yet migrated:** Call Scripter script fields (SQL Server `CallScripter`) and signed S3 links for recordings that only exist in S3.

### Tools (migrated from .NET `ToolsController`: `Index`, `Manuals`, `Videos`, `VCQMonitors`)

- **Menu:** admins see Manuals, Training videos, VCQ monitors, and PAA upload and Clear agent call, which still open in the legacy portal. Clients see Manuals.
- **Manuals:** grouped by category and filtered by audience (`ManualAudience::visibleTo`). Each opens through `/manuals/{id}`.
- **Training videos:** admins only. The six `.webm` files are served from the private `videos` disk; set `VIDEOS_PATH` to the .NET `VCC/_Videos` folder. They stream with seeking (HTTP Range).
- **VCQ monitors:** a placeholder page, as in .NET.

### Reports (migrated from .NET `ReportsController`)

Admins, and clients with **Reports**, open Pentaho already signed in. As in .NET, the browser posts the portal username and password to `PENTAHO_REPORTS_URL` + `pentaho/j_spring_security_check`.

Safeguards over .NET:

- The sign-in page is only served for a form POST from the portal, never a link.
- It is sent with `no-store`, `X-Frame-Options: DENY` and `Referrer-Policy: no-referrer`.
- If the password can't be decrypted, the user goes to the Pentaho login page instead.

### Minders (migrated from .NET `MindersController`)

Admins only, at the current site. **Saving and deleting are off unless `MINDERS_WRITE_ENABLED=true`**, because minders change live `vcc_minders` data.

- **Message minders:** pick an account and a DID, then add call type / contact / minutes reminders.
  - The data lives in `vcc_minders.message_minders` on the site's OpenAnswer server (`OpenAnswerMessageMinders`).
  - The DID list replaces the `getDIDs` procedure with a bound query.
  - Call types and contacts must belong to the DID, and duplicates are refused on edit as well as on create.
- **System minders:** scheduled email announcements in `vcc_minders.system_minders` (`minders` connection).
  - `MinderSchedule` is an exact port of .NET `nextDate`/`calcNextDate`: wall-clock arithmetic in the site zone, .NET `AddMonths` clamping, skipped spring-forward times moved one hour later, ambiguous times read as standard time.
  - It is stored in UTC. As in .NET, the name is fixed after creation, and a switched-off minder keeps its next run.
- **Security fixes over .NET:** the .NET save, load and delete endpoints only checked that someone was signed in, and accepted any id. Here they are admin-only and limited to the current site's minders and DIDs.

### On-Call (migrated from .NET `OnCallController`)

Admins (every account of the current site) and clients with the **On call** permission (their own accounts at that site). **Saving and deleting are off unless `ONCALL_WRITE_ENABLED=true`**, because On-Call changes live OpenAnswer data.

- **Employees:** pick an account and a DID, then add or change employees (name, sort, gender, special instructions) and their contacts (phone with extension, email, text with carrier) in calling order.
  - Texts through the `2waysms.answernet.com` gateway are stored as `{DID}_{mobile}@{gateway}` email contacts, as .NET did, and are shown again as texts when edited.
  - Contact types that OpenAnswer added (pagers and so on) are kept; only their value and order can change.
  - Every save and delete adds a "Portal Edit" row to `ccact_accounts_edits` (PHP-serialized, as OpenAnswer reads it). Deletes are soft deletes.
- **On-call lists:** a list has a title and schedules. A schedule applies all the time, on certain days between two times, between two dates, or from one weekday and time to another (`DayRange`, stored as day + HHMM, e.g. Friday 17:00 = 51700). The people on a schedule are stored in calling order.
- **Data:** `OpenAnswerOnCall` reads and writes the site's OpenAnswer tables with bound queries; inserts use the same column values as .NET.
- **Security fixes over .NET:** the .NET endpoints only checked that someone was signed in and accepted any account, DID, employee, list or schedule id, and built HTML from unescaped data. Here every record is reached through a DID of an account the user may manage, and output is escaped.

### Change password (migrated from .NET `ChangePass`)

- `/password` (link: key icon next to Sign out, and "Change password" on the dashboard). Hidden for network (LDAP) accounts, who change their password in Active Directory.
- Saves the password with the legacy hasher and updates the Pentaho password (`ReportingUserProvisioner::updatePassword`, after the save; never blocks it).
- **Security fixes over .NET:** the current password is required, the new one must be at least 8 characters, confirmed and different, attempts are limited to 6 a minute, and the session id is renewed after the change.

### Navigation and dashboard

- **Restricted menu usernames:** `VCC_RESTRICTED_MENU_USERNAMES` (comma-separated, case-insensitive; default `jetspring`, which .NET hard-coded). Those accounts get no Reports as admins (clients with the Reports permission keep it, as in .NET), no Client Users and no Tools. The links are hidden and, unlike .NET, the pages are blocked too (`User::hasRestrictedMenu()`, `canUseReports()`, `canUseTools()`, the `use-tools` gate and the Client Users policy). Leave it empty to turn it off.

- **Sites without OpenAnswer:** when the current site has no `oaDatabase`, On-Call and Minders are left out of the menu and the dashboard (as in .NET), and their pages (`openanswer` middleware, `RequireOpenAnswerSite`) explain that the site does not use OpenAnswer instead of failing.

- `App\Http\Navigation` lists the modules for both the sidebar and the dashboard, so they stay in the same order: the site menu (Calls, On-Call, Minders, Reports, Client Users, Tools) and Administration (System Users, Site Admins, Sites, Manuals, Multisite Clients). Only modules the user may open are listed.
- The site selector is in the top header of site pages. It is also on the dashboard, and hidden on the Administration pages and Change password (`Navigation::SITELESS_ROUTES`: `admin.*`, `password.*`). The dashboard also has a "Current site" card (site, time zone, phone system, a client's accounts, and how many sites the user can switch between). Accounts with one site see their site name there instead of a selector.

### Design system

Blade components live in `resources/views/components`: `layouts.app`, `layouts.guest`, `ui.button`, `ui.field`, `ui.badge`, `ui.alert`, `ui.avatar`, `ui.page-header`, `ui.confirm-dialog` and `ui.icon`. Tokens such as brand blue `#007cdb` are in `resources/css/app.css`. Build assets with `npm install && npm run build` (a built copy is included in `public/build`).

### Local demo database (never the shared DB)

```powershell
New-Item database/demo.sqlite
$env:DB_CONNECTION="sqlite"; $env:DB_DATABASE="$PWD/database/demo.sqlite"; $env:DB_PROTECTED="false"
php artisan migrate; php artisan db:seed    # demo login: admin / password
```
