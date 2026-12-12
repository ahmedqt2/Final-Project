import { Link, useParams } from 'react-router';
import { Card } from 'react-bootstrap';
import countries from '../data/countries.js';
import dishes from '../data/dishes.js';
import NotFoundPage from './NotFoundPage.jsx';

export default function DishPage() {
  const { dishId } = useParams();
  const dish = dishes.find((item) => item.id === dishId);
  if (!dish) return <NotFoundPage title="Dish not found" />;

  const country = countries.find((item) => item.id === dish.countryId);
  if (!country) return <NotFoundPage title="Country not found" />;

  return (
    <>
      <Link to={'/countries/' + country.id}>Back to {country.name}</Link>
      <Card className="mt-4">
        <Card.Body>
          <p className="text-body-secondary">{country.name}</p>
          <h1>{dish.name}</h1>
          <Card.Text>{dish.description}</Card.Text>
        </Card.Body>
      </Card>
    </>
  );
}
