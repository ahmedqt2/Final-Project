import { useState } from 'react';
import { Alert, Button, Card, Col, Form, Row } from 'react-bootstrap';

export default function AdminDishForm({ countries, onDishAdded }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  async function saveDish(event) {
    event.preventDefault();
    if (busy) return;
    const form = event.currentTarget;
    const fields = new FormData(form);
    const photo = fields.get('image');
    if (photo && photo.size > 2 * 1024 * 1024) {
      setError('Choose a photo up to 2 MB.');
      setMessage('');
      return;
    }
    setBusy(true);
    setError('');
    setMessage('');
    try {
      const response = await fetch('/api/admin-dishes.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not add the dish.');
      onDishAdded(data.dish);
      form.reset();
      setMessage(data.dish.name + ' was added. Owners can now choose it for their restaurants.');
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <Card className="mb-5">
      <Card.Body>
        <h2 className="h4">Add a dish</h2>
        <p>Add a traditional dish to a country's catalog.</p>
        {error && <Alert variant="danger">{error}</Alert>}
        {message && <Alert variant="success" role="status">{message}</Alert>}
        <Form onSubmit={saveDish} encType="multipart/form-data">
          <Row className="g-3 mb-3">
            <Col md={4}>
              <Form.Group controlId="admin-dish-country">
                <Form.Label>Country</Form.Label>
                <Form.Select name="countryId" defaultValue="" required disabled={busy}>
                  <option value="" disabled>Choose a country</option>
                  {countries.map((country) => <option key={country.id} value={country.id}>{country.name}</option>)}
                </Form.Select>
              </Form.Group>
            </Col>
            <Col md={8}>
              <Form.Group controlId="admin-dish-name">
                <Form.Label>Dish name</Form.Label>
                <Form.Control name="name" maxLength={100} required disabled={busy} />
              </Form.Group>
            </Col>
          </Row>
          <Form.Group controlId="admin-dish-description" className="mb-3">
            <Form.Label>Short description or history</Form.Label>
            <Form.Control as="textarea" rows={3} name="description" maxLength={2000} required disabled={busy} />
          </Form.Group>
          <Form.Group controlId="admin-dish-image" className="mb-3">
            <Form.Label>Dish photo (optional)</Form.Label>
            <Form.Control name="image" type="file" accept="image/jpeg,image/png,image/webp" disabled={busy} />
            <Form.Text>JPEG, PNG or WebP, up to 2 MB.</Form.Text>
          </Form.Group>
          <Button type="submit" disabled={busy || countries.length === 0}>{busy ? 'Saving...' : 'Add dish'}</Button>
        </Form>
      </Card.Body>
    </Card>
  );
}
