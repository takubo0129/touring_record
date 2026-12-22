ALTER TABLE rides ADD COLUMN is_plan INTEGER NOT NULL DEFAULT 0 CHECK (is_plan IN (0,1));
ALTER TABLE rides ADD COLUMN itinerary TEXT;
CREATE INDEX rides_type ON rides(user_id, is_plan, date DESC, id DESC);

CREATE TABLE route_shares (
    ride_id INTEGER PRIMARY KEY REFERENCES rides(id) ON DELETE CASCADE,
    token TEXT NOT NULL UNIQUE,
    snapshot TEXT NOT NULL
);
CREATE TRIGGER revoke_on_route_change AFTER UPDATE OF itinerary, departure, destination, user_id ON rides
WHEN NEW.itinerary IS NOT OLD.itinerary OR NEW.departure <> OLD.departure
    OR NEW.destination <> OLD.destination OR NEW.user_id <> OLD.user_id
BEGIN
    DELETE FROM route_shares WHERE ride_id = NEW.id;
END;
PRAGMA user_version = 2;
