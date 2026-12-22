-- Adds the countries Italy, New Zealand and Slovakia. For a website that already exists: run this once. Running it
-- again changes nothing. A new website has them from init_data.sql.
-- The website needs a certificate for it., nz. and sk. before this is run: the country menu links to these addresses.

INSERT IGNORE INTO countries (id, name, options, defaultlanguageid) VALUES
('IT','Italia','{\"map\":{\"latitude\": 41.90,\"longitude\": 12.60,\"zoom\": 5.2}}','en'),
('NZ','New Zealand','{\"map\":{\"latitude\": -41.20,\"longitude\": 173.00,\"zoom\": 4.7}}','en'),
('SK','Slovensko','{\"map\":{\"latitude\": 48.70,\"longitude\": 19.50,\"zoom\": 6.8}}','en');
