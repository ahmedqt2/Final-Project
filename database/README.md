# Starter database

Import `tastejourney.sql` through phpMyAdmin's Import tab. It creates
`tastejourney_starter` with countries, dishes and a foreign key between them.
It adds the same seven countries and seven dishes used by the React examples.
It also creates a users table for registered accounts. Reimport the SQL file after
updating to Step 5 to add that table; existing records are preserved. No sample
accounts are inserted, and backend/register.php hashes new passwords.
Step 9 adds restaurants linked to users and countries, with one restaurant per owner
and pending status by default. Reimport the SQL file to add this table without
removing existing records.
Step 10 adds offerings: a restaurant/dish relationship with price and optional
photo URL. A unique restaurant/dish key prevents duplicate entries. Reimport the
SQL file to add the table while preserving existing records.

Step 14 adds dish_ratings: one 1–5 star rating per user and dish. This does not
require a restaurant or offering. Reimport the SQL file to add this table while
preserving existing records.

Step 15 adds offering_ratings: one 1–5 star rating per user and restaurant dish
(offering). These are separate from general dish ratings. Reimport the SQL file
to add the table while preserving existing records.

Copy `backend/config.example.php` to `backend/config.php` and enter your local
MySQL settings. The real config file is ignored by Git. Start MySQL and run the
PHP server on port 8001. Opening it should show a successful connection message.

The finished project's `tastejourney_main` database is separate. This SQL does
not change or delete it. Reimporting preserves existing starter records.

React reads countries and dishes from this database through backend/countries.php
and backend/dishes.php. The temporary JavaScript example arrays are removed.
