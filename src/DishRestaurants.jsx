import { useEffect, useState } from 'react';
import { Alert, Card, Col, Row } from 'react-bootstrap';

export default function DishRestaurants({ dish, country }) {
  const [listings, setListings] = useState(null);
  const [error, setError] = useState('');
  const currency = { italy: 'EUR', france: 'EUR', tunisia: 'TND', turkey: 'TRY', mexico: 'MXN', syria: 'SYP', japan: 'JPY' }[country.id];

  useEffect(() => {
    const controller = new AbortController();
    async function loadRestaurants() {
      try {
        const response = await fetch('/api/dish-restaurants.php?dishId=' + encodeURIComponent(dish.id), { signal: controller.signal });
        const data = await response.json();
        if (!response.ok) throw new Error(data.error || 'Could not load restaurants.');
        setListings(data.listings);
      } catch (error) {
        if (!controller.signal.aborted) setError(error.message);
      }
    }
    loadRestaurants();
    return () => controller.abort();
  }, [dish.id]);

  return (
    <section className="mt-4">
      <h2 className="h4">Where to try {dish.name} in {country.name}</h2>
      {error && <Alert variant="danger">{error}</Alert>}
      {listings === null ? (!error && <p role="status">Loading restaurants...</p>) : (
        <>
          {listings.length === 0 && <p>No approved restaurants offer this dish yet.</p>}
          <Row xs={1} md={2} lg={3} className="g-3">
            {listings.map((listing) => (
              <Col key={listing.id}>
                <Card className="h-100">
                  {listing.image && <Card.Img variant="top" src={listing.image} alt={dish.name + ' at ' + listing.restaurantName} />}
                  <Card.Body>
                    <Card.Title as="h3" className="h5">{listing.restaurantName}</Card.Title>
                    <p>{listing.city} — {listing.address}</p>
                    <p>{listing.price.toFixed(2)} {currency} per dish</p>
                    <a href={listing.mapsUrl} target="_blank" rel="noreferrer">Open in Google Maps</a>
                  </Card.Body>
                </Card>
              </Col>
            ))}
          </Row>
        </>
      )}
    </section>
  );
}
