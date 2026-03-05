-- Create Database
CREATE DATABASE IF NOT EXISTS mehndimaster;
USE mehndimaster;

-- ============================================
-- TABLE 1: Users (Login/Registration)
-- ============================================
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(10) NOT NULL,
    role ENUM('client', 'artist', 'admin') NOT NULL DEFAULT 'client',
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 2: Artist Profiles
-- ============================================
CREATE TABLE artist_profiles (
    artist_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    experience_years INT NOT NULL,
    location VARCHAR(100) NOT NULL,
    city VARCHAR(50) NOT NULL,
    bio TEXT,
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_bookings INT DEFAULT 0,
    total_reviews INT DEFAULT 0,
    price_range VARCHAR(50),
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 3: Packages (Artist Services)
-- ============================================
CREATE TABLE packages (
    package_id INT PRIMARY KEY AUTO_INCREMENT,
    artist_id INT NOT NULL,
    package_name VARCHAR(100) NOT NULL,
    description TEXT,
    base_price DECIMAL(8,2) NOT NULL,
    design_type ENUM('simple', 'bridal', 'heavy', 'custom') NOT NULL,
    estimated_duration_hours INT,
    max_people INT DEFAULT 50,
    included_services TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES artist_profiles(artist_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 4: Bookings
-- ============================================
CREATE TABLE bookings (
    booking_id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    artist_id INT NOT NULL,
    package_id INT NOT NULL,
    event_date DATE NOT NULL,
    event_time TIME,
    number_of_people INT NOT NULL,
    venue_location VARCHAR(255) NOT NULL,
    estimated_price DECIMAL(10,2) NOT NULL,
    final_price DECIMAL(10,2),
    status ENUM('pending', 'confirmed', 'completed', 'cancelled', 'rejected') DEFAULT 'pending',
    special_requirements TEXT,
    payment_status ENUM('pending', 'partial', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (artist_id) REFERENCES artist_profiles(artist_id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(package_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 5: Availability Calendar
-- ============================================
CREATE TABLE availability (
    availability_id INT PRIMARY KEY AUTO_INCREMENT,
    artist_id INT NOT NULL,
    available_date DATE NOT NULL,
    is_available BOOLEAN DEFAULT TRUE,
    booked_slots INT DEFAULT 0,
    max_slots INT DEFAULT 3,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES artist_profiles(artist_id) ON DELETE CASCADE,
    UNIQUE KEY unique_artist_date (artist_id, available_date)
);

-- ============================================
-- TABLE 6: Reviews & Ratings
-- ============================================
CREATE TABLE reviews (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    client_id INT NOT NULL,
    artist_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    professionalism_rating INT CHECK (professionalism_rating >= 1 AND professionalism_rating <= 5),
    design_quality_rating INT CHECK (design_quality_rating >= 1 AND design_quality_rating <= 5),
    punctuality_rating INT CHECK (punctuality_rating >= 1 AND punctuality_rating <= 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (artist_id) REFERENCES artist_profiles(artist_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 7: Portfolio Images
-- ============================================
CREATE TABLE portfolio (
    portfolio_id INT PRIMARY KEY AUTO_INCREMENT,
    artist_id INT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    design_type VARCHAR(50),
    title VARCHAR(100),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (artist_id) REFERENCES artist_profiles(artist_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 8: Admin Disputes & Support
-- ============================================
CREATE TABLE disputes (
    dispute_id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    raised_by INT NOT NULL,
    description TEXT NOT NULL,
    status ENUM('open', 'in_progress', 'resolved', 'closed') DEFAULT 'open',
    resolution TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE,
    FOREIGN KEY (raised_by) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 9: Admin Reports
-- ============================================
CREATE TABLE reports (
    report_id INT PRIMARY KEY AUTO_INCREMENT,
    report_type ENUM('bookings', 'revenue', 'artists', 'clients') NOT NULL,
    generated_by INT,
    report_data JSON,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES users(user_id)
);

-- ============================================
-- Sample Data for Testing
-- ============================================

-- Admin User
INSERT INTO users (name, email, password, phone, role) VALUES 
('Admin User', 'admin@mehndimaster.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9000000001', 'admin');

-- Sample Client
INSERT INTO users (name, email, password, phone, role) VALUES 
('Priya Sharma', 'priya@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210', 'client');

-- Sample Artist
INSERT INTO users (name, email, password, phone, role) VALUES 
('Meera Singh', 'meera@mehndimaster.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9988776655', 'artist');

-- Artist Profile
INSERT INTO artist_profiles (user_id, experience_years, location, city, bio, rating, price_range, status) VALUES 
(3, 8, 'Delhi', 'Delhi', 'Expert mehndi artist with 8 years experience', 4.8, '5000-15000', 'approved');

-- Packages
INSERT INTO packages (artist_id, package_name, description, base_price, design_type, estimated_duration_hours, max_people) VALUES 
(1, 'Simple Bridal', 'Elegant simple bridal mehndi', 8000, 'simple', 3, 50),
(1, 'Heavy Bridal', 'Full heavy bridal mehndi with intricate designs', 15000, 'bridal', 5, 50),
(1, 'Party Special', 'Beautiful party mehndi for guests', 5000, 'simple', 2, 100);

-- Create Indexes for Better Performance
CREATE INDEX idx_user_role ON users(role);
CREATE INDEX idx_artist_city ON artist_profiles(city);
CREATE INDEX idx_booking_client ON bookings(client_id);
CREATE INDEX idx_booking_artist ON bookings(artist_id);
CREATE INDEX idx_booking_date ON bookings(event_date);
CREATE INDEX idx_availability_artist ON availability(artist_id);
CREATE INDEX idx_review_artist ON reviews(artist_id);
CREATE INDEX idx_booking_status ON bookings(status);

-- Default password for test accounts: "password123"
-- Password hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi