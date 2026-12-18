import { useEffect, useState } from 'react';
import { Link, NavLink, Route, Routes, useLocation, useNavigate } from 'react-router';
import { Alert, Button, Container, Nav, Navbar } from 'react-bootstrap';
import HomePage from './pages/HomePage.jsx';
import CountryPage from './pages/CountryPage.jsx';
import DishPage from './pages/DishPage.jsx';
import NotFoundPage from './pages/NotFoundPage.jsx';
import AccountPage from './pages/AccountPage.jsx';
import ManagePage from './pages/ManagePage.jsx';
import AdminPage from './pages/AdminPage.jsx';
import SavedDishesPage from './pages/SavedDishesPage.jsx';
import SearchPage from './pages/SearchPage.jsx';

export default function App() {
  const location = useLocation();
  const navigate = useNavigate();
  const [countries, setCountries] = useState(null);
  const [dishes, setDishes] = useState(null);
  const [error, setError] = useState('');
  const [user, setUser] = useState(null);
  const [sessionLoading, setSessionLoading] = useState(true);
  const [loggingOut, setLoggingOut] = useState(false);
  const [logoutError, setLogoutError] = useState('');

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
        const sessionResponse = await fetch('/api/session.php', { signal: controller.signal });
        const sessionData = await sessionResponse.json();
        if (!sessionResponse.ok) throw new Error(sessionData.error || 'Could not check your session.');
        setUser(sessionData.user);
        setSessionLoading(false);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadData();
    return () => controller.abort();
  }, []);

  function addDishToCatalog(dish) {
    setDishes((currentDishes) => [...currentDishes, dish]);
  }

  async function logout() {
    if (loggingOut) return;
    setLoggingOut(true);
    setLogoutError('');
    try {
      const response = await fetch('/api/logout.php', {
        method: 'POST',
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not log out.');
      setUser(null);
      navigate('/account');
    } catch (error) {
      setLogoutError(error.message);
    } finally {
      setLoggingOut(false);
    }
  }

  return (
    <>
      <Navbar bg="light" expand="lg" collapseOnSelect className="border-bottom">
        <Container>
          <Navbar.Brand as={Link} to="/">TasteJourney</Navbar.Brand>
          <Navbar.Toggle aria-controls="main-navigation" />
          <Navbar.Collapse id="main-navigation">
            <Nav className="me-lg-auto">
              <Nav.Link as={NavLink} to="/" eventKey="/" end>Home</Nav.Link>
              <Nav.Link as={NavLink} to="/search" eventKey="/search">Search</Nav.Link>
              <Nav.Link as={NavLink} to="/account" eventKey="/account">Account</Nav.Link>
              <Nav.Link as={NavLink} to="/saved" eventKey="/saved">Saved places</Nav.Link>
              {user?.role === 'owner' && <Nav.Link as={NavLink} to="/manage" eventKey="/manage">My restaurant</Nav.Link>}
              {user?.role === 'admin' && <Nav.Link as={NavLink} to="/admin" eventKey="/admin">Admin</Nav.Link>}
            </Nav>
            {user && <div className="d-flex flex-wrap align-items-center gap-2 py-2 py-lg-0">
              <Navbar.Text className="text-break">Logged in as {user.name}</Navbar.Text>
              <Button variant="outline-secondary" size="sm" onClick={logout} disabled={loggingOut}>
                {loggingOut ? 'Logging out...' : 'Log out'}
              </Button>
            </div>}
          </Navbar.Collapse>
        </Container>
      </Navbar>

      <Container as="main" className={'py-4 py-md-5 text-break' + (location.pathname === '/' ? '' : ' page-panel my-4 my-md-5')}>
        {logoutError && <Alert variant="danger">{logoutError}</Alert>}
        {error ? <Alert variant="danger">{error} Check that PHP and MySQL are running.</Alert>
          : countries === null || dishes === null || sessionLoading ? <p role="status">Loading TasteJourney...</p> : (
        <Routes>
          <Route path="/" element={<HomePage countries={countries} dishes={dishes} />} />
          <Route path="/search" element={<SearchPage countries={countries} dishes={dishes} />} />
          <Route path="/countries/:countryId" element={<CountryPage countries={countries} dishes={dishes} />} />
          <Route path="/dishes/:dishId" element={<DishPage countries={countries} dishes={dishes} user={user} />} />
          <Route path="/account" element={<AccountPage user={user} onLogin={setUser} />} />
          <Route path="/saved" element={<SavedDishesPage user={user} />} />
          <Route path="/manage" element={<ManagePage user={user} countries={countries} dishes={dishes} />} />
          <Route path="/admin" element={<AdminPage user={user} countries={countries} onDishAdded={addDishToCatalog} />} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
        )}
      </Container>
    </>
  );
}
