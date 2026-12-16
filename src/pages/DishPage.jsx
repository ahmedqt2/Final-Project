import { Link, useParams } from 'react-router';
import { Card } from 'react-bootstrap';
import NotFoundPage from './NotFoundPage.jsx';
import DishRestaurants from '../DishRestaurants.jsx';
import DishRating from '../DishRating.jsx';
import SaveDishButton from '../SaveDishButton.jsx';

export default function DishPage({ countries, dishes, user }) {
  const { dishId } = useParams();
  const dish = dishes.find((item) => item.id === dishId);
  if (!dish) return <NotFoundPage title="Dish not found" />;

  const country = countries.find((item) => item.id === dish.countryId);
  if (!country) return <NotFoundPage title="Country not found" />;

  return (
    <>
      <Link to={'/countries/' + country.id}>Back to {country.name}</Link>
      <Card className="mt-4">
        {dish.image && <Card.Img variant="top" className="dish-cover" src={dish.image} alt={dish.name} />}
        <Card.Body>
          <p className="text-body-secondary">{country.name}</p>
          <h1>{dish.name}</h1>
          <Card.Text>{dish.description}</Card.Text>
          <SaveDishButton key={dish.id} dishId={dish.id} user={user} />
        </Card.Body>
      </Card>
      <DishRating key={dish.id} dishId={dish.id} user={user} />
      <DishRestaurants key={dish.id} dish={dish} country={country} user={user} />
    </>
  );
}
