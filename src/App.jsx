import { Link, NavLink, Route, Routes } from 'react-router';
import { Container, Nav, Navbar } from 'react-bootstrap';
import HomePage from './pages/HomePage.jsx';
import CountryPage from './pages/CountryPage.jsx';
import DishPage from './pages/DishPage.jsx';
import NotFoundPage from './pages/NotFoundPage.jsx';

export default function App() {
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
        <Routes>
          <Route path="/" element={<HomePage />} />
          <Route path="/countries/:countryId" element={<CountryPage />} />
          <Route path="/dishes/:dishId" element={<DishPage />} />
          <Route path="*" element={<NotFoundPage />} />
        </Routes>
      </Container>
    </>
  );
}
