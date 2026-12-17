CREATE DATABASE IF NOT EXISTS practicum4
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE practicum4;

DROP TABLE IF EXISTS listings;

CREATE TABLE listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0,
    category VARCHAR(50) NOT NULL,
    CHECK (price >= 0)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

INSERT INTO listings (title, price, category) VALUES
    ('Продам холодильник', 4000.00, 'Побутова техніка'),
    ('Продам збірку віршів Сергія Жадана', 300.00, 'Книги'),
    ('Куплю письмовий стіл', 2500.00, 'Меблі'),
    ('Продам мікрохвильову піч', 1800.00, 'Побутова техніка'),
    ('Продам настільну лампу', 650.00, 'Для дому'),
    ('Віддам підручник з вищої математики', 0.00, 'Книги');
