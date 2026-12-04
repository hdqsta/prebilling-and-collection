# Prebilling & Collection

A web app for managing the prebilling and collection workflow between a **Sales** team and a **Collection** team: Sales creates and assigns customer tasks, Collection works them through four stages, and both sides exchange documents and negotiate deadline extensions.

> **Status:** in active development. Core workflow works end to end and is covered by feature tests; see [Roadmap](#roadmap) for what's next.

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
- Role-based access via custom `role:` middleware plus per-record ownership checks (users can only see and change their own tasks and files)
- Scheduled `deadlines:check` command that broadcasts a `DeadlineApproaching` event for tasks due tomorrow

## Tech Stack

Laravel 12 · PHP 8.2+ · MySQL · Blade + Bootstrap 5 · Laravel Echo (broadcasting) · PHPUnit

## Getting Started

```bash
git clone https://github.com/hdqsta/prebilling-and-collection.git
cd prebilling-and-collection
composer install
npm install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate --seed
php artisan storage:link
composer dev
```

Open http://localhost:8000 and log in with a demo account (password: `password`):

| Role       | Email                   |
|------------|-------------------------|
| Sales      | sales@example.com       |
| Collection | collection1@example.com |
| Collection | collection2@example.com |

## Tests

```bash
composer test
```

Feature tests cover role-based login redirects, middleware, round-robin assignment, the full extension request → approval flow, and file-access authorization.

## Project Structure

```
app/Http/Controllers/Sales/TaskController.php       Sales task CRUD + extension approval
app/Http/Controllers/Collection/TaskController.php  Collection workflow, files, extensions
app/Http/Middleware/RoleMiddleware.php              Role-based route protection
app/Console/Commands/CheckDeadlines.php             Daily deadline reminder
tests/Feature/TaskWorkflowTest.php                  End-to-end workflow tests
```

## Roadmap

- [ ] Real-time deadline notifications in the UI (event is already broadcast)
- [ ] Move ownership checks into Laravel Policies
- [ ] Reporting/export for Sales
