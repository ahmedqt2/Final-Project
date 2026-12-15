import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { Alert, Button } from 'react-bootstrap';

export default function SaveDishButton({ dishId, user }) {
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
        const response = await fetch('/api/saved-dishes.php', { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not check saved dishes.');
        setSaved(data.dishes.some((dish) => dish.id === dishId));
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadSaved();
    return () => controller.abort();
  }, [dishId, user?.id, user?.role]);

  async function changeSaved() {
    if (busy || saved === null) return;
    setBusy(true);
    setError('');
    let action = 'save';
    if (saved) action = 'remove';
    const fields = new FormData();
    fields.set('dishId', dishId);
    fields.set('action', action);
    try {
      const response = await fetch('/api/saved-dishes.php', { method: 'POST', body: fields });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not update saved dishes.');
      setSaved(data.saved);
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (!user) return <p><Link to="/account">Log in</Link> to save this dish.</p>;
  if (user.role !== 'traveler') return null;
  let buttonText = 'Save dish';
  if (saved) buttonText = 'Remove from saved dishes';
  if (saved === null) buttonText = 'Checking saved dishes...';
  if (busy) buttonText = 'Saving...';
  return (
    <div className="mt-3">
      {error && <Alert variant="danger">{error}</Alert>}
      <Button variant="outline-primary" onClick={changeSaved} disabled={busy || saved === null} aria-pressed={saved === true}>{buttonText}</Button>
    </div>
  );
}
