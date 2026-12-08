# Stadium Application: Next-Step Plan

## Goal

Move the current Laravel/Livewire prototype toward a safe, testable application while preserving the existing public and admin experience. Work in the order below; do not start UI polish until authorization and core booking rules are covered.

## 1. Establish a reliable test baseline

**Status: Complete**

**Why first:** Current feature tests fail because the in-memory SQLite database has no migrated tables. A working test harness is a prerequisite for safely changing authorization and business rules.

- Set up feature tests to create and roll back the schema for each test run.
- Update the page smoke test to authenticate before expecting protected admin routes to return success.
- Keep public-page smoke coverage and add a basic unauthenticated-admin redirect assertion.

**Done when:** `php artisan test` passes consistently from a clean test database; tests do not depend on the developer's local SQLite data.

## 2. Enforce server-side admin authorization

**Status: Complete**

**Why next:** Any authenticated customer can currently enter the admin area, and admin actions have no consistent role/access-level checks.

- Define the roles and access levels that are allowed into the admin area.
- Apply authorization to admin routes and to Livewire actions that read or mutate admin data.
- Restrict pages and actions by access level; make the sidebar reflect the same permissions.
- Decide where successful customer logins should land instead of sending every user to the admin dashboard.
- Redirect authenticated visits to the login route to the user's assigned landing page.
- Add tests for guest, customer, full-access admin, bookings-only, and facilities-only behavior.

**Done when:** Unauthorized users cannot view or invoke admin operations, and each supported access level has tested, intentional permissions.

## 3. Enforce booking and scheduling invariants

**Status: Complete**

- Validate dates and time formats server-side, including end time after start time.
- Reject overlapping bookings and events for the same facility and date, including concurrent submissions where feasible.
- Reject bookings for facilities under maintenance; base availability on actual reservations rather than only a utilisation percentage.
- Apply equivalent facility/date checks when scheduling events.
- Define and enforce allowed booking status transitions and who may perform them.
- Prevent accidental loss of booking/event history when a facility is deleted; prefer blocking deletion or deactivation when referenced.
- Add focused tests for conflicts, maintenance, invalid times, past dates, status transitions, and facility deletion behavior.

**Done when:** Invalid or conflicting reservations cannot be persisted through the UI or direct Livewire requests, and historical records remain intact. Booking/event creation and facility deletion use facility row locks and database restrictions; concurrency behavior has not been integration-tested against MySQL.

## 4. Make operational feedback and controls truthful

**Status: Complete**

- [x] Surface mail delivery failures for registration and OTP resend without exposing sensitive account-existence information.
- [x] Add resend throttling and tests for OTP expiry, invalid codes, and resend behavior.
- [x] Wire or clearly disable the topbar search and notification controls, public ticket links, and profile-photo controls; remove unsupported admin bulk-selection controls.
- [x] Replace fixed dashboard/homepage figures and the staff open-positions constant with real data or explicitly label them as unavailable.
- [x] Review report labels and calculations so that “attendance,” “events hosted,” revenue, and availability correspond to the data actually measured.

**Done when:** Every presented action has defined behavior or is clearly unavailable, and displayed metrics have documented, tested meanings.

## 5. Verify reference-page fidelity and responsive behavior

- [x] Show a clear empty state on the public homepage when no upcoming events are scheduled.
- [x] Use an accessible offcanvas for the mobile public navigation while keeping the desktop navbar inline.
- [x] Show accessible field-level validation feedback on the public booking form.
- [x] Associate login labels with their inputs and make password visibility keyboard-accessible.
- [x] Compare the admin dashboard and bookings pages with their references at desktop and mobile widths; remove inert booking-selection checkboxes.
- [x] Add repeatable Playwright browser and screenshot checks for public booking, login/register, admin dashboard, and admin bookings.
- [x] Compare public events and contact pages with their references at desktop and mobile widths; ensure the contact form fields have accessible labels.
- [x] Review login, registration, password-recovery, and OTP pages; associate the recovery form labels and name each OTP digit for assistive technology.
- [x] Compare admin Events, Facilities, Teams, Staff, Reports, and Settings pages with their references at desktop and mobile widths; fix report chart startup, overdue maintenance wording, and unavailable Settings sections.
- [x] Fix the markup, responsive behavior, and missing content identified by the reviewed page comparisons.
- [x] Expand seeded bookings to cover all statuses, six dashboard months, and multiple admin-list pages.
- [x] Add an in-page admin booking form and verify that creating a booking does not navigate away.

**Done when:** The selected pages pass documented visual checks, and seeded data exercises the expected states without relying on fabricated counters.

## 6. Update project documentation and deployment checks

- [x] Refresh the current-state snapshot and phase checklist in `docs/development-guide.md`.
- [x] Remove unused Tailwind/Instrument Sans build configuration; the production build no longer emits the optional Fontaine warning.
- [x] Verify the production asset build, route/config caching, migrations, and required writable directories in a deployment-like environment.
- [x] Re-run PHP and browser tests after the build configuration change.

**Verification:** `php artisan test` passed (42 tests, 326 assertions); `npm run test:browser` passed (8 tests); `npm run build` succeeded. Migrations, config cache, and route cache passed using an isolated temporary SQLite database under production-like environment variables; generated caches were cleared. All checked storage/cache directories were writable, and temporary probe files were removed. `npm audit --omit=dev` reports zero production advisories; five dev-tool advisories remain for a separately reviewed dependency update.

**Done when:** The guide reflects the implementation and the documented deployment checks pass.

## Immediate next action

Steps 1–6 are complete. Before changing dependencies, review the five development-tool npm advisories and their available compatible fixes; production dependencies currently report no advisories.

## Scope note

Steps 1–6 have been implemented and verified. The remaining noted maintenance item is a focused review of the development-tool npm advisories.
