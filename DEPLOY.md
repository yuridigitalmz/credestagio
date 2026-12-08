# Publicar o CredEstágio no InfinityFree

## Regras para não ser suspenso
- Limite: 50 000 visitas (hits) por dia. Passando, o site fica offline 24 h.
- Visite e entre no sistema pelo menos algumas vezes por mês (contas inativas são suspensas e depois apagadas).
- Máximo 3 contas por pessoa. Não use o espaço para guardar ficheiros nem cópias de segurança.
- Não envie e-mails em massa. Não ligue scripts que chamem o site em ciclo.
- Dados reais de estudantes: peça autorização à universidade. Para testes use dados fictícios.

## Passos
1. Crie a conta em infinityfree.com e a hospedagem (subdomínio .rf.gd ou domínio próprio).
2. Painel > MySQL Databases: crie a base. Anote host, nome completo, utilizador e senha.
3. phpMyAdmin: importe `sql/database.sql`.
4. Copie `config.sample.php` para `config.php` e preencha DB_*, SITE_URL.
5. FTP (FileZilla; dados em "FTP Details"): envie TODO o conteúdo do projeto para a pasta `htdocs`
   (sem a pasta .git). Mantenha os `.htaccess`.
6. Ative o SSL grátis no painel (HTTPS).
7. Entre, mude as senhas de demonstração (contas de exemplo criadas por sql/database.sql: admin, chefe.mat, chefe.fis e os estudantes de teste) e teste:
   login, pedido, aprovação, credencial e leitura do QR (verificar.php).
8. Faça uma cópia de segurança pelo sistema (Registo) e guarde-a no seu computador.

## Atenção
- Recuperação de senha por e-mail: o mail() do InfinityFree é restrito. O sistema mostra a ligação no
  ecrã quando o envio falha; ou a secretaria repõe a senha.
- Nos subdomínios grátis pode aparecer uma verificação de navegador antes da página; num navegador
  normal passa sozinha, mas alguns leitores de QR podem falhar. Domínio próprio resolve.
- Antes de qualquer pausa longa, exporte a base de dados e os ficheiros.

## GitHub
Repositório **Private**. O `.gitignore` já exclui `config.php`, `backups/` e `uploads/`.
```
git init
git add .
git commit -m "CredEstagio"
git branch -M main
git remote add origin https://github.com/SEU_USUARIO/credestagio.git
git push -u origin main
```
