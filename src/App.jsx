import { useState } from 'react';
import { Button, Card, Container, Navbar, Stack } from 'react-bootstrap';
import countries from './data/countries.js';

export default function App() {
  const [selectedCountry, setSelectedCountry] = useState(null);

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

        <section className="mt-4" aria-labelledby="country-heading">
          <h2 id="country-heading" className="h4">Choose a country</h2>

          <Stack direction="horizontal" gap={2} className="flex-wrap my-3">
            {countries.map((country) => (
              <Button
                key={country.id}
                variant={selectedCountry?.id === country.id ? 'primary' : 'outline-primary'}
                aria-pressed={selectedCountry?.id === country.id}
                onClick={() => setSelectedCountry(country)}
              >
                {country.name}
              </Button>
            ))}
          </Stack>

          <div aria-live="polite">
            {selectedCountry ? (
              <Card>
                <Card.Body>
                  <Card.Subtitle className="text-body-secondary mb-2">
                    A taste of {selectedCountry.name}
                  </Card.Subtitle>
                  <Card.Title as="h3">{selectedCountry.dish}</Card.Title>
                  <Card.Text>{selectedCountry.description}</Card.Text>
                </Card.Body>
              </Card>
            ) : (
              <p className="text-body-secondary">Select a country to discover a traditional dish.</p>
            )}
          </div>
        </section>
      </Container>
    </>
  );
}
