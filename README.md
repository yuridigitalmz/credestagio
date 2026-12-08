# CredEstágio — credenciais de estágio (PHP 8.1+ e MySQL/MariaDB)

## Instalar (instalação nova)
1. Se já importou uma versão anterior e só tem dados de demonstração, apague a base `credestagio`.
2. Importe `sql/database.sql` (phpMyAdmin, ou `mysql -u root -p < sql/database.sql`).
3. Ajuste `config.php` (acesso ao MySQL e, em produção, `SITE_URL`). Copie a pasta para `htdocs/` e abra `http://localhost/credestagio/`.
4. A pasta `uploads/assinaturas/` precisa de permissão de escrita (Linux: `chmod -R 775 uploads`).

**Já tem a versão anterior com dados reais?** Faça cópia de segurança e execute, por ordem e uma só vez cada, os scripts em `sql/` que ainda não correu: `atualizar_v3.sql`, `atualizar_v4.sql` (carimbo), `atualizar_v5.sql` (revogação, avisos e dois passos) e `atualizar_v6.sql` (contactos dos chefes e registo de consultas).
Depois registe as disciplinas e notas (ou ponha `EXIGIR_DISCIPLINAS = false` em `config.php`).

## Contas de demonstração
Todas as contas de estudante usam a senha (`estagio123`).
As contas dos chefe de departamnto a senha (`chefe2026`)
A conta de administrador usa a senha (`admin2026`).

| Nº de Estudante | Nome                        | Curso                                   |
|-----------------|-----------------------------|------------------------------------------|
| 04.0021.2023    | Ana Paula Mondlane          | Estatística e Gestão de Informação (4º)  |
| 04.0034.2023    | Carlos Eduardo Nhaca        | Estatística e Gestão de Informação (4º)  |
| 04.0057.2023    | Beatriz Fernandes Sitoe     | Estatística e Gestão de Informação (3º)  |
| 05.0012.2023    | Domingos Artur Feniasse     | Matemática (2º)                          |
| 05.0028.2023    | Rosinda Manuel Bila         | Matemática (3º)                          |
| 06.0009.2023    | Anselmo Paulo Machava       | Física (1º)                              |
| 06.0015.2023    | Suzana Amélia Macuácua      | Física (2º)                              |
| **chefe.mat*    | Chefe de depar. Matematica  | — (painel de departamento )              |
| **chefe.fis*    | Chefe de depar. Fisica      | — (painel de departamento )              |
| **admin**       | Administrador do Sistema    | — (painel de administração)              |

## Assinatura e carimbo
Assinaturas → cada chefe (ou a secretaria) carrega a assinatura e o carimbo do departamento (PNG transparente é o ideal) e usa
*Pré-visualizar credencial de teste* para ver o resultado com dados de exemplo antes de emitir credenciais verdadeiras.

## Segurança e gestão
- **Revogar credencial:** em *Pedidos* (filtro Aprovados), botão *Revogar* com motivo. O estudante é avisado e o código QR passa a mostrar «anulada».
- **Validade:** a credencial mostra «Válida até…»; depois dessa data o estudante já não a consegue imprimir e a verificação indica «expirada».
- **Ano lectivo:** *Estatísticas* e *Pedidos* têm filtro por ano.
- **Avisos:** a secretaria e o chefe do departamento recebem e-mail quando chega um pedido (indicam o e-mail em *A minha conta*; o número de pedidos pendentes aparece também na aba *Pedidos*).
- **Dois passos (TOTP):** *A minha conta → Activar dois passos* (Google/Microsoft Authenticator, Authy). Há 8 códigos de recuperação.
  Se um chefe perder o telemóvel, a secretaria usa *Estrutura → Repor 2 passos*.
- **Cópias de segurança:** *Registo → Descarregar base de dados (.sql)* e *assinaturas e carimbos (.zip)*. Restaurar = importar o .sql numa base vazia. O .zip precisa da extensão `zip` do PHP (vem activa no XAMPP).
- **Restaurar cópia de segurança:** *Registo → Restaurar uma cópia de segurança…*. Pede a senha (e o código dos dois passos, se activos) e a palavra RESTAURAR.
  Só aceita ficheiros .sql descarregados pelo próprio sistema, da mesma versão do esquema (`ESQUEMA_VERSAO` em `config.php`), e só executa instruções de uma lista fechada
  (qualquer outra instrução faz o ficheiro ser recusado, sem alterar nada). Antes de substituir os dados, guarda uma cópia automática em `backups/` (as 5 últimas, descarregáveis na mesma página).
  Depois do restauro todos têm de entrar de novo. Também repõe assinaturas e carimbos a partir do .zip.
- **Os meus dados** (estudante): vê os dados que vão na credencial e uma pré-visualização.

## Página de verificação (código QR) e contactos dos chefes
O código QR da credencial abre `verificar.php`, a página para a **entidade de estágio**: confirma, com os dados da universidade, que o estudante **está autorizado a estagiar naquela instituição**
(local, sector, duração e período), mostra o estado (válida, expirada ou anulada), as verificações automáticas e os **telefones e e-mails do chefe de curso e do chefe de departamento** para confirmar por telefone.
Também aceita escrever o código impresso na credencial (16 caracteres) e regista as consultas. Não mostra dados pessoais como o BI ou o telefone do estudante.
Os contactos indicam-se em **Assinaturas e contactos** (cada chefe de departamento, ou a secretaria): telefone e e-mail do chefe de departamento, e nome, telefone e e-mail do chefe de cada curso.
Os botões *Pré-visualizar página de verificação* mostram o resultado (válida, expirada, anulada) antes de emitir credenciais verdadeiras; as *Estatísticas* avisam se faltar algum telefone.
Em `config.php` pode indicar também `TELEFONE_SECRETARIA` e `EMAIL_SECRETARIA` (aparecem na página e activam o botão «Reportar irregularidade»).
As cópias de segurança passaram para o esquema 6: cópias feitas com a versão anterior (esquema 5) não se restauram por esta via.

## Línguas
Português e inglês no ecrã de entrada, recuperação de senha, verificação de credenciais e portal do estudante (botão PT | EN no topo; a escolha fica guardada).
O painel da secretaria e dos chefes é sempre em português e **a credencial é sempre emitida em português** (é um documento oficial).
Os avisos e motivos escritos pela secretaria, e os motivos automáticos já guardados, mantêm-se em português.
Para mudar ou acrescentar textos em inglês, edite `lang/en.php` (a chave é o texto em português; sem tradução, aparece em português).

## Instalar no telemóvel (PWA)
O site pode ser instalado como aplicação: no Chrome/Android use «Instalar aplicação» ou «Adicionar ao ecrã inicial»; no iPhone (Safari) «Partilhar → Adicionar ao ecrã principal».
Abre em ecrã inteiro, com ícone e cor próprios, e mostra uma página de «sem ligação» quando não há internet. Só são guardados ficheiros estáticos no telemóvel (nunca páginas com dados pessoais).
Precisa de HTTPS num servidor real (em `localhost` funciona sem HTTPS). Não é uma app das lojas (Play Store/App Store); se um dia a quiser lá, o site pode ser embrulhado com ferramentas como o PWABuilder.

## Fluxo
Estudante pede → o sistema valida (3.º ano ou mais, propinas em dia, cadeiras do 1.º ao 3.º ano aprovadas) →
pedidos válidos ficam *Pendentes* → secretaria ou chefe do departamento aprova/rejeita → o estudante recebe aviso no painel
(e por e-mail, se tiver) → imprime a credencial, com código QR de verificação em `verificar.php`.

## Configuração útil (`config.php`)
- `LOCAL_EMISSAO` — localidade impressa na data da credencial (por omissão «Dondo»).
- `EXIGIR_DISCIPLINAS` — exigir cadeiras do 1.º ao 3.º ano aprovadas.
- `VALIDADE_DIAS` — dias de validade da credencial depois de aprovada (60; 0 = não expira).
- `EXIGIR_2FA_ADMIN` — obrigar secretaria e chefes a activar os dois passos.
- `SITE_URL` — endereço público do site (e-mails e código QR). O fuso horário é o de Moçambique (Africa/Maputo).

## Importar estudantes em massa
Estudantes → *Importar vários estudantes (CSV)*. Descarregue o modelo, preencha no Excel, guarde como CSV e carregue.
O sistema mostra as senhas temporárias uma só vez (com ficheiro para descarregar) e explica as linhas com erro.

## E-mail
O sistema usa a função `mail()` do PHP e guarda sempre uma cópia em *Registo > E-mails enviados*
(útil sem SMTP, por exemplo para copiar a ligação de recuperação de senha). Em produção configure o SMTP no `php.ini`.

## Segurança
bcrypt, consultas preparadas (PDO), escape de saída, CSRF, sessão renovada no login, cookies HttpOnly/SameSite,
expiração por inactividade (20 min), bloqueio após 8 tentativas falhadas, recuperação de senha com ligação de uso único
(guardada com hash) válida 1 hora, validação real do tipo das imagens de assinatura, CSP sem scripts inline,
`.htaccess` a bloquear `inc/`, `sql/`, `uploads/` e `config.php` (Apache; em Nginx bloqueie essas pastas na configuração).

## Antes de usar a sério
Use HTTPS; crie um utilizador MySQL próprio (não o `root`); mude as senhas de demonstração; faça cópias de segurança da base de dados e de `uploads/`.

## Aspecto (padrão da universidade)
Há dois temas, escolhidos em `config.php` com `TEMA`:
- `'sigeul'` (por omissão): cabeçalho azul com o nome do sistema, menu lateral «Menu do sistema», botão vermelho «Sair», e entrada com o cartão sobre fundo cinzento, como no SIGEUL.
- `'repositorio'`: cabeçalho branco, menu azul, botão amarelo, rodapé escuro e entrada centrada em azul-claro, como no Repositório Científico.
Para ajustar cores, edite `assets/style.css` (a primeira linha `:root{...}` e o bloco «Tema SIGEUL» no fim).
A credencial impressa não usa estas cores: tem as suas próprias, para não mudar com o resto do sistema.
Depois de alterar o CSS, aumente `V` em `sw.js` (por exemplo `credestagio-v4`) para as aplicações instaladas no telemóvel renovarem o aspecto.
