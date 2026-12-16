import { useEffect, useState } from 'react';
import { Alert, Card, Col, Form, Row } from 'react-bootstrap';
import OfferingRating from './OfferingRating.jsx';
import SaveRestaurantButton from './SaveRestaurantButton.jsx';

export default function DishRestaurants({ dish, country, user }) {
  const [listings, setListings] = useState(null);
  const [error, setError] = useState('');
  const [city, setCity] = useState('');
  const [sort, setSort] = useState('name');
  const currency = { italy: 'EUR', france: 'EUR', tunisia: 'TND', turkey: 'TRY', mexico: 'MXN', syria: 'SYP', japan: 'JPY' }[country.id];
  const cities = [...new Set((listings || []).map((listing) => listing.city))].sort();
  const visibleListings = (listings || []).filter((listing) => {
    if (city === '') {
      return true; // All cities: keep this restaurant.
    }
    return listing.city === city;
  });
  visibleListings.sort((first, second) => {
    if (sort === 'lowest') return first.price - second.price;
    if (sort === 'highest') return second.price - first.price;
    if (sort === 'rating') {
      if (first.average === null && second.average !== null) return 1;
      if (second.average === null && first.average !== null) return -1;
      if (first.average !== second.average) return second.average - first.average;
    }
    return first.restaurantName.localeCompare(second.restaurantName);
  });

  function updateRating(offeringId, rating) {
    setListings((currentListings) => currentListings.map((listing) => {
      if (listing.id === offeringId) {
        return { ...listing, average: rating.average, ratingCount: rating.count };
      }
      return listing;
    }));
  }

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
          {listings.length > 0 && (
            <Row className="g-3 mb-3">
              <Col sm={6}>
                <Form.Group controlId="restaurant-city-filter">
                  <Form.Label>City</Form.Label>
                  <Form.Select value={city} onChange={(event) => setCity(event.target.value)}>
                    <option value="">All cities</option>
                    {cities.map((name) => <option key={name} value={name}>{name}</option>)}
                  </Form.Select>
                </Form.Group>
              </Col>
              <Col sm={6}>
                <Form.Group controlId="restaurant-sort">
                  <Form.Label>Sort by</Form.Label>
                  <Form.Select value={sort} onChange={(event) => setSort(event.target.value)}>
                    <option value="name">Restaurant name</option>
                    <option value="lowest">Lowest price</option>
                    <option value="highest">Highest price</option>
                    <option value="rating">Highest rated</option>
                  </Form.Select>
                </Form.Group>
              </Col>
            </Row>
          )}
          {listings.length > 0 && visibleListings.length === 0 && <p>No restaurants match this city.</p>}
          <Row xs={1} md={2} lg={3} className="g-3">
            {visibleListings.map((listing) => (
              <Col key={listing.id}>
                <Card className="h-100">
                  {listing.image && <Card.Img variant="top" className="object-fit-cover" style={{ height: 220 }} src={listing.image} alt={dish.name + ' at ' + listing.restaurantName} />}
                  <Card.Body>
                    <Card.Title as="h3" className="h5">{listing.restaurantName}</Card.Title>
                    <p>{listing.city} — {listing.address}</p>
                    <p>{listing.price.toFixed(2)} {currency} per dish</p>
                    <a href={listing.mapsUrl} target="_blank" rel="noreferrer">Open in Google Maps</a>
                    <SaveRestaurantButton restaurantId={listing.restaurantId} user={user} />
                    <OfferingRating offeringId={listing.id} user={user} onRatingSaved={updateRating} />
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
