# Starter database

Import `tastejourney.sql` through phpMyAdmin's Import tab. It creates
`tastejourney_starter` with countries, dishes and a foreign key between them.
It adds the same seven countries and seven dishes used by the React examples.

Copy `backend/config.example.php` to `backend/config.php` and enter your local
MySQL settings. The real config file is ignored by Git. Start MySQL and run the
PHP server on port 8001. Opening it should show a successful connection message.

The finished project's `tastejourney_main` database is separate. This SQL does
not change or delete it. Reimporting preserves existing starter records.

React still uses its example arrays. Loading this database into React is the
next stage.
