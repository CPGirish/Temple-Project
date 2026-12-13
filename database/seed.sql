-- ============================================================================
-- SKV Houston Temple - Devotee Portal Seed Data
-- Idempotent seed script for the 15 predefined Daily Pooja Services.
-- Safe to execute multiple times without creating duplicate rows.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

INSERT INTO seva_services (service_code, service_name, description, category, display_order, is_active)
VALUES
    ('ARCHANA', 'Archana', 'Try to bring Fruits and Flowers for Archana', 'Pooja', 1, 1),
    ('CAR_POOJA', 'Car Pooja', 'Try to bring Fruits, Flowers & 4 Lemons', 'Pooja', 2, 1),
    ('RAGHAVENDRA_PAADA_POOJA', 'Raghavendra Swami Paada Pooja', 'Try to bring Fruits and Flowers for Paada Pooja', 'Pooja', 3, 1),
    ('ABHISHEKA_THURSDAY_SPECIAL', 'Abhisheka on Thursday & Other Special Days', 'Try to bring Fruits, Flowers, Milk, Honey & Sugar for Abhisheka', 'Abhisheka', 4, 1),
    ('KANAKA_ABHISHEKA', 'Kanaka Abhisheka', 'Try to bring Fruits and Flowers for Kanaka Abhisheka', 'Abhisheka', 5, 1),
    ('HASTHODAKA', 'Hasthodaka', 'Try to bring Fruits and Flowers for Pooja', 'Other', 6, 1),
    ('NAGA_POOJA_ABHISHEKA', 'Naga Pooja/Abhisheka', 'Try to bring Fruits, Flowers, Milk, Honey, Sugar & Tender Coconut for Abhisheka', 'Abhisheka', 7, 1),
    ('NAVAGRAHA_POOJA', 'Navagraha Pooja', 'Try to bring Fruits and Flowers for Pooja', 'Pooja', 8, 1),
    ('TULABHARA', 'Tulabhara', 'Please bring the Tulabhara items, Fruits and Flowers', 'Other', 9, 1),
    ('RUDRA_ABHISHEKA', 'Rudra Abhisheka', 'Try to bring Fruits, Flowers and Milk', 'Abhisheka', 10, 1),
    ('PAVAMANA_ABHISHEKA', 'Pavamana Abhisheka', 'Try to bring Fruits, Flowers for Abhisheka', 'Abhisheka', 11, 1),
    ('PANCHAMRUTHA_ABHISHEKA', 'Panchamrutha Abhisheka', 'Please bring Fruits, Flowers, Milk, Honey, Ghee and Sugar', 'Abhisheka', 12, 1),
    ('ANNADANA', 'Annadana', 'No instructions provided', 'Other', 13, 1),
    ('NITHYA_POOJA', 'Nithya Pooja', 'No instructions provided', 'Pooja', 14, 1),
    ('SAAYAM_POOJA_THOTTILU', 'Saayam Pooja (Thottilu Pooja)', 'No instructions provided', 'Pooja', 15, 1)
ON DUPLICATE KEY UPDATE
    service_name = VALUES(service_name),
    description = VALUES(description),
    category = VALUES(category),
    display_order = VALUES(display_order),
    is_active = VALUES(is_active);
