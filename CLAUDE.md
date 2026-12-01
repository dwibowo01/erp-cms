# CLAUDE.md

## Project Purpose

This application is a multi-tenant project management system for shipyard and marine operations.

Business units:

- Docking
- New Building
- Site

The system manages:

- Projects
- Teams
- Tasks
- Documents
- Work Orders
- RFI
- NCR
- Future project modules

All business data must be isolated by tenant.

---

# Technology Stack

Framework:

- Laravel 13

Admin Panel:

- Filament v5

Frontend:

- Livewire
- Alpine.js
- TailwindCSS

Authorization:

- Spatie Laravel Permission
- Teams Enabled

Database:

- MySQL

PHP:

- 8.4+

---

# Business Architecture

Tenant represents a business unit.

Example:

```text
Tenant
├── Docking
├── New Building
└── Site
```

Users may belong to multiple tenants.

Example:

```text
Dwi
├── Docking
├── New Building
└── Site
```

Users may have different roles in each tenant.

Example:

```text
Dwi

Docking
    Tenant Admin

New Building
    Project Manager

Site
    Member
```

Tenant is the highest security boundary.

---

# Filament Tenancy

Use Filament v5 tenancy.

Tenant model:

```php
App\Models\Tenant
```

AdminPanelProvider:

```php
->tenant(Tenant::class)
```

Never generate:

```php
->tenants()
```

unless explicitly requested.

Get active tenant using:

```php
filament()->getTenant()
```

Example:

```php
$tenant = filament()->getTenant();
```

All new records must inherit ownership from the active tenant.

---

# Tenant Ownership Rules

Every business record belongs to exactly one tenant.

Preferred database structure:

```php
projects
    tenant_id

teams
    tenant_id

tasks
    tenant_id

documents
    tenant_id
```

Always include:

```php
$table->foreignId('tenant_id')
    ->constrained();
```

Avoid deriving tenant ownership through multi-level relationships when direct ownership is possible.

---

# Database Structure

## tenants

```php
id
name
slug
created_at
updated_at
```

Examples:

```text
1 Docking
2 New Building
3 Site
```

---

## users

```php
id
name
email
password
created_at
updated_at
```

---

## tenant_user

```php
tenant_id
user_id
```

Purpose:

User ↔ Tenant membership.

Relationship:

```php
User belongsToMany Tenant
Tenant belongsToMany User
```

---

## projects

```php
id
tenant_id
name
description
status
start_date
end_date
created_at
updated_at
```

Relationship:

```php
Project belongsTo Tenant
```

---

## teams

```php
id
tenant_id
project_id
name
description
created_at
updated_at
```

Relationship:

```php
Team belongsTo Tenant
Team belongsTo Project
```

---

## tasks

```php
id
tenant_id
project_id
team_id
assigned_to
name
description
status
priority
due_date
created_at
updated_at
```

Relationship:

```php
Task belongsTo Tenant
Task belongsTo Project
Task belongsTo Team
Task belongsTo User
```

---

# Spatie Permission

## Configuration

Enable teams.

config/permission.php

```php
'teams' => true
```

---

# Team Context

The active Filament tenant ID acts as the active Spatie team ID.

Concept:

```text
Tenant ID
        ↓
Spatie Team ID
```

No separate Spatie Team model exists.

Do not generate one.

---

# Role Assignment Rules

Roles are tenant-specific.

Example:

```text
Docking
    Tenant Admin

New Building
    Supervisor

Site
    Member
```

Before assigning roles:

```php
app(PermissionRegistrar::class)
    ->setPermissionsTeamId(
        $tenant->id
    );
```

Then:

```php
$user->syncRoles([
    'Project Manager'
]);
```

Always set team context before:

- assignRole()
- syncRoles()
- hasRole()
- getRoleNames()

---

# Tenant Permission Middleware

Middleware:

```php
App\Http\Middleware\SetPermissionTeam
```

Purpose:

Synchronize:

```text
Current Filament Tenant
        ↓
Current Spatie Team
```

Implementation pattern:

```php
$tenant = Filament::getTenant();

if ($tenant) {
    app(PermissionRegistrar::class)
        ->setPermissionsTeamId(
            $tenant->getKey()
        );
}
```

Register:

```php
->tenantMiddleware([
    SetPermissionTeam::class,
], isPersistent: true)
```

Always use:

```php
isPersistent: true
```

for Livewire compatibility.

---

# User Model

Must implement:

```php
Filament\Models\Contracts\HasTenants
```

Pattern:

```php
class User extends Authenticatable implements HasTenants
```

Required methods:

```php
getTenants()
canAccessTenant()
```

---

# Authorization Rules

Prefer permissions.

Good:

```php
$user->can(
    'projects.create'
);
```

Acceptable:

```php
$user->hasRole(
    'Project Manager'
);
```

Avoid authorization using:

```php
if ($user->id === ...)
```

Use Policies whenever possible.

---

# Super Admin

Super Admin is global.

Super Admin bypasses tenant restrictions.

Implementation:

```php
Gate::before(
    fn (User $user) =>
        $user->hasRole('Super Admin')
            ? true
            : null
);
```

Only platform administrators receive this role.

---

# Filament Resources

Location:

```text
app/Filament/Resources
```

Resources should contain:

```php
form()
table()
infolist()
getRelations()
getPages()
```

Keep Resources thin.

---

# Filament Forms

Use:

```php
Section
Grid
Fieldset
Tabs
Repeater
Select
TextInput
Textarea
DatePicker
Toggle
```

Prefer responsive layouts.

Example:

```php
Section::make('Project Information')
    ->schema([
        TextInput::make('name'),
        Textarea::make('description'),
    ])
    ->columns(2);
```

---

# Filament Tables

Use:

```php
TextColumn
BadgeColumn
IconColumn
ToggleColumn
SelectColumn
```

Enable:

```php
searchable()
sortable()
toggleable()
```

where appropriate.

---

# Resource Creation Pattern

Never trust user supplied tenant IDs.

Preferred:

```php
protected function mutateFormDataBeforeCreate(
    array $data
): array {
    $data['tenant_id'] =
        filament()->getTenant()->id;

    return $data;
}
```

---

# Services

Business logic belongs in:

```text
app/Services
```

Examples:

```text
TenantRoleService
ProjectService
TaskService
WorkflowService
DocumentService
```

Avoid business logic in:

- Resources
- RelationManagers
- Table Actions
- Form callbacks

---

# Coding Standards

Always:

- Use typed properties.
- Use return types.
- Use dependency injection.
- Use Eloquent relationships.
- Use Policies.
- Use Services for business logic.
- Use Form Objects when complexity grows.

Avoid:

- Static helper classes.
- Raw SQL unless necessary.
- Duplicated logic.
- Query logic in Blade files.
- Query logic in Filament views.

---

# Migration Standards

Always use:

```php
foreignId()
constrained()
cascadeOnDelete()
```

Example:

```php
$table->foreignId('tenant_id')
    ->constrained()
    ->cascadeOnDelete();
```

---

# Testing Requirements

Every feature must test:

1. Tenant isolation.
2. Tenant membership.
3. Tenant role assignment.
4. Permission checks.
5. Authorization policies.
6. Super Admin bypass.

Minimum examples:

- User cannot access another tenant's records.
- Tenant switching changes permissions.
- Tenant Admin in Docking does not become Tenant Admin in Site.
- Project creation automatically assigns tenant_id.
- Super Admin can access all records.

---

# Code Generation Instructions

When generating code:

1. Follow Laravel 13 best practices.
2. Follow Filament v5 patterns.
3. Follow Spatie Permission Teams patterns.
4. Prefer Policies over inline authorization.
5. Prefer Services over large Resource classes.
6. Generate tenant-aware code by default.
7. Assume every business model belongs to a tenant unless stated otherwise.
8. Never generate deprecated Filament APIs.
9. Never generate deprecated Livewire APIs.
10. Keep Resources thin and maintainable.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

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

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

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

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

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

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
