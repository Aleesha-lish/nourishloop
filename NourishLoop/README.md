# NourishLoop

NourishLoop is a local food-waste redistribution platform. People and shops with spare food
can list it on the site, and local charities (food banks, pantries, community kitchens) can
request and collect that food instead of it being thrown away. The site also has a small
wellness tracker for users, a rewards points system, and a funding page where supporters can
pledge help without food.

This project was built for the SWE6011 module as a PHP / MySQL web application that runs
locally on XAMPP.

## Main Features

- **Food listings** - donors post spare food with type, quantity, pickup time and location
- **Requests** - charities request the food they need, donors confirm, and food is marked collected
- **Wellness tracker** - users log daily mood and habits, and the site shows simple progress
- **Rewards points** - users earn points for donations and redeem small rewards
- **Funding campaigns** - supporters pledge money or time to campaigns (pledges only, no real payments)
- **Impact page** - shows meals saved, food diverted and other totals for the community
- **Reviews** - users leave reviews on completed donations
- **Admin panel** - approve users, manage listings and campaigns, view reports
- **Role-based access** - donor, charity and admin accounts see different pages

## Technologies Used

- PHP 8 (plain PHP pages, no framework)
- MySQL (database name: `nourishloop`)
- HTML, CSS and a little JavaScript
- XAMPP (Apache + MySQL) for the local server
- PDO for database queries

## How to Run the Project (XAMPP)

1. Copy the whole project folder into `C:\xampp\htdocs\` (for example `C:\xampp\htdocs\nourishloop`).
2. Start the XAMPP Control Panel and turn on **Apache** and **MySQL**.
3. Open the browser and go to:
   `http://localhost/nourishloop/setup.php`
4. Click the setup button. This creates the `nourishloop` database, runs the tables
   (schema.sql) and fills the demo data (seed.sql).
5. After setup finishes, go to the home page:
   `http://localhost/nourishloop/index.php`
   and log in with one of the demo accounts below.

The database connection settings are kept in `config.php`
(host `127.0.0.1`, user `root`, empty password, which is the XAMPP default).

## Demo Accounts

Password for all demo accounts: `NourishLoop123!`

| Account | Email | Role |
|---|---|---|
| Admin | admin@nourishloop.local | admin |
| Zack Turner | donor@nourishloop.local | donor |
| Priya Shah | charity@nourishloop.local | charity |
| Marcus Reed | pantry@nourishloop.local | charity |
| Leah Brooks | pending@nourishloop.local | charity (pending approval) |

## Project Structure

```
nourishloop/
  index.php          home page
  listings.php       available food listings
  donate.php         donate / list spare food
  requests.php       charity requests
  wellness.php       wellness tracker
  rewards.php        rewards points
  support.php        funding campaigns
  impact.php         impact totals
  reports.php        admin reports
  admin.php          admin panel
  login.php / register.php / logout.php
  setup.php          one-time installer
  config.php         database connection settings
  database/          schema.sql and seed data
  includes/          shared header, footer and helper functions
  assets/            css, images and js files
```

## Notes

- The funding page records pledges only. No real card payments are processed in this project.
- Change the database user and password in `config.php` before using the code on a public server.
