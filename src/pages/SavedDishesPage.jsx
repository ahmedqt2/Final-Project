import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { Alert, Button, Card, Col, Row } from 'react-bootstrap';
import SavedRestaurants from '../SavedRestaurants.jsx';

export default function SavedDishesPage({ user }) {
  const [dishes, setDishes] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    setDishes(null);
    setError('');
    if (user?.role !== 'traveler') return;
    const controller = new AbortController();
    async function loadDishes() {
      try {
        const response = await fetch('/api/saved-dishes.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load saved dishes.');
        setDishes(data.dishes);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadDishes();
    return () => controller.abort();
  }, [user?.id, user?.role]);

  async function removeDish(dishId) {
    if (busy) return;
    setBusy(true);
    setError('');
    const fields = new FormData();
    fields.set('dishId', dishId);
    fields.set('action', 'remove');
    try {
      const response = await fetch('/api/saved-dishes.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not remove the dish.');
      setDishes((currentDishes) => currentDishes.filter((dish) => dish.id !== dishId));
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (!user) return <Alert variant="info">Please <Link to="/account">log in</Link> to see your saved places.</Alert>;
  if (user.role !== 'traveler') return <Alert variant="info">Saved places are for travelers.</Alert>;
  if (dishes === null) {
    if (error) return <Alert variant="danger">{error}</Alert>;
    return <p role="status">Loading saved dishes...</p>;
  }
  return (
    <>
      <h1>Saved places</h1>
      <h2>Saved dishes</h2>
      {error && <Alert variant="danger">{error}</Alert>}
      {dishes.length === 0 && <p>No saved dishes yet. <Link to="/">Explore countries</Link> to find one.</p>}
      <Row xs={1} md={2} lg={3} className="g-3">
        {dishes.map((dish) => (
          <Col key={dish.id}>
            <Card className="h-100">
              {dish.image && <Card.Img variant="top" className="dish-photo" src={dish.image} alt={dish.name} loading="lazy" />}
              <Card.Body>
                <Card.Title as="h3" className="h4">{dish.name}</Card.Title>
                <p>{dish.country}</p>
                <Card.Text>{dish.description}</Card.Text>
                <div className="d-flex flex-wrap gap-2">
                  <Button as={Link} to={'/dishes/' + dish.id}>View dish</Button>
                  <Button variant="outline-secondary" disabled={busy} onClick={() => removeDish(dish.id)} aria-label={'Remove ' + dish.name + ' from saved dishes'}>Remove</Button>
                </div>
              </Card.Body>
            </Card>
          </Col>
        ))}
      </Row>
      <SavedRestaurants user={user} />
    </>
  );
}
