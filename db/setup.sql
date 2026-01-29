CREATE DATABASE IF NOT EXISTS content_hub;
USE content_hub;

-- Пользователи
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    interests TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Контент
CREATE TABLE content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    content_type ENUM('article', 'video', 'news') NOT NULL,
    category VARCHAR(50),
    tags TEXT,
    url VARCHAR(500) NOT NULL,
    source VARCHAR(100),
    published_at DATE,
    engagement_score FLOAT DEFAULT 0
);

-- Взаимодействия пользователей
CREATE TABLE user_interactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content_id INT NOT NULL,
    interaction_type ENUM('view', 'like', 'save', 'share') NOT NULL,
    duration_seconds INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (content_id) REFERENCES content(id),
    INDEX idx_user_content (user_id, content_id)
);

-- Рекомендации
CREATE TABLE recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content_id INT NOT NULL,
    score FLOAT NOT NULL,
    algorithm VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (content_id) REFERENCES content(id)
);

-- Примерные данные для контента
INSERT INTO content (title, description, content_type, category, tags, url, source) VALUES
('Введение в машинное обучение', 'Основы ML для начинающих', 'article', 'Technology', 'ml,ai,programming', 'https://example.com/ml-intro', 'TechBlog'),
('Новости искусственного интеллекта', 'Последние достижения в области ИИ', 'news', 'AI', 'ai,news,innovation', 'https://example.com/ai-news', 'AINews'),
('Python для анализа данных', 'Видеоурок по pandas и numpy', 'video', 'Programming', 'python,data-science', 'https://youtube.com/python-data', 'DataChannel'),
('Будущее веб-разработки', 'Тенденции 2024 года', 'article', 'Web', 'web,development,trends', 'https://example.com/web-future', 'DevJournal');

-- Добавляем больше тестового контента
INSERT INTO content (title, description, content_type, category, tags, url, source) VALUES
('Нейронные сети для начинающих', 'Основные принципы работы нейросетей', 'article', 'AI', 'neural-networks,ai,machine-learning', 'https://example.com/neural-networks', 'AIGuide'),
('Обзор фреймворков для ML', 'Сравнение TensorFlow, PyTorch и других', 'article', 'Programming', 'machine-learning,frameworks,comparison', 'https://example.com/ml-frameworks', 'DevReview'),
('ИИ в медицине', 'Как искусственный интеллект меняет здравоохранение', 'news', 'Medicine', 'ai,medicine,healthcare,innovation', 'https://example.com/ai-medicine', 'TechNews'),
('Big Data аналитика', 'Видеоурок по обработке больших данных', 'video', 'Data Science', 'big-data,analytics,data-processing', 'https://youtube.com/big-data-analytics', 'DataAcademy'),
('Квантовые компьютеры', 'Будущее вычислений уже здесь', 'news', 'Technology', 'quantum-computing,future,technology', 'https://example.com/quantum-computers', 'FutureTech'),
('Разработка игр на Unity', 'Практический курс для начинающих', 'video', 'Game Dev', 'unity,games,development,tutorial', 'https://youtube.com/unity-course', 'GameDevTV'),
('Кибербезопасность в 2024', 'Новые угрозы и методы защиты', 'article', 'Security', 'cybersecurity,security,threats', 'https://example.com/cybersecurity-2024', 'SecLab'),
('DevOps практики', 'Автоматизация разработки и deployment', 'article', 'DevOps', 'devops,automation,ci-cd', 'https://example.com/devops-practices', 'DevOpsJournal'),
('Blockchain технологии', 'Основы криптовалют и смарт-контрактов', 'video', 'Blockchain', 'blockchain,crypto,smart-contracts', 'https://youtube.com/blockchain-basics', 'CryptoHub'),
('IoT устройства', 'Интернет вещей в современном мире', 'news', 'IoT', 'iot,internet-of-things,devices', 'https://example.com/iot-devices', 'IoTNews');

-- Добавляем тестового пользователя (пароль: test123)
INSERT INTO users (username, email, password_hash, interests) VALUES
('testuser', 'test@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ai,programming,machine-learning,technology');