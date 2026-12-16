import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { Alert, Badge, Button, Card, Stack } from 'react-bootstrap';
import AdminDishForm from '../AdminDishForm.jsx';

export default function AdminPage({ user, countries, onDishAdded }) {
  const [restaurants, setRestaurants] = useState(null);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (user?.role !== 'admin') return;
    const controller = new AbortController();
    async function loadRestaurants() {
      try {
        const response = await fetch('/api/admin.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load restaurants.');
        setRestaurants(data.restaurants);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadRestaurants();
    return () => controller.abort();
  }, [user?.id, user?.role]);

  async function changeStatus(id, status) {
    if (busy) return;
    setBusy(true);
    setError('');
    setMessage('');
    const fields = new FormData();
    fields.set('id', id);
    fields.set('status', status);
    try {
      const response = await fetch('/api/admin.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not update the restaurant.');
      setRestaurants((current) => current.map((restaurant) => restaurant.id === data.id ? { ...restaurant, status: data.status } : restaurant));
      setMessage('Restaurant ' + data.status + '.');
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (!user) return <Alert variant="info">Please <Link to="/account">log in</Link> as an administrator.</Alert>;
  if (user.role !== 'admin') return <Alert variant="info">This page is for administrators.</Alert>;

  return (
    <>
      <h1 className="mb-4">Administration</h1>
      <AdminDishForm countries={countries} onDishAdded={onDishAdded} />
      <h2>Restaurant review</h2>
      <p>Check each restaurant's Google Maps listing before approving it. Pending submissions appear first.</p>
      {error && <Alert variant="danger">{error}</Alert>}
      {message && <Alert variant="success" role="status">{message}</Alert>}
      {restaurants === null ? (!error && <p role="status">Loading submissions...</p>) : (
        <>
          {restaurants.length === 0 && <p>No restaurant submissions yet.</p>}
          {restaurants.map((restaurant) => (
            <Card key={restaurant.id} className="mb-3">
              <Card.Body>
                <Card.Title as="h3">{restaurant.name}</Card.Title>
                <p>{restaurant.city}, {restaurant.country} — {restaurant.address}</p>
                <p>Owner: {restaurant.ownerName} ({restaurant.ownerEmail})</p>
                <p>Status: <Badge bg="secondary">{restaurant.status}</Badge></p>
                <p><a href={restaurant.mapsUrl} target="_blank" rel="noreferrer">Check Google Maps</a></p>
                <Stack direction="horizontal" gap={2} className="flex-wrap">
                  <Button variant="success" disabled={busy || restaurant.status === 'approved'} onClick={() => changeStatus(restaurant.id, 'approved')}>Approve</Button>
                  <Button variant="outline-danger" disabled={busy || restaurant.status === 'rejected'} onClick={() => changeStatus(restaurant.id, 'rejected')}>Reject</Button>
                </Stack>
              </Card.Body>
            </Card>
          ))}
        </>
      )}
    </>
  );
}
