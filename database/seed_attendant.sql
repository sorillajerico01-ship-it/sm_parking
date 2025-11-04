-- ============================================================
-- Seed Data: Attendant User
-- ============================================================
-- This SQL file creates a single Attendant user for testing
-- Login credentials:
--   Username: John Doe (or use contact info: 09171234567)
--   Password: 1234
-- ============================================================

USE sm_parking_db;

-- Insert Attendant User
INSERT INTO User (Name, Role, ContactInfo, CreatedAt) VALUES
('John Doe', 'Attendant', '09171234567', NOW());

-- Display confirmation
SELECT 
    UserID,
    Name,
    Role,
    ContactInfo,
    CreatedAt
FROM User 
WHERE Role = 'Attendant' 
ORDER BY UserID DESC 
LIMIT 1;

