# DocDesk — Clinics & Medical Centers Management

Laravel 12 + Livewire 3 + Tailwind CSS v4. Bilingual (Arabic RTL / English LTR), light & dark mode.

## Modules (sidebar order)

1. **Dashboard** — today's appointments, live queue, completed visits, daily revenue, insurance dues, doctor occupancy, 7-day revenue.
2. **Appointments & Queue** — conflict-free booking, New / Follow-up visits, one-click board: Scheduled → Checked-in → In consultation → Completed / Cancelled.
3. **Patients & EMR** — auto file code, blood type, allergies, chronic conditions (encrypted at rest), visits timeline, vitals history, attachments.
4. **Consultation** — split-screen doctor workspace: patient summary + vitals; note (complaint, exam, ICD-10 diagnosis), e-prescription with drug autocomplete and allergy guard, lab/radiology orders; A5/A4 print with QR verification.
5. **Clinics, Doctors & Services** — specialties, clinics, doctor hours / slot / consultation & follow-up fees, services catalogue.
6. **Billing, Insurance & Treasury** — service invoices with automatic insurer/patient split, payments, void with reason, insurance claims, cashier shifts, expenses, shift closing.
7. **Reports** — revenue & treasury, doctor performance, appointment analytics, patient visits, insurance claims; print + queued CSV export.
8. **Users, Roles & Settings** — staff accounts, permissions matrix, audit log, center preferences, branches.

## Architecture

| Layer | Location |
|---|---|
| HTTP / UI state only | `app/Livewire`, `app/Http/Controllers` |
| Validation | `app/Http/Requests` (shared with Livewire via `Request::rulesFor('prefix')`) |
| Business workflows (transactions) | `app/Services` (Appointment, Clinical, Prescription, Billing, Fee, Claim, Treasury, Report, User, Settings, Catalog, Audit) |
| Background work | `app/Jobs` (`SendAppointmentReminder`, `GenerateReportExport`) |
| RBAC | `config/permissions.php` → Gates; object-level Policies in `app/Policies`; `super_admin` bypasses via `Gate::before` |

Roles: Super admin, Clinic manager, Doctor, Reception, Nurse, Pharmacist, Accountant (+ Patient portal).

## Setup

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed            # fresh demo data
npm run build:css                     # Tailwind -> public/css/docdesk.css (committed, no runtime build)
php artisan queue:work                # exports & reminders (the scheduler also drains the queue every minute)
```

Upgrading an existing installation: `php artisan migrate && php artisan db:seed --class=DocDeskUpgradeSeeder` (idempotent).

Demo accounts (password `Clinic@12345`, override with `SEED_PASSWORD`): `admin@`, `manager@`, `reception@`, `doctor1@`, `nurse@`, `pharmacist@`, `accountant@`, `patient@clinic.test`.

## Tests

```bash
php artisan test
```

Covers auth & 2FA, RBAC/IDOR (permissions matrix rendered against every page for every role, N+1 lazy loads fail the build), appointment queue, consultation → prescription → invoice flow, billing & insurance split, voids, treasury reconciliation, reports/exports, settings, patient portal.
