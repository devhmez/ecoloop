CREATE TABLE IF NOT EXISTS waste_reports (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,            -- INT signé = même type que users.id (sinon la clé étrangère échoue)
  driver_id   INT NULL,
  category    ENUM('plastic','paper','glass','metal','organic','electronics') NOT NULL,
  location    VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  preference  VARCHAR(40) NOT NULL,
  status      ENUM('Pending','In review','Assigned','Resolved') NOT NULL DEFAULT 'Pending',
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_report_user   FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_report_driver FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2001;

-- Compte chauffeur de démonstration : chauffeur@ecoloop.tn / Citoyen123
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Chauffeur Demo', 'chauffeur@ecoloop.tn', '$2y$12$RxQRvWU3ZffmsHkz1xl.8OSeyMz7wF.cnscEE1HdWbG95RftcUVXm', 'chauffeur');
