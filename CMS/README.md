# CAMPUSOS

CAMPUSOS is an institutional ERP prototype for Riphah International College, Nankana Sahib Campus.

## XAMPP setup

1. Place this project in `C:\xampp\htdocs\CMS`.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Import `database/campusos.sql`.
5. Import `database/campusos_extended.sql`.
6. Open `http://localhost/CMS`.

## Demo login

- Email: `admin@campusos.local`
- Password: `Admin@123`

## Role demo accounts

After importing `database/campusos_demo_roles.sql`, use:

- Teacher: `teacher@campusos.local`
- Accountant: `accountant@campusos.local`
- Parent: `parent@campusos.local`
- Student: `student@campusos.local`

All role demo accounts use password `Admin@123`.

## Database configuration

The default connection is `127.0.0.1:3306`, database `campusos_db`, username `root`, and an empty password.
For a custom setup, configure environment variables: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`.

## Implemented modules

The application includes working workflows for students, admissions, classes, teachers, staff, attendance,
examinations, results, digital diary, fees, challans, receipts, expenses, timetable, messages,
announcements, parent/student portals, analytics, activity logs, settings, website CMS and a
database-backed administrative assistant.

WhatsApp and SMS integrations provide development previews until valid provider credentials are configured.

## Final operational areas

- Financial ledger, expenses, fee payments, receipts, challans and advance balances
- Subject, class, teacher, staff, attendance, examination and timetable management
- Employee loans and leave requests
- Global campus search
- Role and permission management
- Academic year configuration
- Database-backed analytics and activity auditing
- Website CMS with canonical metadata, sitemap and robots directives
- Responsive ERP interface with accessible focus states and transition feedback
- Separate role dashboards and navigation for super/campus administrators, teachers, accountants, parents and students
- Student accounts can be linked to student records; parent accounts can be linked to guardian records
- Teacher accounts can be linked to teacher records and restricted to assigned classes and subjects

## Brand note

The interface uses colors sampled from the supplied college logo. This project is an independent prototype and does not imply official authorization or affiliation.
