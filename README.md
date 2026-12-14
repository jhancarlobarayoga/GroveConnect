# GroveConnect

**A Centralized Web-Based Community Communication and Concern Management System for Garden Grove Village**

GroveConnect is a PHP and MySQL web application for homeowners and village administrators. It provides homeowner account registration and verification, complaint submission and tracking, official HOA responses, community announcements, comment moderation, user-role management, and system activity logs.

The interface is intentionally kept simple for a third-year Computer Science student project. It uses a plain page header, a horizontal row of role-based links, basic forms, ordinary tables, and simple dashboard reports. Dashboard values come from MySQL and are not hardcoded.

The dashboard pages follow `docs/dashboard-concept-reference.png` and use the requested palette: Pastel Yellow `#F8E495` for GroveConnect branding, Light Mint Green `#F0FCF5` for the page and form-section backgrounds, and Dark Turquoise `#009782` for navigation, headers, highlights, and complaint totals. Supporting green, aqua, and navy shades are used only to distinguish chart categories. The other application pages keep the existing simple navigation, forms, and tables. See `docs/ORIGINAL_DASHBOARD_THEME_RESTORED.md`.

## 1. Development environment

This project is designed for local development using:

- XAMPP (Apache, PHP 8.1 or later, and MySQL/MariaDB)
- Sublime Text
- phpMyAdmin
- HTML, CSS, and vanilla JavaScript
- Native PHP with PDO for database access

No Node.js, React, Express, PostgreSQL, Composer, or PHP framework is required.

## 2. Main user roles

### Homeowner

- Register using full name, email, password, phase, block, and lot.
- Wait for System Administrator verification before accessing homeowner features.
- View and update personal details, including name, email, phase, block, and lot.
- Submit a complaint with category, location, description, and 1–5 evidence images.
- View and track own complaint status.
- Browse community complaints submitted by other residents, search/filter the list, open details, and join the complaint discussion. Resident email addresses and household account details are not shown on the community board.
- Edit or delete own complaints only while their status is `Unread`.
- Read official HOA replies and post complaint comments.
- View published announcements and post comments. A red dot appears beside Announcements when new published notices have not yet been viewed.

### HOA Administrator

- View all submitted complaints.
- Update complaint statuses: `Unread`, `Read`, `Ongoing`, and `Resolved`.
- Post clearly identified official replies.
- Upload resolution evidence images.
- Hide or restore inappropriate homeowner comments.
- Create, edit, publish, save as draft, and delete announcements.
- Read published announcements and join the community comment discussion as an HOA Administrator.
- Hide or restore announcement comments.
- Update personal name and email from My Profile.

### System Administrator

- Review and approve or reject pending homeowner registrations.
- Assign or revoke HOA Administrator privileges for eligible verified homeowners.
- Suspend, restore, or delete eligible accounts.
- View system activity logs.
- Manage basic system settings, including registration availability, community name, and maximum image upload size.
- Update personal name and email from My Profile.

## 3. Database

The SQL installer creates the eight project tables:

1. `users`
2. `complaints`
3. `complaint_images`
4. `complaint_comments`
5. `announcements`
6. `announcement_comments`
7. `system_logs`
8. `system_settings`

The script uses `CREATE TABLE IF NOT EXISTS` and does not drop existing tables. It creates the `groveconnect` database and inserts default settings if they are missing. The `users.announcements_last_seen_at` field supports homeowner announcement notification dots. The `max_upload_mb` setting controls the server-side image size limit (2, 5, or 10 MB).

## 4. Install using XAMPP

### Step 1 — Copy the project

Copy the complete `GroveConnect` folder into XAMPP's web root. The usual Windows path is:

```text
C:\xampp\htdocs\GroveConnect\
```

Keep the folder name `GroveConnect` because the current application links use `/GroveConnect/`.

### Step 2 — Start XAMPP services

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### Step 3 — Import the database

1. Open `http://localhost/phpmyadmin/`.
2. Select the **Import** tab.
3. Choose `database/groveconnect.sql` from this project folder.
4. Click **Import** / **Go**.
5. Confirm that the `groveconnect` database and eight tables are visible.

For a fresh installation, the main SQL file already creates the announcement read-marker field and default image upload setting. If you are upgrading an older existing database, run `database/upgrade_notifications.sql` and `database/upgrade_settings.sql` once each. These scripts are provided for existing installations; do not drop or recreate a database that already contains project data.

### Step 4 — Check the database connection

Open:

```text
config/database.php
```

The default local XAMPP values are:

```php
$host = '127.0.0.1';
$name = 'groveconnect';
$user = 'root';
$pass = '';
```

If your local MySQL root account has a password or uses a different port, update the connection settings. The application uses PDO MySQL, so make sure the `pdo_mysql`, `fileinfo`, and `mbstring` PHP extensions are enabled in the PHP installation used by Apache. XAMPP normally includes these extensions; check the Apache PHP configuration if a module is unavailable.

### Step 5 — Check PHP upload limits

The project accepts JPG, PNG, and WEBP images. The System Administrator can set the server-side file size limit to 2, 5, or 10 MB. For complaint submissions, the browser may upload up to five images at once. Set Apache's PHP upload limits high enough for the selected application setting. In the XAMPP `php.ini` used by Apache, check settings such as:

```ini
file_uploads=On
upload_max_filesize=10M
post_max_size=55M
max_file_uploads=20
```

Restart Apache after changing `php.ini`. Ensure the `uploads/complaints` and `uploads/resolutions` folders are writable by Apache.

### Step 6 — Create the first System Administrator

Open:

```text
http://localhost/GroveConnect/index.php?page=setup
```

Enter the administrator name, email, and a password of at least 12 characters. This setup route is available only when no System Administrator exists. After creating the first administrator, remove or permanently disable the setup route before exposing the application beyond a trusted local development environment.

### Step 7 — Log in

Open:

```text
http://localhost/GroveConnect/
```

First, register a homeowner through the public **Register** page. The application automatically saves the new account with Pending status. Log in using the System Administrator account, open **User Management**, review the submitted household details, and approve the registration. A verified homeowner can then be assigned the HOA Administrator role if needed.

### Step 8 — Test the application

Use separate fictional accounts for each role. Test the complete complaint workflow:

1. Register a homeowner.
2. Approve the homeowner as System Administrator.
3. Log in as that homeowner and submit a complaint with at least one image.
4. Log in as HOA Administrator and update its status.
5. Add an official reply and upload resolution proof.
6. Log back in as the homeowner and confirm the updates.
7. Publish an announcement as HOA Administrator and comment on it as homeowner.

## 5. Open the application

- Application: `http://localhost/GroveConnect/`
- Login: `http://localhost/GroveConnect/index.php?page=login`
- Registration: `http://localhost/GroveConnect/index.php?page=register`
- phpMyAdmin: `http://localhost/phpmyadmin/`

## 6. Application structure

```text
GroveConnect/
├── config/
│   ├── bootstrap.php
│   ├── database.php
│   └── .htaccess
├── includes/
│   ├── functions.php
│   └── .htaccess
├── assets/
│   ├── css/style.css
│   └── js/
│       ├── app.js
│       └── dashboard.js
├── uploads/
│   ├── complaints/
│   ├── resolutions/
│   └── .htaccess
├── database/
│   ├── groveconnect.sql
│   ├── upgrade_notifications.sql
│   ├── upgrade_settings.sql
│   └── .htaccess
├── docs/
│   ├── dashboard-concept-reference.png
│   ├── FINAL_EXAM_APP_DEV_CHECKLIST.md
│   └── CLIENT_SERVER_FLOW.md
├── index.php
├── .htaccess
├── .gitignore
└── README.md
```

The current student-friendly build keeps the application's page routing and POST handlers in `index.php`; shared functions, configuration, styles, and scripts are separated into their own files. The URL `?page=...` selects the screen. This is intentionally straightforward to run and edit in Sublime Text.

## 7. Interface and ease of use

- Plain header and role-specific horizontal text navigation.
- Basic forms, tables, and simple page sections.
- No theme switch, contrast control, or text-zoom controls.
- Layout adjusts for smaller screens.
- Form labels and keyboard focus are kept visible.
- Confirmation prompts are used for destructive actions.
- Status labels use the SRS values: Unread, Read, Ongoing, and Resolved.
- Dashboard reports use basic charts and weekly time-series charts.

## 8. Security and development notes

- Passwords are stored using PHP password hashing.
- Database operations use PDO prepared statements.
- State-changing forms include CSRF tokens.
- Protected pages re-check the current account and role in the database.
- Complaint editing and deletion are restricted to the author while status is `Unread`.
- File uploads are limited by file type and size and use generated filenames.
- PHP execution is blocked in the uploads folder.
- Config, include, and SQL folders have Apache access restrictions in `.htaccess` files.

This is a classroom/local development project, not a production-hosted service. Before public deployment, have the application reviewed for production security, configure HTTPS and secure session settings, establish backups, restrict database privileges, review upload storage and privacy controls, and remove the initial setup route. Do not use actual resident information in demonstration records.

## 9. Dashboard data

The System Administrator dashboard includes the four complaint summary values required by the Tableau guide: Total Complaints, Resolved, Ongoing, and Unread. It also displays these seven visualizations:

1. Distribution of complaints by status.
2. Number of complaints per category.
3. Weekly trend of submitted complaints.
4. Number of comments per complaint.
5. Announcement interactions (counted using visible announcement comments).
6. System activities by action type.
7. Weekly system activity trend.

The HOA dashboard displays the complaint-related charts and community interaction charts. System activity charts remain on the System Administrator dashboard. All charts use MySQL records. When a table has no records, the chart displays an empty-state message or zero values instead of sample figures.

The two weekly charts use the most recent 12 calendar weeks. Weeks begin on Monday. The category chart includes the five complaint categories from the SRS, even when a category currently has no complaints.

## 10. Final exam evidence

See `docs/FINAL_EXAM_APP_DEV_CHECKLIST.md` for the required homepage and module screenshots, client/server evidence, and GitHub checklist. See `docs/CLIENT_SERVER_FLOW.md` for the recommended Complaint Submission demonstration.



## Current interface approach

The pages use standard Arial text, a light gray page background, white sections, thin borders, and one teal button/link color. Navigation is plain text. The system does not provide theme, contrast, or text-size controls. Login and registration pages show only their required forms. The dashboards show the complaint summary and the relevant charts without long introductory explanations.

JavaScript is used only for mobile navigation, basic confirmation prompts, image previews, preventing repeated form submissions, and drawing the weekly and comparison charts from PHP data.

## 9. Latest layout revision

The current layout revision changes the page structure, not only colors and font sizes. The previous sidebar/app-shell layout has been replaced by a basic page header and horizontal navigation. Dashboard summary cards are now ordinary HTML tables, report areas are simple sections, and announcement and complaint content is displayed in plain lists and tables. The PHP POST action handlers, PDO queries, user sessions, form names, form methods, and database schema were retained. See `docs/COMPLETE_LAYOUT_REDESIGN.md` for the changes in this revision.


## 8. Project reference documents

- `docs/dashboard-concept-reference.png` — original dashboard visual reference.
- `docs/UI_DASHBOARD_RECOMMENDATIONS.md` — requested palette, dashboard arrangement, chart sources, and data checks.
- `docs/ERROR_TROUBLESHOOTING.md` — common local XAMPP, PHP, PDO, MySQL, and upload troubleshooting steps.
- `docs/AI_ASSISTANCE_AND_APP_DEV_GUIDE.md` — suggested explanation of the group's development process and responsible AI assistance.
- `docs/FINAL_EXAM_APP_DEV_CHECKLIST.md` — App Dev screenshot and submission checklist.
- `docs/CLIENT_SERVER_FLOW.md` — complaint submission client/server workflow.
- `docs/WEEKLY_TRENDS_AND_TEXT_COLOR_FIX.md` — explains the weekly dashboard aggregation and the targeted CSS text-color correction.

The palette is Pastel Yellow `#F8E495`, Light Mint Green `#F0FCF5`, and Dark Turquoise `#009782`. Dashboard reports are calculated from MySQL records; check `docs/UI_DASHBOARD_RECOMMENDATIONS.md` before collecting final screenshots.

## PHP files and routing

The application uses `index.php` as its main entry point. Page views and POST actions are selected through its routing logic, so individual page screens are not separate PHP files in this version. The application also requires `config/bootstrap.php`, `config/database.php`, and `includes/functions.php`. Keep these support files and folders when copying the project into XAMPP. See `docs/PHP_FILE_STRUCTURE.md` for details.

## 10. Optional sample community records

For classroom demonstrations, the project includes `database/sample_community_data.sql`. It adds fictional sample announcements, complaints, complaint comments (including distinguishable official HOA replies), and announcement comments. Sample titles are marked `[SAMPLE]` so they are not confused with real community information.

Before importing the sample data, create at least one verified Homeowner account and one authorized HOA Administrator account through the application. The script uses those existing accounts for the sample records. It does not create user accounts, change roles, or modify the database schema. It can be imported again without duplicating the sample announcement titles or exact sample comments.

In phpMyAdmin, select the `groveconnect` database, open **Import**, choose `database/sample_community_data.sql`, and run it. Review `docs/SAMPLE_COMMUNITY_CONTENT.md` for the sample content list and notes. The sample script does not create fake image paths; upload test photographs through the application so image previews do not point to missing files.

## Homeowner dashboard complaint summary

The Homeowner dashboard labels its first KPI as **My Complaints**. The value and all four status counts are calculated only from complaint records belonging to the currently logged-in homeowner (`complaints.user_id = the authenticated session user_id`). The HOA Administrator and System Administrator dashboards continue to use the community-wide **Total Complaints** summary. No database schema changes are required.


## Weekly dashboard charts

The complaint and system activity time-series charts each display the latest 12 weeks that contain data in their respective tables. The period is anchored to the newest `created_at` record in that table, not the computer's current date. This allows older existing records to appear instead of being excluded just because they are more than 12 weeks old. Weeks begin on Monday. If a table has no records, its chart displays a no-records message.

## Complaint Image Links (Important)

Complaint evidence and HOA resolution photographs are stored in the local `uploads/complaints/` and `uploads/resolutions/` folders. The database stores only their relative paths.

The application now builds image URLs from the current location of `index.php`, rather than assuming the project folder is always named `GroveConnect`. This helps prevent image links from returning `Not Found` when the project is installed in a differently named folder under `htdocs`.

When updating an existing installation, **do not delete or replace the existing `uploads/` folder**. Before extracting a new project ZIP, back up `uploads/complaints/` and `uploads/resolutions/`, then copy those folders into the updated project. Uploaded photographs are intentionally not included in the source ZIP because they belong to the local installation and may contain private community information.

If an image still shows as missing, check that its file exists inside the matching upload folder and that the `image_path` value in `complaint_images` matches the relative path, for example `uploads/complaints/example.jpg`.
