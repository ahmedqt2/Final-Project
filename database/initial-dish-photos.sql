-- Photos supplied by the user; preserve separately uploaded/custom photos.
UPDATE dishes SET image = '/img/NeapolitanPizza.webp' WHERE id = 'italy-1' AND (image = '' OR image = '/images/pizza.jpg');
UPDATE dishes SET image = '/img/couscous.jpg' WHERE id = 'tunisia-1' AND (image = '' OR image = '/images/couscous.png');
UPDATE dishes SET image = '/img/doner-kebab.jpg' WHERE id = 'turkey-1' AND (image = '' OR image = '/images/doner.png');
UPDATE dishes SET image = '/img/croissant.jpg' WHERE id = 'france-1' AND (image = '' OR image = '/images/croissant.jpg' OR image = '/img/croissant.webp');
UPDATE dishes SET image = '/img/tacos-al-pastor.jpg' WHERE id = 'mexico-1' AND (image = '' OR image = '/images/tacos.png' OR image = '/img/tacos.avif');
UPDATE dishes SET image = '/img/kibbeh.webp' WHERE id = 'syria-1' AND (image = '' OR image = '/images/kibbeh.png');
UPDATE dishes SET image = '/img/susi.jpg' WHERE id = 'japan-1' AND (image = '' OR image = '/images/sushi.jpg');
