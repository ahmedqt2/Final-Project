import { useEffect, useState } from 'react';
import { Alert, Button, Card, Col, Row } from 'react-bootstrap';

export default function SavedRestaurants({ user }) {
  const [restaurants, setRestaurants] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    setRestaurants(null);
    setError('');
    if (user?.role !== 'traveler') return;
    const controller = new AbortController();
    async function loadRestaurants() {
      try {
        const response = await fetch('/api/saved-restaurants.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load saved restaurants.');
        setRestaurants(data.restaurants);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadRestaurants();
    return () => controller.abort();
  }, [user?.id, user?.role]);

  async function removeRestaurant(restaurantId) {
    if (busy) return;
    setBusy(true);
    setError('');
    const fields = new FormData();
    fields.set('restaurantId', restaurantId);
    fields.set('action', 'remove');
    try {
      const response = await fetch('/api/saved-restaurants.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not remove the restaurant.');
      setRestaurants((currentRestaurants) => currentRestaurants.filter((restaurant) => restaurant.id !== restaurantId));
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (user?.role !== 'traveler') return null;
  let content;
  if (restaurants === null) {
    content = <p role="status">Loading saved restaurants...</p>;
    if (error) content = null;
  } else if (restaurants.length === 0) {
    content = <p>No saved restaurants yet. Save one from a dish's restaurant list.</p>;
  } else {
    content = (
      <Row xs={1} md={2} lg={3} className="g-3">
        {restaurants.map((restaurant) => (
          <Col key={restaurant.id}>
            <Card className="h-100">
              <Card.Body>
                <Card.Title as="h3" className="h4">{restaurant.name}</Card.Title>
                <p>{restaurant.city}, {restaurant.country}</p>
                <p>{restaurant.address}</p>
                <a href={restaurant.mapsUrl} target="_blank" rel="noreferrer">Open in Google Maps</a>
                <div className="mt-3">
                  <Button variant="outline-secondary" disabled={busy} onClick={() => removeRestaurant(restaurant.id)} aria-label={'Remove ' + restaurant.name + ' from saved restaurants'}>Remove</Button>
                </div>
              </Card.Body>
            </Card>
          </Col>
        ))}
      </Row>
    );
  }
  return (
    <section className="mt-4">
      <h2>Saved restaurants</h2>
      {error && <Alert variant="danger">{error}</Alert>}
      {content}
    </section>
  );
}
