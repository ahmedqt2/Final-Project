import { Link, useParams } from 'react-router';
import { Button, Card, Col, Row } from 'react-bootstrap';
import NotFoundPage from './NotFoundPage.jsx';

export default function CountryPage({ countries, dishes }) {
  // The URL /countries/italy gives countryId the value 'italy'.
  const { countryId } = useParams();
  const country = countries.find((item) => item.id === countryId);
  if (!country) return <NotFoundPage title="Country not found" />;

  const localDishes = dishes.filter((dish) => dish.countryId === country.id);

  return (
    <>
      <Link to="/">Back to countries</Link>
      <h1 className="mt-4">A taste of {country.name}</h1>
      <p className="lead">Discover traditional dishes from {country.name}.</p>

      <Row xs={1} md={2} lg={3} className="g-3">
        {localDishes.map((dish) => (
          <Col key={dish.id}>
            <Card className="h-100">
              {dish.image && <Card.Img variant="top" className="dish-photo" src={dish.image} alt={dish.name} loading="lazy" />}
              <Card.Body>
                <Card.Title as="h2" className="h4">{dish.name}</Card.Title>
                <Card.Text>{dish.description}</Card.Text>
                <Button as={Link} to={'/dishes/' + dish.id}>View dish</Button>
              </Card.Body>
            </Card>
          </Col>
        ))}
      </Row>
      {localDishes.length === 0 && <p>No dishes have been added for this country yet.</p>}
    </>
  );
}
