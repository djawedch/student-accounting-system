# ROLES & PERMISSIONS

## Overview

StudiFi enforces a **5-tier hierarchical Role-Based Access Control (RBAC)** model across route middleware (`CheckRole`), request authorization (`FormRequest::authorize()`), query scopes (`BaseRoleScope`), and model policies (`app/Policies/`):

| Role | Rank | Scope |
| :--- | :---: | :--- |
| `super_admin` | 4 | Global (unrestricted across all universities and departments) |
| `university_admin` | 3 | Single university (`university_id`) |
| `department_admin` | 2 | Single department (`department_id`) |
| `staff_admin` | 1 | Single department (`department_id`) |
| `student` | 0 | Own profile and financial records only (read-only) |

---

## UniversityController

- **`super_admin`** → Full CRUD (`create`, `read`, `update`, `delete`) on any university. Deletion is permitted **only** if the university has zero associated departments.
- **`university_admin`** → Read-only on all universities, plus `update` access only on the university they belong to (no `create` or `delete`).
- **`department_admin`** → Read-only on all universities; no write actions.
- **`staff_admin`** → Read-only on all universities; no write actions.
- **`student`** → Can view the details of the university they belong to (via `Auth::user()->university_id` on `student.university.show`), eager-loading its departments. Read-only access; no write actions.

---

## DepartmentController

- **`super_admin`** → Full CRUD (`create`, `read`, `update`, `delete`) on any department and can assign it to any university. Deletion is permitted **only** if no users or fees are associated with the department.
- **`university_admin`** → Can read all departments, create departments within their own university, and update or delete departments belonging to their own university (if no users/fees are attached). Cannot modify departments of other universities.
- **`department_admin`** → Can read all departments and update only the department they belong to (name only; cannot reassign university). Cannot create or delete departments.
- **`staff_admin`** → Read-only on all departments; no write actions.
- **`student`** → Can view the details of the department they belong to (via `Auth::user()->department_id` on `student.department.show`), eager-loading its university and fees. Read-only access; no write actions.

---

## UserController

- **`super_admin`** → Full CRUD except deletion (`create`, `read`, `update`, `toggleStatus`) on any admin user (`university_admin`, `department_admin`, `staff_admin`). Users cannot be deleted—only deactivated via `toggleStatus`. Cannot update or toggle their own account. Can assign any university or department.
- **`university_admin`** → Can list, view, create, update, and toggle status only for users within their own university who hold a strictly lower role rank (`department_admin`, `staff_admin`). Cannot manage themselves, `super_admin`, or other `university_admin` accounts. University selection is fixed to their own university, and department choices are restricted to that university. Student accounts must be managed via `StudentController`.
- **`department_admin`** → Can list, view, create, update, and toggle status only for users within their own department who hold a strictly lower role rank (`staff_admin`). Cannot manage themselves or users of equal/higher rank. Department selection is fixed to their own department, and `university_id` is assigned automatically.
- **`staff_admin`** → **No access** to `UserController` (blocked by `UserPolicy::viewAny`).
- **`student`** → **No access** to `UserController` (blocked by admin middleware and `UserPolicy`).

---

## StudentController

- **`super_admin`** → Full CRUD except deletion (`create`, `read`, `update`, `toggleStatus`) on any student across any university and department. Atomically manages both `User` and `Student` records via `CreateStudentAction` and `UpdateStudentAction`.
- **`university_admin`** → Can list, view, create, update, and toggle status only for students belonging to their own university (`user.university_id`). University selection is locked to their own university, and department choices are restricted to that university. Cross-tenant payloads are rejected in `StoreStudentRequest` / `UpdateStudentRequest`.
- **`department_admin`** → Can list, view, create, update, and toggle status only for students belonging to their own department (`user.department_id`). Department is locked to their own department, and `university_id` is derived automatically.
- **`staff_admin`** → Same permissions and department scope as `department_admin` for student management.
- **`student`** → **No access** to `StudentController` (students view and update their own personal profile via `ProfileController`).

---

## FeeController

- **`super_admin`** → Full CRUD (`create`, `read`, `update`, `delete`) on any fee across any department. Deletion is blocked if the fee has associated invoices.
- **`university_admin`** → Can list, view, create, update, and delete fees only for departments belonging to their own university. Cross-university `department_id` payloads are rejected in `StoreFeeRequest` / `UpdateFeeRequest`.
- **`department_admin`** → Can list, view, create, update, and delete fees only for their own department (`user.department_id`).
- **`staff_admin`** → Same permissions and department scope as `department_admin` for fee management.
- **`student`** → Can list all fees belonging to their own department (`student.fees.index`) and view details of a fee within their department (`student.fees.show`, returning `403` otherwise). Read-only access.

---

## InvoiceController

- **`super_admin`** → Can list, view, bulk-generate (`BulkGenerateInvoicesAction` across `student_ids × fee_ids` with duplicate detection), and update (`status`, `issued_date`, `due_date`) invoices across all universities and departments. Deletion is permanently disabled (`InvoicePolicy::delete` always returns `false`).
- **`university_admin`** → Can list, view, bulk-generate, and update invoices only for students and fees belonging to their own university. `StoreInvoiceRequest` validates that all selected students and fees belong to the admin's university. Cannot delete invoices.
- **`department_admin`** → Can list, view, bulk-generate, and update invoices only for students and fees belonging to their own department. `StoreInvoiceRequest` enforces single-department ownership across all selected students and fees. Cannot delete invoices.
- **`staff_admin`** → Same permissions and department scope as `department_admin` for invoice management.
- **`student`** → Can list all invoices linked to their student profile (`student.invoices.index`) and view individual invoices they own (`$invoice->student_id === $user->student->id`). Read-only access.

---

## PaymentController

- **`super_admin`** → Can list, view, record (`RecordPaymentAction`), and update (`UpdatePaymentAction`) payments for any eligible invoice. Deletion is permanently disabled (`PaymentPolicy::delete` always returns `false`).
- **`university_admin`** → Can list, view, record, and update payments only for invoices whose student belongs to their own university (`student.user.university_id`). Cannot delete payments.
- **`department_admin`** → Can list, view, record, and update payments only for invoices whose student belongs to their own department (`student.user.department_id`). Cannot delete payments.
- **`staff_admin`** → Same permissions and department scope as `department_admin` for payment management.
- **`student`** → Can list all payments across their invoices (`student.payments.index`) and view receipts for payments belonging to their own invoices (`student.payments.show`). Read-only access.
- **Financial Integrity Rules** → Payments cannot exceed the remaining invoice balance (`fee.amount - totalPaid`) and cannot be recorded against `cancelled` invoices. Both rules are enforced atomically with row-level locking (`lockForUpdate()`) inside `RecordPaymentAction` and `UpdatePaymentAction`, which automatically recalculate the parent invoice's status (`partially_paid` / `paid`).

---

## ScholarshipController

- **`super_admin`** → Full CRUD (`create`, `read`, `update`, `delete`) on global scholarship definitions. Deletion is permitted **only** if the scholarship has never been awarded to any student.
- **`university_admin`** → Read-only (`index`, `show`) on all scholarships; no write actions.
- **`department_admin`** → Read-only (`index`, `show`) on all scholarships; no write actions.
- **`staff_admin`** → Read-only (`index`, `show`) on all scholarships; no write actions.
- **`student`** → **No access** to `ScholarshipController`.

---

## ScholarshipAwardController

- **`super_admin`** → Can list, view, bulk-grant (`GrantScholarshipAwardAction` across `student_ids × scholarship_ids`), and update (`UpdateScholarshipAwardAction`) scholarship awards for any student. Updating an award's status to `paid` automatically populates `paid_at`. Deletion is permanently disabled (`ScholarshipAwardPolicy::delete` always returns `false`).
- **`university_admin`** → Can list, view, bulk-grant, and update scholarship awards only for students belonging to their own university. Cannot delete awards.
- **`department_admin`** → Can list, view, bulk-grant, and update scholarship awards only for students belonging to their own department. Cannot delete awards.
- **`staff_admin`** → Can list, view, and bulk-grant scholarship awards only for students belonging to their own department, **but cannot update existing awards** (`UpdateScholarshipAwardRequest::authorize()` explicitly denies `staff_admin`). Cannot delete awards.
- **`student`** → Can list all scholarship awards linked to their student profile (`student.scholarship-awards.index`) and view details of awards they own (`$award->student_id === $user->student->id`). Read-only access.

---

## AuditLogController

- **`super_admin`** → Unrestricted read access (`index`, `show`) to all audit log entries across the entire system.
- **`university_admin`** → Read access (`index`, `show`) limited to audit log entries where the acting user (`auditLog.user`) belongs to their own university (`university_id`). Cannot view logs from other universities or logs without a matching university user.
- **`department_admin`** → **No access** to `AuditLogController`.
- **`staff_admin`** → **No access** to `AuditLogController`.
- **`student`** → **No access** to `AuditLogController`.
- **Automated Capture** → All `create`, `update`, and `delete` events across the 9 domain models are recorded automatically by `AuditObserver`.

---

## DashboardController

- **`super_admin`** → Full system dashboard via `DashboardMetricsService::forAdmin()`, including global totals for universities, departments, students, invoices (broken down by status), payments collected, scholarship awards, and monthly payment charts.
- **`university_admin`** → University-scoped dashboard metrics and payment charts (`university_id` filter). System-wide university and department counts are hidden (`null`).
- **`department_admin`** → Department-scoped dashboard metrics and payment charts (`department_id` filter). System-wide university and department counts are hidden (`null`).
- **`staff_admin`** → Same department-scoped dashboard metrics and payment charts as `department_admin`.
- **`student`** → Accesses `Student\DashboardController`, which displays their financial summary (`totalInvoiced`, `totalPaid`, `totalRemaining`, `activeScholarshipsCount`) computed via `DashboardMetricsService::forStudent()`, alongside quick navigation links to their university, department, fees, invoices, payments, and scholarship awards.

---

## ExportController

- **`super_admin`** → Can download any single invoice PDF (`invoicePdf`), any single payment receipt PDF (`paymentPdf`), and full filtered PDF reports for invoices (`invoicesListPdf`) and payments (`paymentsListPdf`).
- **`university_admin`** → Can download single invoice/payment PDFs and filtered list PDFs scoped strictly to their own university (`InvoicePolicy`, `PaymentPolicy`, `InvoiceRoleScope`, `PaymentRoleScope`).
- **`department_admin`** → Can download single invoice/payment PDFs and filtered list PDFs scoped strictly to their own department.
- **`staff_admin`** → Same department-scoped PDF export access as `department_admin`.
- **`student`** → **No access** to `ExportController`.
