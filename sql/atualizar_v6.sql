-- Contactos dos chefes (página de verificação) e registo de consultas (execute UMA vez, depois da v5).
SET NAMES utf8mb4;
USE credestagio;
ALTER TABLE departamentos ADD COLUMN chefe_telefone VARCHAR(30) NULL, ADD COLUMN chefe_email VARCHAR(120) NULL;
ALTER TABLE cursos ADD COLUMN chefe_nome VARCHAR(120) NULL, ADD COLUMN chefe_telefone VARCHAR(30) NULL, ADD COLUMN chefe_email VARCHAR(120) NULL;
CREATE TABLE verificacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  INDEX (pedido_id, criado_em)
) ENGINE=InnoDB;
-- Depois, em «Assinaturas e contactos», indique o telefone dos chefes de departamento e de curso.
