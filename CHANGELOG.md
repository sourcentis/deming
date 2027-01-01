# Changelog

All notable changes to Deming are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Controls: the control page shows a thumbnail of the images given as evidence,
  and an icon matching the type of the other documents, with their size and
  date. A click on an image or a PDF opens it in a preview window, with buttons
  to go to the previous or next document and to download it. The make and edit
  pages also show the thumbnails of the images already sent. Only PNG, JPEG,
  GIF, WebP and PDF files are shown, and their type is read from the content of
  the file; SVG images are still downloaded.
- Controls: on the control page, a red badge marks an evidence whose file is
  missing from the document storage or no longer matches the hash recorded
  when it was sent.
- Monitoring: in the contributor analysis, user and group names link to their
  page (administrators get every link, other users only their own page).
- AI settings: a notice explains how to get an access key or use your own AI
  engine.
- Security: a `Content-Security-Policy` header is sent on every page (inline
  scripts allowed by a per-request nonce, no inline event handler, no framing by
  another site). New installations enforce it (`CSP_REPORT_ONLY=false` in
  `.env.example`). When updating, the policy is only reported while
  `CSP_REPORT_ONLY` is missing from the `.env` file: check the browser console,
  then add `CSP_REPORT_ONLY=false` to enforce it.
- Risks: the risk page shows the calculation formula of the active scoring
  configuration under the score.
- AI settings: the "Load the models" button replaces the model field with a
  drop-down list of the available models; "Other model…" shows the field again
  to type a name by hand.
- Risks: a free category classifies each risk according to the organisation's
  own taxonomy. The create and edit pages propose the categories already
  assigned to other risks and accept a new one. The risk list can be filtered
  by category and shows it in a column hidden by default; the risk page links
  to the risks of the same category. The category is included in the export,
  the API and the data sent to the AI analysis.
- Controls: the `deming:schedule-controls` command spreads the planned dates of
  the controls to do evenly over the next 12 months. Each control moves by at
  most half its periodicity, never to a weekend, in the order of the domains
  and clauses (domains interleaved by default, or one after the other with
  `--order=sequential`), and can be limited with `--domain=` and `--scope=`.
  `--extra-days=` lets the controls move further, by the given number of days.
  Late, weekly and one-time controls, and those planned after the 12 months,
  are listed without being moved. The command only shows the new dates unless
  `--force` is given; the changes are then saved in a single transaction and
  logged under user 1.
- Logs: adding and deleting the evidence of a control is recorded, with the user,
  the file name and its hash, including when the control itself is deleted.

### Changed

- The Markdown editor toolbar uses Bootstrap Icons instead of Font Awesome,
  which was downloaded from a CDN.
- The `AI_ACTIVATED` parameter of the `.env` file is removed: the AI tab of the
  settings is always shown. AI remains disabled until an administrator enables
  it in the settings.
- AI agent: auditees can no longer run an analysis nor see the saved
  analyses, like auditors.
- Search: the controls found are sorted by title, clause and plan date instead
  of newest first; the scope is shown between dashes only when it is filled.
- Controls and actions: the scope is shown in the same column on every page
  (show, plan, make, create, edit, close) and its value takes two columns
  instead of one, so a long scope is no longer cut.
- Actions: the due date and close date fields are wider on the create, edit
  and close pages, so the whole date is visible.

### Fixed

- Security: the password reset routes (`/password/*`) are closed. Their pages had
  not worked since 2022, but the requests were still accepted. An administrator
  sets a new password from the user page.
- Security: should these routes be opened again, the password reset link is built
  from `APP_URL` and no longer from the `Host` header of the request, which let an
  attacker receive the reset token. No link is sent while `APP_URL` is empty.
- Security: likewise, a password reset no longer opens a session, is refused for
  a disabled account, and gives the same answer whether an account exists or not.
- Security: the API login refuses disabled accounts.
- Security: LDAP and SSO logins refuse a login or an email that differs from the
  local account by its accents (`víctim` could open the session of `victim` on
  MySQL and MariaDB).
- Security: `.env.example` no longer contains an `APP_KEY`. Docker installations
  whose `.env` file was copied from it, up to version 2026.12.14, all used the
  same public key, which allowed anyone to sign in to the API as an existing
  account with the API role and to create an administrator. A new key is
  generated on the first start, and the container refuses to start with the
  public key: see "APP_KEY is the publicly known key" in `DOCKER.md` to replace
  it. The mail and AI secrets must then be entered again. Reported by
  [musicurgy](https://github.com/musicurgy).
- API: the token returned by `/api/login` is accepted again; every request was
  refused with a 401 error since the migration to Passport 13.
- Controls: a user assigned to a control through a group can download its
  evidence, and delete it while the control is not realised, which were refused
  with a 403 error.
- Security: the evidence of a control is deleted with a `DELETE` request that
  carries the CSRF token, instead of a `GET` request that another site could
  trigger for a logged-in user.
- Markdown editor: the toolbar icons (bold, italic, lists...) are displayed
  again, with Bootstrap Icons, since Font Awesome is no longer loaded from a
  CDN (#782).
- Security: the model and observations of a control, the description of a
  group and the user name in the audit log are escaped, and Markdown fields no
  longer render raw HTML nor `javascript:` links.
- Accepting a control no longer changes its realisation date: the date entered
  when the control was made is kept, and the field is read-only on the
  validation form.
- Security: the hash of a user's password is no longer written to the audit log,
  where accounts with the User role could read it, nor returned by the users
  API. A migration removes the hashes already logged. After updating, change the
  passwords managed by Deming, starting with the administrators, then sign out
  all users (delete the files in `storage/framework/sessions/` with the default
  file driver): changing a password does not close the sessions already open.
  Reported by Abdurrahman Bilal
  ([lalss-dev](https://github.com/lalss-dev)), PT Akar Mitra Integritas.
- Security: the users API hashes the passwords it receives, which were stored as
  sent; a password that is already hashed is kept. The random password of the
  accounts created by SSO is hashed too. A migration hashes the passwords still
  stored in clear text: the accounts created through the API with such a
  password can then sign in with it.
- Security: adding and deleting the evidence of a control follow the rules of the
  page where it is made or validated. Auditors could add evidence to any control,
  assigned auditees to a completed one, and users could add and delete the
  evidence of a completed control. Only administrators can change it now.
  Reported by Abdurrahman Bilal ([lalss-dev](https://github.com/lalss-dev)),
  PT Akar Mitra Integritas.
- Actions: auditors can no longer close, reject or reopen an action plan, in line
  with their read-only access.
- Risks: the risk list, the risk page and the matrix follow the "Probability +
  Impact" and "max(Probability, Impact)" formulas. They used probability ×
  impact, so many risks looked more serious than they are. With the second
  formula, filtering the list by level no longer fails on SQLite (#803).
