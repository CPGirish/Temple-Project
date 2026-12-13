-- ============================================================================
-- SKV Houston Temple - Updated Seva Services Schema & Full Seed Script
-- Source: Pooja Service Request Form (96 total services: 19 Daily + 77 Special)
-- Compatible with MySQL 8.0+ / MariaDB 10.5+ and phpMyAdmin import
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- ----------------------------------------------------------------------------
-- OPTION A: Fresh Table Definitions (for new installations)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS seva_services (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    service_code VARCHAR(64) NOT NULL,
    service_group ENUM('Temple Daily Pooja Services', 'Special Seva Services') NOT NULL DEFAULT 'Temple Daily Pooja Services',
    service_name VARCHAR(160) NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT 'No instructions provided',
    category ENUM('Pooja', 'Abhisheka', 'Homa', 'Shanthi', 'Samskara', 'Shradha', 'Other') NOT NULL DEFAULT 'Other',
    allows_location_choice TINYINT(1) NOT NULL DEFAULT 0,
    default_location ENUM('At Temple', 'At Home', 'Not Applicable') NOT NULL DEFAULT 'At Temple',
    requires_quantity TINYINT(1) NOT NULL DEFAULT 0,
    quantity_label VARCHAR(40) NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ss_service_code (service_code),
    KEY idx_ss_group_active_order (service_group, is_active, display_order),
    KEY idx_ss_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- OPTION B: In-Place Migration (run ONLY if seva_services & seva_request_items
--           already exist from the initial schema.sql)
-- ----------------------------------------------------------------------------
/*
ALTER TABLE seva_services
    ADD COLUMN service_group ENUM('Temple Daily Pooja Services', 'Special Seva Services') NOT NULL DEFAULT 'Temple Daily Pooja Services' AFTER service_code,
    MODIFY COLUMN category ENUM('Pooja', 'Abhisheka', 'Homa', 'Shanthi', 'Samskara', 'Shradha', 'Other') NOT NULL DEFAULT 'Other',
    ADD COLUMN allows_location_choice TINYINT(1) NOT NULL DEFAULT 0 AFTER category,
    ADD COLUMN default_location ENUM('At Temple', 'At Home', 'Not Applicable') NOT NULL DEFAULT 'At Temple' AFTER allows_location_choice,
    ADD COLUMN requires_quantity TINYINT(1) NOT NULL DEFAULT 0 AFTER default_location,
    ADD COLUMN quantity_label VARCHAR(40) NULL AFTER requires_quantity,
    ADD KEY idx_ss_group_active_order (service_group, is_active, display_order);

ALTER TABLE seva_request_items
    ADD COLUMN selected_location ENUM('At Temple', 'At Home', 'Not Applicable') NOT NULL DEFAULT 'At Temple' AFTER seva_service_id,
    ADD COLUMN quantity SMALLINT UNSIGNED NULL AFTER selected_location;
*/

-- ----------------------------------------------------------------------------
-- Idempotent Seed Statement: All 96 Services (19 Daily + 77 Special)
-- Safe to run multiple times without creating duplicates.
-- ----------------------------------------------------------------------------
INSERT INTO seva_services (
    service_code,
    service_group,
    service_name,
    description,
    category,
    allows_location_choice,
    default_location,
    requires_quantity,
    quantity_label,
    display_order,
    is_active
)
VALUES
    ('ARCHANA', 'Temple Daily Pooja Services', 'Archana', 'Try to bring Fruits and Flowers for Archana', 'Pooja', 0, 'At Temple', 0, NULL, 1, 1),
    ('CAR_POOJA', 'Temple Daily Pooja Services', 'Car Pooja', 'Try to bring Fruits, Flowers & 4 Lemons', 'Pooja', 0, 'At Temple', 0, NULL, 2, 1),
    ('RAGHAVENDRA_PAADA_POOJA', 'Temple Daily Pooja Services', 'Raghavendra Swami Paada Pooja', 'Try to bring Fruits and Flowers for Paada Pooja', 'Pooja', 0, 'At Temple', 0, NULL, 3, 1),
    ('ABHISHEKA_THURSDAY_SPECIAL', 'Temple Daily Pooja Services', 'Abhisheka on Thursday & Other Special days', 'Try to bring Fruits, Flowers, Milk, Honey & Sugar for Abhisheka', 'Abhisheka', 0, 'At Temple', 0, NULL, 4, 1),
    ('KANAKA_ABHISHEKA', 'Temple Daily Pooja Services', 'Kanaka Abhisheka', 'Try to bring Fruits and Flowers for Kanaka Abhisheka', 'Abhisheka', 0, 'At Temple', 0, NULL, 5, 1),
    ('HASTHODAKA', 'Temple Daily Pooja Services', 'Hasthodaka', 'Try to bring Fruits and Flowers for Pooja', 'Other', 0, 'At Temple', 0, NULL, 6, 1),
    ('NAGA_POOJA_ABHISHEKA', 'Temple Daily Pooja Services', 'Naga Pooja/Abhisheka', 'Try to bring Fruits, Flowers, Milk, Honey, Sugar & Tender Coconut for Abhisheka', 'Abhisheka', 0, 'At Temple', 0, NULL, 7, 1),
    ('NAVAGRAHA_POOJA', 'Temple Daily Pooja Services', 'Navagraha Pooja', 'Try to bring Fruits and Flowers for Pooja', 'Pooja', 0, 'At Temple', 0, NULL, 8, 1),
    ('TULABHARA', 'Temple Daily Pooja Services', 'Tulabhara', 'Please bring the Tulabhara items, Fruits and Flowers', 'Other', 0, 'At Temple', 0, NULL, 9, 1),
    ('RUDRA_ABHISHEKA', 'Temple Daily Pooja Services', 'Rudra Abhisheka', 'Try to bring Fruits, Flowers and Milk', 'Abhisheka', 0, 'At Temple', 0, NULL, 10, 1),
    ('PAVAMANA_ABHISHEKA', 'Temple Daily Pooja Services', 'Pavamana Abhisheka', 'Try to bring Fruits, Flowers for Abhisheka', 'Abhisheka', 0, 'At Temple', 0, NULL, 11, 1),
    ('PANCHAMRUTHA_ABHISHEKA', 'Temple Daily Pooja Services', 'Panchamrutha Abhisheka', 'Please bring Fruits, Flowers, Milk, Honey, Ghee and Sugar', 'Abhisheka', 0, 'At Temple', 0, NULL, 12, 1),
    ('ANNADANA', 'Temple Daily Pooja Services', 'Annadana', 'No instructions provided', 'Other', 0, 'At Temple', 0, NULL, 13, 1),
    ('NITHYA_POOJA', 'Temple Daily Pooja Services', 'Nithya Pooja', 'No instructions provided', 'Pooja', 0, 'At Temple', 0, NULL, 14, 1),
    ('SAAYAM_POOJA_THOTTILU', 'Temple Daily Pooja Services', 'Saayam Pooja (Thottilu Pooja)', 'No instructions provided', 'Pooja', 0, 'At Temple', 0, NULL, 15, 1),
    ('MAHAA_POOJA', 'Temple Daily Pooja Services', 'Mahaa Pooja', 'No instructions provided', 'Pooja', 0, 'At Temple', 0, NULL, 16, 1),
    ('RANGA_POOJA', 'Temple Daily Pooja Services', 'Ranga Pooja', 'No instructions provided', 'Pooja', 0, 'At Temple', 0, NULL, 17, 1),
    ('SARVA_SEVA', 'Temple Daily Pooja Services', 'Sarva Seva', 'No instructions provided', 'Other', 0, 'At Temple', 0, NULL, 18, 1),
    ('SAMPOORNA_SEVA', 'Temple Daily Pooja Services', 'Sampoorna Seva', 'No instructions provided', 'Other', 0, 'At Temple', 0, NULL, 19, 1),
    ('SPECIAL_ANNADANA', 'Special Seva Services', 'Annadana', 'No instructions provided', 'Other', 1, 'At Temple', 0, NULL, 20, 1),
    ('SPECIAL_MILEAGE', 'Special Seva Services', 'Mileage', 'Minimum $50. For Long trips, (more than 100 miles) each mile of the round trip is $0.55', 'Other', 0, 'Not Applicable', 1, 'Miles', 21, 1),
    ('SPECIAL_AGHORA_HOMA', 'Special Seva Services', 'Aghora Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 22, 1),
    ('SPECIAL_AKSHARABHYASA', 'Special Seva Services', 'Aksharabhyasa (Vidyarambha)', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 23, 1),
    ('SPECIAL_ANNAPRASHANA', 'Special Seva Services', 'Annaprashana', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 24, 1),
    ('SPECIAL_UPANAYANAM', 'Special Seva Services', 'Upanayanam', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 25, 1),
    ('SPECIAL_VAYU_STUTHI_PUNASHCHARANE', 'Special Seva Services', 'Vayu Stuthi Punashcharane for Anjaneya', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 26, 1),
    ('SPECIAL_VAYU_STUTHI_PUNASHCHARANE_HOMA', 'Special Seva Services', 'Vayu Stuthi Punashcharane Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 27, 1),
    ('SPECIAL_VASTU_SHANTHI', 'Special Seva Services', 'Vastu Shanthi', 'No instructions provided', 'Shanthi', 1, 'At Home', 0, NULL, 28, 1),
    ('SPECIAL_WEDDING', 'Special Seva Services', 'Wedding', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 29, 1),
    ('SPECIAL_SUDARSHANA_HOMA', 'Special Seva Services', 'Sudarshana Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 30, 1),
    ('SPECIAL_SWAYAMVARA_PARWATHI', 'Special Seva Services', 'Swayamvara Parwathi Pooja / Japam', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 31, 1),
    ('SPECIAL_MAHALAYA_SHRADHA', 'Special Seva Services', 'Mahalaya Shradha', 'No instructions provided', 'Shradha', 1, 'At Temple', 0, NULL, 32, 1),
    ('SPECIAL_SHRADHA_WITH_HOMA', 'Special Seva Services', 'Shradha (With Homa)', 'No instructions provided', 'Shradha', 1, 'At Temple', 0, NULL, 33, 1),
    ('SPECIAL_SHRADHA_PINDAPRADANA', 'Special Seva Services', 'Shradha - Pindapradana', 'No instructions provided', 'Shradha', 1, 'At Temple', 0, NULL, 34, 1),
    ('SPECIAL_REVISE_HOROSCOPE', 'Special Seva Services', 'Revise Horoscope', 'No instructions provided', 'Other', 0, 'Not Applicable', 0, NULL, 35, 1),
    ('SPECIAL_SAHASRA_CHANDRA_DARSHANA', 'Special Seva Services', 'Sahasra Chandra Darshana Shanthi (82nd Birthday)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 36, 1),
    ('SPECIAL_TARPANA_SANKALPA_HIRANYA_SHRADHA', 'Special Seva Services', 'Tarpana/Sankalpa/Hiranya Shradha', 'No instructions provided', 'Shradha', 1, 'At Temple', 0, NULL, 37, 1),
    ('SPECIAL_SATHYANARAYANA_POOJA', 'Special Seva Services', 'Sathyanarayana Pooja', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 38, 1),
    ('SPECIAL_SEEMANTHAM', 'Special Seva Services', 'Seemantham', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 39, 1),
    ('SPECIAL_SHUKRA_ADITHYA_SANDHI_PURNA', 'Special Seva Services', 'Shukra-Adithya Sandhi Shanthi (Purna)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 40, 1),
    ('SPECIAL_SHUKRA_ADITHYA_SANDHI', 'Special Seva Services', 'Shukra-Adithya Sandhi Shanthi', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 41, 1),
    ('SPECIAL_SHASHTYABDHI_SHANTHI', 'Special Seva Services', 'Shashtyabdhi Shanthi (60th Birthday)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 42, 1),
    ('SPECIAL_SHANI_SHANTHI', 'Special Seva Services', 'Shani Shanthi', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 43, 1),
    ('SPECIAL_SHANI_KALPOKTHA_PUJA', 'Special Seva Services', 'Shani Kalpoktha Puja', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 44, 1),
    ('SPECIAL_RAHU_BRUHASPATHI_SANDHI_PURNA', 'Special Seva Services', 'Rahu-Bruhaspathi Sandhi Shanthi (Purna)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 45, 1),
    ('SPECIAL_RAHU_BRUHASPATHI_SANDHI', 'Special Seva Services', 'Rahu-Bruhaspathi Sandhi Shanthi', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 46, 1),
    ('SPECIAL_RAAKSHOGNA_HOMA', 'Special Seva Services', 'Raakshogna Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 47, 1),
    ('SPECIAL_RUTU_SHANTHI', 'Special Seva Services', 'Rutu Shanthi (Prathama Rajodarshana shanthi Homa)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 48, 1),
    ('SPECIAL_RUDRA_ABHISHEKA_SPATIKA', 'Special Seva Services', 'Rudra Abhisheka With Spatika Linga', 'No instructions provided', 'Abhisheka', 1, 'At Temple', 0, NULL, 49, 1),
    ('SPECIAL_RUDRA_ABHISHEKA', 'Special Seva Services', 'Rudra Abhisheka', 'No instructions provided', 'Abhisheka', 1, 'At Temple', 0, NULL, 50, 1),
    ('SPECIAL_PUNYAHA_VACHANA_SHUDDI', 'Special Seva Services', 'Punyaha Vachana/Shuddi Kalasha', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 51, 1),
    ('SPECIAL_PANCHAMARISHTA_SHANTHI_HOMA', 'Special Seva Services', 'Panchamarishta Shanthi Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 52, 1),
    ('SPECIAL_PAVAMANA_HOMA', 'Special Seva Services', 'Pavamana Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 53, 1),
    ('SPECIAL_PAVAMANA_ABHISHEKA', 'Special Seva Services', 'Pavamana Abhisheka', 'No instructions provided', 'Abhisheka', 1, 'At Temple', 0, NULL, 54, 1),
    ('SPECIAL_NAGA_POOJA_ABHISHEKA', 'Special Seva Services', 'Naga Pooja/Abhisheka', 'No instructions provided', 'Abhisheka', 1, 'At Temple', 0, NULL, 55, 1),
    ('SPECIAL_NAVAGRAHA_POOJA', 'Special Seva Services', 'Navagraha Pooja', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 56, 1),
    ('SPECIAL_NAVAGRAHA_HOMA', 'Special Seva Services', 'Navagraha Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 57, 1),
    ('SPECIAL_NAMAKARANA_PUNYAHAVACHANA', 'Special Seva Services', 'Namakarana & Punyahavachana', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 58, 1),
    ('SPECIAL_MASIKA_WITH_HOMA', 'Special Seva Services', 'Masika (With Homa)', 'No instructions provided', 'Shradha', 1, 'At Temple', 0, NULL, 59, 1),
    ('SPECIAL_MASIKA_WITHOUT_HOMA', 'Special Seva Services', 'Masika (Without Homa)', 'No instructions provided', 'Shradha', 1, 'At Temple', 0, NULL, 60, 1),
    ('SPECIAL_MRUTHYUNJAYA_HOMA', 'Special Seva Services', 'Mruthyunjaya Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 61, 1),
    ('SPECIAL_MANYU_SOOKTHA_HOMA', 'Special Seva Services', 'Manyu Sooktha Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 62, 1),
    ('SPECIAL_LAXMI_NARASIMHA_HOMA', 'Special Seva Services', 'Laxmi Narasimha Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 63, 1),
    ('SPECIAL_MAKE_HOROSCOPE', 'Special Seva Services', 'Make Horoscope', 'No instructions provided', 'Other', 0, 'Not Applicable', 0, NULL, 64, 1),
    ('SPECIAL_LAXMI_NARAYANA_PARAYANA_POOJA', 'Special Seva Services', 'Laxmi, Narayana Hrudaya Parayana & Pooja', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 65, 1),
    ('SPECIAL_LAXMI_NARAYANA_HRUDAYA_HOMA', 'Special Seva Services', 'Laxmi Hrudaya, Narayana Hrudaya Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 66, 1),
    ('SPECIAL_KUJA_RAHU_SANDHI_PURNA', 'Special Seva Services', 'Kuja-Rahu Sandhi Shanthi (Purna)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 67, 1),
    ('SPECIAL_KUJA_RAHU_SANDHI', 'Special Seva Services', 'Kuja-Rahu Sandhi Shanthi', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 68, 1),
    ('SPECIAL_KALYANOTSAVA', 'Special Seva Services', 'Kalyanotsava', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 69, 1),
    ('SPECIAL_KALHASARPA_SHANTHI', 'Special Seva Services', 'KalhaSarpa Shanthi', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 70, 1),
    ('SPECIAL_JANMA_NAKSHATRA_SHANTI', 'Special Seva Services', 'Janma Nakshatra Shanti', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 71, 1),
    ('SPECIAL_GRUHAPRAVESHA_GANAHOMA_SATYANARAYANA', 'Special Seva Services', 'Gruhapravesha, Ganahoma & Satyanarayana Pooja', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 72, 1),
    ('SPECIAL_GRUHAPRAVESHA_VASTU_SATYANARAYANA', 'Special Seva Services', 'Gruhapravesha Vastu Homa & Satyanarayana Pooja', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 73, 1),
    ('SPECIAL_GRUHAPRAVESHA_SATYANARAYANA', 'Special Seva Services', 'Gruhapravesha & Satyanarayana Pooja', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 74, 1),
    ('SPECIAL_GRUHA_PRAVESHA_GANAHOMA', 'Special Seva Services', 'Gruha Pravesha & Ganahoma', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 75, 1),
    ('SPECIAL_GRUHA_PRAVESHA_SPECIAL', 'Special Seva Services', 'Gruha Pravesha (Special)', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 76, 1),
    ('SPECIAL_GRUHA_PRAVESHA_VASTU_HOMA', 'Special Seva Services', 'Gruha Pravesha & Vastu Homa', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 77, 1),
    ('SPECIAL_GRUHA_PRAVESHA_NO_HOMA', 'Special Seva Services', 'Gruha Pravesha (No Homa)', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 78, 1),
    ('SPECIAL_GANAPATI_HOMA_SATYANARAYANA', 'Special Seva Services', 'Ganapati Homa & Satyanarayana Pooja', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 79, 1),
    ('SPECIAL_GANAPATI_HOMA', 'Special Seva Services', 'Ganapati Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 80, 1),
    ('SPECIAL_EKADASHA_RUDRA_ABHISHEKA', 'Special Seva Services', 'Ekadasha Rudra Abhisheka', 'No instructions provided', 'Abhisheka', 1, 'At Temple', 0, NULL, 81, 1),
    ('SPECIAL_ENGAGEMENT_LAGNA_NISHCHAYA', 'Special Seva Services', 'Engagement (Lagna Nishchaya)', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 82, 1),
    ('SPECIAL_DURGA_NAMASKARA_BHAGAVATHI_SEVA', 'Special Seva Services', 'Durga Namaskara / Bhagavathi Seva', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 83, 1),
    ('SPECIAL_DURGA_HOMA', 'Special Seva Services', 'Durga Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 84, 1),
    ('SPECIAL_DHANWANTARI_HOMA', 'Special Seva Services', 'Dhanwantari Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 85, 1),
    ('SPECIAL_DHANALAXMI_POOJA', 'Special Seva Services', 'Dhanalaxmi Pooja', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 86, 1),
    ('SPECIAL_CHOWLA_KARMA', 'Special Seva Services', 'Chowla Karma', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 87, 1),
    ('SPECIAL_CHANDIKA_HOMA', 'Special Seva Services', 'Chandika Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 88, 1),
    ('SPECIAL_CAR_POOJA', 'Special Seva Services', 'Car Pooja', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 89, 1),
    ('SPECIAL_BHOOMI_POOJA', 'Special Seva Services', 'Bhoomi Pooja / Ground Breaking Ceremony', 'No instructions provided', 'Samskara', 1, 'At Home', 0, NULL, 90, 1),
    ('SPECIAL_BHEEMARATHA_SHANTHI', 'Special Seva Services', 'Bheemaratha Shanthi (70th Birthday)', 'No instructions provided', 'Shanthi', 1, 'At Temple', 0, NULL, 91, 1),
    ('SPECIAL_BALARISHTHA_SHANTHI_HOMA', 'Special Seva Services', 'Balarishtha Shanthi Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 92, 1),
    ('SPECIAL_BALAGANAPATHI_HOMA', 'Special Seva Services', 'Balaganapathi Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 93, 1),
    ('SPECIAL_AYUSHYA_HOMA', 'Special Seva Services', 'Ayushya Homa', 'No instructions provided', 'Homa', 1, 'At Temple', 0, NULL, 94, 1),
    ('SPECIAL_ASHLESHA_BALI', 'Special Seva Services', 'Ashlesha Bali', 'No instructions provided', 'Pooja', 1, 'At Temple', 0, NULL, 95, 1),
    ('SPECIAL_NAANDI_DEVA_SAMAVARTHANE', 'Special Seva Services', 'Naandi/ Deva Samavarthane/ Samaradhane', 'No instructions provided', 'Samskara', 1, 'At Temple', 0, NULL, 96, 1)
ON DUPLICATE KEY UPDATE
    service_group = VALUES(service_group),
    service_name = VALUES(service_name),
    description = VALUES(description),
    category = VALUES(category),
    allows_location_choice = VALUES(allows_location_choice),
    default_location = VALUES(default_location),
    requires_quantity = VALUES(requires_quantity),
    quantity_label = VALUES(quantity_label),
    display_order = VALUES(display_order),
    is_active = VALUES(is_active);
