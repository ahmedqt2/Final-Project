import { useState } from 'react';
import { Link, useSearchParams } from 'react-router';
import { Alert, Button, Card, Col, Form, Row } from 'react-bootstrap';

export default function AccountPage({ user, onLogin }) {
  const [searchParams, setSearchParams] = useSearchParams();
  const registering = searchParams.get('mode') === 'register';
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  function switchForm() {
    setMessage('');
    setError('');
    setSearchParams(registering ? {} : { mode: 'register' });
  }

  async function handleSubmit(event) {
    event.preventDefault();
    if (busy) return;
    setMessage('');
    setError('');
    const form = event.currentTarget;
    setBusy(true);
    try {
      const response = await fetch(registering ? '/api/register.php' : '/api/login.php', {
        method: 'POST',
        body: new FormData(form),
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'The request failed.');
      form.reset();
      if (registering) setMessage(data.message);
      else onLogin(data.user);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (user) return (
    <Alert variant="success">
      <h1 className="h4">Welcome, {user.name}.</h1>
      <p>You are logged in as a {user.role}.</p>
      <Link to="/">Browse countries</Link>
      {user.role === 'owner' && <p className="mt-2 mb-0"><Link to="/manage">List your restaurant</Link></p>}
      {user.role === 'admin' && <p className="mt-2 mb-0"><Link to="/admin">Review restaurants</Link></p>}
    </Alert>
  );

  return (
    <Row className="justify-content-center">
      <Col md={8} lg={6}>
        <Card>
          <Card.Body>
            <h1 className="h3">{registering ? 'Create an account' : 'Log in'}</h1>
            <p>{registering ? 'Save your food discoveries or list your restaurant.' : 'Welcome back to TasteJourney.'}</p>
            {message && <Alert variant="info" role="status">{message}</Alert>}
            {error && <Alert variant="danger">{error}</Alert>}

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
              <Button type="submit" disabled={busy}>{busy ? 'Please wait...' : registering ? 'Register' : 'Log in'}</Button>
            </Form>

            <p className="mt-3 mb-0">
              {registering ? 'Already have an account?' : 'New to TasteJourney?'}{' '}
              <Button variant="link" className="p-0" disabled={busy} onClick={switchForm}>
                {registering ? 'Log in instead' : 'Create an account'}
              </Button>
            </p>
          </Card.Body>
        </Card>
      </Col>
    </Row>
  );
}
