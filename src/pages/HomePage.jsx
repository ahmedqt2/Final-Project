import { useState } from 'react';
import { Link } from 'react-router';
import { Button, Card, Stack } from 'react-bootstrap';
import WorldMap from '../WorldMap.jsx';

export default function HomePage({ countries, dishes }) {
  const [selectedCountry, setSelectedCountry] = useState(null);
  const selectedDish = dishes.find((dish) => dish.countryId === selectedCountry?.id);

  return (
    <>
      <h1>Discover a place through its food.</h1>
      <p className="lead">Find traditional dishes to try on your next trip.</p>

      <section className="mt-4" aria-labelledby="country-heading">
        <h2 id="country-heading" className="h4">Choose a country</h2>
        {countries.length === 0 && <p>No countries have been added yet.</p>}
        {countries.length > 0 && <WorldMap countries={countries} />}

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
                <Card.Title as="h3">{selectedDish?.name || selectedCountry.name}</Card.Title>
                <Card.Text>{selectedDish?.description || 'Discover this destination.'}</Card.Text>
                <Button as={Link} to={'/countries/' + selectedCountry.id}>
                  Explore {selectedCountry.name}
                </Button>
              </Card.Body>
            </Card>
          ) : (
            <p className="text-body-secondary">Select a country to discover a traditional dish.</p>
          )}
        </div>
      </section>
    </>
  );
}
