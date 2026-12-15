import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { Alert, Button } from 'react-bootstrap';

export default function SaveRestaurantButton({ restaurantId, user }) {
  const [saved, setSaved] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    setSaved(null);
    setError('');
    if (user?.role !== 'traveler') return;
    const controller = new AbortController();
    async function loadSaved() {
      try {
        const response = await fetch('/api/saved-restaurants.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not check saved restaurants.');
        setSaved(data.restaurants.some((restaurant) => restaurant.id === restaurantId));
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadSaved();
    return () => controller.abort();
  }, [restaurantId, user?.id, user?.role]);

  async function changeSaved() {
    if (busy || saved === null) return;
    setBusy(true);
    setError('');
    let action = 'save';
    if (saved) action = 'remove';
    const fields = new FormData();
    fields.set('restaurantId', restaurantId);
    fields.set('action', action);
    try {
      const response = await fetch('/api/saved-restaurants.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not update saved restaurants.');
      setSaved(data.saved);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (!user) return <p><Link to="/account">Log in</Link> to save this restaurant.</p>;
  if (user.role !== 'traveler') return null;
  let buttonText = 'Save restaurant';
  if (saved) buttonText = 'Remove from saved restaurants';
  if (saved === null) buttonText = 'Checking saved restaurants...';
  if (busy) buttonText = 'Saving...';
  return (
    <div className="mt-3">
      {error && <Alert variant="danger">{error}</Alert>}
      <Button variant="outline-primary" onClick={changeSaved} disabled={busy || saved === null} aria-pressed={saved === true}>{buttonText}</Button>
    </div>
  );
}
