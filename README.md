# School MIS Backend

Backend API for a School Management Information System (MIS), built with Laravel 12.

## What This Project Covers

This API supports day-to-day school operations with role-based access:

- Auth and profile endpoints (Sanctum token-based)
- Role/permission administration (Spatie Permission)
- Admin operations: teachers, classes, sections, subjects, timetable, exams, fees, notices, dashboards
- Teacher operations: students, attendance, marks, teacher dashboard
- Student operations: fee and payment history, student dashboard
- Marks reports and analytics endpoints

## Tech Stack

- PHP `^8.2`
- Laravel `^12.0`
- Laravel Sanctum `^4.1`
- Spatie Laravel Permission `^6.20`
- Scribe `^5.2` (API docs)
- PHPUnit `^11.5`

## File Structure

```text
school-MIS-backend/
|- app/
|  |- Http/
|  |  |- Controllers/
|  |     |- API/
|  |     |  |- Admin/          # Admin-only modules (fees, exams, notices, dashboards)
|  |     |  |- Student/        # Student-facing APIs
|  |     |  |- Teacher/        # Teacher-facing APIs (marks)
|  |     |- RolePermissionController.php
|  |     |- TeacherController.php
|  |     |- MarksReportController.php
|  |- Models/                  # Eloquent models
|- bootstrap/
|- config/
|  |- sanctum.php
|  |- permission.php
|  |- scribe.php
|- database/
|  |- migrations/              # Schema history
|  |- seeders/                 # Seed role/user/master data
|  |- factories/
|- public/
|- resources/
|- routes/
|  |- api.php                  # Main API surface
|  |- web.php
|  |- console.php
|- storage/
|- tests/
|- artisan
|- composer.json
|- package.json
`- README.md
```

## API Design Overview

Route definitions are primarily in `routes/api.php` and follow middleware-based access control:

- Public:
  - `POST /api/login`
- Authenticated (`auth:sanctum`):
  - profile and logout endpoints
- Role-scoped groups:
  - `/api/Admin/*` for Admin
  - `/api/Teacher/*` for Teacher
  - `/api/Student/*` for Student
- Permission checks use middleware such as `permission:user-create`, `permission:role-edit`, etc.

## Quick Start (Local Development)

1. Install dependencies:

```bash
composer install
npm install
```

2. Create env file:

```bash
cp .env.example .env
```

PowerShell alternative:

```powershell
Copy-Item .env.example .env
```

3. Generate application key:

```bash
php artisan key:generate
```

4. Configure database in `.env`.
   - Default template uses SQLite (`DB_CONNECTION=sqlite`)

5. Run migrations:

```bash
php artisan migrate
```

6. Start development services:

```bash
composer run dev
```

API only:

```bash
php artisan serve
```

## Authentication

Sanctum Bearer token flow:

1. Call `POST /api/login`
2. Copy token from response
3. Send with header:

```http
Authorization: Bearer <token>
```

4. Logout with `POST /api/logout`

## Useful Commands

```bash
php artisan route:list
php artisan migrate:fresh --seed
php artisan config:clear
php artisan test
php artisan scribe:generate
```

## API Documentation

Scribe is configured in `config/scribe.php`.

- Generate docs: `php artisan scribe:generate`
- Docs URL: `/docs`

## Developer Notes

- Seed roles and permissions before testing role-protected endpoints.
- Keep new endpoints grouped by role and protected with both `auth:sanctum` and proper `role`/`permission` middleware.
- Prefer consistent controller naming (for example, consider normalizing `loginController` to `LoginController` in future refactors).

## Testing

Run all tests:

```bash
php artisan test
```

If you add a new module, include feature tests for:

- authentication/authorization behavior
- success path response
- validation and error cases
