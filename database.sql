-- AMACCS v4 MySQL initialization script
DROP DATABASE IF EXISTS amaccs;
CREATE DATABASE amaccs CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE amaccs;

-- users (passwords in plain text by request)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  NAME VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  PASSWORD VARCHAR(150) NOT NULL,
  role ENUM('ADMIN','TEACHER') NOT NULL
);

INSERT INTO users (NAME,email,PASSWORD,role) VALUES
('Admin ITCA','admin@itca.edu.sv','admin123','ADMIN'),
('Profesor Perez','docente@itca.edu.sv','docente123','TEACHER');

-- categories
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  NAME VARCHAR(150) NOT NULL
);
INSERT INTO categories (NAME) VALUES
('Material Didactico'),
('Tecnologia'),
('Papeleria');

-- products
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(50),
  NAME VARCHAR(200) NOT NULL,
  description TEXT,
  stock INT DEFAULT 0,
  min_stock INT DEFAULT 0,
  category_id INT,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

INSERT INTO products (sku,NAME,description,stock,min_stock,category_id) VALUES
('MAT-001','Proyector Epson','Proyector para aula',3,1,2),
('MAT-002','Laptop HP','Laptop para prestamo',10,2,2),
('PC-001','Rollos de papel','Papel para impresora',50,10,3);

-- inventory transactions
CREATE TABLE inventory_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT,
  quantity INT NOT NULL,
  TYPE ENUM('ENTRY','EXIT') NOT NULL,
  note TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

INSERT INTO inventory_transactions (product_id,user_id,quantity,TYPE,note) VALUES
(2,2,1,'EXIT','Prestamo a docente Perez');

-- requests table (docente requests to admin)
CREATE TABLE requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  quantity INT NOT NULL,
  note TEXT,
  STATUS ENUM('PENDIENTE','APROBADA','RECHAZADA') DEFAULT 'PENDIENTE',
  approved_by INT NULL,
  approved_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (approved_by) REFERENCES users(id)
);