import { Link, useSearchParams } from 'react-router';
import { Button, Card, Col, Form, Row } from 'react-bootstrap';

export default function SearchPage({ countries, dishes }) {
  const [searchParams, setSearchParams] = useSearchParams();
  const query = searchParams.get('q') || '';
  const searchText = query.trim().toLowerCase();
  let matchingCountries = [];
  let matchingDishes = [];

  if (searchText !== '') {
    matchingCountries = countries.filter((country) => country.name.toLowerCase().includes(searchText));
    matchingDishes = dishes.filter((dish) => dish.name.toLowerCase().includes(searchText));
  }

  function search(event) {
    event.preventDefault();
    const fields = new FormData(event.currentTarget);
    const text = fields.get('query').trim();
    if (text === '') {
      setSearchParams({});
    } else {
      setSearchParams({ q: text });
    }
  }

  let results = <p>Enter a country or dish name to start searching.</p>;
  if (searchText !== '') {
    if (matchingCountries.length === 0 && matchingDishes.length === 0) {
      results = <p role="status">No countries or dishes match “{query}”. Try another name.</p>;
    } else {
      results = (
        <>
          <p role="status">{matchingCountries.length} countries and {matchingDishes.length} dishes found.</p>
          {matchingCountries.length > 0 && (
            <section className="mb-4">
              <h2>Countries</h2>
              <div className="d-flex flex-wrap gap-2">
                {matchingCountries.map((country) => (
                  <Button key={country.id} as={Link} to={'/countries/' + country.id} variant="outline-primary">{country.name}</Button>
                ))}
              </div>
            </section>
          )}
          {matchingDishes.length > 0 && (
            <section>
              <h2>Dishes</h2>
              <Row xs={1} md={2} lg={3} className="g-3">
                {matchingDishes.map((dish) => (
                  <Col key={dish.id}>
                    <Card className="h-100">
                      {dish.image && <Card.Img variant="top" className="dish-photo" src={dish.image} alt={dish.name} loading="lazy" />}
                      <Card.Body>
                        <Card.Title as="h3" className="h4">{dish.name}</Card.Title>
                        <p>{countries.find((country) => country.id === dish.countryId)?.name}</p>
                        <Card.Text>{dish.description}</Card.Text>
                        <Button as={Link} to={'/dishes/' + dish.id}>View dish</Button>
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
  }

  return (
    <>
      <h1>Search countries and dishes</h1>
      <Form onSubmit={search} className="mb-4" role="search">
        <Form.Group controlId="search-query" className="mb-3">
          <Form.Label>Country or dish name</Form.Label>
          <Form.Control key={query} name="query" type="search" defaultValue={query} maxLength={100} placeholder="Try Italy or pizza" />
        </Form.Group>
        <Button type="submit">Search</Button>
      </Form>
      {results}
    </>
  );
}
