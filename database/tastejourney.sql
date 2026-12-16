-- Starter database only. This does not change tastejourney_main.
CREATE DATABASE IF NOT EXISTS tastejourney_starter
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tastejourney_starter;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('traveler', 'owner', 'admin') NOT NULL DEFAULT 'traveler'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS countries (
  id VARCHAR(50) PRIMARY KEY,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dishes (
  id VARCHAR(50) PRIMARY KEY,
  countryId VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  image VARCHAR(2000) NOT NULL DEFAULT '',
  FOREIGN KEY (countryId) REFERENCES countries(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS restaurants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ownerId INT UNSIGNED NOT NULL UNIQUE,
  countryId VARCHAR(50) NOT NULL,
  name VARCHAR(150) NOT NULL,
  city VARCHAR(100) NOT NULL,
  address VARCHAR(255) NOT NULL,
  mapsUrl VARCHAR(2000) NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (ownerId) REFERENCES users(id),
  FOREIGN KEY (countryId) REFERENCES countries(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS offerings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  restaurantId INT UNSIGNED NOT NULL,
  dishId VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL CHECK (price >= 0),
  image VARCHAR(2000) NOT NULL DEFAULT '',
  UNIQUE KEY restaurant_dish (restaurantId, dishId),
  FOREIGN KEY (restaurantId) REFERENCES restaurants(id),
  FOREIGN KEY (dishId) REFERENCES dishes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dish_ratings (
  userId INT UNSIGNED NOT NULL,
  dishId VARCHAR(50) NOT NULL,
  stars TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
  PRIMARY KEY (userId, dishId),
  FOREIGN KEY (userId) REFERENCES users(id),
  FOREIGN KEY (dishId) REFERENCES dishes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS offering_ratings (
  userId INT UNSIGNED NOT NULL,
  offeringId INT UNSIGNED NOT NULL,
  stars TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
  PRIMARY KEY (userId, offeringId),
  FOREIGN KEY (userId) REFERENCES users(id),
  FOREIGN KEY (offeringId) REFERENCES offerings(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_dishes (
  userId INT UNSIGNED NOT NULL,
  dishId VARCHAR(50) NOT NULL,
  PRIMARY KEY (userId, dishId),
  FOREIGN KEY (userId) REFERENCES users(id),
  FOREIGN KEY (dishId) REFERENCES dishes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_restaurants (
  userId INT UNSIGNED NOT NULL,
  restaurantId INT UNSIGNED NOT NULL,
  PRIMARY KEY (userId, restaurantId),
  FOREIGN KEY (userId) REFERENCES users(id),
  FOREIGN KEY (restaurantId) REFERENCES restaurants(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reimporting skips existing IDs and preserves edits to existing records.
INSERT INTO countries (id, name) VALUES
  ('italy', 'Italy'), ('tunisia', 'Tunisia'), ('turkey', 'Turkey'),
  ('france', 'France'), ('mexico', 'Mexico'), ('syria', 'Syria'), ('japan', 'Japan')
ON DUPLICATE KEY UPDATE id = VALUES(id);

INSERT INTO dishes (id, countryId, name, description) VALUES
  ('italy-1', 'italy', 'Neapolitan Pizza', 'A pizza from Naples with a soft crust, tomato, mozzarella and basil.'),
  ('tunisia-1', 'tunisia', 'Couscous', 'Steamed couscous served with vegetables and a flavorful sauce.'),
  ('turkey-1', 'turkey', 'Doner Kebab', 'Thin slices of meat from a rotating spit, served in bread or on a plate.'),
  ('france-1', 'france', 'Croissant', 'A buttery, flaky pastry often enjoyed at breakfast.'),
  ('mexico-1', 'mexico', 'Tacos al Pastor', 'Small tortillas with spit-roasted pork, pineapple, onion and coriander.'),
  ('syria-1', 'syria', 'Kibbeh', 'Bulgur and finely ground meat, prepared in several different ways.'),
  ('japan-1', 'japan', 'Sushi', 'Seasoned rice served with carefully prepared fish or vegetable toppings.')
ON DUPLICATE KEY UPDATE id = VALUES(id);

-- Photos supplied by the user; preserve separately uploaded/custom photos.
UPDATE dishes SET image = '/img/NeapolitanPizza.webp' WHERE id = 'italy-1' AND (image = '' OR image = '/images/pizza.jpg');
UPDATE dishes SET image = '/img/couscous.jpg' WHERE id = 'tunisia-1' AND (image = '' OR image = '/images/couscous.png');
UPDATE dishes SET image = '/img/doner-kebab.jpg' WHERE id = 'turkey-1' AND (image = '' OR image = '/images/doner.png');
UPDATE dishes SET image = '/img/croissant.jpg' WHERE id = 'france-1' AND (image = '' OR image = '/images/croissant.jpg' OR image = '/img/croissant.webp');
UPDATE dishes SET image = '/img/tacos-al-pastor.jpg' WHERE id = 'mexico-1' AND (image = '' OR image = '/images/tacos.png' OR image = '/img/tacos.avif');
UPDATE dishes SET image = '/img/kibbeh.webp' WHERE id = 'syria-1' AND (image = '' OR image = '/images/kibbeh.png');
UPDATE dishes SET image = '/img/susi.jpg' WHERE id = 'japan-1' AND (image = '' OR image = '/images/sushi.jpg');
