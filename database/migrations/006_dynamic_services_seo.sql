-- ============================================================================
-- Migration 006: Dynamic Celebration Services Management, Gallery & Full SEO
-- Non-destructive migration compatible with MySQL 8.0+ and MariaDB 10.6+.
-- Preserves all existing services, cities, categories, and historical records.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Extend `services` table safely using information_schema checks
SET @c1 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'service_location');
SET @q1 := IF(@c1 = 0, 'ALTER TABLE `services` ADD COLUMN `service_location` VARCHAR(160) NOT NULL DEFAULT ''Ahmedabad, Gujarat'' AFTER `event_category_id`', 'SELECT 1');
PREPARE s1 FROM @q1; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @c2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'key_features');
SET @q2 := IF(@c2 = 0, 'ALTER TABLE `services` ADD COLUMN `key_features` TEXT DEFAULT NULL AFTER `included_details`', 'SELECT 1');
PREPARE s2 FROM @q2; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @c3 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'why_choose_us');
SET @q3 := IF(@c3 = 0, 'ALTER TABLE `services` ADD COLUMN `why_choose_us` TEXT DEFAULT NULL AFTER `key_features`', 'SELECT 1');
PREPARE s3 FROM @q3; EXECUTE s3; DEALLOCATE PREPARE s3;

SET @c4 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'faqs_json');
SET @q4 := IF(@c4 = 0, 'ALTER TABLE `services` ADD COLUMN `faqs_json` LONGTEXT DEFAULT NULL AFTER `why_choose_us`', 'SELECT 1');
PREPARE s4 FROM @q4; EXECUTE s4; DEALLOCATE PREPARE s4;

SET @c5 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'cover_image_alt');
SET @q5 := IF(@c5 = 0, 'ALTER TABLE `services` ADD COLUMN `cover_image_alt` VARCHAR(200) DEFAULT NULL AFTER `cover_image`', 'SELECT 1');
PREPARE s5 FROM @q5; EXECUTE s5; DEALLOCATE PREPARE s5;

SET @c6 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'seo_focus_keyword');
SET @q6 := IF(@c6 = 0, 'ALTER TABLE `services` ADD COLUMN `seo_focus_keyword` VARCHAR(140) DEFAULT NULL AFTER `seo_description`', 'SELECT 1');
PREPARE s6 FROM @q6; EXECUTE s6; DEALLOCATE PREPARE s6;

SET @c7 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'seo_secondary_keywords');
SET @q7 := IF(@c7 = 0, 'ALTER TABLE `services` ADD COLUMN `seo_secondary_keywords` VARCHAR(320) DEFAULT NULL AFTER `seo_focus_keyword`', 'SELECT 1');
PREPARE s7 FROM @q7; EXECUTE s7; DEALLOCATE PREPARE s7;

SET @c8 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'canonical_url');
SET @q8 := IF(@c8 = 0, 'ALTER TABLE `services` ADD COLUMN `canonical_url` VARCHAR(255) DEFAULT NULL AFTER `seo_secondary_keywords`', 'SELECT 1');
PREPARE s8 FROM @q8; EXECUTE s8; DEALLOCATE PREPARE s8;

SET @c9 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'og_title');
SET @q9 := IF(@c9 = 0, 'ALTER TABLE `services` ADD COLUMN `og_title` VARCHAR(180) DEFAULT NULL AFTER `canonical_url`', 'SELECT 1');
PREPARE s9 FROM @q9; EXECUTE s9; DEALLOCATE PREPARE s9;

SET @c10 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'og_description');
SET @q10 := IF(@c10 = 0, 'ALTER TABLE `services` ADD COLUMN `og_description` VARCHAR(320) DEFAULT NULL AFTER `og_title`', 'SELECT 1');
PREPARE s10 FROM @q10; EXECUTE s10; DEALLOCATE PREPARE s10;

SET @c11 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'og_image');
SET @q11 := IF(@c11 = 0, 'ALTER TABLE `services` ADD COLUMN `og_image` VARCHAR(255) DEFAULT NULL AFTER `og_description`', 'SELECT 1');
PREPARE s11 FROM @q11; EXECUTE s11; DEALLOCATE PREPARE s11;

SET @c12 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'robots_directive');
SET @q12 := IF(@c12 = 0, 'ALTER TABLE `services` ADD COLUMN `robots_directive` VARCHAR(40) NOT NULL DEFAULT ''index, follow'' AFTER `og_image`', 'SELECT 1');
PREPARE s12 FROM @q12; EXECUTE s12; DEALLOCATE PREPARE s12;

-- 2. Create `service_images` table for multiple gallery images per service
CREATE TABLE IF NOT EXISTS `service_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(200) DEFAULT NULL,
    `caption` VARCHAR(255) DEFAULT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_service_images_service` (`service_id`, `is_primary`, `sort_order`),
    CONSTRAINT `fk_service_images_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Ensure Ahmedabad, Gujarat exists cleanly as an active city
INSERT IGNORE INTO `cities` (`name`, `slug`, `state`, `country`, `latitude`, `longitude`, `tagline`, `is_popular`, `status`, `sort_order`) VALUES
('Ahmedabad', 'ahmedabad', 'Gujarat', 'India', 23.0225000, 72.5714000, 'Pol heritage courtyards, grand sangeet & festive mandap decor', 1, 'active', 8);

-- Bump existing legacy generic services sort_order >= 101 so the 13 core celebration services lead cleanly
UPDATE `services` SET `sort_order` = `sort_order` + 100 WHERE `slug` IN (
    'bespoke-floral-architecture',
    'stage-structural-scenography',
    'tablescapes-lounge-styling',
    'architectural-ambient-lighting',
    'entrance-walkways-foyers',
    'intimate-home-styling'
) AND `sort_order` < 100;

-- 4. Seed the 13 Core Celebration Services (Ahmedabad, Gujarat) idempotently (INSERT IGNORE keeps admin customizations intact)
INSERT IGNORE INTO `services` (
    `name`, `slug`, `event_category_id`, `service_location`,
    `short_description`, `full_description`, `included_details`, `key_features`, `why_choose_us`, `faqs_json`,
    `icon_name`, `cover_image`, `cover_image_alt`, `starting_price`, `is_featured`,
    `seo_title`, `seo_description`, `seo_focus_keyword`, `seo_secondary_keywords`,
    `og_title`, `og_description`, `og_image`, `robots_directive`, `status`, `sort_order`
) VALUES
(
    'Birthday Decoration', 'birthday-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'birthday-celebrations' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Thoughtfully styled birthday backdrops, pastel balloon artistry, and photo-ready celebration corners for homes, clubs, and banquet halls.',
    'Whether you are hosting an intimate first birthday dinner at home in Satellite or a milestone 30th celebration along Sindhu Bhavan Road, we design birthday spaces that feel joyful yet refined. Our team coordinates custom backdrop panels, muted or playful colour stories, cake-table styling, and warm evening illumination matched precisely to your venue.',
    'Custom arch or ring backdrop with personalised name cut-out\nCoordinated pastel or classic balloon organic garland styling\nStyled cake plinth with acrylic or floral accents\nWarm fairy lights and ambient pin-spots for evening photos\nComplete pre-party setup and same-night teardown',
    'Scaled seamlessly for apartments, villas, and banquet halls\nSafe flame-free indoor materials and sturdy metal framing\nSame-day 2 to 3 hour installation before guest arrival\nCustomisable age milestones and colour palettes',
    'Verified local execution teams across Ahmedabad & Gandhinagar\nTransparent itemised pricing shared prior to confirmation\nZero damage mounting suitable for rented banquet walls\nPersonalised concierge review from concept selection to dismantle',
    '[{"question":"How much does home birthday decoration cost in Ahmedabad?","answer":"Apartment and villa birthday setups typically begin around Rs. 8,500 depending on backdrop size, helium or organic balloon density, and custom signage."},{"question":"How early does your team arrive before the party?","answer":"For residential birthday styling, our decorators arrive 2.5 to 3 hours before your scheduled celebration so the space is camera-ready ahead of your guests."},{"question":"Can you match specific pastel shades or character motifs?","answer":"Yes. Share your invitation card or preferred colour swatches during inquiry and our styling team prepares a coordinated shade palette."}]',
    'cake', 'assets/images/events/cat-birthday.jpg', 'Pastel balloon and floral birthday backdrop setup in Ahmedabad', 8500.00, 1,
    'Birthday Decoration in Ahmedabad | Sushil Decor',
    'Custom birthday decoration services in Ahmedabad, Gujarat for kids, teens, and milestone adult celebrations across homes, hotels, and banquet halls.',
    'birthday decoration in Ahmedabad', 'home birthday decor Ahmedabad, milestone birthday styling Gujarat, balloon backdrop Ahmedabad',
    'Birthday Decoration Services in Ahmedabad | Sushil Decor',
    'Celebrate milestone birthdays in Ahmedabad with bespoke backdrops, pastel installations, and warm lighting styled by Sushil Decor.',
    'assets/images/events/cat-birthday.jpg', 'index, follow', 'active', 1
),
(
    'Anniversary Decoration', 'anniversary-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'birthday-celebrations' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Romantic floral arches, candlelit dining tables, and timeless ivory-and-gold styling for silver, golden, and intimate milestone anniversaries.',
    'Celebrate years of togetherness with decor crafted for warmth, conversation, and timeless family portraits. From intimate rooftop dinners in Navrangpura to 25th and 50th anniversary receptions across SG Highway, we combine fresh white roses, glass hurricane candles, custom photo timelines, and soft drapery.',
    'Romantic floral and organza stage or dining backdrop\nCandlelit sweetheart table or family dinner runner styling\nPersonalised couple monogram or memory photo display stand\nWarm chandelier or fairy-curtain lighting wash\nFresh rose petals, table foliage, and coordinate seating ribbons',
    'Tailored for cozy home terraces and luxury dining suites\nFresh garden roses, baby''s breath, and crisp ivory linen\nSubtle non-intrusive lighting curated for photography\nDedicated coordinator for surprise anniversary reveals',
    'Respectful execution in private residences and boutique hotels\nClean romantic aesthetic without cluttered party props\nPunctual surprise-ready installation windows\nHonest quotations tailored to guest count and floral choices',
    '[{"question":"Can you arrange a surprise anniversary terrace setup in Ahmedabad?","answer":"Yes, we regularly style private home terraces and hotel suites with compact 2-hour quiet setup slots tailored to surprise timelines."},{"question":"What flowers work best for 25th or 50th anniversary decor?","answer":"Ivory roses, champagne spray carnations, eucalyptus foliage, and delicate golden foliage create an understated celebratory palette for family milestones."},{"question":"Do you include table centerpieces for family dinners?","answer":"Yes, dining table floral runners and flameless glass pillar candles can be paired directly with your main backdrop package."}]',
    'heart', 'assets/images/gallery/gallery-table.jpg', 'Romantic candlelit floral table styling for anniversary celebration in Ahmedabad', 14000.00, 1,
    'Anniversary Decoration in Ahmedabad | Sushil Decor',
    'Elegant anniversary decoration services in Ahmedabad featuring candlelit floral tablescapes, romantic backdrops, and milestone 25th & 50th celebration styling.',
    'anniversary decoration in Ahmedabad', 'wedding anniversary decor Ahmedabad, 25th anniversary stage setup, romantic rooftop decor Gujarat',
    'Anniversary Decoration Services in Ahmedabad | Sushil Decor',
    'Intimate candlelight, fresh rose arrangements, and family-friendly anniversary styling across Ahmedabad.',
    'assets/images/gallery/gallery-table.jpg', 'index, follow', 'active', 2
),
(
    'Baby Shower Decoration', 'baby-shower-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'engagement-ceremonies' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Soft blush, sage, and warm ivory baby shower & Godh Bharai backdrops crafted with delicate florals and comfortable family lounge seating.',
    'Honour expecting parents with a serene, welcoming celebration blending traditional Godh Bharai grace with soft contemporary aesthetics. Our Ahmedabad decorators design comfortable swing or cushioned seating stages framed by pastel blooms, woven cane props, and gentle welcome signage.',
    'Arch or pleated pastel backdrop with custom event signage\nComfortable decorated seating sofa or traditional decorated swing\nSoft sage, peach, ivory balloon and floral accents\nStyled gift display corner and welcome easel stand\nCoordinating table floral bowls and linen drapes',
    'Balances traditional Godh Bharai rituals with modern pastel styling\nBreathable cotton, cane, and fresh floral selections\nDesigned for sunlit morning and afternoon family gatherings\nComfortable stage ergonomics for the expecting mother',
    'Experienced in residential society clubhouses and heritage homes\nGentle non-toxic florals and secure weighted structures\nFlexible daytime setup schedules from 6:30 AM onward\nClear pricing and dependable post-ceremony dismantle',
    '[{"question":"Do you style traditional Gujarati Simant / Godh Bharai stages?","answer":"Yes. We blend traditional marigold, brass urlis, and floral swing backdrops with soft pastel ivory or peach accents according to family preference."},{"question":"What colours are most popular for daytime baby showers?","answer":"Soft sage green, warm peach, butter yellow, dusty blush, and ivory look bright and natural in morning daylight."},{"question":"Can this setup fit inside a residential clubhouse hall?","answer":"Yes. Most baby shower backdrops are modular from 8 feet to 14 feet wide to suit society banquet rooms in Bopal, Prahlad Nagar, and Bodakdev."}]',
    'sparkles', 'assets/images/events/cat-engagement.jpg', 'Pastel floral baby shower and Godh Bharai seating backdrop in Ahmedabad', 16000.00, 1,
    'Baby Shower & Godh Bharai Decoration in Ahmedabad | Sushil Decor',
    'Book graceful baby shower and Godh Bharai decoration in Ahmedabad with pastel floral arches, decorated seating, and welcome signage.',
    'baby shower decoration in Ahmedabad', 'Godh Bharai decoration Ahmedabad, Simant ceremony decor Gujarat, pastel baby shower stage',
    'Baby Shower & Godh Bharai Decoration in Ahmedabad | Sushil Decor',
    'Soft botanical arches, comfortable seating, and warm Godh Bharai styling in Ahmedabad.',
    'assets/images/events/cat-engagement.jpg', 'index, follow', 'active', 3
),
(
    'Engagement Decoration', 'engagement-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'engagement-ceremonies' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Romantic ring ceremony stages, sculptural floral circles, soft pleated drapery, and glowing reception entrances for Ahmedabad venues.',
    'Mark the beginning of your wedding journey with an engagement stage that frames your ring exchange cleanly in every photograph. Across boutique lawns, party plots, and luxury hotel ballrooms in Ahmedabad, we craft layered floral rings, velvet lounge seating, and mirror walkway entrances.',
    'Architectural circular or geometric ring ceremony floral frame\nPlush two-seater lounge sofa with brass side pedestals\nStage platform carpeting and draped backdrop fabric\nEntrance welcome board and aisle floral clusters\nPin-spot stage lighting focused cleanly on the couple',
    'High-impact floral ring focal points with balanced negative space\nCompatible with both indoor AC halls and evening lawns\nOptional personalised couple initials and soft neon script\nTurnkey installation coordinated directly with venue managers',
    'Precision structural rigging tested for outdoor breezes\nFresh imported and seasonal local blooms arranged on-site\nVetted execution teams serving Ahmedabad party plots and clubs\nSingle point of concierge coordination from brief to handover',
    '[{"question":"How wide should an engagement stage backdrop be?","answer":"Typically 14 to 20 feet wide works well for family group photos alongside the couple sofa, adjusted to your hall or lawn dimensions."},{"question":"Can you include an entrance walkway for ring ceremonies?","answer":"Yes, coordinating floral entrance pillars, aisle lanterns, and a welcome mirror sign can be bundled cleanly with the main stage."},{"question":"How far in advance should we book engagement decor in Ahmedabad?","answer":"Booking 2 to 4 weeks ahead ensures preferred floral availability and smooth venue slot confirmation, especially during winter wedding dates."}]',
    'gem', 'assets/images/events/cat-engagement.jpg', 'Floral ring ceremony and engagement stage decoration in Ahmedabad', 38000.00, 1,
    'Engagement & Ring Ceremony Decoration in Ahmedabad | Sushil Decor',
    'Curated engagement and ring ceremony stage decoration in Ahmedabad featuring floral rings, luxury lounge seating, and walkway lighting.',
    'engagement decoration in Ahmedabad', 'ring ceremony stage decor Ahmedabad, Sagan decoration Gujarat, floral engagement backdrop',
    'Engagement & Ring Ceremony Decoration in Ahmedabad | Sushil Decor',
    'Romantic floral arches and bespoke ring ceremony styling tailored for Ahmedabad banquet halls and lawns.',
    'assets/images/events/cat-engagement.jpg', 'index, follow', 'active', 4
),
(
    'Wedding Decoration', 'wedding-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'wedding-mandaps' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Grand floral mandaps, phera pavilions, varmala stages, and regal reception corridors built with architectural finesse across Ahmedabad.',
    'From sunlit morning phera mandaps in botanical greens and ivory orchids to grand crimson-and-marigold traditional weddings along Ahmedabad''s premier party plots, we execute full-venue wedding scenography. Every pavilion, baraat entry gate, and dining pergola is planned for structural safety and photographic serenity.',
    'Custom four-pillar or dome wedding mandap structure\nDedicated havan kund perimeter styling and family phera seating\nBaraat welcome gate and floral foyer walkway\nVarmala and reception focal stage with soft chandelier wash\nCoordinating table centerpieces, signage, and aisle florals',
    'Customisable between heritage Gujarati mandaps and contemporary glasshouse pavilions\nGrade-A morning-sourced mogra, marigold, roses, and orchids\nWind-braced outdoor trussing suitable for spacious party plots\nDedicated on-site production supervisor throughout the ceremony',
    'Curated design library paired with vetted regional wedding builders\nTransparent breakdown covering mandap, walkway, and lighting\nExperience across hotels, farmhouses, and community lawns in Ahmedabad\nDisciplined overnight or early-morning venue handover schedules',
    '[{"question":"Can you customise the mandap between traditional red/marigold and pastel ivory?","answer":"Yes. Every mandap frame supports fresh genda and red rose drapes as well as pastel English roses, orchids, and pleated organza."},{"question":"Do you manage complete multi-function wedding decor in Ahmedabad?","answer":"Yes, our partners coordinate end-to-end styling from daytime Haldi and evening Sangeet to the wedding mandap and reception dinner."},{"question":"How early are outdoor mandap structures erected?","answer":"Large outdoor mandap frames are typically rigged 10 to 14 hours prior, with fresh floral garnishing completed early on the wedding morning."}]',
    'crown', 'assets/images/hero/hero-mandap.jpg', 'Sunlit ivory and floral wedding mandap pavilion in Ahmedabad', 85000.00, 1,
    'Wedding Mandap & Full Venue Decoration in Ahmedabad | Sushil Decor',
    'Bespoke wedding decoration in Ahmedabad, Gujarat featuring custom floral mandaps, phera pavilions, entrance walkways, and luxury reception styling.',
    'wedding decoration in Ahmedabad', 'wedding mandap decor Ahmedabad, luxury wedding decorator Gujarat, phera pavilion design',
    'Wedding Decoration & Mandap Styling in Ahmedabad | Sushil Decor',
    'Timeless Indian wedding mandaps, floral walkways, and reception scenography across Ahmedabad.',
    'assets/images/hero/hero-mandap.jpg', 'index, follow', 'active', 5
),
(
    'Haldi Decoration', 'haldi-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'haldi-mehendi' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Sunlit marigold garlands, brass urli bowls, cane seating lounges, and cheerful turmeric-yellow Haldi courtyard setups.',
    'Bring alive daytime Haldi rituals with vibrant fresh genda strings, woven cane diwans, hand-block bolsters, and brass water bowls filled with floating jasmine petals. Whether staged by a bungalow lawn, poolside deck, or society courtyard in Ahmedabad, our Haldi spaces stay bright, washable, and comfortable under morning sun.',
    'Fresh yellow and tangerine marigold backdrop curtain\nDual Haldi brass urli bathing setup with wooden bajaats or cane seating\nShaded umbrella parasols or sheer cotton ceiling drapes\nEthnic brass pots, earthen matkas, and mango-leaf accents\nWashable waterproof floor mats beneath main Haldi ritual zone',
    'Crafted with genuine fresh genda garlands—never plastic garlands on focal points\nPractical splash-friendly floor protection around turmeric zones\nVibrant sunlit colour palette engineered for morning photography\nCompact 4-hour setup ideal for morning ceremonies',
    'Fresh flower sourcing coordinated the same morning in Ahmedabad\nAuthentic Gujarati and Rajasthani brass & cane accents\nZero stain hassle for tiled terraces and poolside decks\nSeamless transition if followed by an afternoon Mehendi',
    '[{"question":"Do you use real marigold flowers for Haldi backdrops?","answer":"Yes, we prioritise fresh same-morning yellow and orange marigold strands paired with mogra accents for authentic fragrance and texture."},{"question":"How do you protect home floors or hotel tiles during Haldi?","answer":"We lay neat protective under-mats dressed cleanly with woven rugs or marigold borders under the ritual urlis so cleanup remains effortless."},{"question":"Can shaded canopies be included for sunny Ahmedabad afternoons?","answer":"Yes, breezy pastel umbrellas or draped cotton shamiana canopies can be added comfortably to poolside and terrace setups."}]',
    'sun', 'assets/images/hero/hero-haldi.jpg', 'Fresh marigold and brass urli Haldi ceremony courtyard in Ahmedabad', 28000.00, 1,
    'Haldi Decoration in Ahmedabad | Sushil Decor',
    'Book joyful Haldi ceremony decoration in Ahmedabad with fresh marigold garlands, brass urlis, cane seating, and sunlit daytime canopies.',
    'haldi decoration in Ahmedabad', 'haldi ceremony decor Ahmedabad, marigold backdrop Gujarat, outdoor haldi setup',
    'Haldi Ceremony Decoration in Ahmedabad | Sushil Decor',
    'Sunlit marigold courtyards, brass urlis, and authentic daytime Haldi setups in Ahmedabad.',
    'assets/images/hero/hero-haldi.jpg', 'index, follow', 'active', 6
),
(
    'Mehndi Decoration', 'mehndi-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'haldi-mehendi' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Colourful artisanal canopies, botanical floral swings, boho cushions, and festive lounge seating tailored for relaxed daytime Mehndi.',
    'Designed for unhurried music, laughter, and henna artistry, our Mehndi setups blend vibrant bandhani or block-print accents with lush greenery, hanging tassels, and comfortable low-slung seating clusters. Perfect for garden lawns, terraces, and farmhouse courtyards around Ahmedabad.',
    'Floral and hand-dyed fabric backdrop with bride lounge sofa or jhoola swing\nClustered diwan seating with colourful embroidered bolsters\nSuspended paper pinwheels, dreamcatchers, or tassel canopy streamers\nDedicated Mehndi artist seating stools and side tables\nWelcome chalkboard sign and floral photo corner',
    'Rich joyful colours balanced with fresh greenery and cane furniture\nComfortable multi-cluster seating for guests getting henna applied\nPhotogenic jhoola swing focal point for family portraits\nAdaptable for both lively DJ setups and acoustic folk singers',
    'Custom textile and floral combinations that look crisp in daylight\nTested outdoor canopy shading for Ahmedabad courtyard gardens\nClean layout spacing so henna artists can work comfortably\nReliable local production teams with quick turnaround',
    '[{"question":"Can you include a floral bride swing (jhoola) for Mehndi?","answer":"Yes, decorated wooden or brass swings framed in bougainvillea, roses, and jasmine are a signature centrepiece of our Mehndi styling."},{"question":"How many seating clusters are included for guests?","answer":"Base packages cover the main focal stage plus 2 to 4 low-seating lounge clusters, expandable cleanly based on your guest list."},{"question":"Can Haldi and Mehndi decor be combined on the same venue?","answer":"Yes, we can transition one common courtyard palette cleanly by swapping central brass urlis for lounge bolsters between morning and afternoon."}]',
    'palette', 'assets/images/hero/hero-haldi.jpg', 'Vibrant daytime Mehndi lounge and floral backdrop in Ahmedabad', 32000.00, 1,
    'Mehndi Decoration in Ahmedabad | Sushil Decor',
    'Curated Mehndi ceremony decoration in Ahmedabad featuring floral jhoola swings, low-slung boho lounges, and vibrant daytime styling.',
    'mehndi decoration in Ahmedabad', 'mehendi ceremony decor Ahmedabad, bridal jhoola decoration Gujarat, bohemian mehndi lounge',
    'Mehndi Ceremony Decoration in Ahmedabad | Sushil Decor',
    'Vibrant botanical canopies, embroidered bolsters, and festive Mehndi seating in Ahmedabad.',
    'assets/images/hero/hero-haldi.jpg', 'index, follow', 'active', 7
),
(
    'Naming Ceremony Decoration', 'naming-ceremony-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'housewarming-festive' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Delicate clouds, warm florals, decorated wooden cradles (parnu), and serene welcome backdrops for Naamkaran & Chhatthi celebrations.',
    'Celebrate welcoming your newborn into the family with gentle, heartwarming decor centred around the decorated wooden cradle (parnu). Designed carefully for Ahmedabad homes and intimate family venues, our styling pairs soft pastel clouds, baby''s breath florals, and custom baby-name keepsake boards.',
    'Decorated cradle (parnu) corner with soft organza drape and fresh blooms\nPastel arch or circular name-reveal backdrop with baby initials\nDelicate cloud, moon, or floral cluster accents without harsh neon glare\nWelcome board announcing baby name and celebration date\nSubtle seating carpet and cushion perimeter for elders and children',
    'Baby-safe unscented or mild floral options around the cradle\nSoft understated pastel palette pleasing across generations\nCompact home footprint requiring minimal living-room clearance\nFast quiet installation within 2 hours',
    'Respectful experience with Gujarati Naamkaran and Chhatthi traditions\nClean, child-friendly weighted props and soft lighting\nFlexible morning timing ahead of auspicious pooja hours\nCustom keepsake name lettering you can preserve afterward',
    '[{"question":"Do you decorate the family''s own wooden cradle (parnu) as well?","answer":"Yes. Our florists can softly dress your heirloom family cradle with fresh baby''s breath, satin ribbons, and roses without leaving pins or residue."},{"question":"Will the setup fit inside a 3BHK apartment living room in Ahmedabad?","answer":"Yes, our home naming ceremony modules start at a tidy 6 to 8 feet backdrop width specifically sized for urban apartments."},{"question":"Are the materials safe around newborns and toddlers?","answer":"Yes, all frames sit on concealed weighted bases and we keep lighting warm, enclosed, and low-heat."}]',
    'baby', 'assets/images/events/cat-birthday.jpg', 'Soft pastel cradle and welcome backdrop for naming ceremony in Ahmedabad', 11000.00, 1,
    'Naming Ceremony & Parnu Decoration in Ahmedabad | Sushil Decor',
    'Graceful Naamkaran, Chhatthi, and naming ceremony decoration in Ahmedabad featuring decorated wooden cradles, pastel florals, and custom name boards.',
    'naming ceremony decoration in Ahmedabad', 'naamkaran decor Ahmedabad, cradle parnu decoration Gujarat, baby welcome decor',
    'Naming Ceremony Decoration in Ahmedabad | Sushil Decor',
    'Gentle floral cradles and serene Naamkaran backdrops designed for Ahmedabad family homes.',
    'assets/images/events/cat-birthday.jpg', 'index, follow', 'active', 8
),
(
    'Housewarming Decoration', 'housewarming-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'housewarming-festive' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Fresh mango-leaf torans, mogra doorway curtains, brass urlis, and serene Vastu & Griha Pravesh pooja styling for new homes.',
    'Welcome auspicious energy into your new home with fresh, fragrant traditional Indian entrance styling. Across new apartments, villas, and bungalows in Ahmedabad, we adorn main foyers, stair railings, and pooja corners with fresh ashoka leaves, marigold garlands, brass lamps, and lotus floral mats.',
    'Fresh mango-leaf (asopalav) and genda main doorway & balcony torans\nFragrant mogra curtain framing for the home pooja mandir corner\nPair of traditional brass urlis filled with water and floating marigold/rose petals\nStaircase or lobby floral garland draping\nSubtle pooja backdrop panel and welcoming foyer rangoli florals',
    '100% real foliage, mogra, marigold, and rose styling for sacred spaces\nGentle tape-free floral ties protecting new wooden doors and paintwork\nEarly-morning installation completed before sunrise auspicious muhurat\nNeat clean handover with zero foliage mess left behind',
    'Trusted for new-build luxury flats and bungalows across Ahmedabad\nRespectful artisans familiar with Griha Pravesh and Vastu customs\nNo wall nails or harsh adhesives used on freshly painted walls\nPrompt early-morning crew arrival from 5:30 AM when required',
    '[{"question":"Can your team decorate before a 7:00 AM Griha Pravesh muhurat in Ahmedabad?","answer":"Yes. Our housewarming crew routinely schedules 5:30 AM arrival slots so all doorway torans, urlis, and pooja backdrops are ready well before the priest arrives."},{"question":"Will floral garlands damage freshly painted walls or veneer doors?","answer":"Never. We use soft cotton ties, removable hooks, and surface-safe wraps specifically chosen for newly finished interiors."},{"question":"Do you cover both main entrance gates and terrace/balcony railings?","answer":"Yes, packages can be tailored to cover apartment foyer doors alone or complete multi-floor bungalows and railings."}]',
    'home', 'assets/images/events/cat-housewarming.jpg', 'Traditional marigold and mango-leaf Griha Pravesh housewarming decor in Ahmedabad', 9500.00, 1,
    'Housewarming & Griha Pravesh Decoration in Ahmedabad | Sushil Decor',
    'Traditional Griha Pravesh and housewarming decoration in Ahmedabad with fresh mango-leaf torans, mogra garlands, brass urlis, and pooja room styling.',
    'housewarming decoration in Ahmedabad', 'Griha Pravesh decoration Ahmedabad, Vastu pooja floral decor Gujarat, mango leaf toran',
    'Housewarming & Griha Pravesh Decoration in Ahmedabad | Sushil Decor',
    'Fresh auspicious florals, brass urlis, and doorway torans for new Ahmedabad homes.',
    'assets/images/events/cat-housewarming.jpg', 'index, follow', 'active', 9
),
(
    'Corporate Event Decoration', 'corporate-event-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'corporate-galas' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Clean architectural stages, brand launch backdrops, gala dining lounges, and crisp lighting for conferences and milestones in Ahmedabad.',
    'Present your organisation with polish across product launches, annual galas, dealer summits, and office openings in Ahmedabad and GIFT City. Our corporate execution teams deliver sleek modular stages, brand-colour floral arrangements, registration concierge desks, and glare-free stage lighting.',
    'Custom branded step-and-repeat or 3D architectural backdrop wall\nSleek stage skirting, podium floral accent, and VIP lounge cluster\nRegistration foyer welcome plinths and photo-booth zone\nFocused keynote wash lighting compatible with live video cameras\nPrompt overnight installation and strict venue handover dismantling',
    'Matches exact corporate brand Pantone guidelines cleanly\nZero distracting glitter—architectural matte finishes and crisp lighting\nHigh-throughput installation suited for hotel ballrooms and convention halls\nGST-ready formal proposals through verified regional partners',
    'Experience serving corporate venues along SG Highway and GIFT City\nClean cabling, fire-compliant backdrops, and uniform rigging\nConsistent editorial look across multi-city roadshows\nDedicated technical production lead on call during show hours',
    '[{"question":"Do you cover corporate conferences in GIFT City as well as Ahmedabad?","answer":"Yes, our Ahmedabad regional teams cover SG Highway, Sindhu Bhavan Road hotels, Mahatma Mandir, and GIFT City corporate campuses."},{"question":"Can backdrops integrate printed brand logos or LED panels cleanly?","answer":"Yes, our modular wooden and metallic frames align seamlessly around LED screens, flex-free matte fabric prints, and subtle acrylic 3D logos."},{"question":"Can setup happen late night before an 8:30 AM keynote?","answer":"Yes. Overnight ballroom rigging between 11:00 PM and 6:00 AM is standard for hotel conferences."}]',
    'briefcase', 'assets/images/events/cat-corporate.jpg', 'Minimalist corporate gala stage and lounge decoration in Ahmedabad', 35000.00, 1,
    'Corporate Event Decoration in Ahmedabad & GIFT City | Sushil Decor',
    'Professional corporate event decoration in Ahmedabad for product launches, annual galas, award nights, and conference stages.',
    'corporate event decoration in Ahmedabad', 'corporate stage decor Ahmedabad, GIFT City conference decoration, brand launch backdrop Gujarat',
    'Corporate Event Decoration in Ahmedabad | Sushil Decor',
    'Architectural stages, executive lounges, and brand-aligned styling for Ahmedabad corporate events.',
    'assets/images/events/cat-corporate.jpg', 'index, follow', 'active', 10
),
(
    'Festival Decoration', 'festival-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'housewarming-festive' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Diwali, Navratri, Ganesh Chaturthi, and Janmashtami floral installations crafted for residential societies, showrooms, and offices.',
    'Elevate festive spirit across societies, luxury retail showrooms, corporate lobbies, and heritage homes in Ahmedabad. From glowing Diwali earthen diya walls and marigold corridors to graceful Navratri courtyard umbrellas and eco-conscious Ganesh mandaps, every setup balances cultural authenticity with visual calm.',
    'Festive foyer entrance arch in fresh marigold, mango leaves, or roses\nIlluminated brass diya walls, fairy canopies, or hanging lantern clusters\nDedicated eco-friendly pooja or Ganpati backdrop mandap\nCommon lobby centerpiece urli with floating blooms and tealights\nTimely post-festival removal keeping properties tidy',
    'Covers Diwali, Navratri, Ganesh Chaturthi, Uttarayan, and office poojas\nEco-friendly biodegradable flowers and reusable fabric/brass pieces\nWeather-conscious rigging for society gates and corporate atriums\nBulk festive scheduling for multi-wing residential complexes',
    'Authentic Gujarati festive craftsmanship with refined proportion\nSafe flame-free LED diya and warm bulb options for lobbies & showrooms\nPunctual installation ahead of peak festive weekends\nCustom scaling from single shopfronts to 400-flat societies',
    '[{"question":"Do you provide society gate and lobby Diwali lighting & floral packages in Ahmedabad?","answer":"Yes, we customise complete society entry arches, tree wrapping, foyer urlis, and warm fairy curtains tailored to residential associations and corporate parks."},{"question":"Are your Ganesh Chaturthi pandals eco-friendly?","answer":"Yes, we emphasise natural bamboo, cotton drapes, earthen pots, and fresh compostable flowers while avoiding single-use thermocol."},{"question":"When should we book for Navratri or Diwali weeks?","answer":"Booking at least 3 weeks ahead helps secure fresh flower stock and preferred evening setup teams during peak festival weeks."}]',
    'flame', 'assets/images/gallery/gallery-entrance.jpg', 'Traditional Indian marigold entrance and brass diya festival decoration in Ahmedabad', 15000.00, 1,
    'Festival Decoration (Diwali, Navratri, Ganeshotsav) in Ahmedabad | Sushil Decor',
    'Cultural festival decoration in Ahmedabad for Diwali, Navratri, Ganesh Chaturthi, and office poojas across societies, showrooms, and homes.',
    'festival decoration in Ahmedabad', 'Diwali decoration Ahmedabad, Ganesh pandal decor Gujarat, Navratri showroom styling',
    'Festival Decoration Services in Ahmedabad | Sushil Decor',
    'Authentic marigold entrances, diya walls, and festive installations for Ahmedabad homes & societies.',
    'assets/images/gallery/gallery-entrance.jpg', 'index, follow', 'active', 11
),
(
    'Theme Party Decoration', 'theme-party-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'birthday-celebrations' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Cohesive bespoke theme backdrops, sculptural props, and curated tablescapes for kids'' stories, garden soirées, and milestone socials.',
    'Move beyond generic plastic party banners with cohesive theme storytelling styled like an editorial set. Whether your vision is a Tuscan citrus terrace, enchanted pastel woodland, Arabian nights lounge, or tasteful kids'' storybook theme in Ahmedabad, we blend custom painted panels, organic balloons, and matching table props.',
    'Multi-layered custom-cut theme backdrop panels and 3D plinths\nCoordinated balloon clusters styled strictly to theme colour codes\nStyled dessert & welcome display tables with curated props\nCustomised themed photo cutout and guest activity corner\nBalanced room lighting highlighting backdrop textures cleanly',
    'Sophisticated execution—clean edges, matte finishes, and proportional typography\nCovers both understated adult dinner themes and playful kids'' stories\nBespoke prop fabrication rather than off-the-shelf faded banners\nMatched dessert plinths, signage, and napkin accents',
    'Editorial visual restraint that photographs cleanly at any age\nCustom artwork crafted by partner scenic workshops in Ahmedabad\nPredictable setup timeline and spotless post-event clearance\nFlexible sizing for home lawns, cafés, and hotel venues',
    '[{"question":"Can we request a custom party theme not shown in a standard catalogue?","answer":"Yes. Share your moodboard or theme idea via the inquiry form and our design team will prepare a custom backdrop concept and quotation."},{"question":"How do you keep kids'' theme parties looking classy rather than cluttered?","answer":"We focus on a matte architectural focal set, two to three refined balloon tones, custom illustrated props, and generous negative space around the cake table."},{"question":"How much lead time is needed for custom theme cutouts?","answer":"Custom theme woodwork and graphic print panels typically require 7 to 10 days before your celebration date."}]',
    'wand-2', 'assets/images/designs/design-ivory-garden.jpg', 'Editorial outdoor theme party lounge and backdrop in Ahmedabad', 18000.00, 1,
    'Theme Party Decoration in Ahmedabad | Sushil Decor',
    'Custom theme party decoration in Ahmedabad for kids'' birthdays, botanical garden soirées, bridal showers, and private themed dinners.',
    'theme party decoration in Ahmedabad', 'custom kids party decor Ahmedabad, garden party styling Gujarat, bespoke theme backdrop',
    'Bespoke Theme Party Decoration in Ahmedabad | Sushil Decor',
    'Cohesive bespoke theme sets and curated prop styling across Ahmedabad.',
    'assets/images/designs/design-ivory-garden.jpg', 'index, follow', 'active', 12
),
(
    'Neon Party Decoration', 'neon-party-decoration',
    (SELECT id FROM `event_categories` WHERE `slug` = 'reception-gala' LIMIT 1),
    'Ahmedabad, Gujarat',
    'Sleek glowing LED neon script walls, dark matte architectural panels, and kinetic club-lounge styling for after-parties and teen celebrations.',
    'Turn rooftop lounges, poolside decks, and private club venues in Ahmedabad into atmospheric evening spaces for Sangeet after-parties, milestone 18th/21st birthdays, and cocktail nights. Rather than chaotic carnival neon, we layer sleek black or warm espresso backdrops with crisp custom LED flex signs, acrylic plinths, and subtle UV-washed floral accents.',
    'Custom glowing LED neon flex sign or celebratory phrase backdrop\nMatte charcoal, shimmer-sequin, or frosted acrylic stage panel wall\nAmbient UV / LED bar counter & high-top cocktail table accents\nGlow-enhanced lounge side tables and photobooth corner framing\nSafe low-voltage power distribution and post-party pickup',
    'Camera-balanced LED neon diffusion (no blown-out photography highlights)\nSleek evening aesthetic suited for teen birthdays, bachelor nights, and after-parties\nCool-touch shatterproof LED flex neon (safe indoor glass-free tubing)\nQuick evening setup aligned with twilight venue turnovers',
    'Tasteful editorial contrast keeping even neon setups upscale\nTested high-output dimmable lighting controlled for indoor lounges\nDependable evening crews experienced with Ahmedabad clubs and farmhouses\nOptional add-on sequin shimmer walls and mirrored flooring',
    '[{"question":"Are your neon signs real glass or safe shatterproof LED flex?","answer":"We use premium shatterproof silicone LED neon flex mounted cleanly on clear acrylic—cool to touch, silent, and safe for crowded dance floors."},{"question":"Can neon backdrops be combined with Sangeet or cocktail after-parties?","answer":"Yes, many couples book a neon lounge backdrop as a dedicated photo bar or late-night after-party zone adjacent to their reception dinner."},{"question":"Can we customise our own surname or birthday phrase on the neon sign?","answer":"Yes, bespoke custom neon phrases can be fabricated with 7 to 10 days notice, or you can pick from our studio''s curated ready phrases."}]',
    'zap', 'assets/images/designs/design-sangeet-prism.jpg', 'Architectural glowing LED neon evening party lounge decoration in Ahmedabad', 16500.00, 1,
    'Neon Party Decoration in Ahmedabad | Sushil Decor',
    'Stylish neon party decoration in Ahmedabad with custom LED flex backdrops, shimmer panels, and evening cocktail lounge styling for birthdays & after-parties.',
    'neon party decoration in Ahmedabad', 'neon theme party decor Ahmedabad, after party lounge decoration Gujarat, LED backdrop Ahmedabad',
    'Neon Party Decoration Services in Ahmedabad | Sushil Decor',
    'Modern LED neon walls and glowing evening lounge styling in Ahmedabad.',
    'assets/images/designs/design-sangeet-prism.jpg', 'index, follow', 'active', 13
);

-- 5. Link all 13 Ahmedabad celebration services cleanly in service_cities (Ahmedabad + major regional cities)
INSERT IGNORE INTO `service_cities` (`service_id`, `city_id`, `custom_starting_price`, `is_available`, `status`)
SELECT s.id, c.id, s.starting_price, 1, 'active'
FROM `services` s
INNER JOIN `cities` c ON c.slug = 'ahmedabad'
WHERE s.slug IN (
    'birthday-decoration', 'anniversary-decoration', 'baby-shower-decoration',
    'engagement-decoration', 'wedding-decoration', 'haldi-decoration',
    'mehndi-decoration', 'naming-ceremony-decoration', 'housewarming-decoration',
    'corporate-event-decoration', 'festival-decoration', 'theme-party-decoration',
    'neon-party-decoration'
);

-- 6. Seed primary + gallery images inside `service_images` cleanly for all 13 services
INSERT INTO `service_images` (`service_id`, `image_path`, `alt_text`, `caption`, `is_primary`, `status`, `sort_order`)
SELECT s.id, s.cover_image, COALESCE(s.cover_image_alt, s.name), CONCAT(s.name, ' - Primary Showcase (Ahmedabad, Gujarat)'), 1, 'active', 1
FROM `services` s
WHERE s.cover_image IS NOT NULL AND s.cover_image <> ''
  AND NOT EXISTS (SELECT 1 FROM `service_images` si WHERE si.service_id = s.id AND si.is_primary = 1);

INSERT INTO `service_images` (`service_id`, `image_path`, `alt_text`, `caption`, `is_primary`, `status`, `sort_order`)
SELECT s.id, 'assets/images/gallery/gallery-table.jpg', CONCAT(s.name, ' - Curated Table & Lounge Styling'), 'Detailed guest dining and accent composition', 0, 'active', 2
FROM `services` s
WHERE s.slug IN ('birthday-decoration', 'anniversary-decoration', 'baby-shower-decoration', 'engagement-decoration', 'wedding-decoration', 'corporate-event-decoration', 'theme-party-decoration')
  AND NOT EXISTS (SELECT 1 FROM `service_images` si WHERE si.service_id = s.id AND si.sort_order = 2);

INSERT INTO `service_images` (`service_id`, `image_path`, `alt_text`, `caption`, `is_primary`, `status`, `sort_order`)
SELECT s.id, 'assets/images/gallery/gallery-entrance.jpg', CONCAT(s.name, ' - Welcome Walkway & Foyer Styling'), 'Guest arrival entrance corridor & floral framing', 0, 'active', 3
FROM `services` s
WHERE s.slug IN ('wedding-decoration', 'haldi-decoration', 'mehndi-decoration', 'housewarming-decoration', 'festival-decoration', 'engagement-decoration', 'neon-party-decoration')
  AND NOT EXISTS (SELECT 1 FROM `service_images` si WHERE si.service_id = s.id AND si.sort_order = 3);

