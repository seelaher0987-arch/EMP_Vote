# Emp Vote Score

## File structure
```
EMP-VOTE-SCORE/
├── api/
│   ├── get_reviews.PHP
│   └── submit_feedback.PHP
├── image/
│   ├── david.png
│   └── download.webp
├── Config.PHP
├── database.SQL
├── index.html
├── script.js
├── style.css
└── vote.php
```

## Setup (XAMPP)
1. Copy this whole folder into `htdocs/emp-vote-score/`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Import the schema: phpMyAdmin → Import → select `database.SQL`
   (or `mysql -u root -p < database.SQL` from a terminal).
4. Visit `http://localhost/emp-vote-score/index.html`.

> **Note on filenames:** this project mixes cases like `Config.PHP` and
> `get_reviews.PHP`. XAMPP on Windows/Mac won't care, but if you ever
> deploy to Linux, filesystems there are case-sensitive — keep every
> `require`/`fetch()` path matching the exact case shown above.

## Flow
1. **`index.html`** — scan a badge QR code or type an employee ID.
   This list is a UX shortcut only; it grants nothing by itself.
2. **`vote.php?id=...`** — looks the ID up in the `employees` table.
   Unknown IDs get a "not found" screen instead of silently falling
   back to employee 1.
3. Three views toggle inside `vote.php` via the `hidden-view` class
   (logic lives in `script.js`):
   - **View 1** — star rating
   - **View 2** — tags + free-text comment → `POST api/submit_feedback.PHP`
   - **View 3** — live dashboard ← `GET api/get_reviews.PHP`

## What was fixed from the earlier drafts
- `submit_feedback.PHP` no longer replaces a blank comment with
  `"Excellent work, highly recommended!"` — empty stays empty.
- `get_reviews.PHP` and `submit_feedback.PHP` both require a real,
  existing `employee_id` — no more silent fallback to `1`.
- `database.SQL` seeds all four demo employees (`1`, `101`, `102`,
  `103`) so every ID on the entrance page actually resolves.
- Tags are checked against an allow-list (`Friendly`, `Fast`,
  `Professional`, `Spotless`, `Helpful`) server-side before insert,
  and HTML-escaped client-side before being rendered into the feed.
- A session-based CSRF token is issued by `vote.php` and required on
  every vote submission.
- DB insert failures return a generic message to the client; the real
  MySQL error is logged server-side instead of being exposed.
- The Tailwind config stays inline in `vote.php` (it has to run before
  the Tailwind CDN script scans the page); everything else was pulled
  out into `style.css` and `script.js`.

## Employee IDs
| ID | Name             | Role                     |
|----|------------------|--------------------------|
| 1  | David            | Customer Service-Cotton  |
| 2  | Sarah Jenkins    | Technical Support        |
| 3  | Michael Chang    | Sales Representative     |
| 4  | Emily Rodriguez  | Operations Specialist    |
| 5  | James Wilson     | Marketing Coordinator    |
| 6  | Aaliyah Patel    | Human Resources          |

These match the auto-increment `id` column already live in phpMyAdmin —
`index.html`'s `validEmployeeIds` list and `database.SQL`'s seed data
were updated to line up with them.