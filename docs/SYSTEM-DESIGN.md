# System Design & Architecture

## Application Architecture

StudiFi follows a layered, pure-Laravel architecture designed for multi-tenant financial integrity, strict query performance, and defense-in-depth authorization:

### 1. Actions Layer (`app/Actions/`)
All multi-step and financially sensitive write operations are encapsulated in single-responsibility Action classes wrapped in `DB::transaction()` with row-level locking (`lockForUpdate()`):
- **`Invoices\BulkGenerateInvoicesAction`**: Atomically generates missing `(student_id, fee_id)` invoices across selected students and fees while skipping duplicates.
- **`Payments\RecordPaymentAction`**: Locks the target invoice, rejects payments on `cancelled` invoices, blocks overpayments against remaining balance, creates the payment, and recalculates invoice status (`partially_paid` / `paid`).
- **`Payments\UpdatePaymentAction`**: Locks the parent invoice, validates the updated amount against other existing payments, updates the payment, and synchronizes invoice status.
- **`Scholarships\GrantScholarshipAwardAction`**: Atomically grants awards across selected students and scholarships with initial `awarded` status.
- **`Scholarships\UpdateScholarshipAwardAction`**: Updates award status and metadata, automatically setting `paid_at` when transitioned to `paid` (or clearing it if reverted).
- **`Students\CreateStudentAction`** & **`Students\UpdateStudentAction`**: Atomically creates/updates both the `User` authentication record (`role = 'student'`) and the linked `Student` academic profile.

### 2. Services Layer (`app/Services/`)
- **`DashboardMetricsService`**: Centralizes role-scoped KPIs (`forAdmin()`) and student financial summaries (`forStudent()`), eliminating duplicate queries across controllers.

### 3. Role Scope & Filter Layers (`app/Scopes/`, `app/Filters/`)
- **`BaseRoleScope` & Resource Scopes**: Enforces tenant isolation (`super_admin` unrestricted; `university_admin` scoped to `university_id`; `department_admin` / `staff_admin` scoped to `department_id`).
- **`BaseFilter` & Resource Filters**: Standardizes search and filtering with wildcard-escaped `LIKE` queries (`escapeLike()`) and safe `->when()` chaining.

### 4. Authorization & Request Validation (`app/Policies/`, `app/Http/Requests/`)
- **Policies**: Enforce role rank and ownership scope on every model (`invoices`, `payments`, `scholarship_awards`, and `users` cannot be deleted).
- **FormRequests**: Validate input payloads and block cross-tenant IDOR references inside `authorize()` before reaching controllers or Actions.

### 5. Automated Audit Trail (`app/Observers/AuditObserver.php`)
- Registered across all 9 domain models in `AppServiceProvider` to automatically record `create`, `update`, and `delete` events with actor `user_id`, `model_type`, `model_id`, `ip_address`, and `user_agent` (suppressing noisy `updated` events when only `remember_token` or `updated_at` changes).

### 6. Strict Eloquent & Pure-PHP Frontend
- `Model::shouldBeStrict()` is enabled in non-production environments to catch $N+1$ lazy loading, silent attribute discarding, and missing attribute access immediately.
- Zero Node.js/Vite build step: Blade views use Tailwind CSS Play CDN and Alpine.js CDN directly.

---

## Database Schema

### Main Tables

1. **universities** (`id`, `name`, `city`, `created_at`, `updated_at`)
2. **departments** (`id`, `university_id`, `name`, `created_at`, `updated_at`)
3. **users** (`id`, `university_id`, `department_id`, `first_name`, `last_name`, `email`, `password`, `date_of_birth`, `role`, `is_active`, `created_at`, `updated_at`)
4. **students** (`id`, `user_id`, `academic_year`, `baccalaureate_year`, `study_system`, `level`, `created_at`, `updated_at`)
5. **fees** (`id`, `department_id`, `name`, `amount` `DECIMAL(12,2)`, `academic_year`, `description`, `created_at`, `updated_at`)
6. **invoices** (`id`, `student_id`, `fee_id`, `status` [`unpaid`, `partially_paid`, `paid`, `overdue`, `cancelled`], `issued_date`, `due_date`, `created_at`, `updated_at`)
7. **payments** (`id`, `invoice_id`, `payment_method` [`cash`, `bank_transfer`, `ccp`], `amount` `DECIMAL(12,2)`, `reference`, `payment_date`, `created_at`, `updated_at`)
8. **scholarships** (`id`, `name`, `description`, `amount` `DECIMAL(12,2)`, `created_at`, `updated_at`)
9. **scholarship_awards** (`id`, `student_id`, `scholarship_id`, `grant_date`, `end_date`, `status` [`awarded`, `paid`, `cancelled`], `paid_at`, `reference`, `created_at`, `updated_at`)
10. **audit_logs** (`id`, `user_id`, `event_type`, `model_type`, `model_id`, `ip_address`, `user_agent`, `created_at`)

### Relationships

1. `users` -> `students` **[one-to-one]** — each user with `role = student` has one student profile
2. `users` -> `audit_logs` **[one-to-many]** — a user can have many audit log entries
3. `users` -> `universities` **[many-to-one]** — a user belongs to a university (nullable for `super_admin`)
4. `users` -> `departments` **[many-to-one]** — a user belongs to a department (nullable for `super_admin` and `university_admin`)
5. `universities` -> `departments` **[one-to-many]** — a university has many departments
6. `departments` -> `users` **[one-to-many]** — a department has many users
7. `departments` -> `fees` **[one-to-many]** — a department has many fee definitions
8. `students` -> `invoices` **[one-to-many]** — a student can have multiple invoices
9. `fees` -> `invoices` **[one-to-many]** — a fee definition can be used across many invoices
10. `invoices` -> `payments` **[one-to-many]** — an invoice can receive multiple partial payments up to its fee amount
11. `students` -> `scholarship_awards` <- `scholarships` **[many-to-many via pivot model]** — a student can receive multiple scholarship awards
