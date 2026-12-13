import { useState } from 'react';
import { Link } from 'react-router';
import { Alert, Button, Card, Col, Form, Row } from 'react-bootstrap';

export default function ManagePage({ user, countries }) {
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  function handleSubmit(event) {
    event.preventDefault();
    setMessage('');
    setError('');
    const fields = new FormData(event.currentTarget);
    const mapsUrl = new URL(fields.get('mapsUrl'));
    const host = mapsUrl.hostname.replace(/^www\./, '');
    const googleMaps = host === 'google.com' && (mapsUrl.pathname === '/maps' || mapsUrl.pathname.startsWith('/maps/'));
    const shortLink = host === 'maps.app.goo.gl' && mapsUrl.pathname.length > 1;
    if (mapsUrl.protocol !== 'https:' || (!googleMaps && !shortLink)) {
      setError('Enter a Google Maps link from google.com/maps or maps.app.goo.gl.');
      return;
    }
    setMessage('Form checked. Restaurant submissions are not saved yet.');
  }

  if (!user) return <Alert variant="info">Please <Link to="/account">log in</Link> as a restaurant owner.</Alert>;
  if (user.role !== 'owner') return <Alert variant="info">Restaurant submissions are for restaurant owners.</Alert>;

  return (
    <Row className="justify-content-center">
      <Col lg={8}>
        <Card>
          <Card.Body>
            <h1 className="h3">List your restaurant</h1>
            <p>Help travelers find your restaurant and its local dishes.</p>
            <p className="small text-body-secondary">Form preview. Submissions cannot be saved yet.</p>
            {message && <Alert variant="info" role="status">{message}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}
            <Form onSubmit={handleSubmit}>
              <Form.Group controlId="restaurant-name" className="mb-3">
                <Form.Label>Restaurant name</Form.Label>
                <Form.Control name="name" required maxLength={150} />
              </Form.Group>
              <Form.Group controlId="restaurant-country" className="mb-3">
                <Form.Label>Country</Form.Label>
                <Form.Select name="countryId" required defaultValue="">
                  <option value="" disabled>Choose a country</option>
                  {countries.map((country) => <option key={country.id} value={country.id}>{country.name}</option>)}
                </Form.Select>
              </Form.Group>
              <Form.Group controlId="restaurant-city" className="mb-3">
                <Form.Label>City</Form.Label>
                <Form.Control name="city" required maxLength={100} />
              </Form.Group>
              <Form.Group controlId="restaurant-address" className="mb-3">
                <Form.Label>Street address</Form.Label>
                <Form.Control name="address" required maxLength={255} />
              </Form.Group>
              <Form.Group controlId="restaurant-maps" className="mb-3">
                <Form.Label>Google Maps link</Form.Label>
                <Form.Control type="url" name="mapsUrl" required maxLength={2000} placeholder="https://www.google.com/maps/..." />
                <Form.Text>Open your restaurant in Google Maps and copy its share link.</Form.Text>
              </Form.Group>
              <Button type="submit">Check restaurant details</Button>
            </Form>
          </Card.Body>
        </Card>
      </Col>
    </Row>
  );
}
