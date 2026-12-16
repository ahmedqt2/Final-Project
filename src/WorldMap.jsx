import { useEffect } from 'react';
import { useNavigate } from 'react-router';
import { GeoJSON, MapContainer, useMap } from 'react-leaflet';
import { feature } from 'topojson-client';
import atlas from 'world-atlas/countries-110m.json';

// The dataset uses numeric country IDs; our database uses names such as italy.
const mapIds = {
  italy: '380', tunisia: '788', turkey: '792', france: '250',
  mexico: '484', syria: '760', japan: '392',
};
const world = feature(atlas, atlas.objects.countries);
const countriesOnMap = world.features.filter((shape) => shape.id !== '010');

// Keep date-line endpoints on their island's side, avoiding lines across the map.
for (const shape of countriesOnMap) {
  let polygons = shape.geometry.coordinates;
  if (shape.geometry.type === 'Polygon') polygons = [polygons];
  for (const polygon of polygons) {
    for (const ring of polygon) {
      if (!ring.some((point) => Math.abs(point[0]) === 180)) continue;
      let edge = -180;
      if (ring.some((point) => point[0] > 0 && point[0] < 180)) edge = 180;
      ring.forEach((point, index) => {
        if (edge === 180 && point[0] < 0) ring[index] = [point[0] + 360, point[1]];
        if (edge === -180 && point[0] > 0) ring[index] = [point[0] - 360, point[1]];
      });
    }
  }
}

// Keep the world wide enough for the container, including after resizing.
function MapSize() {
  const map = useMap();
  useEffect(() => {
    function fitWidth() {
      const zoom = Math.log2(map.getSize().x / 256);
      map.setMinZoom(zoom);
      map.setZoom(zoom);
    }
    fitWidth();
    map.on('resize', fitWidth);
    return () => map.off('resize', fitWidth);
  }, [map]);
  return null;
}

export default function WorldMap({ countries }) {
  const navigate = useNavigate();
  const availableShapes = countriesOnMap.filter((shape) =>
    countries.some((country) => mapIds[country.id] === shape.id)
  );

  return (
    <>
      <p>Click a blue country to explore its dishes. You can also use the country buttons below.</p>
      <MapContainer
        center={[20, 0]}
        zoom={1}
        zoomSnap={0}
        maxZoom={6}
        maxBounds={[[-85, -180], [85, 180]]}
        maxBoundsViscosity={1}
        scrollWheelZoom={false}
        className="border rounded mb-3"
        style={{ height: 'min(55vw, 480px)', minHeight: 280, background: '#b9dce8' }}
        aria-label="World food map"
      >
        <MapSize />
        <GeoJSON
          data={{ type: 'FeatureCollection', features: countriesOnMap }}
          interactive={false}
          style={{ color: '#ffffff', weight: 0.5, fillColor: '#f4f1e9', fillOpacity: 1 }}
          attribution="Country boundaries: Natural Earth"
        />
        <GeoJSON
          key={countries.map((country) => country.id).join(',')}
          data={{ type: 'FeatureCollection', features: availableShapes }}
          style={{ color: '#ffffff', weight: 1, fillColor: '#0d6efd', fillOpacity: 0.8 }}
          onEachFeature={(shape, layer) => {
            const country = countries.find((item) => mapIds[item.id] === shape.id);
            layer.bindTooltip(country.name);
            layer.on('click', () => navigate('/countries/' + country.id));
          }}
        />
      </MapContainer>
    </>
  );
}
