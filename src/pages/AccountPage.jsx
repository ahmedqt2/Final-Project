import { useState } from 'react';
import { useSearchParams } from 'react-router';
import { Alert, Button, Card, Col, Form, Row } from 'react-bootstrap';

export default function AccountPage() {
  const [searchParams, setSearchParams] = useSearchParams();
  const registering = searchParams.get('mode') === 'register';
  const [message, setMessage] = useState('');

  function switchForm() {
    setMessage('');
    setSearchParams(registering ? {} : { mode: 'register' });
  }

  function handleSubmit(event) {
    event.preventDefault();
    setMessage('Account access is not available yet. No account was created or logged in.');
  }

  return (
    <Row className="justify-content-center">
      <Col md={8} lg={6}>
        <Card>
          <Card.Body>
            <h1 className="h3">{registering ? 'Create an account' : 'Log in'}</h1>
            <p>{registering ? 'Save your food discoveries or list your restaurant.' : 'Welcome back to TasteJourney.'}</p>
            <p className="small text-body-secondary">Preview only. Account registration and login are not available yet.</p>
            {message && <Alert variant="info" role="status">{message}</Alert>}

            <Form key={registering ? 'register' : 'login'} onSubmit={handleSubmit}>
              {registering && (
                <Form.Group controlId="account-name" className="mb-3">
                  <Form.Label>Name</Form.Label>
                  <Form.Control name="name" autoComplete="name" required maxLength={100} />
                </Form.Group>
              )}
              <Form.Group controlId="account-email" className="mb-3">
                <Form.Label>Email</Form.Label>
                <Form.Control type="email" name="email" autoComplete="email" required maxLength={190} />
              </Form.Group>
              <Form.Group controlId="account-password" className="mb-3">
                <Form.Label>Password</Form.Label>
                <Form.Control type="password" name="password" required
                  minLength={registering ? 8 : undefined}
                  autoComplete={registering ? 'new-password' : 'current-password'} />
                {registering && <Form.Text>Use at least 8 characters.</Form.Text>}
              </Form.Group>
              {registering && (
                <Form.Group controlId="account-role" className="mb-3">
                  <Form.Label>Account type</Form.Label>
                  <Form.Select name="role" defaultValue="traveler">
                    <option value="traveler">Traveler</option>
                    <option value="owner">Restaurant owner</option>
                  </Form.Select>
                </Form.Group>
              )}
              <Button type="submit">{registering ? 'Register' : 'Log in'}</Button>
            </Form>

            <p className="mt-3 mb-0">
              {registering ? 'Already have an account?' : 'New to TasteJourney?'}{' '}
              <Button variant="link" className="p-0" onClick={switchForm}>
                {registering ? 'Log in instead' : 'Create an account'}
              </Button>
            </p>
          </Card.Body>
        </Card>
      </Col>
    </Row>
  );
}
