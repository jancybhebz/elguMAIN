# Project Guide

## Start of Every Session

- Read the applicable `AGENTS.md` and `AGENTS.override.md` files before project work.
- Check **Open Questions** for anything that affects the task.
- Confirm the goal before starting; if the request states it clearly, proceed.
- Get approval before taking project actions, including file inspection, commands, tests, edits, database operations, and external actions.

## About Me

- I work on `elguMAIN`, a CodeIgniter 4 municipal government application for Paete.
- The project includes operational systems such as CIMS, Waterworks, Public Market, HR System, and transaction documents.

## My Goals

- Build and maintain useful municipal workflows within the existing application.
- Preserve existing module behavior and visual conventions when making changes.
- Keep implementation, permissions, data handling, documentation, and verification aligned.

## How I Like to Work

- Ask for approval before each project action; approval for one action does not authorize unrelated actions.
- Check code and SQL for possible errors before database or data changes.
- Run relevant tests by default after code changes, subject to approval.
- Keep existing user work and unrelated changes intact.
- Explain what changed and report verification results and unresolved issues.

## My Standards

- Use Bootstrap modals for every create and edit item.
- Preserve the module’s existing behavior and visual conventions when applying shared patterns.
- Follow nearby CodeIgniter and PSR-4 conventions: classes use `PascalCase`, methods and variables use `camelCase`.
- Keep controllers focused on HTTP orchestration and put reusable data access in models.
- Enforce authorization on the server for protected routes and actions.
- Validate input and handle uploads with appropriate access controls.
- Use additive migrations where appropriate; preserve existing records.
- Keep secrets and user-uploaded or runtime data out of tracked files.
- Update `SPEC.md` for material changes to user-facing functions, routes, permissions, integrations, persistence, or runtime dependencies.
- Keep documentation grounded in current code; identify unresolved differences instead of documenting planned behavior as implemented.

## Folder Map

- `app/` — CI4 application code, including controllers, models, services, views, configuration, migrations, and seeders.
- `public/` — Web entry point and public assets.
- `database/` — Schema and data scripts.
- `docs/` — Module documentation, architecture notes, and implementation patterns.
- `tests/` — PHPUnit tests; files use descriptive `*Test.php` names.
- `SPEC.md` — Code-derived system specification.
- `vendor/`, `build/`, and `writable/` — Generated or runtime directories; do not commit their contents.

## Repeated Tasks and How to Do Them

- For create or edit work, use a Bootstrap modal and preserve the module’s existing interaction and styling conventions.
- Follow `docs/FORM_MODAL_PATTERN.md`: choose `modal-md`, `modal-lg`, or `modal-xl` for the form; make the body scrollable; keep header and footer visible; use unique IDs; and support narrow screens.
- For dedicated create or edit routes, use the documented open-on-load behavior where it fits the existing flow.
- Example of a great result: a create/edit modal that matches the module’s current UI, retains its existing validation and save behavior, works on small screens, and has relevant tests run with results reported.

## Words and Style I Use

- I use the application’s module names, including CIMS, Waterworks, Public Market, HR System, and TDMS.
- Keep project guidance and change reports direct and readable.

## Never Do This

- Never commit passwords, API keys, `.env` values, or user-uploaded/runtime data.
- Never run migrations or other database-changing operations without approval.
- Never point tests at production data.
- Never merge HRMIS credentials into eLGU accounts or HR identities into CIMS citizens.
- Never remove files or data without approval.
- Never change unrelated files or reformat unrelated code.

## Open Questions

- Preferred tone and level of detail for Codex updates are not specified.
- No additional off-limits folders or actions have been identified beyond the boundaries above.
- Confirm whether approval for a code change also authorizes its relevant default tests, or whether each test run needs separate approval.

## How to Update This File

- When I correct Codex or share a lasting preference, propose the exact line to add or change at the end of the session and wait for my approval before saving.
- When I say “clean up your memory,” propose outdated lines to remove and show the complete revised file; keep it under 200 lines and wait for approval before saving.
- Keep this file under 200 lines and preserve its section order.

## WHAT WOULD MAKE YOU FORGET HOW I WORK?

- This guidance may become stale if the project moves or the module and documentation structure changes.
- It may become stale if create/edit workflows or the modal pattern changes.
- It may become stale if my approval, testing, or data-handling preferences change and this file is not updated.
