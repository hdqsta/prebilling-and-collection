# Prebilling & Collection

A web app for managing the prebilling and collection workflow between a **Sales** team and a **Collection** team at PLN Icon Plus: Sales creates and assigns customer tasks, Collection works them through four stages, and both sides exchange documents and negotiate deadline extensions in one place.

> **Status:** MVP complete and covered by feature tests; see [Roadmap](#roadmap) for what's next.

![Sales dashboard](docs/screenshots/sales-dashboard.jpg)

## The Problem

Prebilling work moved between Sales and Collection without a shared system:

- **No single source of truth.** Task status lived in chats and personal spreadsheets, so nobody could see at a glance who was handling which customer or what stage it was in.
- **Deadlines slipped unnoticed.** There was no early warning when a billing deadline was close or already overdue.
- **Uneven workload.** Tasks were handed out ad hoc, so some Collection staff were overloaded while others were idle.
- **Informal extensions and scattered documents.** Deadline extensions were agreed verbally with no record of who approved what, and supporting documents were passed around separately from the task.

## The Solution

| Problem | How the app solves it |
|---|---|
| No single source of truth | Every task has an owner (Sales), a PIC (Collection), a 4-stage progress bar and a full **activity log** of who changed what and when |
| Deadlines slipped | Collection dashboard **alerts on tasks overdue or due within 7 days**, plus a daily `deadlines:check` job |
| Uneven workload | **Round-robin PIC recommendation** assigns each new task to the next Collection staff member |
| Informal extensions | Collection submits an **extension request with a reason**; Sales approves or rejects it, and the decision is recorded |
| Scattered documents | Sales and Collection **upload documents directly on the task**, with access limited to the people on that task |

Guardrails keep the data trustworthy: users only see and change their own tasks (Laravel Policies), a task can only be marked finished after stage 4, and processed extension requests can't be decided twice.

## Screenshots

| Collection dashboard: deadline alert | Collection task: stage controls |
|---|---|
| ![Collection dashboard](docs/screenshots/collection-dashboard.jpg) | ![Collection task detail](docs/screenshots/collection-task-detail.jpg) |
| **Sales task: extension & activity history** | **Login** |
| ![Sales task detail](docs/screenshots/sales-task-detail.jpg) | ![Login](docs/screenshots/login.jpg) |

## Features

**Sales**
- Create and edit tasks (customer, service type, payment term, province, difficulty level, deadline, notes, attachments)
- Round-robin PIC recommendation so work is spread evenly across Collection staff
- Approve or reject deadline extension requests for their own tasks
- View task detail with documents, activity log and full extension history; delete tasks (removes stored files too)

**Collection**
- Dashboard of assigned tasks, sorted by manual priority then deadline, with filters (search, deadline range, status, service type, payment term, province, level, stage)
- Alert for unfinished tasks that are overdue or due within 7 days
- Move a task forward/back through stages 1–4 and update its status (a task can only be finished at stage 4), with notes saved to the activity log
- Upload/replace documents and request deadline extensions

**Platform**
- Role-based routes via custom `role:` middleware, per-record access via Laravel Policies (`TaskPolicy`, `ExtensionRequestPolicy`)
- Scheduled `deadlines:check` command that broadcasts a `DeadlineApproaching` event for tasks due tomorrow

## Tech Stack

Laravel 12 · PHP 8.2+ · MySQL · Blade + Bootstrap 5 · Laravel Echo (broadcasting) · PHPUnit · Laravel Pint

## Getting Started

```bash
git clone https://github.com/hdqsta/prebilling-and-collection.git
cd prebilling-and-collection
composer install
npm install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate --seed   # creates demo accounts and sample tasks
php artisan storage:link
composer dev
```

Open http://localhost:8000 and log in with a demo account (password: `password`):

| Role       | Email                   |
|------------|-------------------------|
| Sales      | sales@example.com       |
| Collection | collection1@example.com |
| Collection | collection2@example.com |

All customer names in the sample data are fictional.

## Tests

```bash
composer test
```

Feature tests cover role-based login, middleware, round-robin assignment, task create/edit, the stage → finish rule, the extension request → approval flow, deadline alerts, and file-access authorization.

## Project Structure

```
app/Http/Controllers/Sales/TaskController.php       Sales task CRUD + extension decisions
app/Http/Controllers/Collection/TaskController.php  Collection workflow, stages, files, extensions
app/Policies/                                       Who may manage/work/decide on what
app/Http/Middleware/RoleMiddleware.php              Role-based route protection
app/Console/Commands/CheckDeadlines.php             Daily deadline reminder
database/seeders/DemoTaskSeeder.php                 Fictional sample data
tests/Feature/TaskWorkflowTest.php                  End-to-end workflow tests
```

## Roadmap

- [ ] Real-time deadline notifications in the UI (event is already broadcast)
- [ ] Consistent layout across Sales and Collection pages
- [ ] Reporting/export for Sales
