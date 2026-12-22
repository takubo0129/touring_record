<?php
declare(strict_types=1);

// Reproduce all three record shapes, deliberately reusing the same primary key.
function fixture(PDO $db): void
{
    $db->exec("CREATE TABLE users (id INTEGER, email TEXT, nickname TEXT, password TEXT, bike_name TEXT);
        CREATE TABLE tour_records (id INTEGER,user_id INTEGER,date DATE,departure TEXT,destination TEXT,distance REAL,cost TEXT,rating INTEGER);
        CREATE TABLE tours (id INTEGER,user_id INTEGER,tour_date DATE,departure TEXT,destination TEXT,via TEXT,departure_time TIME,return_time TIME,cost_range TEXT,satisfaction INTEGER,notes TEXT);
        CREATE TABLE records (id INTEGER,user_id INTEGER,date DATE,departure TEXT,destination TEXT,waypoints TEXT,total_distance REAL,memo TEXT);
        CREATE TABLE routes (tour_id INTEGER,waypoint_order INTEGER,latitude REAL,longitude REAL);
        INSERT INTO tour_records VALUES (1,7,'2025-07-01','藤沢','江ノ島',30.5,'1000未満',5);
        INSERT INTO tours VALUES (1,7,'2025-07-02','藤沢','箱根','小田原','23:00:00','01:00:00','2000-3000',4,'温泉');
        INSERT INTO records VALUES (1,7,'2025-07-03','横浜','三浦','逗子',88.5,'海辺');
        INSERT INTO routes VALUES (1,2,35.1,139.2),(1,1,35.5,139.5)");
    query($db, "INSERT INTO users VALUES (7,'rider@example.test','ライダー',?,'SR400')", [
        password_hash(bin2hex(random_bytes(20)), PASSWORD_DEFAULT),
    ]);
}
