# TasteJourney

TasteJourney helps travelers discover traditional dishes and find approved restaurants that serve them.

**Student:** Ahmed Daghfouse — 240408915  
**Project:** University web programming project  
**Interface language:** English

## Technologies

- React and Vite for the frontend.
- React Router for pages and URL parameters.
- Bootstrap and React Bootstrap for layouts, forms, cards, navigation and dialogs.
- Plain PHP and mysqli for the backend.
- MySQL/MariaDB for data, managed through phpMyAdmin.
- Leaflet, React Leaflet, world-atlas and topojson-client for the map.
- @smastrom/react-rating for star controls.

Node.js runs the frontend development tools. The application backend uses PHP.

## Features

### Travelers and visitors

- Explore Italy, Tunisia, Turkey, France, Mexico, Syria and Japan using a map or country buttons.
- Browse several dishes per country and open individual dish pages.
- Search country and dish names; the search is kept in the URL.
- Find approved restaurants serving a selected dish.
- Filter listings by city and sort by name, price or dish rating.
- Open restaurant locations in Google Maps.
- Register, log in and log out; PHP sessions preserve login between requests.
- Travelers can rate dishes generally, independently of restaurants.
- Travelers can separately rate a particular restaurant's version of a dish.
- Change an existing vote, with one vote per traveler and rated item.
- Save and remove dishes and restaurants on the Saved places page.

Browsing does not require login. Saving and rating require a traveler account.

### Restaurant owners

- Submit one restaurant with its country, city, address and Google Maps link.
- Wait for an administrator to approve the listing.
- Edit name, city, address and Maps link; saving returns it to pending review.
- The restaurant country stays fixed after submission.
- Add dishes from that country's catalog and update their prices and optional HTTPS photo URLs.
- Remove an offering after confirmation. Its offering ratings are deleted together with it.
- Removing an offering preserves the catalog dish, general dish ratings and other restaurants.

### Administrators

- Review restaurant submissions, including owner details and Google Maps links.
- Approve or reject restaurants. Google Maps verification is manual.
- Add catalog dishes with country, name and a short description/history.
- Upload one optional dish photo: JPEG, PNG or WebP, up to 2 MB.
- New dishes update React's shared catalog after a successful save.

### Design

The Original TasteJourney theme uses cream backgrounds, dark green headings and terracotta buttons. Bootstrap supplies most styling; src/style.css contains the custom theme. The homepage includes a food-photo hero, search, map and destination cards. The navigation collapses on small screens, buttons wrap and cards adapt to available space.

## Requirements

- Node.js compatible with Vite 7 (20.19+ or 22.12+; a supported newer version is also suitable).
- PHP 8.2+ with mysqli, mbstring and fileinfo enabled.
- MySQL or MariaDB running locally.
- XAMPP is used on the development computer.

The PHP command in package.json currently uses D:/xampp/php/php.exe. Change that path if PHP is installed elsewhere.

## First-time setup

1. Open a terminal in this project folder and install packages:

   ```powershell
   npm.cmd install
   ```

2. Start MySQL in XAMPP. Start Apache too if using XAMPP's phpMyAdmin page.
3. Import database/tastejourney.sql in phpMyAdmin. It creates tastejourney_starter and the initial countries/dishes.
4. Copy backend/config.example.php to backend/config.php and enter your local database settings. Keep the real config out of Git.
5. For an existing database created before dish uploads, run:

   ```powershell
   & 'D:/xampp/php/php.exe' backend/migrate-dish-photos.php
   ```

6. Import database/initial-dish-photos.sql to fill the initial dish photo paths when necessary. See database/README.md for migration details.
7. Put static dish photos in public/img so they are served as /img/filename and included in builds. Source copies may be kept in img, but the root img folder alone is not copied into the production build.

No default login credentials are supplied. Register accounts through the website.

## Run locally

Use two terminals in this same project folder.

**Terminal 1 — PHP:**

```powershell
npm.cmd run dev:php
```

**Terminal 2 — React:**

```powershell
npm.cmd run dev
```

Open http://127.0.0.1:5176/. Keep both terminals open; Ctrl+C stops a server.

PHP uses port 8001. Vite uses port 5176 and forwards /api requests to PHP. Stop any reference-project servers using those same ports before starting this copy.

backend/serve.php creates storage/upload-tmp and configures PHP with a 2 MB upload limit and a 3 MB total request limit. This avoids the previous XAMPP temporary-folder warning during uploads.

## Create an administrator

Register the intended account, then run locally:

```powershell
& 'D:/xampp/php/php.exe' backend/make-admin.php your-email@example.com
```

Replace the email with the registered email. Log in again or refresh to reload the account role. The password stays the one chosen during registration. The helper cannot promote users through HTTP.

## Images and persistence

Initial dish photos are referenced through dishes.image. The homepage reads dish.image rather than maintaining a separate foodPhotos lookup. The hero uses /img/NeapolitanPizza.webp.

| Dish | Static photo path |
|---|---|
| Neapolitan Pizza | /img/NeapolitanPizza.webp |
| Couscous | /img/couscous.jpg |
| Doner Kebab | /img/doner-kebab.jpg |
| Croissant | /img/croissant.jpg |
| Tacos al Pastor | /img/tacos-al-pastor.jpg |
| Kibbeh | /img/kibbeh.webp |
| Sushi | /img/susi.jpg |

Admin uploads are stored in backend/uploads/dishes with generated filenames. MySQL stores their paths, not image bytes. Restaurant offering photos are separate optional HTTPS URLs.

Preserve backend/uploads when moving the project. A database export alone does not include uploaded photos. Sessions are stored under storage/sessions. Uploads, sessions and the local config are ignored by Git.

## Code structure

```text
src/App.jsx                   Shared catalog/user state, navigation and routes
src/main.jsx                  React entry point and stylesheet imports
src/style.css                 Small custom theme
src/pages/                    Home, country, dish, account, search, saved, owner and admin pages
src/WorldMap.jsx              Country boundaries and map navigation
src/RestaurantDishes.jsx      Owner management of their offerings
src/DishRestaurants.jsx       Public restaurant listings for one dish
src/AdminDishForm.jsx         Admin dish creation and photo upload form
src/DishRating.jsx            General dish ratings
src/OfferingRating.jsx        Restaurant-specific dish ratings
src/SaveDishButton.jsx         Save/unsave one dish
src/SaveRestaurantButton.jsx   Save/unsave one restaurant
src/SavedRestaurants.jsx       Saved restaurant section
backend/                      PHP endpoints and local helpers
database/                     Schema, seed data and initial photo updates
public/img/                   Static photos served by Vite
backend/uploads/dishes/        Uploaded catalog photos
storage/                      Local sessions and upload temporary files
```

public/img and upload/storage directories must exist where needed; uploaded files are not bundled into the React build.

## Request flow

React fetch → /api endpoint → Vite development proxy → PHP → mysqli/MySQL → JSON → React state → rendered page.

PHP derives permissions and ownership from the session. Catalog data is shared through App props. Individual page states are local; database changes are read when the relevant page loads again.

## Build and review

```powershell
npm.cmd run build
npm.cmd run preview
```

The build creates dist. Keep PHP running when reviewing API-dependent pages. This is a local preview, not a complete production hosting configuration. Production hosting must route /api to PHP, serve uploaded images and provide a fallback to index.html for React routes.

A map-library bundle-size advisory may appear while the build still succeeds.

This copy does not currently include the reference project's tests folder or an npm test command. Previous reference checks do not replace testing this submitted copy. Before submission, check visitor browsing, registration/login/logout, traveler saves/ratings, owner submission/editing/dish removal, admin approval and dish uploads.

## Current work

Update the project documentation to cover the current features, PHP/MySQL setup, photo handling and local run commands.

Recent changes added administrator dish creation, optional photo uploads, the dish image migration and user-supplied photos. The Original TasteJourney theme and responsive layouts are implemented.

## Next task

Test the complete workflows in this project copy: traveler registration, login, saved items and ratings; restaurant submission, editing and dish management; administrator approval and catalog photo uploads. Fix any problems found and update the setup instructions with the results.

Git commits are made manually by the student after reviewing and understanding each change.

## Troubleshooting

- **Port already in use:** stop the other project's server on 5176 or 8001; do not confuse the reference preview with this copy.
- **Missing map imports:** run npm.cmd install in this folder after copying package.json/package-lock.json.
- **Theme missing or map has no height:** ensure src/main.jsx imports ./style.css after the library styles.
- **Missing static images:** verify the database path and matching file under public/img, including exact spelling and extension.
- **Missing uploaded images:** restore the corresponding files under backend/uploads/dishes.
- **Unknown image column:** run backend/migrate-dish-photos.php against the configured starter database.
- **Database errors:** start MySQL and check backend/config.php and the imported tables.
- **Upload error:** use a real JPEG/PNG/WebP up to 2 MB and start PHP through npm.cmd run dev:php.

Do not commit node_modules, dist, local credentials or sessions. Back up the database and uploaded images separately.

## Homepage background refresh

The homepage now uses a softly blurred real pizza photo with a peach overlay, a sage-green country/map section and a peach destination-card section. Styling is in src/style.css; HomePage.jsx supplies the two section classes. Photos remain database-driven and Bootstrap handles responsive layouts.
