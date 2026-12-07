# SIGEN — Sistema Integrado de Gestão de Empresas e Negócios

Sistema web desenvolvido para o gerenciamento de pequenos negócios que trabalham com produtos físicos.

O SIGEN permite controlar produtos, categorias, estoque, movimentações, vendas e documentos. Também possui suporte a várias empresas, cada uma com seus próprios dados e usuários.

Projeto desenvolvido para a disciplina de **Programação para Web II**.

## Tecnologias utilizadas

- PHP 8.0+
- MySQL
- HTML5
- CSS3
- JavaScript
- PDO para conexão com o banco de dados

## Instalação

1. Copie a pasta `sigen` para `C:\xampp\htdocs\`.
2. Abra o XAMPP e inicie o **Apache** e o **MySQL**.
3. Acesse `http://localhost/phpmyadmin`.
4. Importe o arquivo `database/sigen.sql`.
5. Confira as configurações do banco em `config/config.php`.
6. Acesse `http://localhost/sigen/`.

O banco de dados já possui duas empresas com dados fictícios para demonstração.

**Atenção:** importar o arquivo SQL novamente apaga os dados anteriores e recria o banco.

## Contas para acesso

| Empresa | Perfil | E-mail | Senha |

| Casa & Cia Utilidades | Administrador | admin@sigen.com | Admin@123 |
| Casa & Cia Utilidades | Operador | operador@sigen.com | Operador@123 |
| Papelaria Horizonte | Administrador | gerente@horizonte.com | Horizonte@123 |

Também é possível cadastrar uma nova empresa pela tela de login.

## Funcionalidades

- Cadastro e gerenciamento de empresas e usuários.
- Cadastro, edição e inativação de categorias e produtos.
- Controle de estoque e registro de movimentações.
- Registro e cancelamento de vendas pelo PDV.
- Consulta ao histórico de vendas.
- Anexos de documentos em vendas e movimentações.
- Upload de fotos dos produtos.
- Painel com indicadores e gráficos.
- Separação dos dados por empresa.

## Organização do projeto

sigen/
├── app/
│   ├── controllers/
│   ├── models/
│   ├── dao/
│   ├── views/
│   └── core/
├── config/
├── public/
│   ├── css/
│   ├── js/
│   └── img/
├── storage/
├── database/
│   └── migracoes/
├── docs/
└── index.php

## Estrutura do sistema

O projeto utiliza o padrão **MVC** e a separação de acesso ao banco por meio de **DAO**.

- **Models:** representam os dados e entidades do sistema.
- **Views:** apresentam as telas ao usuário.
- **Controllers:** recebem as requisições e controlam as ações.
- **DAO:** realiza as consultas e operações no banco de dados.
- **Core:** reúne as classes principais, como Router, Auth, Sessao e Conexao.

## Segurança

O sistema possui:

- Login com senhas protegidas por `password_hash()`.
- Controle de acesso por perfil de usuário.
- Consultas ao banco com PDO e prepared statements.
- Validação dos dados no servidor.
- Separação dos dados de cada empresa.
- Proteção das pastas internas do projeto.

## Observações

- O sistema utiliza quantidades inteiras para o controle de estoque.
- As fotos dos produtos e os documentos enviados ficam armazenados em pastas próprias.
- O banco de dados utiliza dados fictícios para demonstração.