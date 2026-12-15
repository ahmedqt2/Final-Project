import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { Alert, Badge, Button, Card, Col, Form, Row } from 'react-bootstrap';
import RestaurantDishes from '../RestaurantDishes.jsx';

export default function ManagePage({ user, countries, dishes }) {
  const [error, setError] = useState('');
  const [restaurant, setRestaurant] = useState(null);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [editing, setEditing] = useState(false);

  useEffect(() => {
    if (user?.role !== 'owner') return;
    const controller = new AbortController();
    async function loadRestaurant() {
      try {
        const response = await fetch('/api/restaurants.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load your restaurant.');
        setRestaurant(data.restaurant);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    }
    loadRestaurant();
    return () => controller.abort();
  }, [user?.id, user?.role]);

  async function handleSubmit(event) {
    event.preventDefault();
    if (busy) return;
    setError('');
    const fields = new FormData(event.currentTarget);
    if (restaurant) fields.set('countryId', restaurant.countryId);
    setBusy(true);
    try {
      const mapsUrl = new URL(fields.get('mapsUrl'));
      const host = mapsUrl.hostname.replace(/^www\./, '');
      const googleMaps = host === 'google.com' && (mapsUrl.pathname === '/maps' || mapsUrl.pathname.startsWith('/maps/'));
      const shortLink = host === 'maps.app.goo.gl' && mapsUrl.pathname.length > 1;
      if (mapsUrl.protocol !== 'https:' || (!googleMaps && !shortLink)) {
        setError('Enter a Google Maps link from google.com/maps or maps.app.goo.gl.');
        return;
      }
      const response = await fetch('/api/restaurants.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not save your restaurant.');
      setRestaurant(data.restaurant);
      setEditing(false);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (!user) return <Alert variant="info">Please <Link to="/account">log in</Link> as a restaurant owner.</Alert>;
  if (user.role !== 'owner') return <Alert variant="info">Restaurant submissions are for restaurant owners.</Alert>;
  if (loading) return <p role="status">Loading your restaurant...</p>;
  if (restaurant && !editing) return (
    <>
    <Card>
      <Card.Body>
        <h1 className="h3">{restaurant.name}</h1>
        <p>{restaurant.city} — {restaurant.address}</p>
        <p>Status: <Badge bg="secondary">{restaurant.status}</Badge></p>
        {restaurant.status === 'pending' && <p>Your submission is saved and awaiting administrator approval.</p>}
        {restaurant.status === 'approved' && <p>Your restaurant has been approved.</p>}
        {restaurant.status === 'rejected' && <p>Your restaurant submission was rejected.</p>}
        <a href={restaurant.mapsUrl} target="_blank" rel="noreferrer">Open in Google Maps</a>
        <div className="mt-3">
          <Button onClick={() => { setError(''); setEditing(true); }}>Edit restaurant</Button>
        </div>
      </Card.Body>
    </Card>
    <RestaurantDishes restaurant={restaurant} dishes={dishes} />
    </>
  );

  return (
    <Row className="justify-content-center">
      <Col lg={8}>
        <Card>
          <Card.Body>
            <h1 className="h3">{editing ? 'Edit your restaurant' : 'List your restaurant'}</h1>
            <p>Help travelers find your restaurant and its local dishes.</p>
            <p className="small text-body-secondary">Submissions are reviewed before appearing to travelers.</p>
            {editing && <p>Saving changes sends your restaurant for approval again. Its country stays the same so its dishes remain valid.</p>}
            {error && <Alert variant="danger">{error}</Alert>}
            <Form onSubmit={handleSubmit}>
              <Form.Group controlId="restaurant-name" className="mb-3">
                <Form.Label>Restaurant name</Form.Label>
                <Form.Control name="name" required maxLength={150} defaultValue={restaurant?.name ?? ''} disabled={busy} />
              </Form.Group>
              <Form.Group controlId="restaurant-country" className="mb-3">
                <Form.Label>Country</Form.Label>
                <Form.Select name="countryId" required defaultValue={restaurant?.countryId ?? ''} disabled={editing || busy}>
                  <option value="" disabled>Choose a country</option>
                  {countries.map((country) => <option key={country.id} value={country.id}>{country.name}</option>)}
                </Form.Select>
              </Form.Group>
              <Form.Group controlId="restaurant-city" className="mb-3">
                <Form.Label>City</Form.Label>
                <Form.Control name="city" required maxLength={100} defaultValue={restaurant?.city ?? ''} disabled={busy} />
              </Form.Group>
              <Form.Group controlId="restaurant-address" className="mb-3">
                <Form.Label>Street address</Form.Label>
                <Form.Control name="address" required maxLength={255} defaultValue={restaurant?.address ?? ''} disabled={busy} />
              </Form.Group>
              <Form.Group controlId="restaurant-maps" className="mb-3">
                <Form.Label>Google Maps link</Form.Label>
                <Form.Control type="url" name="mapsUrl" required maxLength={2000} placeholder="https://www.google.com/maps/..." defaultValue={restaurant?.mapsUrl ?? ''} disabled={busy} />
                <Form.Text>Open your restaurant in Google Maps and copy its share link.</Form.Text>
              </Form.Group>
              <Button type="submit" disabled={busy}>{busy ? 'Saving...' : 'Save restaurant'}</Button>
              {editing && <Button className="ms-2" variant="outline-secondary" disabled={busy} onClick={() => { setError(''); setEditing(false); }}>Cancel</Button>}
            </Form>
          </Card.Body>
        </Card>
      </Col>
    </Row>
  );
}
