import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { Alert } from 'react-bootstrap';
import { Rating } from '@smastrom/react-rating';

export default function DishRating({ dishId, user }) {
  const [rating, setRating] = useState(null);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    const controller = new AbortController();
    setRating(null);
    setError('');
    async function loadRating() {
      try {
        const response = await fetch('/api/dish-ratings.php?dishId=' + encodeURIComponent(dishId), { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load ratings.');
        setRating(data);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadRating();
    return () => controller.abort();
  }, [dishId, user?.id]);

  async function saveRating(stars) {
    if (busy) return;
    setBusy(true);
    setError('');
    setMessage('');
    const fields = new FormData();
    fields.set('dishId', dishId);
    fields.set('stars', stars);
    try {
      const response = await fetch('/api/dish-ratings.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not save the rating.');
      setRating(data);
      setMessage('Your rating was saved.');
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (rating === null) {
    if (error !== '') return <Alert variant="danger">{error}</Alert>;
    return <p role="status">Loading dish ratings...</p>;
  }
  let averageText = 'Not rated yet';
  if (rating.average !== null) {
    averageText = rating.average.toFixed(1) + ' / 5';
  }
  let ratingControl = <p><Link to="/account">Log in</Link> as a traveler to rate this dish.</p>;
  if (user) {
    if (user.role === 'traveler') {
      ratingControl = <Rating style={{ maxWidth: 160 }} value={rating.myRating} onChange={saveRating} isRequired isDisabled={busy} invisibleLabel="Your rating for this dish" />;
    } else {
      ratingControl = <p>Ratings are for travelers.</p>;
    }
  }

  return (
    <section className="mt-3">
      <h2 className="h5">Rate this dish</h2>
      <p>{averageText} ({rating.count} ratings)</p>
      <p>Tried it anywhere? You can rate the dish without choosing a restaurant.</p>
      {error && <Alert variant="danger">{error}</Alert>}
      {message && <Alert variant="success" role="status">{message}</Alert>}
      {ratingControl}
      {rating.myRating > 0 && <p className="mt-2">Your rating: {rating.myRating} / 5. Select stars again to change it.</p>}
    </section>
  );
}
