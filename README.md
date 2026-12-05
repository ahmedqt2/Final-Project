# TasteJourney

A food discovery website for travelers, being rebuilt step by step as a learning project.

**Student:** Ahmed Daghfouse - 240408915

## Current stage: initial setup

This first stage contains:

- A React project started with Vite.
- Bootstrap and React Bootstrap for the layout.
- A simple homepage with the project name and introduction.
- A separate PHP entry file that displays a welcome message.
- A place for the future database scripts.

React and PHP are not connected yet. Country selection, maps, accounts, restaurant management, favorites and ratings will be added in later stages.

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
backend/index.php   Displays the PHP welcome message
database/README.md  Notes for the future database stage
package.json        Dependencies and run commands
vite.config.js      React development server settings
```

## Development steps

- [x] Set up React, Bootstrap and a PHP entry file.
- [ ] Add country buttons and practise React state.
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

For GitHub, use the contents of this starter folder as the repository root. Do not upload the parent folder containing the finished project. Commit the source files and package-lock.json; node_modules, build output and local credentials are ignored.

## Build check

```powershell
npm.cmd run build
```
