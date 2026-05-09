# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Laravel 12 application for **Prebilling and Collection** workflow management. The system manages tasks between two user roles:
- **Sales**: Creates tasks and assigns them to collection users, approves/rejects deadline extension requests
- **Collection**: Works on assigned tasks, updates status/stages, uploads documents, requests deadline extensions

## Common Commands

```bash
# Run development server with queue and Vite
composer dev

# Run tests
composer test

# Run specific test
php artisan test --filter=TestName

# Clear config cache
php artisan config:clear

# Run migrations
php artisan migrate
```

## Architecture

### Authentication
- Custom login system with role-based redirect (`app/Http/Controllers/Auth/LoginController.php`)
- Sales users redirected to `/sales/dashboard`
- Collection users redirected to `/collection/dashboard`

### Authorization
- Custom `RoleMiddleware` (`app/Http/Middleware/RoleMiddleware.php`) handles role-based access
- Middleware accepts roles as parameters: `role:sales`, `role:collection`

### Models
- **Task**: Core entity with fields for customer info, deadline, status, current_stage (1-4), is_manual_priority
- **User**: Has `role` field ('sales' or 'collection')
- **TaskFile**: Document storage linked to tasks with role tracking (sales/collection uploads)
- **TaskLog**: Activity history for tasks
- **ExtensionRequest**: Deadline extension requests with approval workflow

### Routes Structure
- `/` - Login
- `/sales/*` - Dashboard, task creation/management, extension approval
- `/collection/*` - Task list with filters, stage progression, file uploads, extension requests

### Key Features
- Round-robin PIC assignment in sales task creation
- Task stage progression (1-4) for collection workflow
- Manual priority toggle for tasks
- Deadline extension requests with approval/rejection workflow
- File uploads with role-based access control
- Comprehensive filtering on collection dashboard (search, deadline range, status, service type, payment term, province, level, current stage)
