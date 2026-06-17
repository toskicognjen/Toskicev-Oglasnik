-- Pokrenite ovo u phpMyAdmin ako ste vec importovali bazu
-- Idite na: phpMyAdmin → auto_oglasnik → SQL → nalepite ovo → Go

USE auto_oglasnik;

ALTER TABLE cars
ADD COLUMN phone_number VARCHAR(20) DEFAULT NULL
    COMMENT 'Broj telefona za kontakt'
    AFTER description;
