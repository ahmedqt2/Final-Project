import { useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { Button, Card, Col, Form, Row } from 'react-bootstrap';
import WorldMap from '../WorldMap.jsx';

const foodPhotos = {
  italy: '/images/pizza.jpg', japan: '/images/sushi.jpg',
  tunisia: '/images/couscous.png', france: '/images/croissant.jpg',
};

export default function HomePage({ countries, dishes }) {
  const navigate = useNavigate();
  const [selectedCountry, setSelectedCountry] = useState(null);
  const selectedDish = dishes.find((dish) => dish.countryId === selectedCountry?.id);
  const destinations = countries.filter((country) => foodPhotos[country.id]);

  function search(event) {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    const text = fields.get('query').trim();
    if (text === '') navigate('/search');
    else navigate('/search?q=' + encodeURIComponent(text));
  }

  return (
    <>
      <section className="home-hero" aria-labelledby="home-heading">
        <div className="hero-copy">
          <h1 id="home-heading">Discover a place through its food.</h1>
          <p className="lead my-4">Find traditional dishes to try on your next trip.</p>
          <Form onSubmit={search} role="search" className="d-flex flex-column flex-sm-row gap-2">
            <Form.Label htmlFor="home-search" visuallyHidden>Country or dish name</Form.Label>
            <Form.Control id="home-search" name="query" type="search" maxLength={100} placeholder="Country or dish name" />
            <Button type="submit" className="flex-shrink-0 text-nowrap">Search</Button>
          </Form>
        </div>
      </section>

      <section className="my-5" aria-labelledby="country-heading">
        <h2 id="country-heading">Choose a country</h2>
        <p className="text-body-secondary">Explore the highlighted countries, or choose a destination below.</p>
        {countries.length === 0 && <p>No countries have been added yet.</p>}
        <Row className="g-4 align-items-center">
        <Col lg={8}>
          {countries.length > 0 && <WorldMap countries={countries} />}
        </Col>
        <Col lg={4}>

        <Row xs={2} className="g-2 mb-3">
          {countries.map((country) => (
            <Col key={country.id}>
            <Button className="w-100"
              variant={selectedCountry?.id === country.id ? 'primary' : 'outline-primary'}
              aria-pressed={selectedCountry?.id === country.id}
              onClick={() => setSelectedCountry(country)}
            >
              {country.name}
            </Button>
            </Col>
          ))}
        </Row>

        <div aria-live="polite">
          {selectedCountry ? (
            <Card>
              {selectedDish?.image && <Card.Img variant="top" className="dish-photo" src={selectedDish.image} alt={selectedDish.name} loading="lazy" />}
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
        </Col>
        </Row>
      </section>

      {destinations.length > 0 && (
        <section aria-labelledby="destination-heading">
          <h2 id="destination-heading" className="mb-4">A taste of your next destination</h2>
          <Row xs={1} sm={2} lg={4} className="g-3">
            {destinations.map((country) => (
              <Col key={country.id}>
                <Card className="destination-card h-100">
                  <Card.Img variant="top" src={dishes.find((dish) => dish.countryId === country.id)?.image || foodPhotos[country.id]} alt={'Food inspiration from ' + country.name} loading="lazy" />
                  <Card.Body>
                    <Card.Title as="h3">{country.name}</Card.Title>
                    <Card.Text>{dishes.find((dish) => dish.countryId === country.id)?.name || 'Discover local food'}</Card.Text>
                    <Link className="stretched-link" to={'/countries/' + country.id}>Explore {country.name}</Link>
                  </Card.Body>
                </Card>
              </Col>
            ))}
          </Row>
        </section>
      )}
    </>
  );
}
