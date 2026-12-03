-- Acrescenta o carimbo do departamento (execute UMA vez, depois da v3).
SET NAMES utf8mb4;
USE credestagio;
ALTER TABLE departamentos ADD COLUMN carimbo VARCHAR(80) NULL AFTER assinatura;
