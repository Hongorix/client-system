INSERT IGNORE INTO activity_types (id, code, label) VALUES
(1, 'email_received', 'Email received'),
(2, 'email_sent', 'Email sent'),
(3, 'phone_call', 'Phone call'),
(4, 'ticket_created', 'Ticket created'),
(5, 'ticket_resolved', 'Ticket resolved'),
(6, 'billing_event', 'Billing event'),
(7, 'profile_update', 'Profile update');

INSERT IGNORE INTO seed_digits (n) VALUES
(0),(1),(2),(3),(4),(5),(6),(7),(8),(9);

INSERT IGNORE INTO seed_first_names (name) VALUES
('Adele'),('Adrian'),('Aisha'),('Alex'),('Amelia'),('Andre'),('Anika'),('Avery'),('Bianca'),('Caleb'),
('Camila'),('Carter'),('Chloe'),('Daniel'),('Daria'),('Diego'),('Elena'),('Elias'),('Emilia'),('Ethan'),
('Fatima'),('Felix'),('Grace'),('Hana'),('Harper'),('Hugo'),('Iris'),('Isaac'),('Jade'),('Jonas'),
('Kai'),('Lara'),('Leo'),('Lina'),('Maya'),('Milan'),('Nadia'),('Noah'),('Olivia'),('Oscar'),
('Priya'),('Quinn'),('Rafael'),('Rina'),('Sofia'),('Theo'),('Uma'),('Victor'),('Yara'),('Zoe');

INSERT IGNORE INTO seed_last_names (name) VALUES
('Adams'),('Ahmed'),('Baker'),('Bennett'),('Berg'),('Brooks'),('Chen'),('Clark'),('Cohen'),('Diaz'),
('Evans'),('Fischer'),('Garcia'),('Green'),('Hall'),('Hansen'),('Ivanov'),('Jensen'),('Khan'),('Kim'),
('Klein'),('Kowalski'),('Lee'),('Lopez'),('Martin'),('Meyer'),('Miller'),('Novak'),('Patel'),('Perez'),
('Peterson'),('Reed'),('Rossi'),('Santos'),('Schmidt'),('Singh'),('Smith'),('Taylor'),('Thomas'),('Turner'),
('Walker'),('Wang'),('Wilson'),('Wright'),('Young'),('Zhang'),('Zimmerman'),('Stone'),('Rivera'),('Murphy');

INSERT IGNORE INTO seed_nickname_parts (part) VALUES
('anchor'),('atlas'),('beacon'),('birch'),('bolt'),('brook'),('cedar'),('cloud'),('comet'),('copper'),
('dawn'),('delta'),('ember'),('falcon'),('field'),('forest'),('harbor'),('hazel'),('indigo'),('juniper'),
('lagoon'),('maple'),('meadow'),('meridian'),('nova'),('onyx'),('orbit'),('pearl'),('pixel'),('quartz'),
('raven'),('river'),('sable'),('sage'),('signal'),('silver'),('summit'),('tango'),('valley'),('violet');

INSERT INTO generation_state (state_key, state_value) VALUES
('activities_customer_high_water', '0'),
('comments_activity_high_water', '0')
ON DUPLICATE KEY UPDATE state_value = state_value;
