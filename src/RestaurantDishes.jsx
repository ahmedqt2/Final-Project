import { useEffect, useState } from 'react';
import { Alert, Button, Card, Col, Form, Modal, Row } from 'react-bootstrap';

export default function RestaurantDishes({ restaurant, dishes }) {
  const [offerings, setOfferings] = useState(null);
  const [dishId, setDishId] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [removing, setRemoving] = useState(null);
  const localDishes = dishes.filter((dish) => dish.countryId === restaurant.countryId);
  const selected = offerings?.find((item) => item.dishId === dishId);
  const currency = { italy: 'EUR', france: 'EUR', tunisia: 'TND', turkey: 'TRY', mexico: 'MXN', syria: 'SYP', japan: 'JPY' }[restaurant.countryId];

  useEffect(() => {
    const controller = new AbortController();
    async function loadDishes() {
      try {
        const response = await fetch('/api/offerings.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load your dishes.');
        setOfferings(data.offerings);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadDishes();
    return () => controller.abort();
  }, [restaurant.id]);

  async function saveDish(event) {
    event.preventDefault();
    if (busy) return;
    setBusy(true);
    setError('');
    setMessage('');
    try {
      const response = await fetch('/api/offerings.php', { method: 'POST', body: new FormData(event.currentTarget) });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not save the dish.');
      setOfferings((current) => [...current.filter((item) => item.dishId !== data.offering.dishId), data.offering]);
      setMessage('Dish saved.');
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function removeDish() {
    if (busy || !removing) return;
    setBusy(true);
    setError('');
    setMessage('');
    const fields = new FormData();
    fields.set('action', 'remove');
    fields.set('offeringId', removing.id);
    try {
      const response = await fetch('/api/offerings.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not remove the dish.');
      setOfferings((current) => current.filter((item) => item.id !== data.removedId));
      if (dishId === removing.dishId) setDishId('');
      setRemoving(null);
      setMessage('Dish removed from your restaurant.');
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="mt-4">
      <h2 className="h4">Your restaurant dishes</h2>
      <p>Choose a dish to add it, or choose it again to update its price and photo.</p>
      {error && <Alert variant="danger">{error}</Alert>}
      {message && <Alert variant="success" role="status">{message}</Alert>}
      {offerings === null ? (!error && <p role="status">Loading dishes...</p>) : (
        <>
          <Form onSubmit={saveDish}>
            <Form.Group controlId="offering-dish" className="mb-3">
              <Form.Label>Dish</Form.Label>
              <Form.Select name="dishId" value={dishId} required disabled={busy} onChange={(event) => { setDishId(event.target.value); setMessage(''); }}>
                <option value="">Choose a dish</option>
                {localDishes.map((dish) => <option key={dish.id} value={dish.id}>{dish.name}</option>)}
              </Form.Select>
            </Form.Group>
            <div key={dishId}>
              <Form.Group controlId="offering-price" className="mb-3">
                <Form.Label>Price ({currency})</Form.Label>
                <Form.Control name="price" type="number" min="0" max="99999999.99" step="0.01" required disabled={!dishId || busy} defaultValue={selected?.price ?? ''} />
              </Form.Group>
              <Form.Group controlId="offering-image" className="mb-3">
                <Form.Label>Dish photo URL (optional)</Form.Label>
                <Form.Control name="image" type="url" maxLength={2000} disabled={!dishId || busy} defaultValue={selected?.image ?? ''} placeholder="https://..." />
              </Form.Group>
            </div>
            <Button type="submit" disabled={!dishId || busy}>{busy ? 'Saving...' : 'Save dish'}</Button>
          </Form>
          {offerings.length === 0 && <p className="mt-3">No dishes added yet.</p>}
          <Row xs={1} md={2} lg={3} className="g-3 mt-2">
            {offerings.map((item) => (
              <Col key={item.id}>
                <Card className="h-100">
                  {item.image && <Card.Img variant="top" className="object-fit-cover" style={{ height: 220 }} src={item.image} alt={dishes.find((dish) => dish.id === item.dishId)?.name || 'Dish'} />}
                  <Card.Body>
                    <Card.Title as="h3" className="h5">{dishes.find((dish) => dish.id === item.dishId)?.name}</Card.Title>
                    <Card.Text>{item.price.toFixed(2)} {currency}</Card.Text>
                    <Button variant="outline-danger" disabled={busy} onClick={() => { setError(''); setMessage(''); setRemoving(item); }}>Remove dish</Button>
                  </Card.Body>
                </Card>
              </Col>
            ))}
          </Row>
        </>
      )}
      <Modal show={removing !== null} onHide={() => { if (!busy) setRemoving(null); }} centered>
        <Modal.Header><Modal.Title>Remove restaurant dish?</Modal.Title></Modal.Header>
        <Modal.Body>
          <p>This removes the dish from your restaurant and deletes its restaurant-specific ratings. The dish remains in the main catalog.</p>
          {error && <Alert variant="danger">{error}</Alert>}
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" disabled={busy} onClick={() => setRemoving(null)}>Cancel</Button>
          <Button variant="danger" disabled={busy} onClick={removeDish}>{busy ? 'Removing...' : 'Remove dish'}</Button>
        </Modal.Footer>
      </Modal>
    </section>
  );
}
