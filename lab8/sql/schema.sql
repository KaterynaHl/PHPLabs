CREATE DATABASE IF NOT EXISTS practicum8
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE practicum8;

DROP TABLE IF EXISTS listings;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

CREATE TABLE listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10, 2) NOT NULL DEFAULT 0,
    category VARCHAR(50) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (price >= 0),
    CONSTRAINT fk_listings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    INDEX idx_listings_category_price (category, price),
    INDEX idx_listings_price (price)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

INSERT INTO users (username, password_hash) VALUES
    ('kateryna', '$2y$10$F172RY/SRveePlT6ayQK5.n6w9AUOG5TRrSpGJGAi9nWU.NNzmM6m'),
    ('olena', '$2y$10$0JDtgqUeQl7MhcH4lrng8eI2GoHRJEuLRReX45wLTUlLxSTgdBRzq');

INSERT INTO listings (user_id, title, description, price, category) VALUES
    (1, 'Продам холодильник', 'Двокамерний, у робочому стані. Самовивіз.', 4000.00, 'Побутова техніка'),
    (1, 'Продам збірку віршів Сергія Жадана', 'Тверда обкладинка, без пошкоджень.', 300.00, 'Книги'),
    (2, 'Куплю письмовий стіл', 'Потрібен стіл шириною до 120 см.', 2500.00, 'Меблі'),
    (2, 'Продам мікрохвильову піч', 'Потужність 800 Вт, є гриль.', 1800.00, 'Побутова техніка'),
    (1, 'Продам настільну лампу', 'Світлодіодна, з регулюванням яскравості.', 650.00, 'Для дому'),
    (2, 'Віддам підручник з вищої математики', 'Безкоштовно, забрати біля КПІ.', 0.00, 'Книги');
