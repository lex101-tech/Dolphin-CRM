-- ===== OWNER: P1 =====
-- Matches the Database section of the assignment (VARCHAR / INTEGER / TEXT / DATETIME)
CREATE DATABASE IF NOT EXISTS dolphin_crm;
USE dolphin_crm;

CREATE TABLE IF NOT EXISTS Users (
    id INTEGER AUTO_INCREMENT PRIMARY KEY,
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,          -- hashed with password_hash()
    email VARCHAR(255) NOT NULL UNIQUE,
    role VARCHAR(20) NOT NULL,               -- 'Admin' or 'Member'
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS Contacts (
    id INTEGER AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(10) NOT NULL,              -- Mr, Mrs, Ms, Dr, Prof
    firstname VARCHAR(100) NOT NULL,
    lastname VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    telephone VARCHAR(30),
    company VARCHAR(150),
    type VARCHAR(20) NOT NULL,               -- 'Sales Lead' or 'Support'
    assigned_to INTEGER,                     -- Users.id
    created_by INTEGER NOT NULL,             -- Users.id
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assigned_to) REFERENCES Users(id) ON DELETE SET NULL,          -- If a user is deleted, set assigned_to to NULL
    FOREIGN KEY (created_by)  REFERENCES Users(id)                              -- If a user is deleted, delete the contact
);

CREATE TABLE IF NOT EXISTS Notes (
    id INTEGER AUTO_INCREMENT PRIMARY KEY,
    contact_id INTEGER NOT NULL,
    comment TEXT NOT NULL,
    created_by INTEGER NOT NULL,             -- Users.id
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contact_id) REFERENCES Contacts(id) ON DELETE CASCADE,         -- Delete notes if contact is deleted
    FOREIGN KEY (created_by) REFERENCES Users(id)                               -- Delete notes if user is deleted
);

-- Default admin: admin@project2.com / password123 (bcrypt hash from password_hash)
-- Made the admin insert re-runnable (P1).
INSERT IGNORE INTO Users (firstname, lastname, password, email, role)
VALUES ('Admin', 'User', '$2y$10$8t75VSRgF/12h4HbY716WuynmxGoBxb59jfYfBf6DObFVUuvUVcMm', 'admin@project2.com', 'Admin');
