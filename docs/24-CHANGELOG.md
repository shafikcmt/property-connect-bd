# 24 — Changelog

Format: newest first; grouped by date/phase. Only significant changes (architecture, behaviour, schema, dependencies, security). Follows "Keep a Changelog" categories: Added / Changed / Fixed / Security / Removed.

## 2026-12-05 (site-visit booking)
- Project-page form: choosing "I want to visit the site" now shows an upcoming-Friday date (next 8 Fridays, Bangladesh time), a time slot (Morning 10:00 AM – 12:40 PM, Afternoon 2:00 PM – 5:00 PM), number of visitors (1/2/3/4+) and an optional message. The 12:40 PM – 2:00 PM "Jummah Prayer Break" is shown on the form and never bookable. Existing fields, consent, honeypot, throttle and WhatsApp links unchanged. Rules live in `App\Support\VisitSchedule` and are re-checked on the server.
- Each request saves a `site_visits` row linked to the project and lead (new column `visitor_count`, CHECK 1–4); same phone + project + Friday does not create a second visit.
- Videos: projects and properties can now carry several videos (admin "Amenities & media" → Videos): each a YouTube/Vimeo link and/or an uploaded MP4/WebM (up to 90 MB, public disk, inline player). The old single link keeps working. Upload limits raised in `deploy/php.ini`, `deploy/nginx.conf` and `config/livewire.php`.
- Default language of the public site is now Bangla (`PCBD_DEFAULT_LOCALE`, visitors can still switch); the project form opens on "I want to visit the site".
- Admin → Site visits: statuses shown as Pending / Confirmed / Visited / Cancelled (stored values unchanged), visitor count and buyer note columns, filters for status, project and visit date range. Status changes still go through `SiteVisitWorkflow` (audited). The property-page visit form is unchanged.

## 2026-12-03 (marketing)
- Campaign page `/c/{slug}` for ads, consent-gated Meta Pixel and GA4 with a cookie banner, Meta domain-verification setting, "Ad link" helper in Admin → Projects, cookie policy updated (ADR-0021, docs/28).
- Security: Filament 5.12.4, Laravel 13.45.0, Livewire 4.4.11 (13 advisories). Deed page list now loads its batch in one query.

## 2026-11-29 (leads and launch safety)
- CRM: "Add lead" for people who contact the team outside the website (Facebook message/comment, WhatsApp, phone, referral). Records the channel as the lead source so CRM reports group correctly; merges into an existing open lead for the same number; managers only.
- `pcbd:demo-clear` now keeps a developer that is in use (real project, ERP data or staff accounts), e.g. a demo company renamed to a real one, and demo projects that already hold ERP shares.

## 2026-11-29 (brand)
- Brand renamed from "Property Connect BD" to **Ghorbari** (ঘরবাড়ি) in the site, admin panel title, translations and default site name. Domain not yet changed (`pcbd.shafiqul.dev` stays until the owner buys a domain). On the server set `APP_NAME` in `.env` and update Admin → Settings → Site name; legal pages and logo still need the new name/mark.

## 2026-12-01
- Developer ERP slice 5: Reports page (collections, overdue ageing, per-project totals) and audited CSV exports.

## 2026-11-30
- Developer ERP slice 4: flat allocation and handover checklist (Flats & handover), construction milestones on the project page feeding the public progress bar and timeline.

## 2026-11-29
- Developer ERP slice 3: deed batches and mutation tracking in `/erp` (Deeds & mutation); public registered-deeds count is computed from registered deeds.

## [Unreleased]
### Added
- Developer ERP at `/erp` (ADR-0019): developer staff accounts and roles, shares and shareholders, share sales with generated instalment schedules, append-only payments with reversals and sequential receipts, overdue tracking, dashboard, printable receipts and statements. Platform admins link a user to a developer in Users. Tests: 241.
### Changed
- Public project share counts (total, sold) now follow the ERP register once a project uses it.
- `/erp` is excluded from search engines, the public CSP and the language switch (like `/admin`).
### Added
- CRM slice 3: buyer needs on leads (budget, area, type, purpose, timeline) with qualification rules; CRM reports page for managers. Tests: 221.
### Changed
- Marking a lead Qualified or Interested now requires the needs/interest to be recorded first.
### Added
- CRM slice 2: repeat inquiries merge into the open lead; site-visit board and workflow (confirm, reschedule, complete, cancel, no-show) with timeline, follow-ups and agent notifications; `leads.inquiry_count`, new `site_visits` columns. Tests: 214.
### Changed
- A new request from a phone number that already has an open lead (≤ 90 days) no longer creates a second lead.
### Added
- CRM core (Phase 8, slice 1): lead assignment, priority, status rules with history, activity timeline, follow-ups with hourly reminders, response-time (SLA) and stale-lead flags, agents see only their assigned leads (`leads.work`), managers assign (`leads.assign`), in-app notifications, dashboard CRM counts. Tests: 206.
### Changed
- Sales agents can now open the inquiry inbox (assigned leads only). `notifications.data` is jsonb. Lead edit page no longer edits status directly; use "Change status".
### Added
- Ops: container log size caps, dangling-image cleanup after each deploy, `scripts/restore-test-docker.sh` (backup restore proof) and `scripts/live-check.sh` (live health check).
### Added
- Bangla/English public site: language switch (header, mobile drawer, branded pages; choice kept in an unencrypted `pcbd_locale` cookie; `PCBD_DEFAULT_LOCALE` sets the default, `en` for now). Admin stays English.
- `lang/bn.json` (~680 strings), `lang/bn/{auth,passwords,pagination,validation}.php`, Bangla legal pages (draft, needs legal review), Bangla digits and month names in visible text (`LocalizeDigits`), lakh/crore units in Bangla, self-hosted Noto Sans/Serif Bengali (loaded only when Bengali text is shown).
- Optional Bangla content fields (`*_bn`) for properties, projects, developers, installments, updates, FAQs and blog posts, with English fallback (`HasBangla::tr`), editable in the admin; location names use `name_bn`.
- Tests: 192 (language switch, fallbacks, digits, Bangla validation/legal pages, every `__()` key has a Bangla entry).
### Added
- Land-share projects: share summary (total/sold/remaining/registered deeds, price per share, land area, buildings), instalment schedule, project-updates timeline and a risk note on the public project page; sold/registered counts and per-share price appear only when verified. CHECK constraint keeps registered <= sold <= total.
- Branded project landing page (developer logo, name and AA-safe brand colour; always labelled "Marketed by Property Connect BD, not the developer's official website"); falls back to the normal page without a published developer logo.
- Admin: "Land shares" and "Landing page" tabs on projects, Instalment schedule and Project updates managers, developer brand colour. Tests: 182.
### Added
- `docs/27-LAND-SHARE-PROJECTS.md`: domain model, website mapping and future developer-ERP plan for land-share projects (planning only; no buyer personal data stored).
### Added
- `php artisan pcbd:mail-test {to}` sends one test email to verify SMTP settings.
### Added
- `PCBD_NOINDEX=true` keeps search engines out (robots.txt, meta robots, X-Robots-Tag) until launch; preflight warns while it is on. Tests: 173.
### Added
- Pre-launch preview mode: `PCBD_ALLOW_DEMO=true` lets DemoSeeder run on the production-mode server (visible demo banner, preflight warns instead of failing); `php artisan pcbd:demo-clear` removes all demo content and demo areas and leaves real records untouched. Test added (172).
### Added
- Docker/Cloudflare-Tunnel production stack (`docker-compose.prod.yml`, `deploy/`, `scripts/deploy-docker.sh`, `scripts/backup-docker.sh`, manual `deploy.yml` workflow for a self-hosted runner), read-only `scripts/server-audit.sh`; ADR-0018. Not yet built or run on the server.
### Added
- Optional staff email alert on new inquiries (Settings → "Email new inquiries to"); no message body in the mail; failures are logged and never lose the lead. Tests: 171.

## 2026-11-23 — Website QA and launch preparation
### Fixed
- Admin list pages crashed when tables had rows; developers could not be published (`published_at` migration); developer logo upload default; skeleton `public/robots.txt` overriding the app's; listing-page layout shift; contrast, tap-target, heading-order, ARIA, focus and keyboard issues found by Lighthouse/axe; CSP inline handler; avatars no longer fetched from a third party.
### Added
- Self-hosted Inter/Fraunces fonts with preload and fallback metrics; branded accessible pagination; report-only CSP on public pages; admin dashboard overview (real counts, permission-aware); local initials avatar; ৳ formatting in admin tables; `tests/e2e/` browser QA scripts; `docs/26-LAUNCH-CHECKLIST.md`; gzip/cache guidance (measured).
- Tests: 169 (admin lists with real rows, media manager, developer publishing, CSP, preflight).

## 2026-11-23 — Website-first: Phases 3–7
### Added
- Public site: home (animated hero, smart search, featured/latest/projects/locations/developers/blog/CTAs), properties (filters, sort, grid/list, saved searches), property details (gallery + lightbox, specs, similar, inquiry, visit, report), projects, developers, locations, services, about, contact, FAQ, blog, legal pages, sell/rent-out/valuation/assistance/submit-property forms, search with autosuggest, favorites, compare, sitemap + robots, JSON-LD, breadcrumbs.
- Buyer features: guest+member favorites (merge on login), compare (≤4), recently viewed, inquiries and site-visit requests (leads), account area, saved searches, owner submissions moderated as `pending_review`.
- Lead capture (`CreateLead`): consent, UTM attribution, honeypot, time trap, rate limits, dedupe; admin Inquiries inbox, FAQ and Blog resources; permissions `leads.manage`, `content.manage`.
- Deployment: `pcbd:preflight`, `scripts/deploy.sh`, `scripts/backup-db.sh`, `.env.production.example`, `docs/25-DEPLOYMENT-GUIDE.md`.
### Changed
- Public disk URLs are relative (`/storage`); `Location::fullName()` is "Area, City".

## 2026-11-23 — Phase 2: Property & Project Foundation
### Added
- Roadmap re-planned website-first (ADR-0016); custom media layer replaces Spatie Media Library, which needs PHP 8.4 (ADR-0017).
- Schema: locations, property_types, amenities, developers, projects, project_unit_types, project_units, properties, amenity pivots, media, verifications, slug_histories (pg_trgm, CHECK constraints).
- Admin (Filament): Properties, Projects (+ unit types, units), Developers, Locations, Property Types, Amenities; media uploads; publish/unpublish, verify/revoke, feature actions; permissions `listings.*`, `catalog.manage`.
- `ListingPublisher` publish gate, `ImageProcessor` (GD, WebP, EXIF stripped), `ReferenceDataSeeder`, `DemoSeeder` (demo artwork, production-guarded).

## 2026-11-22 — Phase 1: Application Foundation
### Added
- Laravel 13 application scaffold (PHP 8.3, PostgreSQL 16), Filament 5 admin at `/admin`, Spatie Laravel Permission 8, Pest 4, Pint, Tailwind 4 + Alpine (ADR-0002).
- Public auth (register, login with throttling, logout, password reset, email verification); registrants receive only the `buyer` role.
- Roles (super-admin, admin, property-manager, sales-manager, sales-agent, content-manager, buyer) and Phase-1 permissions via idempotent `RolesAndPermissionsSeeder`; `UserPolicy` (only Super Admin may manage Super Admins).
- Admin: Users resource (role assignment guarded server-side), Settings page (contact/social/analytics/SEO/SLA), read-only Audit Log viewer; staff panel access requires active status + verified email + staff role.
- App-based 2FA via Filament MFA, enforced for Super Admin/Admin by `EnforceAdminMfa` (ADR-0008); `pcbd:create-super-admin` command (no default credentials).
- `SettingsService` (cached), `AuditLogger` (append-only, hashed IPs), login auditing for staff.
- Public layout (header, mobile drawer, footer), design tokens (docs/08), UI components (`x-ui.button`, `x-ui.input`, `x-ui.flash`), error pages (403/404/419/429/500/503), baseline security headers.
- Migrations: user profile fields (phone, status, last_login_at, locale, MFA columns, soft deletes, case-insensitive unique email), `settings`, `audit_logs`, Spatie tables, notifications.
- GitHub Actions CI (Pint, migrate fresh + rollback, tests, `composer audit`) and Dependabot config.
- 46 automated tests (auth, admin access, roles/permissions, settings/audit/users, public site).
### Changed
- Removed Laravel skeleton extras (AGENTS.md, upstream CHANGELOG/workflows) and the Vite font-download plugin (fonts will be self-hosted).

## 2026-11-22 — Phase 0: Planning & Documentation
### Added
- Root `CLAUDE.md` project rules for all Claude Code sessions.
- `README.md` with project overview, stack, doc index, status and roadmap.
- Documentation set `docs/00`–`docs/24`: overview, business strategy, requirements, MVP scope, roadmap, sitemap, journeys, roles/permissions, design system, technical architecture, database architecture (ERD + phased schema), module specs, SEO/marketing, lead & sales workflow, security/privacy, testing, deployment, SaaS future, ADRs (0001–0015), progress tracker, backlog, risks/assumptions, development workflow, acceptance criteria, changelog.
### Notes
- No application code, packages or migrations were created in this phase (by design).
