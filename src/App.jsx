import { useEffect, useState } from 'react';
import { Link, NavLink, Route, Routes } from 'react-router';
import { Alert, Container, Nav, Navbar } from 'react-bootstrap';
import HomePage from './pages/HomePage.jsx';
import CountryPage from './pages/CountryPage.jsx';
import DishPage from './pages/DishPage.jsx';
import NotFoundPage from './pages/NotFoundPage.jsx';

export default function App() {
  const [countries, setCountries] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    const controller = new AbortController();
    async function loadCountries() {
      try {
        const response = await fetch('/api/countries.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load countries.');
        setCountries(data);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadCountries();
    return () => controller.abort();
  }, []);

  return (
    <>
      <Navbar bg="light" className="border-bottom">
        <Container>
          <Navbar.Brand as={Link} to="/">TasteJourney</Navbar.Brand>
          <Nav>
            <Nav.Link as={NavLink} to="/" end>Home</Nav.Link>
          </Nav>
        </Container>
      </Navbar>

      <Container as="main" className="py-5">
        {error ? <Alert variant="danger">{error} Check that PHP and MySQL are running.</Alert>
          : countries === null ? <p role="status">Loading countries...</p> : (
        <Routes>
          <Route path="/" element={<HomePage countries={countries} />} />
          <Route path="/countries/:countryId" element={<CountryPage countries={countries} />} />
          <Route path="/dishes/:dishId" element={<DishPage countries={countries} />} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
        )}
      </Container>
    </>
  );
}
