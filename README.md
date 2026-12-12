# 🚗 MecGo — Plataforma de Socorro e Assistência Automotiva Geolocalizada

Sistema web mobile-first sob demanda que conecta motoristas em situação de pane a mecânicos autônomos, chaveiros, eletricistas e oficinas locais em um raio de até **30 km**, com orçamento prévio, chat em tempo real e pagamento retido em custódia (*escrow*).

---

## 🛠️ Tecnologias Utilizadas
- **Frontend:** HTML5, CSS3 (Mobile-First, fonte *Baloo 2*), JavaScript (Fetch API / AJAX) e OpenStreetMap + Leaflet
- **Backend:** PHP 8 (Sessões isoladas por perfil e autenticação com `password_hash`)
- **Banco de Dados:** MySQL 8 (Engine InnoDB, 11 tabelas normalizadas na 3FN)

---

## 🚀 Como Executar Localmente (XAMPP / WAMP / Laragon)

1. **Clonar ou baixar o repositório:**
   Baixe o ZIP (ou clone o repositório) e extraia dentro da pasta pública do servidor local renomeando a pasta para **`mecgo`** (ex.: `C:\xampp\htdocs\mecgo`).

2. **Configurar o Banco de Dados:**
   - Inicie o **Apache** e o **MySQL** no painel do XAMPP.
   - Acesse `http://localhost/phpmyadmin`.
   - Crie um novo banco de dados chamado **`mecgo`**.
   - Acesse a aba **Importar**, selecione o arquivo **`mecgo.sql`** (disponível na raiz deste repositório) e clique em **Executar**.

3. **Verificar a Conexão:**
   Confira se o arquivo de conexão dentro da pasta `PHP/` está configurado com as credenciais padrão do seu ambiente local (`host: localhost`, `user: root`, `senha: ""`, `dbname: mecgo`).

4. **Acessar o Sistema:**
   Abra no navegador: `http://localhost/mecgo/INDEX.php`

---

## 🔐 Contas de Teste (Pré-cadastradas no `mecgo.sql`)

| Perfil | E-mail | Senha |
| :--- | :--- | :--- |
| **Motorista (Cliente)** | `l@gmail.com` | `12345678` |
| **Prestador de Serviço** | `lll@gmail.comx` | `12345678` |
| **Administrador** | `adm1@gamil.com` | `12345678` |

---

## 👥 Equipe de Desenvolvimento
- **Carlos Cauã Sousa Passos**
- **Eduilton Barbosa de Sousa**
- **José Matheus Rios Silva**
- **Luis Felipe de Sousa Félix**
