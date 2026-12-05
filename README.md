# TasteJourney

A food discovery website for travelers, being rebuilt step by step as a learning project.

**Student:** Ahmed Daghfouse - 240408915

## Current stage: country selection

The project currently contains:

- A React project started with Vite.
- Bootstrap and React Bootstrap for the layout.
- A simple homepage with the project name and introduction.
- Seven country buttons that display a traditional dish when clicked.
- React state to remember the selected country and highlight its button.
- A separate PHP entry file that displays a welcome message.
- A place for the future database scripts.

React and PHP are not connected yet. Country and dish examples currently come from src/data/countries.js. Separate pages, database integration, maps, accounts, restaurant management, favorites and ratings will be added in later stages.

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

Open http://127.0.0.1:8001/ to see the PHP message. This does not need MySQL yet.

## Files to understand first

```text
index.html          The HTML container for React
src/main.jsx        Starts React and loads Bootstrap
src/App.jsx         Displays the first page
src/data/countries.js  Country and dish examples for the selection buttons
backend/index.php   Displays the PHP welcome message
database/README.md  Notes for the future database stage
package.json        Dependencies and run commands
vite.config.js      React development server settings
```

## Development steps

- [x] Set up React, Bootstrap and a PHP entry file.
- [x] Add country buttons and practise React state.
- [ ] Add separate country and dish pages with React Router.
- [ ] Create database tables and a basic mysqli connection.
- [ ] Read countries and dishes through PHP and display them in React.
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

Suggested next commit message:

```text
Add country selection buttons and dish preview with React state
```

For GitHub, use the contents of this starter folder as the repository root. Do not upload the parent folder containing the finished project. Commit the source files and package-lock.json; node_modules, build output and local credentials are ignored.

## Build check

```powershell
npm.cmd run build
```
