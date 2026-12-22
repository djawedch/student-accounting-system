# StudiFi — Student Accounting System

A multi-tenant university fee, invoicing, payment, and scholarship management system built with **Laravel 12** and **PHP 8.4**.  
Designed to manage the full student financial lifecycle across multiple universities and departments with strict tenant isolation, transactional integrity, and automated audit logging.

---

## Features

### Multi-Tenancy & 5-Tier RBAC
| Role | Rank | Access Scope |
|---|---|---|
| `super_admin` | 4 | Full system access across all universities and departments |
| `university_admin` | 3 | Scoped to their assigned university only |
| `department_admin` | 2 | Scoped to their assigned department only |
| `staff_admin` | 1 | Department-level student, fee, invoice, payment, and award creation |
| `student` | 0 | Read-only portal for their own profile, university, department, fees, invoices, payments, and awards |

- **Privilege-Escalation Protection**: Users cannot create, edit, or toggle accounts of equal or higher role rank.
- **Cross-Tenant IDOR Defense**: Enforced across route middleware, `FormRequest::authorize()`, `BaseRoleScope` query scopes, and model Policies.

### Financial & Academic Operations
- **Department Fee Structures**: Academic-year fee definitions with `DECIMAL(12,2)` precision.
- **Bulk Invoice Generation**: Duplicate-safe bulk invoice creation (`student_ids × fee_ids`) with status tracking (`unpaid`, `partially_paid`, `paid`, `overdue`, `cancelled`).
- **Transactional Payment Processing**: Row-locked (`lockForUpdate()`) payment recording and editing with overpayment rejection, cancelled-invoice guards, and automatic invoice status recalculation.
- **Scholarship Management**: Global scholarship programs and bulk student awards with automatic `paid_at` timestamping.
- **PDF Reporting**: Single invoice/receipt PDFs and filtered invoice/payment list exports via DomPDF.
- **Automated Audit Trail**: `AuditObserver` logs every `create`, `update`, and `delete` operation with actor, model, IP address, and user agent.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 12, PHP 8.4 |
| Frontend | Blade, Tailwind CSS (CDN), Alpine.js (CDN) — **No Node.js required** |
| Database | MySQL 8.4 (SQLite in-memory for tests) |
| PDF Generation | `barryvdh/laravel-dompdf` |
| Infrastructure & CI | Docker Compose (Nginx, PHP 8.4-FPM, MySQL 8.4), GitHub Actions |
| Testing & Quality | Pest PHP, Laravel Pint, Larastan (PHPStan Level 5) |

---

## Architecture Overview

```text
app/
├── Actions/          # Atomic DB::transaction() + lockForUpdate() write workflows
├── Filters/          # Wildcard-escaped search & query filtering (BaseFilter)
├── Http/
│   ├── Controllers/  # Slim Admin, Student, Auth, and Profile controllers
│   ├── Middleware/   # Role-based route enforcement (CheckRole)
│   └── Requests/     # Validation & cross-tenant IDOR authorization rules
├── Models/           # Eloquent models with strict casts & domain helpers
├── Observers/        # Automated AuditObserver across all domain models
├── Policies/         # Fine-grained 5-tier authorization policies
├── Scopes/           # Tenant isolation query scopes (BaseRoleScope)
└── Services/         # Role-scoped KPI & student summary aggregation (DashboardMetricsService)
```

---

## Quick Start (Docker — Recommended)

Run the entire stack (**Nginx**, **PHP 8.4-FPM**, and **MySQL 8.4**) without installing PHP or MySQL locally:

```bash
# 1. Clone the repository
git clone https://github.com/djawedch/studifi.git
cd studifi

# 2. Build and start all containers
docker compose up -d --build

# 3. Run database migrations and seed demo data
until docker compose exec -T app php artisan migrate --seed --force; do sleep 2; done
```

Open **`http://localhost:8080`** in your browser.  
To stop and clean up containers and volumes:

```bash
docker compose down -v
```

---

## Local Installation (Without Docker)

```bash
# 1. Clone the repository
git clone https://github.com/djawedch/studifi.git
cd studifi

# 2. Install PHP dependencies
composer install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Configure your MySQL credentials in .env, then migrate & seed
php artisan migrate --seed

# 5. Start the local server
php artisan serve
```

---

## Seeded Demo Accounts

All seeded accounts use the password **`password`**:

| Role | Email |
|---|---|
| `super_admin` | `superadmin@example.com` |
| `university_admin` | `univadmin.1@example.com` |
| `department_admin` | `deptadmin.1@example.com` |
| `staff_admin` | `staff.1@example.com` |
| `student` | `student.1.1@example.com` |

---

## Testing & Code Quality

```bash
# Run the full Pest test suite (Auth, 5-tier RBAC Policies, Accounting Workflows)
php artisan test

# Enforce Laravel code style with Pint
./vendor/bin/pint --test

# Run static analysis with Larastan
./vendor/bin/phpstan analyse
```

---

## Author

**Djawed Chaibdra**  
Laravel Backend Developer · [GitHub](https://github.com/djawedch)
