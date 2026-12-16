CREATE TABLE plots (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL UNIQUE);
CREATE TABLE activity_types (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(30) NOT NULL UNIQUE);
CREATE TABLE activities (id INT AUTO_INCREMENT PRIMARY KEY, plot_id INT NOT NULL, type_id INT NOT NULL,
  title VARCHAR(150) NOT NULL, activity_date DATE NOT NULL,
  FOREIGN KEY (plot_id) REFERENCES plots(id), FOREIGN KEY (type_id) REFERENCES activity_types(id));
CREATE TABLE api_keys (id INT AUTO_INCREMENT PRIMARY KEY, label VARCHAR(60) NOT NULL, key_hash CHAR(64) NOT NULL UNIQUE);
INSERT INTO plots (name) VALUES ('North plot'),('River plot'),('Garden plot');
INSERT INTO activity_types (name) VALUES ('Planting'),('Irrigation'),('Fertilizer'),('Harvest'),('Other');
