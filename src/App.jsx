import { useEffect, useState } from 'react';
import { Link, NavLink, Route, Routes } from 'react-router';
import { Alert, Container, Nav, Navbar } from 'react-bootstrap';
import HomePage from './pages/HomePage.jsx';
import CountryPage from './pages/CountryPage.jsx';
import DishPage from './pages/DishPage.jsx';
import NotFoundPage from './pages/NotFoundPage.jsx';
import AccountPage from './pages/AccountPage.jsx';

export default function App() {
  const [countries, setCountries] = useState(null);
  const [dishes, setDishes] = useState(null);
  const [error, setError] = useState('');
  const [user, setUser] = useState(null);

  useEffect(() => {
    const controller = new AbortController();
    async function loadData() {
      try {
        const response = await fetch('/api/countries.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load countries.');
        setCountries(data);
        const dishResponse = await fetch('/api/dishes.php', { signal: controller.signal });
        const dishData = await dishResponse.json();
        if (!dishResponse.ok) throw new Error(dishData.error || 'Could not load dishes.');
        setDishes(dishData);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadData();
    return () => controller.abort();
  }, []);

  return (
    <>
      <Navbar bg="light" className="border-bottom">
        <Container>
          <Navbar.Brand as={Link} to="/">TasteJourney</Navbar.Brand>
          <Nav>
            <Nav.Link as={NavLink} to="/" end>Home</Nav.Link>
            <Nav.Link as={NavLink} to="/account">Account</Nav.Link>
          </Nav>
          {user && <Navbar.Text>Logged in as {user.name}</Navbar.Text>}
        </Container>
      </Navbar>

      <Container as="main" className="py-5">
        {error ? <Alert variant="danger">{error} Check that PHP and MySQL are running.</Alert>
          : countries === null || dishes === null ? <p role="status">Loading countries and dishes...</p> : (
        <Routes>
          <Route path="/" element={<HomePage countries={countries} dishes={dishes} />} />
          <Route path="/countries/:countryId" element={<CountryPage countries={countries} dishes={dishes} />} />
          <Route path="/dishes/:dishId" element={<DishPage countries={countries} dishes={dishes} />} />
          <Route path="/account" element={<AccountPage user={user} onLogin={setUser} />} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
        )}
      </Container>
    </>
  );
}
