# Student Portal Web Application — Backend PHP Capstone

## Project contents
- `index.php` — complete application: landing page, student form, dashboard, filters, student profile, and admission-status update.
- `database.sql` — MySQL schema equivalent for environments that require MySQL.
- `README.md` — setup and usage instructions.
- `TESTING_REPORT.md` — requirements checklist and honest testing status.
- `uploads/` — uploaded student profile images are stored here at runtime.
- `data/` — SQLite database is created here automatically at runtime.

## Requirements
- PHP 8.0 or newer
- PDO_SQLite extension enabled
- Fileinfo extension enabled
- Web server (XAMPP Apache, WAMP, Laragon, or PHP built-in server)
- Write permission for this project folder

## Run with XAMPP
1. Copy the complete `student_portal_submission` folder into your XAMPP `htdocs` directory.
2. Start Apache in the XAMPP Control Panel.
3. Open `http://localhost/student_portal_submission/` in a browser.
4. The application automatically creates `data/student_portal.sqlite` and the `students` table.
5. Register a test student using a JPG, PNG, or WEBP image (maximum 3 MB).
6. Open Dashboard, test the filters, open the student's View page, and change the admission checkbox.

## Run with PHP's built-in server
From this folder, run:
```bash
php -S localhost:8000
```
Then visit `http://localhost:8000`.

## Database
The delivered application uses SQLite so the database and table are created automatically without manual setup. `database.sql` is supplied as a MySQL schema reference if your lecturer specifically requires MySQL. The PHP application as delivered is configured for SQLite; do not import the MySQL script and expect this SQLite-configured version to use it.

## Important note about state/LGA JSON
The supplied project brief links to a Google Drive JSON file. That file was not available in the project workspace during preparation. State of origin uses a built-in list of Nigerian states and local government is a text field. If the lecturer requires dependent state-to-LGA dropdowns driven by the exact JSON, add the provided JSON and integrate it before final submission.

## Security and validation included
- Prepared SQL statements
- HTML output escaping
- CSRF token checks on POST actions
- Email validation and unique email constraint
- JAMB score validation (0–400)
- Date-of-birth validation
- Image MIME type and size checks
- Randomized image filenames

## Submission
Submit the whole folder, not just `index.php`, so the documentation and supporting files remain together. No ZIP is required unless your lecturer requests one.
