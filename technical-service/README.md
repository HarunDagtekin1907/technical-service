# Technical Service System

Internet Programming II (MBP281) term project.

A small web app for a car service. Staff open a record when a customer drops off a car, technicians
move it step by step (diagnosis, repair, test...), add parts and labor, and the customer can check
the status and cost with a tracking code.

Built with PHP, HTML, CSS and JavaScript. No database, data is kept in JSON files.

## Features

- **CRUD for service records:** add (`new_service.php`), list + search (`index.php`), edit (`edit_service.php`), delete (`delete_service.php`, admin only)
- **CRUD for parts catalog** (`parts.php`, admin only)
- **Login with hashed passwords:** `password_hash()` when the user is created, `password_verify()` at login, PHP session for the logged in user, logout
- **Step by step process:** Received → Diagnosis → Waiting Approval → In Repair → Testing → Ready for Pickup → Delivered (rules are in `includes/workflow.php`). Every step needs a note, the date and user are saved in the history.
- **Parts and labor cost:** add/remove parts (stock goes down / back up), labor = hours x rate, total with tax
- **Search and filter:** serial no, phone, customer name, tracking code, status, date range, technician
- **Customer tracking page** (`track.php`): tracking code + last 4 digits of phone, no login
- **Printable service receipt** (`print.php`): job card with customer, vehicle, parts, labor, total and signature lines
- **Admin summary:** open records, cars delivered this month and this month's revenue
- **Sorting and pagination** on the list (10 records per page), days in service for every record
- **Dark / light theme**
- **Roles:** admin, technician, service staff. Pages and every form action are checked on the server.

## How to run (XAMPP)

1. Copy the `technical-service` folder into `C:\xampp\htdocs\`
2. Start **Apache** in the XAMPP Control Panel
3. Open **http://localhost/technical-service/**

If Apache runs on another port (for example 8080) use http://localhost:8080/technical-service/

Without XAMPP you can also use the PHP built-in server (PHP 8 needed):
```
cd technical-service
php -S localhost:8000 router.php
```
and open http://localhost:8000

## Test accounts

These are only for this project.

| Role | Name | Username | Password |
|---|---|---|---|
| Admin | Service Manager | admin | admin123 |
| Admin | Selin Aksoy | selin | 1234 |
| Technician | Ahmet Usta | technician | 1234 |
| Technician | Mehmet Usta | technician2 | 1234 |
| Technician | Hasan Kurt | hasan | 1234 |
| Technician | Burak Yıldırım | burak | 1234 |
| Technician | Oğuz Tan | oguz | 1234 |
| Technician | Serkan Avcı | serkan | 1234 |
| Technician | Kemal Şen | kemal | 1234 (disabled account, login is blocked) |
| Service Staff | Elif Demir | staff | 1234 |
| Service Staff | Zeynep Aydın | zeynep | 1234 |
| Service Staff | Merve Koç | merve | 1234 |
| Service Staff | Can Erdem | can | 1234 |

There are 17 sample service records in different steps (received, diagnosis, waiting approval, in repair, testing, ready, delivered, cancelled) assigned to different technicians.

Customer tracking example: code `TS-A7K3P9`, last 4 digits `4567`

## Where the data is

All data is in the `data/` folder:

- `data/services.json` - service records (with parts, labor and history)
- `data/users.json` - users, passwords are stored only as hash
- `data/parts.json` - parts catalog and stock
- `data/settings.json` - hourly rate and tax rate

The repo has synthetic sample data in these files. If the `data/` folder is deleted, it is created
again with the same sample data on the next page load.

`data/.htaccess` blocks direct access from the browser (for example http://localhost/technical-service/data/users.json gives 403).
Reading and writing is done only by PHP (`includes/db.php`). Files are locked while saving, and if a
JSON file is broken the app shows an error and does **not** save an empty list over it.

## localStorage

Saved in the browser and applied again when the page is opened:

- **Theme** (dark / light) - button in the top menu
- **Sort order** of the list - when the list is opened again it is sorted the same way
- **Show only starred** checkbox and the starred records on the list page
- **Saved filters** and the last search on the list page
- **Last tracking code** on the customer page

No password, hash or login info is saved in localStorage.

## Validation and messages

- Required fields and value checks are done in PHP (HTML checks are only extra).
  Examples: empty name, wrong phone format, negative km, price ≤ 0, quantity more than stock.
- Success and error messages are shown at the top of the page after every action.
- Empty list: "No service records yet", no search result: "No matching records found".
- If a record is not found nothing is changed and an error is shown.

## Known limitations

- There is no sign up page, users are added by the admin on the Users page.
- Delivered or cancelled records can not be edited anymore (only admin can delete them).
- Sample dates are relative to the time the data was first created.
