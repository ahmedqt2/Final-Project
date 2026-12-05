import { Container, Navbar } from 'react-bootstrap';

export default function App() {
  return (
    <>
      <Navbar bg="light" className="border-bottom">
        <Container>
          <Navbar.Brand as="span">TasteJourney</Navbar.Brand>
        </Container>
      </Navbar>

      <Container as="main" className="py-5">
        <h1>Discover a place through its food.</h1>
        <p className="lead">
          Find traditional dishes to try on your next trip.
        </p>
      </Container>
    </>
  );
}
