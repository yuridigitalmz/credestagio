-- Revogação, aviso por e-mail e autenticação em dois passos (execute UMA vez, depois da v4).
SET NAMES utf8mb4;
USE credestagio;
ALTER TABLE pedidos MODIFY estado ENUM('Pendente','Aprovado','Rejeitado','Revogado') NOT NULL DEFAULT 'Pendente',
  ADD COLUMN revogado_em DATETIME NULL, ADD COLUMN revogado_motivo VARCHAR(255) NULL;
ALTER TABLE administradores ADD COLUMN email VARCHAR(120) NULL, ADD COLUMN totp_segredo VARCHAR(64) NULL,
  ADD COLUMN totp_ativo TINYINT(1) NOT NULL DEFAULT 0, ADD COLUMN totp_ultimo BIGINT NOT NULL DEFAULT 0, ADD COLUMN totp_recuperacao TEXT NULL;
-- Depois, em «A minha conta», cada utilizador da secretaria/chefes indica o seu e-mail para receber avisos.
