-- ============================================================================
-- Sushil Decor - Initial Catalog, Cities, CMS & Configuration Seed Data
-- Covers cities, membership plans, event categories, decoration designs,
-- services, hero slides, gallery, website settings, SEO settings, and initial
-- disabled WhatsApp config row.
-- NOTE: Does NOT seed any default Admin or Company login accounts.
-- Create your first Super Admin securely using DEPLOYMENT.md (Section 9).
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- Cities (Diverse pan-India active cities; never defaults blindly to one city)
-- ----------------------------------------------------------------------------
INSERT INTO `cities` (`name`, `slug`, `state`, `country`, `latitude`, `longitude`, `tagline`, `is_popular`, `status`, `sort_order`) VALUES
('Mumbai', 'mumbai', 'Maharashtra', 'India', 19.0760000, 72.8777000, 'Sea-facing terraces, heritage ballrooms & coastal couture setups', 1, 'active', 1),
('Delhi NCR', 'delhi-ncr', 'Delhi', 'India', 28.6139000, 77.2090000, 'Farmhouse estates, royal mandaps & grand banquet styling', 1, 'active', 2),
('Bengaluru', 'bengaluru', 'Karnataka', 'India', 12.9716000, 77.5946000, 'Botanical garden weddings & minimalist contemporary installations', 1, 'active', 3),
('Jaipur', 'jaipur', 'Rajasthan', 'India', 26.9124000, 75.7873000, 'Palace courtyards, heritage arches & royal floral artistry', 1, 'active', 4),
('Udaipur', 'udaipur', 'Rajasthan', 'India', 24.5854000, 73.7125000, 'Lakeside mandaps, floating florals & destination celebration styling', 1, 'active', 5),
('Hyderabad', 'hyderabad', 'Telangana', 'India', 17.3850000, 78.4867000, 'Nizami grandeur meets luminous modern stagecraft', 1, 'active', 6),
('Pune', 'pune', 'Maharashtra', 'India', 18.5204000, 73.8567000, 'Hillside resorts, intimate lawns & bespoke floral lounges', 1, 'active', 7),
('Ahmedabad', 'ahmedabad', 'Gujarat', 'India', 23.0225000, 72.5714000, 'Pol heritage courtyards, grand sangeet & festive mandap decor', 0, 'active', 8),
('Goa', 'goa', 'Goa', 'India', 15.2993000, 74.1240000, 'Breezy beachfront pergolas, sunset vows & bohemian florals', 1, 'active', 9),
('Kolkata', 'kolkata', 'West Bengal', 'India', 22.5726000, 88.3639000, 'Rajbari heritage decor, rajnigandha canopies & refined dining', 0, 'active', 10)
ON DUPLICATE KEY UPDATE `tagline` = VALUES(`tagline`), `is_popular` = VALUES(`is_popular`), `status` = VALUES(`status`);

-- ----------------------------------------------------------------------------
-- Membership Plans (Priority tiers: Platinum -> Gold -> Premium)
-- ----------------------------------------------------------------------------
INSERT INTO `membership_plans` (`name`, `slug`, `tier`, `priority_rank`, `allocation_limit`, `price`, `currency`, `billing_cycle_days`, `description`, `features_json`, `status`, `sort_order`) VALUES
('Platinum Partner', 'platinum-partner', 'platinum', 1, 3, 49999.00, 'INR', 365,
 'First-wave exclusive access to verified city leads (first 3 selected partners per inquiry) with priority WhatsApp alerts.',
 JSON_ARRAY('First-wave priority access (top 3 companies)', 'Instant WhatsApp Cloud API lead alerts', '60-minute exclusive response window', 'Multi-city service coverage (up to 5 cities)', 'Dedicated account manager & quarterly insights'),
 'active', 1),
('Gold Partner', 'gold-partner', 'gold', 2, 5, 29999.00, 'INR', 365,
 'Second-wave priority access (next 5 selected partners) for high-intent event bookings and design inquiries.',
 JSON_ARRAY('Second-wave priority access (next 5 companies)', 'WhatsApp & dashboard lead alerts', 'Multi-city service coverage (up to 3 cities)', 'Follow-up & quote tracking workspace'),
 'active', 2),
('Premium Partner', 'premium-partner', 'premium', 3, NULL, 14999.00, 'INR', 365,
 'Generalized marketplace distribution pool once approved by Super Admin for city-wide event opportunities.',
 JSON_ARRAY('Generalized lead pool access after admin approval', 'Private partner dashboard & Unique Company ID', '1 primary city coverage', 'Full payment & lead response history'),
 'active', 3)
ON DUPLICATE KEY UPDATE `price` = VALUES(`price`), `description` = VALUES(`description`);

-- ----------------------------------------------------------------------------
-- Event Categories
-- ----------------------------------------------------------------------------
INSERT INTO `event_categories` (`name`, `slug`, `tagline`, `description`, `icon_name`, `cover_image`, `hero_image`, `starting_price`, `is_featured`, `status`, `sort_order`) VALUES
('Wedding Mandaps & Ceremonies', 'wedding-mandaps', 'Architectural floral mandaps & sunlit phera pavilions',
 'Bespoke wedding mandap architecture crafted with fresh seasonal blooms, flowing organza, carved timber, and warm brass accents tailored to outdoor lawns and heritage ballrooms.',
 'crown', 'assets/images/events/cat-wedding.jpg', 'assets/images/hero/hero-mandap.jpg', 85000.00, 1, 'active', 1),
('Haldi, Mehendi & Daytime Soirees', 'haldi-mehendi', 'Sun-drenched marigold courtyards & cane lounges',
 'Joyful daytime celebration spaces styled with fresh genda garlands, pastel kantha cushions, woven cane furniture, and fragrant mogra canopies.',
 'sun', 'assets/images/hero/hero-haldi.jpg', 'assets/images/hero/hero-haldi.jpg', 42000.00, 1, 'active', 2),
('Reception & Gala Dining', 'reception-gala', 'Candlelit floral runners & luminous canopy lounges',
 'Editorial reception tablescapes, suspended botanical chandeliers, and custom stage backdrops designed for unforgettable evening hospitality.',
 'sparkles', 'assets/images/hero/hero-reception.jpg', 'assets/images/hero/hero-reception.jpg', 75000.00, 1, 'active', 3),
('Engagement & Ring Ceremonies', 'engagement-ceremonies', 'Romantic floral rings, pastel arches & soft drapery',
 'Intimate yet grand engagement stages featuring bespoke circular floral frames, delicate baby''s breath clouds, and champagne silk drapery.',
 'heart', 'assets/images/events/cat-engagement.jpg', 'assets/images/events/cat-engagement.jpg', 38000.00, 1, 'active', 4),
('Milestone Birthdays & Private Dinners', 'birthday-celebrations', 'Sculptural styling, garden lounges & curated tablescapes',
 'Refined birthday and anniversary setups blending organic pastel installations, fresh floral plinths, bespoke signage, and warm ambient lighting.',
 'cake', 'assets/images/events/cat-birthday.jpg', 'assets/images/events/cat-birthday.jpg', 24000.00, 1, 'active', 5),
('Corporate Galas & Brand Launches', 'corporate-galas', 'Minimalist architectural stages & experiential installations',
 'Clean contemporary stagecraft, custom sculptural brand backdrops, executive lounge zones, and crisp architectural lighting for launches and awards.',
 'briefcase', 'assets/images/events/cat-corporate.jpg', 'assets/images/events/cat-corporate.jpg', 65000.00, 1, 'active', 6),
('Housewarming & Festive Pooja', 'housewarming-festive', 'Sacred brass urlis, mogra torans & serene courtyard decor',
 'Graceful Griha Pravesh and festive home styling featuring fresh mango-leaf torans, lotus floral carpets, brass lamps, and tranquil backdrop panels.',
 'home', 'assets/images/events/cat-housewarming.jpg', 'assets/images/events/cat-housewarming.jpg', 18000.00, 1, 'active', 7)
ON DUPLICATE KEY UPDATE `tagline` = VALUES(`tagline`), `cover_image` = VALUES(`cover_image`);

-- ----------------------------------------------------------------------------
-- Decoration Designs (Linked to Event Categories)
-- ----------------------------------------------------------------------------
INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Ivory Courtyard Glasshouse Mandap', 'ivory-courtyard-glasshouse-mandap',
       'Sunlit four-pillar floral pavilion with cascading white orchids & blush garden roses',
       'Designed for open-air heritage lawns and luxury resort courtyards, this airy mandap blends slender champagne-gold framing with asymmetrical clouds of Phalaenopsis orchids, blush English roses, and soft pleated ivory organza. Includes coordinating aisle runners, brass havan kund surround, and curated seating for 240 guests.',
       'Botanical Luxury', 145000.00, 220000.00, '10-12 Hours Setup', 'Outdoor Lawns, Heritage Courtyards, 5-Star Resorts', 'Ivory, Blush Rose, Champagne Gold',
       'assets/images/hero/hero-mandap.jpg', 1, 'active', 1
FROM `event_categories` ec WHERE ec.slug = 'wedding-mandaps'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Surya Marigold & Cane Atrium', 'surya-marigold-cane-atrium',
       'Vibrant Haldi & Mehendi courtyard with cascading genda curtains & artisanal cane seating',
       'A celebratory daytime installation centered around fresh yellow and tangerine marigold strands framed against crisp lime-plaster arches. Complete with low-slung white cane divans, hand-block printed cushions, brass urli water bowls with floating jasmine, and shaded canopy parasols.',
       'Artisanal Daytime', 52000.00, 88000.00, '6-8 Hours Setup', 'Poolside Decks, Terrace Gardens, Courtyard Villas', 'Saffron, Marigold Yellow, Warm Ivory',
       'assets/images/hero/hero-haldi.jpg', 1, 'active', 2
FROM `event_categories` ec WHERE ec.slug = 'haldi-mehendi'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Tuscan Pergola Candlelit Reception', 'tuscan-pergola-candlelit-reception',
       'Long-table floral dining under sheer linen canopies and suspended warm-glow bulbs',
       'Built for intimate luxury receptions and sangeet dinners, featuring custom timber pergolas draped in natural Belgian linen, overflowing seasonal floral table runners, fluted crystal glassware, and tapered beeswax candles that transition effortlessly from golden hour into night.',
       'Editorial Dining', 115000.00, 185000.00, '8-10 Hours Setup', 'Farmhouse Estates, Beachfront Lawns, Rooftops', 'Warm Cream, Peach, Sage Green',
       'assets/images/hero/hero-reception.jpg', 1, 'active', 3
FROM `event_categories` ec WHERE ec.slug = 'reception-gala'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Celestial Pearl Ring Backdrop', 'celestial-pearl-ring-backdrop',
       'Sculptural circular floral arch with baby''s breath clouds & champagne velvet loveseat',
       'An ethereal engagement stage designed around a 12-foot brushed brass ring encrusted with gypsophila clouds, pastel ranunculus clusters, and layered ivory pleated backdrops. Includes ambient wash lighting and bespoke floral pedestal arrangements.',
       'Romantic Minimalist', 48000.00, 78000.00, '5-6 Hours Setup', 'Banquet Halls, Boutique Hotels, Private Terraces', 'Pearl White, Champagne, Dusty Pink',
       'assets/images/events/cat-engagement.jpg', 1, 'active', 4
FROM `event_categories` ec WHERE ec.slug = 'engagement-ceremonies'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Aurelia Botanical Garden Soiree', 'aurelia-botanical-garden-soiree',
       'Sunlit pastel floral plinths, fluted acrylic signage & curated garden lounge',
       'Tailored for milestone birthdays, bridal showers, and refined garden brunches. Features layered matte-cream fluted backdrops, organic blush and ivory balloon-floral hybrids, custom calligraphy signage, and plush boucle lounge seating.',
       'Contemporary Chic', 32000.00, 58000.00, '4-5 Hours Setup', 'Private Gardens, Clubhouses, Penthouse Terraces', 'Alabaster, Dusty Rose, Soft Gold',
       'assets/images/events/cat-birthday.jpg', 1, 'active', 5
FROM `event_categories` ec WHERE ec.slug = 'birthday-celebrations'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Monolith Fluted Architectural Stage', 'monolith-fluted-architectural-stage',
       'Precision-crafted ivory fluted columns with sculptural white botanical installations',
       'Created for flagship corporate summits, luxury product unveilings, and executive galas. Combines seamless acoustic-friendly architectural panels, integrated warm edge-lighting, minimalist white anthurium arrangements, and VIP networking pods.',
       'Architectural Modern', 92000.00, 160000.00, '7-9 Hours Setup', 'Convention Centers, Atrium Lobbies, Luxury Hotels', 'Chalk White, Warm Travertine, Brushed Brass',
       'assets/images/events/cat-corporate.jpg', 1, 'active', 6
FROM `event_categories` ec WHERE ec.slug = 'corporate-galas'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Mogra & Brass Heritage Sanctuary', 'mogra-brass-heritage-sanctuary',
       'Fragrant jasmine canopies, lotus floral rangoli & heirloom brass lamp styling',
       'A serene Griha Pravesh and sacred pooja decor concept honoring timeless Indian craft. Features dense mogra-tuberose entrance curtains, hand-beaten brass urlis, carved teakwood chowkis, and traditional marigold accents.',
       'Sacred Heritage', 24000.00, 44000.00, '3-4 Hours Setup', 'Residences, Villas, Courtyard Homes', 'Mogra White, Marigold, Antique Brass',
       'assets/images/events/cat-housewarming.jpg', 0, 'active', 7
FROM `event_categories` ec WHERE ec.slug = 'housewarming-festive'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

INSERT INTO `decoration_designs` (`category_id`, `title`, `slug`, `subtitle`, `description`, `style_tag`, `base_price`, `price_max`, `setup_duration`, `venue_suitability`, `color_palette`, `primary_image`, `is_featured`, `status`, `sort_order`)
SELECT ec.id, 'Travertine Pergola Aisle & Mandap', 'travertine-pergola-aisle-mandap',
       'Crisp daylight garden mandap framed by towering white delphiniums & stone walkways',
       'An understated yet monumental outdoor ceremony concept featuring a clean travertine-toned aisle flanked by wild garden beds of white delphinium, lisianthus, and olive foliage leading to an airy open-sky floral pavilion.',
       'Quiet Luxury', 165000.00, 260000.00, '12 Hours Setup', 'Estate Lawns, Golf Clubs, Palace Gardens', 'Travertine, Pure White, Olive Green',
       'assets/images/designs/design-ivory-garden.jpg', 1, 'active', 8
FROM `event_categories` ec WHERE ec.slug = 'wedding-mandaps'
ON DUPLICATE KEY UPDATE `primary_image` = VALUES(`primary_image`), `base_price` = VALUES(`base_price`);

-- ----------------------------------------------------------------------------
-- Design Images (Multiple curated images per design)
-- ----------------------------------------------------------------------------
INSERT INTO `design_images` (`design_id`, `image_path`, `alt_text`, `caption`, `is_primary`, `status`, `sort_order`)
SELECT d.id, d.primary_image, d.title, 'Primary architectural perspective', 1, 'active', 1
FROM `decoration_designs` d
WHERE NOT EXISTS (SELECT 1 FROM `design_images` di WHERE di.design_id = d.id AND di.sort_order = 1);

INSERT INTO `design_images` (`design_id`, `image_path`, `alt_text`, `caption`, `is_primary`, `status`, `sort_order`)
SELECT d.id, 'assets/images/gallery/gallery-table.jpg', CONCAT(d.title, ' - Floral Table Detailing'), 'Close-up floral vessel and linen styling', 0, 'active', 2
FROM `decoration_designs` d
WHERE d.slug IN ('ivory-courtyard-glasshouse-mandap', 'tuscan-pergola-candlelit-reception', 'travertine-pergola-aisle-mandap')
  AND NOT EXISTS (SELECT 1 FROM `design_images` di WHERE di.design_id = d.id AND di.sort_order = 2);

INSERT INTO `design_images` (`design_id`, `image_path`, `alt_text`, `caption`, `is_primary`, `status`, `sort_order`)
SELECT d.id, 'assets/images/gallery/gallery-entrance.jpg', CONCAT(d.title, ' - Grand Entrance Walkway'), 'Grand courtyard floral entrance vista', 0, 'active', 3
FROM `decoration_designs` d
WHERE d.slug IN ('ivory-courtyard-glasshouse-mandap', 'surya-marigold-cane-atrium', 'travertine-pergola-aisle-mandap')
  AND NOT EXISTS (SELECT 1 FROM `design_images` di WHERE di.design_id = d.id AND di.sort_order = 3);

-- ----------------------------------------------------------------------------
-- Design Inclusions
-- ----------------------------------------------------------------------------
INSERT INTO `design_inclusions` (`design_id`, `title`, `description`, `icon_name`, `status`, `sort_order`)
SELECT d.id, 'Custom Architectural Structure', 'Precision-engineered modular framing finished in matte ivory, timber, or brushed brass.', 'layers', 'active', 1
FROM `decoration_designs` d
WHERE NOT EXISTS (SELECT 1 FROM `design_inclusions` inc WHERE inc.design_id = d.id AND inc.sort_order = 1);

INSERT INTO `design_inclusions` (`design_id`, `title`, `description`, `icon_name`, `status`, `sort_order`)
SELECT d.id, 'Fresh Grade-A Botanical Styling', 'Sourced same-morning seasonal blooms arranged on-site by senior floral artisans.', 'flower-2', 'active', 2
FROM `decoration_designs` d
WHERE NOT EXISTS (SELECT 1 FROM `design_inclusions` inc WHERE inc.design_id = d.id AND inc.sort_order = 2);

INSERT INTO `design_inclusions` (`design_id`, `title`, `description`, `icon_name`, `status`, `sort_order`)
SELECT d.id, 'Ambient & Architectural Lighting', 'Warm 2700K uplighting, pin-spots for floral focal points, and concealed cabling.', 'sun', 'active', 3
FROM `decoration_designs` d
WHERE NOT EXISTS (SELECT 1 FROM `design_inclusions` inc WHERE inc.design_id = d.id AND inc.sort_order = 3);

INSERT INTO `design_inclusions` (`design_id`, `title`, `description`, `icon_name`, `status`, `sort_order`)
SELECT d.id, 'On-Site Production & Dismantle Crew', 'Dedicated supervisor, timely venue handover, and complete post-event teardown.', 'shield-check', 'active', 4
FROM `decoration_designs` d
WHERE NOT EXISTS (SELECT 1 FROM `design_inclusions` inc WHERE inc.design_id = d.id AND inc.sort_order = 4);

-- ----------------------------------------------------------------------------
-- Services & City Availability
-- ----------------------------------------------------------------------------
INSERT INTO `services` (`name`, `slug`, `short_description`, `full_description`, `icon_name`, `cover_image`, `starting_price`, `is_featured`, `status`, `sort_order`) VALUES
('Bespoke Floral Architecture', 'bespoke-floral-architecture',
 'Custom mandaps, suspended floral ceilings, and sculptural ceremony arches built with fresh seasonal stems.',
 'From delicate mogra drapes to architectural orchid pavilions, our vetted regional execution studios craft fresh botanical installations scaled precisely to your venue dimensions and guest count.',
 'flower-2', 'assets/images/designs/design-ivory-garden.jpg', 55000.00, 1, 'active', 1),
('Stage & Structural Scenography', 'stage-structural-scenography',
 'Fluted architectural panels, custom timber pergolas, and seamless reception stage engineering.',
 'Every celebratory centerpiece begins with clean structural design—engineered safely for outdoor winds and ballroom rigging, finished in travertine textures, raw linen, and warm metallic trims.',
 'compass', 'assets/images/events/cat-corporate.jpg', 48000.00, 1, 'active', 2),
('Luxury Tablescapes & Lounge Styling', 'tablescapes-lounge-styling',
 'Curated cane and boucle lounges, custom linen runners, crystalware, and candlelit dining compositions.',
 'Transform dining halls and garden lawns into intimate editorial spaces with bespoke furniture curation, ceramic floral vessels, hand-calligraphed stationery, and layered soft furnishings.',
 'armchair', 'assets/images/gallery/gallery-table.jpg', 32000.00, 1, 'active', 3),
('Architectural & Ambient Lighting', 'architectural-ambient-lighting',
 'Warm pin-spotting, crystal chandeliers, festoon canopies, and twilight mood transitions.',
 'Thoughtful illumination elevates every petal and fabric fold. We design warm-spectrum lighting plans that flatter photography and transition smoothly from sunlit afternoon to evening gala.',
 'lamp-ceiling', 'assets/images/hero/hero-reception.jpg', 28000.00, 1, 'active', 4),
('Entrance Walkways & Welcome Foyers', 'entrance-walkways-foyers',
 'Monumental floral urns, mirror aisles, custom monogram backdrops, and guest arrival experiences.',
 'Set the tone from the very first step with immersive arrival corridors, fragrant floral canopies, and photo-ready welcome installations.',
 'door-open', 'assets/images/gallery/gallery-entrance.jpg', 26000.00, 1, 'active', 5),
('Intimate Home & Festive Styling', 'intimate-home-styling',
 'Refined residential decor for Griha Pravesh, poojas, roka ceremonies, and private rooftop dinners.',
 'High-craft styling scaled gracefully for apartments, villas, and heritage homes—delivered cleanly within compact setup windows without disrupting household spaces.',
 'home', 'assets/images/events/cat-housewarming.jpg', 18000.00, 1, 'active', 6)
ON DUPLICATE KEY UPDATE `short_description` = VALUES(`short_description`), `cover_image` = VALUES(`cover_image`);

-- Map all active services across active cities (with realistic selective availability)
INSERT INTO `service_cities` (`service_id`, `city_id`, `custom_starting_price`, `is_available`, `status`)
SELECT s.id, c.id,
       CASE WHEN c.slug IN ('mumbai', 'delhi-ncr', 'udaipur') THEN s.starting_price + 5000 ELSE s.starting_price END,
       1, 'active'
FROM `services` s
CROSS JOIN `cities` c
WHERE NOT (c.slug = 'goa' AND s.slug = 'intimate-home-styling')
ON DUPLICATE KEY UPDATE `is_available` = 1;

-- ----------------------------------------------------------------------------
-- Hero Slides
-- ----------------------------------------------------------------------------
INSERT INTO `hero_slides` (`title`, `subtitle`, `eyebrow_text`, `cta_primary_text`, `cta_primary_url`, `cta_secondary_text`, `cta_secondary_url`, `desktop_image`, `mobile_image`, `overlay_opacity`, `status`, `sort_order`) VALUES
('Curated Luxury Event & Mandap Scenography',
 'Discover timeless floral architecture, sunlit wedding pavilions, and bespoke celebration styling delivered by verified execution partners across India.',
 'ATELIER OF CELEBRATIONS', 'Explore Designs', 'events.php', 'Contact Us', 'contact.php#contact-form',
 'assets/images/hero/hero-mandap.jpg', 'assets/images/hero/hero-mandap.jpg', 0.34, 'active', 1),
('Editorial Tablescapes & Evening Galas',
 'From candlelit Tuscan pergolas to grand palace receptions—every floral stem, drape, and warm light composed to perfection.',
 'BESPOKE HOSPITALITY STYLING', 'Book Consultation', 'booking.php', 'View Inspiration', 'gallery.php',
 'assets/images/hero/hero-reception.jpg', 'assets/images/hero/hero-reception.jpg', 0.36, 'active', 2),
('Sunlit Haldi, Mehendi & Daytime Couture',
 'Vibrant marigold courtyards, artisanal cane lounges, and breezy outdoor installations crafted for effortless joy.',
 'DAYTIME CELEBRATION CURATION', 'Browse Categories', 'events.php?category=haldi-mehendi', 'Select Your City', '#city-discovery',
 'assets/images/hero/hero-haldi.jpg', 'assets/images/hero/hero-haldi.jpg', 0.32, 'active', 3);

-- ----------------------------------------------------------------------------
-- Gallery Categories & Inspiration Gallery Images
-- ----------------------------------------------------------------------------
INSERT INTO `gallery_categories` (`name`, `slug`, `description`, `status`, `sort_order`) VALUES
('Mandaps & Ceremonies', 'mandaps-ceremonies', 'Sunlit floral pavilions, heritage courtyards, and sacred phera seating', 'active', 1),
('Tablescapes & Dining', 'tablescapes-dining', 'Candlelit long tables, floral runners, and bespoke place settings', 'active', 2),
('Daytime & Marigold', 'daytime-marigold', 'Haldi, Mehendi, and vibrant courtyard lounges', 'active', 3),
('Entrances & Stages', 'entrances-stages', 'Grand floral walkways, reception stages, and corporate backdrops', 'active', 4)
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Marble Courtyard Ivory Mandap', 'Draped ivory organza with blush English roses', 'assets/images/hero/hero-mandap.jpg', 'landscape', 1, 'active', 1
FROM `gallery_categories` gc WHERE gc.slug = 'mandaps-ceremonies';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Travertine Garden Aisle', 'Wild white delphinium borders under natural daylight', 'assets/images/designs/design-ivory-garden.jpg', 'landscape', 1, 'active', 2
FROM `gallery_categories` gc WHERE gc.slug = 'mandaps-ceremonies';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Linen Pergola Dinner Setting', 'Crystal glassware & peach peony table runners', 'assets/images/hero/hero-reception.jpg', 'landscape', 1, 'active', 3
FROM `gallery_categories` gc WHERE gc.slug = 'tablescapes-dining';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Ceramic Vessel & Ranunculus Detail', 'Editorial pastel centerpiece in morning light', 'assets/images/gallery/gallery-table.jpg', 'portrait', 1, 'active', 4
FROM `gallery_categories` gc WHERE gc.slug = 'tablescapes-dining';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Genda Phool & Cane Lounge', 'Vibrant marigold courtyard with brass urli accents', 'assets/images/hero/hero-haldi.jpg', 'landscape', 1, 'active', 5
FROM `gallery_categories` gc WHERE gc.slug = 'daytime-marigold';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Palace Courtyard Floral Walkway', 'Towering floral urns along sunlit stone entrance', 'assets/images/gallery/gallery-entrance.jpg', 'portrait', 1, 'active', 6
FROM `gallery_categories` gc WHERE gc.slug = 'entrances-stages';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Sangeet Pastel Lounge Prism', 'Suspended floral chandeliers and contemporary brass frames', 'assets/images/designs/design-sangeet-prism.jpg', 'landscape', 1, 'active', 7
FROM `gallery_categories` gc WHERE gc.slug = 'entrances-stages';

INSERT INTO `gallery_images` (`gallery_category_id`, `title`, `caption`, `image_path`, `aspect_ratio`, `is_featured`, `status`, `sort_order`)
SELECT gc.id, 'Architectural Fluted Gala Stage', 'Minimalist ivory sculptural stage installation', 'assets/images/events/cat-corporate.jpg', 'landscape', 0, 'active', 8
FROM `gallery_categories` gc WHERE gc.slug = 'entrances-stages';

-- ----------------------------------------------------------------------------
-- Website Settings (Homepage & Brand Content Managed by Super Admin)
-- ----------------------------------------------------------------------------
INSERT INTO `website_settings` (`setting_key`, `setting_group`, `setting_label`, `setting_value`, `value_type`, `status`) VALUES
('site_name', 'brand', 'Brand Name', 'Sushil Decor', 'text', 'active'),
('site_tagline', 'brand', 'Brand Tagline', 'Curated Event Scenography & Luxury Floral Architecture', 'text', 'active'),
('contact_email', 'contact', 'Concierge Email', 'concierge@sushildecor.com', 'text', 'active'),
('contact_phone', 'contact', 'Concierge Phone', '+91 98200 45120', 'text', 'active'),
('contact_whatsapp', 'contact', 'Concierge WhatsApp', '+91 98200 45120', 'text', 'active'),
('office_address', 'contact', 'Studio Address', 'Atelier 14, Kala Ghoda Art Precinct, Fort, Mumbai 400001', 'textarea', 'active'),
('how_it_works_title', 'homepage', 'How It Works Heading', 'From Vision to Venue in Four Seamless Steps', 'text', 'active'),
('why_choose_title', 'homepage', 'Why Choose Us Heading', 'Quiet Luxury, Verified Craftsmanship & Transparent Execution', 'text', 'active'),
('cta_title', 'homepage', 'Bottom Inquiry CTA Heading', 'Planning a Celebration? Let Our Design Concierge Curate Your Space.', 'text', 'active'),
('cta_subtitle', 'homepage', 'Bottom Inquiry CTA Subtitle', 'Share your city, celebration date, and preferred aesthetic—we connect your brief with top-tier vetted execution teams within 60 minutes.', 'textarea', 'active'),
('footer_about', 'footer', 'Footer Editorial Blurb', 'Sushil Decor is India''s curated decoration design and lead-orchestration marketplace—bridging discerning hosts with verified regional floral and spatial artisans.', 'textarea', 'active'),
('owner_section_title', 'owner', 'Owner Section Heading', 'A Little About the Heart Behind Every Celebration', 'text', 'active'),
('owner_section_subtitle', 'owner', 'Owner Section Subheading', 'Every Beautiful Celebration Begins With a Personal Touch.', 'text', 'active'),
('owner_name', 'owner', 'Owner / Founder Name', 'Founder & Creative Director', 'text', 'active'),
('owner_role', 'owner', 'Owner Title / Studio Role', 'Sushil Decor Studio', 'text', 'active'),
('owner_photo', 'owner', 'Owner Portrait Photo', '', 'image', 'active'),
('owner_story', 'owner', 'Owner Story & Philosophy', 'Behind every beautiful celebration is a vision, a passion, and a commitment to making every detail special.\n\nAt Sushil Decor, we believe that decoration is more than arranging flowers, colours, and beautiful elements. It is about understanding emotions, celebrating relationships, and creating an atmosphere that people remember long after the occasion is over.\n\nOur approach is simple: listen carefully, understand your vision, and transform it into a thoughtfully designed celebration.\n\nWhether it is an intimate family gathering, a joyful birthday, a traditional Haldi ceremony, or a grand wedding celebration, every event deserves personal attention and creative care.', 'textarea', 'active'),
('owner_closing', 'owner', 'Owner Signature / Closing Line', 'Because your special moments deserve something truly special.', 'text', 'active'),
('social_instagram', 'social', 'Instagram URL', '', 'text', 'active'),
('social_facebook', 'social', 'Facebook URL', '', 'text', 'active')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- ----------------------------------------------------------------------------
-- SEO Settings
-- ----------------------------------------------------------------------------
INSERT INTO `seo_settings` (`page_key`, `route_path`, `meta_title`, `meta_description`, `meta_keywords`, `robots_directive`, `status`) VALUES
('home', '/', 'Sushil Decor | Luxury Wedding Mandaps, Event Styling & Floral Scenography',
 'Explore curated bright luxury wedding mandaps, haldi courtyards, reception tablescapes, and corporate event decor across major Indian cities.',
 'luxury wedding decor, floral mandap design, event decoration India, reception styling', 'index, follow', 'active'),
('events', '/events.php', 'Decoration Designs & Event Categories | Sushil Decor',
 'Browse signature wedding, haldi, engagement, birthday, and corporate decoration designs with transparent pricing ranges.',
 'wedding decoration designs, haldi decor themes, reception stage designs', 'index, follow', 'active'),
('services', '/services.php', 'City-Wise Decoration Services | Sushil Decor',
 'Discover bespoke floral architecture, stage scenography, lighting, and tablescape styling available in your city.',
 'event decor services, floral architecture, lighting decor', 'index, follow', 'active'),
('gallery', '/gallery.php', 'Inspiration Gallery | Sushil Decor',
 'Editorial photography of curated luxury mandaps, dining tablescapes, marigold courtyards, and floral entrances.',
 'wedding decor gallery, floral inspiration, mandap photos', 'index, follow', 'active'),
('about', '/about.php', 'About Our Atelier & Curation Standards | Sushil Decor',
 'Learn how Sushil Decor curates timeless event aesthetics and connects hosts with vetted regional execution partners.',
 'about sushil decor, luxury event curation', 'index, follow', 'active'),
('inquiry', '/inquiry.php', 'Request a Custom Decor Quote | Sushil Decor',
 'Submit your event city, date, and design inspiration to receive tailored decoration proposals.',
 'event decor quote, wedding decoration inquiry', 'index, follow', 'active'),
('booking', '/booking.php', 'Reserve Event Date & Consultation | Sushil Decor',
 'Schedule a private decor consultation and reserve availability for your upcoming celebration.',
 'book event decor, wedding decor booking', 'index, follow', 'active'),
('contact', '/contact.php', 'Contact Concierge | Sushil Decor',
 'Get in touch with Sushil Decor design concierge or partner onboarding desk.',
 'contact sushil decor, decor concierge', 'index, follow', 'active')
ON DUPLICATE KEY UPDATE `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);

-- ----------------------------------------------------------------------------
-- Default WhatsApp Settings Row (Disabled until Super Admin configures Meta Cloud API)
-- ----------------------------------------------------------------------------
INSERT INTO `whatsapp_settings` (`id`, `provider_name`, `api_version`, `default_country_code`, `template_lead_assigned`, `template_sla_alert`, `is_enabled`, `status`)
VALUES (1, 'meta_cloud_api', 'v20.0', '91', 'lead_assigned_partner', 'lead_sla_expired_admin', 0, 'inactive')
ON DUPLICATE KEY UPDATE `provider_name` = VALUES(`provider_name`);

-- ----------------------------------------------------------------------------
-- Security Note: Initial Super Admin & Partner Accounts Are Intentionally NOT Seeded
-- ----------------------------------------------------------------------------
-- For public-repository and production safety, no default admin_users or demo
-- companies login records are included in seed.sql.
-- Create the first Super Admin account using a strong unique password hash as
-- documented in DEPLOYMENT.md (Section 9: Creating the First Super Admin Account).
-- Execution partners register via /company/register.php and are approved by Super Admin.

