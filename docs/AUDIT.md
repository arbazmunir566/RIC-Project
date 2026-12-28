# CAMPUSOS 2.0 — Phase 1 Audit & Database Map

Scope: `CMS/` (59 PHP files, 3 SQL scripts, `assets/css/app.css` 202 lines, `assets/js/app.js` 57 lines).
Method: static review of every PHP file's guards, queries and forms, plus targeted searches.
Limitation: no PHP or MySQL runtime is available in the build sandbox, so **no feature was executed**.
Every finding below comes from reading the code and must be confirmed on XAMPP.

## 1. Backup status
- Source: the git history on `main` (commit `7d76f78`) and the original `CMS.zip` in the repo are the rollback points.
- Database: **not backed up.** No live MySQL exists in this environment. Before any migration, run
  `mysqldump -u root campusos_db > campusos_backup_YYYYMMDD.sql` on the production/XAMPP machine.

## 2. Database map (schema as scripted)
Core (`campusos.sql`): roles, users, user_roles, campuses, academic_years, classes, sections, students,
guardians, student_guardians, admissions, teachers, student_attendance, fee_structures, student_fees,
fee_challans, payments, receipts, advance_balances, expenses, announcements, activity_logs.

Extended (`campusos_extended.sql`): subjects, enrollments, staff, exams, exam_schedules, marks,
diary_entries, messages, settings, parent_guardian_links, timetable_entries, salary_payments,
website_pages, communication_logs, permissions, role_permissions, employee_loans, leave_requests,
teacher_assignments, login_attempts, user_student_links.

Key relationships: user→roles (M:N); user→student via `user_student_links`; user→guardian via
`parent_guardian_links`; student→guardian via `student_guardians`; student_fees is the per-month liability;
payments reference student_fees; receipts 1:1 with payments.

## 3. Findings by priority

### Critical (security / financial correctness)
1. **Missing access checks (fixed in 2.0.0 pass 1):** fee API, global search, results, diary, challans for parents.
2. **Permissions are not enforced.** `permissions`/`role_permissions` exist and the Roles page saves them,
   but `hasPermission()` is never called. Access is only role-name based.
3. **`fee_challans` table is never used.** Challans are printed from `student_fees` on the fly, so there is no
   issued-challan record, no reprint control and no challan number that is stored.
4. **Payments are not verified.** Any accountant payment is final; there is no verification step or reversal workflow.
5. **No fee installments, concessions, scholarships or late-fee logic.** `student_fees` is one flat row per month.
6. **Students cannot see or download their own challans.** The student portal has no fee pages at all.
7. **Campus admins can still reset passwords of other campus admins** (only super admins are protected).

### High (broken or misleading behaviour)
8. **Settings page is dead.** It saves `institution_name`, `campus_name`, etc. to `settings`, but no page reads
   them — headers, challans and receipts still use the `INSTITUTION_NAME` / `CAMPUS_NAME` constants.
9. **Notification bell is decorative** (no handler, no data). There is no notifications table.
10. **Dashboard academic year is hard-coded** ("2026 - 2027") instead of `academic_years.is_current`.
11. **Dashboard statistics are partial:** "outstanding" uses `status`, while the accountant page uses `amount_paid<amount_due`
    — the two definitions can disagree.
12. **Student portal shows all diary entries** (`student/index.php` has no class filter), while `student/diary.php` filters by enrollment.
13. **Duplicate code:** the same role-scoping and sidebar blocks are copy-pasted across ~30 pages; `header.php` and `sidebar.php` are included in every page.
14. **Inline styles everywhere** (most markup has `style="…"`), so the design system cannot be changed centrally.
15. **Reports/exports:** no PDF or Excel export exists; analytics pages are view-only.
16. **AI assistant** is rule-based keyword matching. Its suggested question "How many students are active?" did not match
    (fixed in pass 1), and its answers are not clearly labelled as rule-based.

### Medium (UX, accessibility, SEO, performance)
17. No dark mode, no `prefers-reduced-motion` handling, and only 3 `@media` rules in the stylesheet — not responsive enough for phones.
18. No pagination: most list pages load 100–200 rows with `LIMIT` and no page controls.
19. External assets (Google Fonts, Font Awesome, Chart.js) load without fallbacks or local copies.
20. No form-level validation feedback beyond server exceptions; error messages expose raw exception text in several modules.
21. Several tables lack indexes on frequently filtered columns (e.g. `payments.paid_at` is used for daily totals, `student_fees.status` for outstanding balances).
22. Missing `ON DELETE` rules are inconsistent (`payments.student_id` has no cascade, so deleting a student with payments is blocked by design — acceptable, but undocumented).
23. Public site: canonical/sitemap depend on `APP_URL` being set (fixed in pass 2; still needs configuration).

### Low
24. Demo accounts and demo password are shown on the public login page (must be removed for production).
25. `login_attempts` only lives in the extended script; a base-only import silently disables the lockout.

## 4. Roadmap (aligned to the brief's phases)
- Phase 2 (design system): replace inline styles with classes; add tokens for light/dark; reduced-motion; responsive grids. Confirm the Figma file first (currently empty).
- Phase 3 (dashboard): database-driven stats (already partly done), animated counters, charts via Chart.js.
- Phase 4 (admin modules): add edit/delete with validation to students, teachers, classes, subjects; pagination; the settings→UI binding (finding 8).
- Phase 5–8 (portals): student fees & challans first (findings 3, 6), then parent, teacher, accountant.
- Phase 9 (financial lifecycle): issued challan table with unique numbers, installments, verification, transactional payments.
- Phase 10–14: notifications table, reports/exports, permission enforcement (finding 2), testing, production readiness.

Decisions needed from the owner before Phase 9:
- The exact fee rules (installments, late fee amount and start date, discount types).
- Bank account details and payment instructions for challans (must come from the institution, not from code).
- Whether students may download challans for a payment they have not verified.
- Whether a PDF library may be added (Composer is not present; dompdf needs `composer install`).
