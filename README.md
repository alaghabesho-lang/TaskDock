# TaskDock

TaskDock is a task and project management web application built with Laravel.

It allows administrators to manage users, projects, and tasks, while team members can view the projects they belong to and the tasks assigned to them.

![TaskDock Dashboard](screenshots/dashboard.png)
![TaskDock Dashboard](screenshots/tasks.png)

## 📌 About The Project

TaskDock is based on an existing Laravel task and project management application originally published by [Abelhad](https://github.com/Abelhad/TaskDock).

I used the original project as the starting point, then reviewed, tested, and improved its code as part of a Laravel code auditing assignment.

The work focused on authentication, authorization, security vulnerabilities, database optimization, application performance, code quality, and automated testing.

The repository documents the original audit findings, their validation, implemented fixes, and the testing evidence used to verify the improvements.

**Original project:** https://github.com/Abelhad/TaskDock

## GitHub Copilot and audit skills

The Laravel auditing and optimization work for this repository was performed with GitHub Copilot. The verified, read-only audits used the five installed skills under `.agents/skills/`:

| Skill | Purpose | Installed path |
|---|---|---|
| `laravel-owasp-security` | Security, authorization, registration, validation, CSRF, and injection review | [`.agents/skills/laravel-owasp-security/`](.agents/skills/laravel-owasp-security/) |
| `performance-audit` | Manual query, collection, and request-path performance review | [`.agents/skills/performance-audit/`](.agents/skills/performance-audit/) |
| `laravel-database-optimization` | Eloquent relationships, eager loading, migrations, and database indexing review | [`.agents/skills/laravel-database-optimization/`](.agents/skills/laravel-database-optimization/) |
| `laravel-patterns` | Laravel architecture, responsibility boundaries, and maintainability review | [`.agents/skills/laravel-patterns/`](.agents/skills/laravel-patterns/) |
| `laravel-testing` | PHPUnit feature-test structure, isolation, and coverage review | [`.agents/skills/laravel-testing/`](.agents/skills/laravel-testing/) |

Each skill was applied as source-review guidance or, for verifiable local checks, alongside existing Laravel/PHPUnit commands. These skills were not used to modify application code during an audit. The skill metadata and public sources are recorded in [`skills-lock.json`](skills-lock.json); the `.agents/skills/` folders are the installed skill files used here. `.github/skills/` is a separate collection and was not claimed as part of the previous `.agents/skills` audit.

## 🚀 Run Locally

### Requirements

- PHP 8.1 or newer within PHP 8.x (the project requires `^8.1`); the lockfile uses Laravel Framework 10.50.2.
- Composer.
- Node.js and npm for the Vite frontend assets.
- A local MySQL database. The provided `.env.example` uses MySQL on `127.0.0.1:3306` with a database named `laravel`; configure the database name and credentials in your local `.env` to match your local server.

### Install and configure

From the project directory, install the PHP dependencies. If you do not already have a local `.env`, copy the example and generate an application key:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

On macOS or Linux, use `test -f .env || cp .env.example .env` instead of the PowerShell copy command.

Before migrating, create an empty database on your local MySQL server and update the `DB_*` values in `.env` if needed. Do not point these settings at a production database.

```powershell
php artisan migrate
```

### Install and run frontend assets

The Blade layout loads CSS and JavaScript through `@vite`, so install the npm packages and start the Vite development server in a separate terminal:

```powershell
npm ci
npm run dev
```

For a compiled asset build instead, run `npm run build`.

### Start the application

In another terminal, run:

```powershell
php artisan serve
```

Open the local URL printed by Artisan (typically `http://127.0.0.1:8000`).

### Demo accounts

There are no seeded demo accounts or documented demo credentials. `DatabaseSeeder` contains only commented-out examples and does not create users. Register through the application to create a regular user account.

### Run tests

```powershell
php artisan test
```

The PHPUnit configuration sets the test environment to SQLite in-memory (`DB_CONNECTION=sqlite` and `DB_DATABASE=:memory:`). Automated tests therefore use a temporary database rather than the MySQL database configured in `.env`.

## ✨ Features

### 🔐 Authentication

- User registration and login
- User logout
- Authentication using Laravel Breeze
- Protected routes using authentication middleware
- Password hashing
- Password confirmation
- Form validation

### 👥 Role-Based Access Control

TaskDock has two user roles:

**Admin**
- Create and manage users
- Create and manage projects
- Create and manage tasks
- Assign users to projects
- Unassign users from projects
- Assign tasks to team members
- Manage user roles

**User**
- View projects they belong to
- View their assigned tasks
- View task information
- Track their tasks and due dates

Admin-only pages and actions are protected using custom middleware.

### 📁 Project Management

- Create projects
- Edit projects
- Delete projects
- Manage project status
- View projects created by the admin
- View projects a user belongs to
- Assign team members to projects
- Unassign team members from projects

### ✅ Task Management

- Create tasks
- Edit tasks
- Delete tasks
- Assign tasks to users
- Leave tasks unassigned
- Set task priority
- Set task status
- Set due dates
- Track overdue tasks
- View all created tasks
- View personal tasks

### 📊 Dashboard

The dashboard changes depending on the user's role.

#### Admin Dashboard

- Total projects
- Total users
- Total tasks
- Recently created projects
- Recently created users
- Recently created tasks

#### User Dashboard

- Total personal tasks
- Projects the user belongs to
- Overdue tasks
- Personal task information

## 🗄️ Database Relationships

TaskDock uses Laravel Eloquent relationships to connect users, projects, and tasks.

### User & Projects

A user can create multiple projects.

A user can also belong to multiple projects as a team member.

This means there are two different relationships:

- **Project ownership:** a user owns/creates projects
- **Team membership:** a user can be a member of other projects

The team membership is handled through a many-to-many relationship and a `project_user` pivot table.

### User & Tasks

A user can have multiple tasks assigned to them.

Users can also create multiple tasks.

This allows the application to distinguish between:

- The user who created a task
- The user assigned to the task

### Project & Tasks

A project can contain multiple tasks.

Each task belongs to one project.

### Relationship Overview

```text
User
│
├── Creates → Projects
│
├── Belongs to → Projects (team members)
│
├── Creates → Tasks
│
└── Is assigned → Tasks
        │
        └── Belongs to → Project
```

## Before & After Improvements

The infographic summarizes verified fixes and measured query-count changes. Performance measurements use local SQLite in-memory test data and are not production benchmarks.

![TaskDock Before vs. After Optimization](screenshots/taskdock-before-after.svg)

## Assignment Audit Evidence

- [Full Audit History](docs/audit-report.md)
- [Security Audit](docs/SECURITY_REPORT.md)
- [Performance Audit](docs/PERFORMANCE_REPORT.md)
- [Database Review](docs/DATABASE_REPORT.md)
- [Code Review](docs/CODE_REVIEW_REPORT.md)
- [Testing and QA](docs/TESTING_REPORT.md)
- [Improvements and Fixes](docs/IMPROVEMENTS.md)
- [Task 4 Validation](docs/VALIDATION_REPORT.md)