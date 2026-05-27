# Sistema de Gestão Escolar
## Escola Secundária Samora Moisés Machel

Sistema desenvolvido para digitalizar o processo de gestão de notas e avaliações escolares, substituindo o método manual de cadernetas em papel.

### 🎯 Objetivo
Facilitar o trabalho dos professores no lançamento de notas e cálculo de médias, eliminando erros manuais e agilizando a geração de relatórios.

### 🚀 Funcionalidades

#### Para Administradores:
- ✅ Cadastro de professores com dados completos
- ✅ Criação e gestão de turmas por classe
- ✅ Atribuição de disciplinas aos professores
- ✅ Matricula de alunos nas turmas
- ✅ Dashboard com estatísticas gerais

#### Para Professores:
- ✅ Acesso às turmas e disciplinas atribuídas
- ✅ Lançamento de notas (AC1, AC2, AC3, APT)
- ✅ Cálculo automático das médias de frequência
- ✅ Determinação automática da situação do aluno
- ✅ Geração de pautas e cadernetas para impressão
- ✅ Relatórios estatísticos com gráficos

### 📊 Sistema de Avaliação
- **ACs (Avaliações Contínuas)**: 3 avaliações por trimestre
- **APT (Avaliação Periódica Trimestral)**: 1 avaliação por trimestre
- **Cálculo da Média**: (AC1 + AC2 + AC3) ÷ 3, depois (Média_ACs + APT) ÷ 2
- **Critérios de Aprovação**:
  - ≥ 10 valores: Aprovado
  - 7-9 valores: Admitido a Exame
  - < 7 valores: Reprovado

### 🛠 Tecnologias Utilizadas
- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 8+
- **Banco de Dados**: MySQL 8+
- **Servidor Local**: XAMPP
- **Gráficos**: Chart.js
- **Icons**: Bootstrap Icons

### 📋 Pré-requisitos
- XAMPP (Apache + MySQL + PHP)
- Navegador web moderno
- Editor de código (recomendado: VS Code)

### 🔧 Instalação

#### 1. Preparar o Ambiente
\`\`\`bash
# Baixar e instalar XAMPP
# https://www.apachefriends.org/download.html

# Iniciar Apache e MySQL no painel do XAMPP
\`\`\`

#### 2. Configurar o Projeto
\`\`\`bash
# Extrair os arquivos do sistema na pasta htdocs do XAMPP
# Exemplo: C:\xampp\htdocs\sistema-escolar\
\`\`\`

npm install mysql2

#### 3. Configurar o Banco de Dados
1. Abrir phpMyAdmin: `http://localhost/phpmyadmin`
2. Criar nova base de dados: `escola_samora_machel`
3. Importar o arquivo: `database/escola.sql`
4. Verificar se todas as tabelas foram criadas

#### 4. Configurar Conexão
Editar o arquivo `config/database.php` se necessário:
\`\`\`php
private $host = 'localhost';
private $db_name = 'escola_samora_machel';
private $username = 'root';
private $password = ''; // Deixar vazio para XAMPP padrão
\`\`\`

#### 5. Acessar o Sistema
- URL: `http://localhost/sistema-escolar`
- **Admin padrão**: ] / senha: admin123
- **Professor teste**: professor@escola.mz / senha: prof123

### 📱 Design Responsivo
O sistema foi desenvolvido com design responsivo, funcionando perfeitamente em:
- 💻 Desktop (1200px+)
- 📱 Tablet (768px - 1199px)
- 📱 Mobile (até 767px)

### 🎨 Características do Design
- Interface moderna e intuitiva
- Cores baseadas na identidade visual escolar
- Animações suaves e transições
- Ícones consistentes (Bootstrap Icons)
- Tipografia legível (Segoe UI)
- Modo de impressão otimizado

### 📁 Estrutura do Projeto
\`\`\`
sistema-escolar/
├── admin/                  # Painel administrativo
│   ├── index.php          # Dashboard admin
│   ├── professores.php    # Gestão de professores
│   ├── turmas.php         # Gestão de turmas
│   └── alunos.php         # Gestão de alunos
├── professor/             # Painel do professor
│   ├── index.php          # Dashboard professor
│   ├── turmas.php         # Turmas do professor
│   ├── notas.php          # Lançamento de notas
│   ├── relatorios.php     # Geração de relatórios
│   ├── gerar_pauta.php    # Pauta da turma
│   ├── gerar_caderneta.php # Caderneta individual
│   └── gerar_estatistica.php # Relatórios estatísticos
├── config/                # Configurações
│   └── database.php       # Conexão com BD
├── includes/              # Arquivos compartilhados
│   ├── header.php         # Cabeçalho comum
│   ├── footer.php         # Rodapé comum
│   └── functions.php      # Funções auxiliares
├── css/                   # Estilos
│   └── style.css          # CSS personalizado
├── js/                    # JavaScript
│   └── main.js            # Scripts principais
├── database/              # Base de dados
│   └── escola.sql         # Script de criação
├── api/                   # APIs internas
│   └── get_alunos.php     # API para buscar alunos
├── index.php              # Página de login
└── logout.php             # Logout do sistema
\`\`\`

### 🔐 Segurança Implementada
- ✅ Validação de entrada de dados
- ✅ Proteção contra SQL Injection (PDO)
- ✅ Hash de senhas
- ✅ Controle de sessões
- ✅ Verificação de permissões por página
- ✅ Sanitização de dados de saída

### 📈 Relatórios Disponíveis
1. **Pauta da Turma**: Lista completa com todas as notas
2. **Caderneta Individual**: Relatório detalhado por aluno
3. **Estatísticas**: Gráficos de desempenho e aprovação
4. **Todos otimizados para impressão**

### 🐛 Resolução de Problemas

#### Erro de Conexão com BD
\`\`\`
Verificar se MySQL está rodando no XAMPP
Confirmar nome da base de dados
Verificar credenciais em config/database.php
\`\`\`

#### Página em Branco
\`\`\`
Ativar exibição de erros no PHP
Verificar logs do Apache
Confirmar permissões dos arquivos
\`\`\`

#### Problemas de Login
\`\`\`
Verificar se as tabelas foram criadas
Confirmar dados do usuário padrão
Limpar cache do navegador
\`\`\`

### 🤝 Suporte
Para suporte técnico ou dúvidas:
- 📧 Email: suporte@sistema-escolar.mz
- 📱 WhatsApp: +258 XX XXX XXXX
- 🏢 Escola Secundária Samora Moisés Machel - Beira

### 📄 Licença
Este sistema foi desenvolvido especificamente para a Escola Secundária Samora Moisés Machel.

### 👨‍💻 Desenvolvedor
**Engenheiro Informático**  
Finalista em Engenharia Informática  
Beira, Moçambique - 2025

---
*Sistema desenvolvido com ❤️ para modernizar a educação em Moçambique*
