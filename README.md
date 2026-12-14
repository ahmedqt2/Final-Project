# TasteJourney

A food discovery website for travelers, being rebuilt step by step as a learning project.

**Student:** Ahmed Daghfouse - 240408915

## Current stage: Step 15 of the 25-step schedule — restaurant dish ratings

The project currently contains:

- A React project started with Vite.
- Bootstrap and React Bootstrap for the layout.
- A simple homepage with the project name and introduction.
- Seven country buttons that display a traditional dish when clicked.
- React state to remember the selected country and highlight its button.
- Separate home, country and dish pages using React Router.
- Back links and a not-found page for unknown addresses.
- A separate starter MySQL database with country and dish tables.
- A basic mysqli connection and a PHP connection check.
- A read-only PHP endpoint that returns countries from MySQL as JSON.

React loads countries and dishes from PHP and MySQL. Accounts and sessions work. Owners submit restaurants and add their dishes, prices and optional dish photo URLs. Admins review submissions. Dish pages list approved restaurants with city filtering and price sorting. Travelers can rate dishes independently of restaurants, and can separately rate a restaurant's version of a dish. Rating sorting, favorites and the world map come later.

## Start React

Open a terminal in this folder:

```powershell
npm.cmd install
npm.cmd run dev
```

Open http://127.0.0.1:5176/ and leave the terminal running. Press Ctrl+C to stop it. This starter uses a different port from the finished TasteJourney project.

## Try the PHP entry file

If PHP is available in your terminal:

```powershell
npm.cmd run dev:php
```

On Ahmed's computer, PHP can also be started with:

```powershell
& 'D:/xampp/php/php.exe' -S 127.0.0.1:8001 -t backend
```

First import database/tastejourney.sql using phpMyAdmin, copy backend/config.example.php to backend/config.php, and check the local MySQL settings. Start MySQL, then open http://127.0.0.1:8001/ to see the connection check. Do not commit backend/config.php.

## Files to understand first

```text
index.html          The HTML container for React
src/main.jsx        Starts React and loads Bootstrap
src/App.jsx         Defines the navbar and page routes
src/pages/          Home, country, dish and not-found components
backend/countries.php  Returns countries from MySQL as JSON
backend/dishes.php   Returns dishes from MySQL as JSON
backend/index.php   Checks the database connection
backend/db.php      Opens the mysqli connection
backend/config.example.php  Example local settings
database/tastejourney.sql   Creates and seeds the starter database
package.json        Dependencies and run commands
vite.config.js      React development server settings
```

## Development steps

- [x] Set up React, Bootstrap and a PHP entry file.
- [x] Add country buttons and practise React state.
- [x] Add separate country and dish pages with React Router.
- [x] Create database tables and a basic mysqli connection.
- [x] Read countries and dishes through PHP and display them in React.
- [ ] Add map selection using Leaflet.
- [ ] Add registration, login and PHP sessions.
- [ ] Add owner restaurant submissions and administrator approval.
- [ ] Add individual restaurant dish listings and photos.
- [ ] Add favorites, star ratings, filters and sorting.
- [ ] Test the complete flows and finish documentation.

Each commit should describe an actual change completed at that stage. Add a short note about what was changed and checked as the project develops.

Suggested first commit message:

```text
Set up TasteJourney React homepage and PHP entry point
```

### Step 2: country buttons and React state

Changes:

- Add a country data array with one dish example per country.
- Use .map() to display React Bootstrap buttons from the array.
- Use useState(null) to start without a selected country.
- Use onClick to update the selection and display a dish card.
- Highlight the selected button and expose its state with aria-pressed.

Try it: open the homepage, select Italy and check for Neapolitan Pizza. Then select Japan and check that the card changes to Sushi and only Japan is highlighted. Refresh the page to return to the unselected state.

Checked: the production build passes. Browser checks confirmed the Italy and Japan cards, the selected button state, and the empty selection after a refresh.

Suggested step 2 commit message:

```text
Add country selection buttons and dish preview with React state
```

For GitHub, use the contents of this starter folder as the repository root. Do not upload the parent folder containing the finished project. Commit the source files and package-lock.json; node_modules, build output and local credentials are ignored.

## Build check

```powershell
npm.cmd run build
```


### Step 3: separate pages with React Router

Changes:

- Add React Router as a dependency and wrap App in BrowserRouter.
- Move the country selection into src/pages/HomePage.jsx.
- Put country and dish examples in separate data arrays. Each dish has a countryId linking it to a country.
- Use Link for navigation and useParams to read countryId or dishId from a URL.
- Add CountryPage.jsx, DishPage.jsx and NotFoundPage.jsx.

Routes:

| URL | What it shows |
| --- | --- |
| / | Homepage and country selection |
| /countries/italy | Italy and its dish list |
| /dishes/italy-1 | Neapolitan Pizza details |
| Any unknown address | A not-found message and homepage link |

Run npm.cmd install after pulling this step because it adds a dependency. Then run npm.cmd run dev.

Try it: choose Italy, click Explore Italy, and open View dish. Use the back links and the browser Back/Forward buttons. Refresh a dish URL to check that it still loads. Try /countries/unknown, /dishes/unknown and /unknown to check the not-found messages.

Checked: the production build passes. Browser checks confirmed the Italy country/dish flow, dish-page refresh, browser Back/Forward, and all three not-found cases.

Suggested commit message:

```text
Add country and dish pages with React Router navigation
```

### Step 4: database tables and a PHP connection

Changes:

- Add a separate `tastejourney_starter` database, preserving the main project's database.
- Create countries and dishes with a foreign key and insert seven examples of each.
- Add a local configuration example and ignore the real `backend/config.php` file.
- Add `backend/db.php` using mysqli and UTF-8, and check the connection in `backend/index.php`.

Checked: PHP syntax, a successful database connection, seven countries, seven dishes,
and seven valid country/dish relationships. The SQL was imported locally.

Suggested commit message when you have reviewed this stage:

```text
Add starter database schema and mysqli connection
```

### Step 5: read countries through PHP

Add `backend/countries.php` to return country IDs and names from MySQL as JSON.
It accepts GET, rejects other methods with 405, and reports server failures with 500.

Try it: start the PHP server and open http://127.0.0.1:8001/countries.php.

Checked: PHP syntax, GET status 200, JSON content type, seven countries including Italy,
and POST status 405 with `Allow: GET`.

Suggested commit message:

```text
Add PHP endpoint to return countries from MySQL
```

### Step 6: fetch countries in React

- App uses useEffect and fetch to load countries once, storing them with useState.
- Pass countries to the home, country and dish pages as props.
- Show loading, request-error and empty-country messages.
- Vite forwards /api requests to PHP on port 8001; no CORS configuration is needed.
- Remove src/data/countries.js. Dishes still use their example array.

Run both servers in separate terminals: npm.cmd run dev for React, and the XAMPP
PHP command documented above for the backend. MySQL must be running too.

Checked: production build, seven countries returned through Vite's proxy, homepage
country buttons, Italy preview, navigation to Italy, and refreshing the country URL.

Suggested commit message:

```text
Fetch countries from PHP and share them between React pages
```

### Step 3 of the agreed 25-step schedule: dishes from MySQL

The earlier step headings above describe the original starter history. For the
current 25-step schedule, the countries endpoint was step 1, fetching countries
in React was step 2, and this update is step 3.

- Add backend/dishes.php: a GET endpoint returning dish IDs, country IDs, names and descriptions.
- Extend App's loading function to fetch dishes and wait for both datasets before rendering pages.
- Pass dishes as props to HomePage, CountryPage and DishPage.
- Remove src/data/dishes.js; MySQL now supplies all country and dish data.

Checked: PHP syntax, production build, seven dishes returned as JSON through Vite's
proxy, POST rejected with 405, a direct Italy dish URL, the Italy dish list, and the
Japan homepage preview. No database changes were needed.

Read these files for this stage: backend/dishes.php, src/App.jsx, and the three page
components in src/pages/.

Suggested commit message:

```text
Load dishes from MySQL and display them across React pages
```

### Step 4 of the 25-step schedule: login and registration forms

- Add src/pages/AccountPage.jsx using React Bootstrap Form controls and native browser validation.
- Add /account and an Account link in the header.
- Use /account?mode=register for registration, including name, email, password and account type.
- Show email and password for login. Registration requires an eight-character minimum password.
- Reset form fields when switching modes. Do not save account data or pretend users are logged in.

The submit handler currently prevents navigation and displays a preview notice.
No authentication endpoints, user tables, or account records are added in this stage.
Server-side validation and actual account creation are the next step.

Checked: production build, login/registration switching, refreshing a registration URL,
browser rejection of an empty required field, and the notice after submitting a filled form.

Read src/pages/AccountPage.jsx and the AccountPage import, navigation link and route in src/App.jsx.

Suggested commit message:

```text
Add login and registration forms with basic validation
```

### Step 5 of the 25-step schedule: account registration

- Add a users table in the separate starter database; reimport database/tastejourney.sql to add it on another machine.
- Add backend/register.php accepting POST form fields, validating them on the server, and inserting with mysqli execute_query placeholders.
- Use PHP's password_hash with bcrypt. Only traveler and owner accounts can be registered publicly.
- Reject duplicate emails with 409 and invalid fields with 400; never return password hashes.
- AccountPage sends FormData with fetch, displays errors/success, clears a successful form and prevents duplicate clicks while waiting.
- Login still shows a placeholder message. Registration does not start a session yet.

Checked: PHP syntax, production build, registration 201, duplicate email 409,
invalid name/email/password/role 400, unsupported method 405, and stored password
verification. A temporary test account was removed after checking. Browser checks
confirmed that PHP validation errors appear in the form.

Read src/pages/AccountPage.jsx, backend/register.php and the users table in database/tastejourney.sql.

Suggested commit message:

```text
Connect registration to PHP and store hashed passwords
```

### Step 6 of the 25-step schedule: login and PHP sessions

- Add backend/login.php: validate email/password, query the user and verify the stored hash with password_verify.
- Return a generic 401 for an unknown email or incorrect password, and never return the password hash.
- Add backend/session-start.php: configure a separate starter session cookie and private session storage outside the backend web root.
- Regenerate the session ID on successful login and store only userId in the session.
- AccountPage submits to login.php or register.php depending on the selected form.
- App holds the logged-in user; AccountPage calls onLogin and shows a welcome screen.
- Send login fields with FormData; no custom request header is required.

No database schema changes were needed. PHP keeps the session between requests,
but React does not restore user state after refreshing yet. Logout is also reserved
for Step 7. Do not treat React state or hidden links as server-side authorization.

Checked: PHP syntax, production build, valid login, wrong password and unknown email
(401), missing password (400), GET rejection (405), session ID
regeneration, stored userId, and absence of password hashes in responses. Browser
checks confirmed the error message and successful welcome/header update. The test
account was removed afterward.

Read backend/login.php, backend/session-start.php, src/pages/AccountPage.jsx and the
user state/AccountPage props in src/App.jsx.

Suggested commit message:

```text
Add password verification and PHP session login
```

### Step 7 of the 25-step schedule: restore login and log out

- Add backend/session.php to read the current session and return the matching account, or null for a guest or deleted account.
- App checks that endpoint during initial loading and waits for the result before displaying account pages.
- Add backend/logout.php to clear session data, destroy the current session and expire its cookie.
- Add a Log out button in the header; clear React user state only after PHP confirms success.
- Show logout failures without hiding the rest of the website and disable repeated logout clicks.
- Logout is POST-only; no custom request header is required.

No database schema changes were needed. Session checking does not return password hashes.
Logging out affects only the current session, not the account or other sessions.

Checked: PHP syntax, production build, session restoration, guest responses, logout,
stale-cookie rejection, independent session isolation, and method guards.
Browser checks confirmed successful login, remaining logged in after refresh, logout,
and remaining logged out after refresh. The temporary test account was removed.

Read backend/session.php, backend/logout.php and the startup session request, logout
function and header button in src/App.jsx. AccountPage needed no changes.

Suggested commit message:

```text
Restore login after refresh and add session logout
```

### Step 8 of the 25-step schedule: restaurant submission form

- Add src/pages/ManagePage.jsx at /manage using React Bootstrap controls.
- Show a My restaurant link to owners and a link on the owner welcome screen.
- Ask for restaurant name, country, city, street address and a Google Maps link.
- Load country options from the shared countries prop; use native required/length/URL validation.
- Check the Google Maps URL with the browser's URL class, accepting HTTPS google.com/maps and maps.app.goo.gl links.
- Show a preview notice after valid submission; nothing is saved or sent to PHP yet.
- Guests see a login link; other roles see an owner-only message. Server-side ownership checks will be added when saving is implemented.

No schema or backend changes were needed. No new libraries or custom CSS were added.

Checked: production build, guest login prompt, owner login/navigation, country options,
required-field validation, rejection of a non-Google URL and the valid-form preview.
The temporary test owner was logged out and removed afterward.

Read src/pages/ManagePage.jsx, its route/owner navigation link in src/App.jsx, and
the owner link in src/pages/AccountPage.jsx.

Suggested commit message:

```text
Add owner restaurant submission form
```

### Step 9 of the 25-step schedule: save pending restaurants

- Add a restaurants table with owner/country foreign keys and one restaurant per owner.
- Add backend/restaurants.php: GET returns the current owner's submission, POST saves a pending submission.
- Check the current session and database role on the server; guests receive 401 and other roles 403.
- Validate required fields, country existence and supported Google Maps URLs in PHP.
- Use SQL placeholders. Owner ID and pending status come from the server, never the form.
- ManagePage loads an existing submission, posts FormData, prevents repeated clicks while saving and shows the saved status.
- Reimport database/tastejourney.sql on another machine to add the new table; existing records are preserved.

Administrator approval is not implemented yet. Submitted restaurants are not added
to traveler pages in this step. No new libraries or custom CSS were added.

Checked: PHP syntax, production build, 401/403 authorization, invalid country/name/URL
rejection, pending status despite a submitted approved value, persistence, duplicate
409 responses and owner-isolated reads. Browser checks confirmed the updated owner
form. The temporary restaurant and three test accounts were removed afterward.

Read backend/restaurants.php, src/pages/ManagePage.jsx and the restaurants table in
database/tastejourney.sql. App.jsx and AccountPage.jsx needed no changes.

Suggested commit message:

```text
Save owner restaurant submissions as pending in MySQL
```

### Step 10 of the 25-step schedule: restaurant dishes and prices

- Add offerings, linking restaurants and dishes with price and optional image URL.
- Prevent duplicates with a unique restaurant/dish key; saving an existing dish updates its price/photo.
- Add backend/offerings.php: read the current owner's dishes and save a selected dish.
- Derive the restaurant from the logged-in owner. Reject guest/traveler requests, missing restaurants, dishes from another country, invalid prices and non-HTTPS image URLs.
- Add src/RestaurantDishes.jsx with React Bootstrap fields, saved dish cards and success/error feedback.
- Show only dishes from the restaurant's country and label prices with that country's currency.
- Pass dishes from App to ManagePage and show RestaurantDishes below the saved restaurant.

Owners can prepare their dishes while approval is pending. Traveler listings and
approval remain later stages. Photos use URLs, not uploads; no new libraries or CSS.
Reimport database/tastejourney.sql on another machine to add the offerings table.

Checked: PHP syntax, production build, dish save/update persistence, no duplicate
offerings, invalid prices/photos/countries, guest/traveler rejection, missing
restaurant handling, owner isolation and ignoring a forged restaurantId. Browser
checks confirmed that the existing management page still loads. Temporary offerings,
restaurants and three test accounts were removed afterward.

Read src/RestaurantDishes.jsx, backend/offerings.php, the new component call in
src/pages/ManagePage.jsx, the dishes prop in src/App.jsx and the offerings SQL table.

Suggested commit message:

```text
Let owners add restaurant dishes with prices and photo URLs
```

### Step 11 of the 25-step schedule: administrator review

- Add src/pages/AdminPage.jsx at /admin, with pending submissions first and Approve/Reject buttons.
- Show the restaurant's location, owner, status and Google Maps link for manual review.
- Add backend/admin.php: verify the session's database role before listing or updating restaurants.
- Validate restaurant IDs and allow only approved/rejected changes; use SQL placeholders.
- Add an Admin navigation link and an admin welcome-screen link. Owners see their updated status on refresh.
- Add backend/make-admin.php as a terminal-only helper for an existing registered account.

No schema changes or custom CSS were needed. The public registration form still
cannot create administrators. This stage does not yet add traveler restaurant listings.

To assign your own existing account the administrator role, run from this folder:

```powershell
& 'D:/xampp/php/php.exe' backend/make-admin.php your-email@example.com
```

Replace the example email with the account you registered. Refresh or log in again,
then open /admin. The helper cannot be used through the browser.

Checked: PHP syntax, production build, guest rejection (401), method rejection (405)
and blocking HTTP access to the terminal helper (404). Authenticated approval/rejection
checks await permission to create and remove temporary test accounts.

Read src/pages/AdminPage.jsx, backend/admin.php, backend/make-admin.php and the admin
route/navigation changes in src/App.jsx and src/pages/AccountPage.jsx.

Suggested commit message after review:

```text
Add administrator restaurant review and approval
```

No commits or pushes were made automatically. Step 11 is implemented; authenticated
workflow verification is pending. After this step, 14 steps remain.

### Step 12 of the 25-step schedule: approved restaurants on dish pages

- Add backend/dish-restaurants.php, a public GET endpoint for a selected dish.
- Join offerings and restaurants, returning only approved restaurants serving that dish.
- Return dish prices/photos and restaurant names, cities, addresses and Google Maps links; omit account data.
- Add src/DishRestaurants.jsx below the dish details, with loading/error/empty states.
- Show the country's currency and allow visitors to open the restaurant's Maps link.
- No schema changes, new packages or custom CSS.

Read backend/dish-restaurants.php, src/DishRestaurants.jsx and its component call in
src/pages/DishPage.jsx. This stage does not change App.jsx.

To verify public listing visibility, run with MySQL and the starter PHP server running:

```powershell
& 'D:/xampp/php/php.exe' tests/dish-restaurants.php
```

The test creates temporary owner/restaurant/dish-offering fixtures, checks approved-only
visibility and dish filtering, and removes those exact records in a finally block.
It does not create administrators or change existing restaurant approvals.

Checked: PHP syntax, production build, approved-only public results, dish filtering,
numeric price values, omission of private account fields, and 400/404/405 responses.
Browser checks confirmed the dish page section and its no-approved-restaurants message.

Suggested commit message:

```text
Show approved restaurants on dish detail pages
```

No commits or pushes were made automatically. After Step 12, 13 steps remain.
Next: city filtering and restaurant sorting.

### Step 13 of the 25-step schedule: city filtering and sorting

- Add a city dropdown to the dish's restaurant section, including All cities.
- Build unique city options from the approved listings already loaded.
- Sort by restaurant name, lowest price or highest price.
- Filter and sort a derived array in React, leaving the fetched listings unchanged.
- No extra PHP requests when switching city or order, and no backend/schema changes.
- Use React Bootstrap controls; no packages or custom CSS added.

Read src/DishRestaurants.jsx. Rating sorting will be added after ratings exist.

Checked: production build and browser checks using three temporary listings in Rome
and Naples. Verified name order, ascending/descending numeric prices, Rome-only results,
combined filtering/sorting and restoring All cities. Test records were removed afterward.

Suggested commit message:

```text
Add city filtering and price sorting for restaurant listings
```

No commits or pushes were made automatically. Step 13 is complete; 12 steps remain.
Next: ratings for dishes themselves.

### Step 14 of the 25-step schedule: dish ratings

- Travelers can give each dish 1–5 stars without choosing a restaurant.
- One rating per traveler and dish; selecting stars again updates that rating.
- Show the average, vote count and the signed-in traveler's own rating.
- Use @smastrom/react-rating for the star controls, with its supplied CSS.
- PHP validates the session, traveler role, dish and star value before saving.

Read src/DishRating.jsx, backend/dish-ratings.php and the dish_ratings table in
database/tastejourney.sql. App.jsx passes user to DishPage, which renders DishRating.
Run npm.cmd install after copying these changes. Reimport the SQL file to add
dish_ratings while preserving existing records. Restart Vite if dependency caching
causes a blank page after installation: npm.cmd run dev -- --force.

Checked: production build, PHP syntax, browser star controls, independent ratings,
updating votes without duplicates, averages, persistence, private personal ratings,
traveler-only authorization and invalid input/method responses. Temporary test
accounts, dishes and ratings were removed afterward.

Suggested commit message:

```text
Add traveler ratings for dishes
```

No commits or pushes were made automatically. Step 14 is complete; 11 steps remain.

### Step 15 of the 25-step schedule: restaurant dish ratings

- Add a separate rating section to each approved restaurant's dish card.
- Travelers can save 1–5 stars, then update the same vote.
- Show that offering's average, vote count and the traveler's own rating.
- Keep these votes separate from general dish ratings and other restaurants.
- Reuse the existing star-rating library; no new packages or custom CSS.

Read src/OfferingRating.jsx and backend/offering-ratings.php. DishPage passes user
to DishRestaurants, which renders OfferingRating with the offering's ID. An offering
means one dish served by one restaurant. Reimport database/tastejourney.sql to add
offering_ratings without removing existing records.

Checked: production build, PHP syntax and integration tests for first votes,
updates without duplicates, averages, persistence, separate restaurant results,
personal vote privacy, invalid inputs, guest/owner restrictions and hidden
pending/rejected restaurant offerings. Temporary test records were removed.

With MySQL and the starter PHP server running, repeat the integration check:

```powershell
& 'D:/xampp/php/php.exe' tests/offering-ratings.php
```

Suggested commit message:

```text
Add traveler ratings for restaurant dishes
```

No commits or pushes were made automatically. Step 15 is complete; 10 steps remain.
