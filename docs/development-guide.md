# Aliu Mahama Sports Stadium: Development Guide

Stack: **Laravel 13** (PHP 8.3+) · **Livewire 4** · **SQLite by default** · **Vite** · **Bootstrap 5** · **Bootstrap Icons** · **Font Awesome Free** · **Chart.js**

The static pages in `public/project-ui/` are the visual reference. The application uses shared Blade layouts and CSS in `resources/`; database-backed values intentionally differ from static demo values.

> Last refreshed: 2026-12-08. The ordered implementation status is also tracked in `docs/next-steps-plan.md`.

---

## 1. Current State Snapshot

### Implemented
- Public home, events, facility booking, and contact pages.
- Login, registration with email OTP verification, resend throttling, password recovery, reset, and role-aware redirects.
- Admin dashboard, bookings, events, facilities, teams/players, staff, reports, and settings pages.
- Admins can create pending bookings in an in-page modal on the bookings screen; facility availability is rechecked before saving.
- Visitors can reserve up to 10 event tickets per request. Paid tickets use PayZephyr-hosted checkout and are confirmed against the payment provider when the customer returns to a standalone ticket page. Customers can download a PDF ticket with a signed QR code. Ticketing staff can manage reservations and scan or manually verify tickets; a successful scan checks in a paid reservation once, and later scans are rejected. Full-access admins can track ticket sales and revenue.
- Gate verification uses its own responsive, standalone layout without the admin sidebar or top bar. It includes a role-aware “Back to dashboard” link and is sized to fit standard desktop screens.
- Public event cards show uploaded event posters; admins can upload, replace, or remove one poster per event from the event management menu.
- Full-access admins can replace homepage gallery photos and edit captions, alternative text, source credits, and license details in Settings.
- Admin access levels (`full`, `bookings_only`, `facilities_only`) are enforced by admin page guards and Livewire action checks; ticketing staff (`bookings_only`) can manage and verify tickets, while sales tracking is limited to full-access admins. The `/admin` route group also requires authentication.
- Booking and event scheduling validate dates, times, facility status, and conflicts. Facility deletion is restricted when records reference its history.
- Reports and dashboard values are derived from application data. Unsupported actions (for example waitlists, profile photos, security settings, and facility defaults) are explicitly disabled or identified as unavailable.
- Shared responsive layouts and design tokens are in `resources/views/layouts/` and `resources/css/app.css`. Vite builds Bootstrap, icons, Font Awesome, and Chart.js assets; typography is loaded from Google Fonts in the layouts.
- Database models, migrations, factories, and `StadiumSeeder` cover users, OTPs, facilities, bookings, ticket reservations, events, maintenance, teams, players, staff, contacts, and notification preferences. The homepage gallery's initial three slides are installed by the `homepage_slides` migration.
- Custom `403`, `404`, and `500` error views are present.

### Validation commands
```text
php artisan test
npm run test:browser
npm run build
```

The browser suite uses a temporary SQLite database and temporary framework-cache directories; it does not reseed the developer's local database. Install its browser once with `npm run test:browser:install`.

### Known limitations
- Concurrency behavior for facility row locks has not been integration-tested against MySQL; SQLite tests do not prove production lock semantics.
- Abandoned payment checkouts remain held as pending reservations until they return to the application or an admin cancels them. Add provider webhook or scheduled reconciliation before relying on pending-payment cleanup at scale.
- Live payments require provider live credentials and a publicly reachable HTTPS `APP_URL`; the local `.test` host and Paystack test keys are for development only.
- `npm audit` reports five advisories in development dependencies (`vite`, `concurrently`/`shell-quote`, `nanoid`, and `source-map-js`). `npm audit --omit=dev` reports no production dependency advisories. Do not apply a broad dependency update without reviewing compatibility.
- Google Fonts are requested from Google at runtime; they are not self-hosted.

---

## 2. Design System (from `project-ui`)

The shared design system has been consolidated in `resources/css/app.css` and is loaded by all three layouts through Vite. Treat `public/project-ui/*.html` as the visual reference, but keep application markup and behavior in Blade/Livewire rather than copying static demo data verbatim.

The homepage hero slider uses locally stored stadium photos in `public/images/stadium/`; its visible credits link to each photo source and license. Full-access admins can edit this content under **Admin → Settings → Homepage gallery**. New uploads are stored in `public/images/stadium/uploads/`, so the web-server user needs write permission for that directory. Keep source and license details accurate when replacing images.

**Colors** (CSS custom properties):
```
--pitch-900:#063D2C  --pitch-800:#084A36  --pitch-700:#0B6E4F  --pitch-600:#118A63  --pitch-500:#16A075  --pitch-100:#E3F3EC
--flood-400:#FFC72C  --flood-500:#F5B800  --flood-600:#E6A800
--chalk-50:#F6F9F6   --chalk-100:#EDF3EE  --chalk-200:#E1EAE4
--ink-900:#10231C    --ink-700:#25382F    --ink-600:#4B615A   --ink-400:#7C8F87
--line:#DDE7E0       --danger:#D64545
```

**Typography:** Space Grotesk (headings/display), Inter (body/UI), JetBrains Mono (scoreboard digits, countdown timers). The layouts load these through Google Fonts `<link>` tags; the unused Bunny/Instrument Sans Vite font configuration has been removed.

**Signature components** are maintained as shared classes in `resources/css/app.css`; use the static references to guide visual changes:
- `.hero` + `.pitch-lines` + `.scoreboard`: homepage hero with animated stat counters (`data-count` + `IntersectionObserver`)
- `.card-feature`, `.event-card`, `.event-date`, `.badge-status-open/-soon/-full`: public cards
- `.admin-shell`, `.sidebar` (collapsible, with `.nav-section-title`, badge counts, `.sidebar-user`), `.topbar` (search box, icon buttons with `.ping` notification dot), `.stat-card`, `.panel`, `.table-modern`, `.badge-soft-green/-yellow/-red/-grey`
- `.auth-shell`, `.auth-card` with brand panel and step indicators (login/register), `.otp-input` (auto-advancing boxes), password-strength meter

**Icons:** Bootstrap Icons (`bi-*`) for everything except four Font Awesome solid icons used specifically for facility types: `fa-futbol`, `fa-person-running`, `fa-dumbbell`, `fa-users`. Keep both icon sets loaded (already wired via `app.css`).

**Shared JS behaviors** live in `resources/js/app.js` and focused page scripts:
1. Sidebar collapse (desktop) + off-canvas toggle (mobile), with backdrop click-to-close
2. Public navbar toggler icon swap (list to x) on Bootstrap collapse show/hide
3. Animated counters: any `[data-count]` element counts up when scrolled into view
4. Chart.js global defaults (font family, color, legend style), set once, before any chart is instantiated
5. OTP input auto-advance between the 6 boxes (verify-otp page)
6. Password-strength meter (register + reset-password pages)

---

## 3. Information Architecture / Route Map

```
Public            /                  home
                  /events            events listing
                  /tickets/purchase/{reference}  signed paid ticket confirmation
                  /booking           facility reservation
                  /contact           about + contact form
                  /admin/tickets     ticket reservation management
                  /admin/tickets/track  ticket sales and revenue tracking
                  /admin/tickets/verify  gate QR/manual verification

Auth              /login
                  /register
                  /forgot-password
                  /reset-password/{token}
                  /verify-otp
                  POST /logout

Admin (authenticated; access checked by page) /admin                  dashboard
                  /admin/bookings
                  /admin/facilities
                  /admin/events
                  /admin/teams
                  /admin/staff
                  /admin/reports
                  /admin/settings

Errors            403 / 404 / 500   (override resources/views/errors/*.blade.php)
```

Admin sidebar nav is grouped into three sections (identical across all 8 admin pages): **MAIN** (Dashboard, Bookings, Events & Fixtures), **FACILITIES** (Facilities, Teams & Players, Staff & Roster), **INSIGHTS** (Reports & Analytics, Settings).

---

## 4. Database Schema

The domain schema is implemented in `database/migrations/`; those migrations are authoritative. It includes users and access levels, OTP verifications, facilities and maintenance logs, bookings, ticket reservations, events and checklist items, teams and players, staff, contact messages, notification preferences, and homepage slides. Laravel's cache, jobs, and sessions tables are also present where used by the configured drivers.

Models and relationships live in `app/Models/`. Reports are calculated from booking and event data rather than stored in a separate reporting table. The latest migration adds database restrictions to protect facility history when bookings, events, or maintenance logs refer to a facility.

`DatabaseSeeder` calls `StadiumSeeder`, which supplies demo accounts and sample records. Several seeded dates are relative to the current date. The seeder is intended for local/demo and isolated browser-test databases, not production data. `migrate:fresh` is destructive; never run it against a shared or production database.

---

## 5. Phased Build Plan

### Phases 0–8: Implemented

The environment, schema/models/seeders, shared layouts and design system, authentication flows, public pages, admin modules, authorization/business rules, and focused feature/browser tests are in place. The relevant tests are `tests/Feature/` and `tests/e2e/`; run the commands in Section 1 to verify them. Steps 1–5 of `docs/next-steps-plan.md` track this work in more detail.

### Phase 9: Deployment readiness (verified)

- [x] Remove unused Tailwind and Bunny/Instrument Sans build configuration.
- [x] Build production assets successfully with `npm run build`.
- [x] Re-run the PHP and Playwright suites after the build configuration change.
- [x] Verify `config:cache` and `route:cache`, then clear generated caches.
- [x] Run all migrations against an isolated temporary SQLite database with `APP_ENV=production` and `APP_DEBUG=false`.
- [x] Verify the writable `storage/` and `bootstrap/cache/` paths using temporary probe files and remove them.

Verification results: `php artisan test` passed (42 tests, 326 assertions); `npm run test:browser` passed (8 tests); `npm run build` succeeded. Production-like migrations and both caches succeeded, and the caches were cleared. All checked storage/cache directories were writable. `npm audit --omit=dev` reports no production dependency advisories; five development-tool advisories remain.

Before deploying, configure a production database and mail transport, set `APP_ENV=production` and `APP_DEBUG=false`, provide a deployment-specific `APP_KEY`, and apply migrations with `php artisan migrate --force`. Do not use the local/demo seeder against production data.

Ticket checkout uses PayZephyr with Paystack by default. Configure `PAYMENTS_DEFAULT_PROVIDER`, `PAYMENTS_DEFAULT_CURRENCY` (GHS for this stadium), `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY`, and `PAYSTACK_ENABLED` in the environment. Keep test keys for local development; use live keys only in production and set `APP_URL` to the publicly reachable HTTPS application. PayZephyr sends the return URL with each checkout.

Ticket verification is available to authenticated ticketing staff under `/admin/tickets/verify`; camera access requires HTTPS (localhost is supported), with reservation-reference entry available as a fallback. The page has a standalone responsive layout and returns staff to the appropriate admin landing page. Check-in state and the staff member who scanned the ticket are stored on each reservation.

---

## 6. Quick Reference: Page Build Checklist

Use this as a route/component index during maintenance. For each page, keep markup aligned with its reference, use real data, validate forms server-side, ensure controls work, and verify responsive behavior.

| Page | Route name | Livewire class |
|---|---|---|
| Home | `home` | `Public\HomePage` |
| Events | `events` | `Public\EventsPage` |
| Ticket confirmation | `tickets.purchase` | `Public\TicketPurchasePage` |
| Admin ticket management | `admin.tickets.manage` | `Admin\TicketManagementPage` |
| Admin ticket sales tracking | `admin.tickets.track` | `Admin\TicketTrackingPage` |
| Admin ticket verification | `admin.tickets.verify` | `Admin\TicketVerificationPage` |
| Booking | `booking` | `Public\BookingPage` |
| Contact | `contact` | `Public\ContactPage` |
| Login | `login` | `Auth\LoginPage` |
| Register | `register` | `Auth\RegisterPage` |
| Forgot password | `password.request` | `Auth\ForgotPasswordPage` |
| Reset password | `password.reset` | `Auth\ResetPasswordPage` |
| Verify OTP | `otp.verify` | `Auth\VerifyOtpPage` |
| Admin dashboard | `admin` | `Admin\DashboardPage` |
| Admin bookings | `admin.bookings` | `Admin\BookingsPage` |
| Admin facilities | `admin.facilities` | `Admin\FacilitiesPage` |
| Admin events | `admin.events` | `Admin\EventsPage` |
| Admin teams | `admin.teams` | `Admin\TeamsPage` |
| Admin staff | `admin.staff` | `Admin\StaffPage` |
| Admin reports | `admin.reports` | `Admin\ReportsPage` |
| Admin settings | `admin.settings` | `Admin\SettingsPage` |
| 403 / 404 / 500 | n/a | `resources/views/errors/{403,404,500}.blade.php` |

---

## 7. Notes & Gotchas

- **One CSS/JS source only.** Don't re-add CDN `<link>`/`<script>` tags for Bootstrap/Icons/Chart.js now that `@vite` is wired up, it'll cause duplicate/conflicting versions. Pull new JS libraries into `resources/js/app.js` the same way Chart.js was added.
- **Charts + Livewire don't mix well without `wire:ignore`.** Any `<canvas>` that Chart.js attaches to must sit inside a `wire:ignore` wrapper, or re-render the chart in a `livewire:navigated`/`wire:init` hook, otherwise Livewire's DOM diffing will fight the chart library.
- **Guest bookings:** `booking.html` doesn't require login, so `Booking.user_id` must be nullable and the form must collect contact details directly. Don't gate the public booking page behind auth.
- **Font Awesome is intentionally minimal.** Only 4 facility-type icons use it; everything else in the reference is Bootstrap Icons. Don't introduce FA classes elsewhere just because the library is loaded.
