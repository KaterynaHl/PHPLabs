USE practicum7;

CREATE INDEX idx_listings_category ON listings (category);

ANALYZE TABLE listings;
