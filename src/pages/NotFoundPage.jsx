import { Link } from 'react-router';
import { Alert } from 'react-bootstrap';

export default function NotFoundPage({ title = 'Page not found' }) {
  return (
    <Alert variant="info">
      <h1 className="h3">{title}</h1>
      <p>That address does not match an available page.</p>
      <Link to="/">Return to the homepage</Link>
    </Alert>
  );
}
