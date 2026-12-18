# TasteJourney database

Import tastejourney.sql using phpMyAdmin. It creates tastejourney_starter, its tables, seven countries and initial dishes. The separate tastejourney_main database is not changed.

## Tables and relationships

| Table | Purpose |
|---|---|
| users | Registered accounts, hashed passwords and traveler/owner/admin roles |
| countries | Supported destinations |
| dishes | Catalog dishes linked to countries, including optional image paths |
| restaurants | One restaurant per owner, linked to a country, with review status |
| offerings | Dishes served by a restaurant, with price and optional photo URL |
| dish_ratings | One general dish rating per user/dish |
| offering_ratings | One restaurant-dish rating per user/offering |
| saved_dishes | Saved user/dish pairs |
| saved_restaurants | Saved user/restaurant pairs |

Foreign keys connect these tables. Unique keys prevent duplicate offerings, votes and saves. Removing an offering first removes its offering ratings within a transaction; the catalog dish remains.

## Existing installations

CREATE TABLE IF NOT EXISTS preserves existing tables; it does not add new columns to them. To add dishes.image to an older installation, run from the project root:

```powershell
& 'D:/xampp/php/php.exe' backend/migrate-dish-photos.php
```

The helper checks whether the column already exists and preserves existing records. It is CLI-only and restricted to the configured tastejourney_starter database.

After the image column exists, import initial-dish-photos.sql to fill initial photo paths or replace earlier demo paths. It preserves separately uploaded/custom photo paths. Reimporting seed IDs preserves existing names and descriptions; it does not reset a dish the administrator changed.

## Configuration and files

Copy backend/config.example.php to backend/config.php and configure MySQL locally. Keep the real config out of Git. PHP uses mysqli; phpMyAdmin is a database management interface, not the connection layer used by React.

Static /img/ paths need matching files in public/img. Uploaded /api/uploads/dishes/ paths need matching files in backend/uploads/dishes. The database contains paths only, so export the database and back up uploaded files together.

No demo passwords or administrator account are inserted by the schema. Register an account normally, then use backend/make-admin.php locally to assign the administrator role.
