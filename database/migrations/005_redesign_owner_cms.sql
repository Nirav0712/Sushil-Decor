-- ============================================================================
-- Migration 005: Master Redesign CMS Keys (Owner Story & Social Links)
-- Non-destructive: uses INSERT IGNORE so existing customized settings are kept.
-- ============================================================================

SET NAMES utf8mb4;

INSERT IGNORE INTO `website_settings` (`setting_key`, `setting_group`, `setting_label`, `setting_value`, `value_type`, `status`) VALUES
('owner_section_title', 'owner', 'Owner Section Heading', 'A Little About the Heart Behind Every Celebration', 'text', 'active'),
('owner_section_subtitle', 'owner', 'Owner Section Subheading', 'Every Beautiful Celebration Begins With a Personal Touch.', 'text', 'active'),
('owner_name', 'owner', 'Owner / Founder Name', 'Founder & Creative Director', 'text', 'active'),
('owner_role', 'owner', 'Owner Title / Studio Role', 'Sushil Decor Studio', 'text', 'active'),
('owner_photo', 'owner', 'Owner Portrait Photo', '', 'image', 'active'),
('owner_story', 'owner', 'Owner Story & Philosophy', 'Behind every beautiful celebration is a vision, a passion, and a commitment to making every detail special.\n\nAt Sushil Decor, we believe that decoration is more than arranging flowers, colours, and beautiful elements. It is about understanding emotions, celebrating relationships, and creating an atmosphere that people remember long after the occasion is over.\n\nOur approach is simple: listen carefully, understand your vision, and transform it into a thoughtfully designed celebration.\n\nWhether it is an intimate family gathering, a joyful birthday, a traditional Haldi ceremony, or a grand wedding celebration, every event deserves personal attention and creative care.', 'textarea', 'active'),
('owner_closing', 'owner', 'Owner Signature / Closing Line', 'Because your special moments deserve something truly special.', 'text', 'active'),
('social_instagram', 'social', 'Instagram URL', '', 'text', 'active'),
('social_facebook', 'social', 'Facebook URL', '', 'text', 'active');

