<?php
// ===== Configuração =====
// Copie este ficheiro para config.php e preencha. NUNCA envie o config.php real para o GitHub.
// XAMPP (local):  DB_HOST 'localhost', DB_USER 'root', DB_PASS ''.
// InfinityFree:   os dados estão em Painel de cliente > MySQL Databases (o host NÃO é localhost).
const DB_HOST = 'sqlXXX.infinityfree.com';   // host MySQL do painel
const DB_NAME = 'if0_XXXXXXXX_credestagio'; // nome completo da base
const DB_USER = 'if0_XXXXXXXX';             // utilizador MySQL
const DB_PASS = 'COLOQUE_A_SENHA_AQUI';

const APP_NOME     = 'CredEstágio';
const INSTITUICAO  = 'Universidade Licungo';
// Aspecto: 'sigeul' (cabeçalho azul e menu lateral, como o SIGEUL) ou 'repositorio' (como o Repositório Científico)
const TEMA = 'sigeul';
// Endereço público do site (ex.: https://estagio.ul.ac.mz). Vazio = deduzido do pedido. Usado nos e-mails e no código QR.
const SITE_URL = 'https://seu-site.rf.gd';
// Exigir que as cadeiras do 1.º ao 3.º ano estejam aprovadas para pedir credencial
const EXIGIR_DISCIPLINAS = true;
// Localidade impressa na data da credencial ("Dondo, 20 / 08 / 2026")
const LOCAL_EMISSAO = 'Dondo';
date_default_timezone_set('Africa/Maputo');
// Dias de validade da credencial depois de aprovada (0 = não expira)
const VALIDADE_DIAS = 60;
// Obrigar secretaria e chefes a activar a autenticação em dois passos
const EXIGIR_2FA_ADMIN = false; // mude para true depois de testar (recomendado)
// Versão do esquema da base de dados (as cópias de segurança só se restauram na mesma versão)
const ESQUEMA_VERSAO = 6;
// Contactos da secretaria mostrados na página de verificação (opcional)
const TELEFONE_SECRETARIA = '';
const EMAIL_SECRETARIA = '';
const INACTIVIDADE = 20 * 60; // terminar sessão após 20 min sem actividade

// Caminho base calculado automaticamente (funciona na raiz ou numa subpasta)
$__app = str_replace('\\', '/', __DIR__);
$__doc = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
define('BASE_URL', ($__doc !== '' && stripos($__app, $__doc) === 0) ? rtrim(substr($__app, strlen($__doc)), '/') : '');
