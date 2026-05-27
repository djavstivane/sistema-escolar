-- Base de dados para Sistema de Gestão Escolar
-- Escola Secundária Samora Moisés Machel

CREATE DATABASE IF NOT EXISTS escola_samora_machel;
USE escola_samora_machel;

-- Tabela de Administradores
CREATE TABLE administradores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome_completo VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Professores
CREATE TABLE professores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome_completo VARCHAR(100) NOT NULL,
    idade INT NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    data_nascimento DATE,
    endereco TEXT,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ativo BOOLEAN DEFAULT TRUE
);

-- Tabela de Disciplinas
CREATE TABLE disciplinas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(50) NOT NULL,
    codigo VARCHAR(10) UNIQUE NOT NULL,
    descricao TEXT
);

-- Tabela de Turmas
CREATE TABLE turmas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(20) NOT NULL,
    classe INT NOT NULL,
    ano_lectivo YEAR NOT NULL,
    periodo VARCHAR(20) DEFAULT 'Manhã',
    ativa BOOLEAN DEFAULT TRUE
);

-- Tabela de Alunos
CREATE TABLE alunos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero_aluno INT NOT NULL,
    nome_completo VARCHAR(100) NOT NULL,
    data_nascimento DATE,
    genero ENUM('M', 'F') NOT NULL,
    turma_id INT,
    encarregado_nome VARCHAR(100),
    encarregado_telefone VARCHAR(20),
    data_matricula TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ativo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (turma_id) REFERENCES turmas(id),
    UNIQUE KEY unique_numero_turma (numero_aluno, turma_id)
);

-- Tabela de Professor-Turma-Disciplina (relacionamento)
CREATE TABLE professor_turma_disciplina (
    id INT PRIMARY KEY AUTO_INCREMENT,
    professor_id INT NOT NULL,
    turma_id INT NOT NULL,
    disciplina_id INT NOT NULL,
    ano_lectivo YEAR NOT NULL,
    FOREIGN KEY (professor_id) REFERENCES professores(id),
    FOREIGN KEY (turma_id) REFERENCES turmas(id),
    FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id),
    UNIQUE KEY unique_professor_turma_disciplina (professor_id, turma_id, disciplina_id, ano_lectivo)
);

-- Tabela de Notas
CREATE TABLE notas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    aluno_id INT NOT NULL,
    disciplina_id INT NOT NULL,
    professor_id INT NOT NULL,
    turma_id INT NOT NULL,
    trimestre INT NOT NULL CHECK (trimestre IN (1, 2, 3)),
    ac1 DECIMAL(4,2) DEFAULT NULL,
    ac2 DECIMAL(4,2) DEFAULT NULL,
    ac3 DECIMAL(4,2) DEFAULT NULL,
    apt DECIMAL(4,2) DEFAULT NULL,
    media_acs DECIMAL(4,2) GENERATED ALWAYS AS ((ac1 + ac2 + ac3) / 3) STORED,
    nota_frequencia DECIMAL(4,2) GENERATED ALWAYS AS (((ac1 + ac2 + ac3) / 3 + apt) / 2) STORED,
    ano_lectivo YEAR NOT NULL,
    data_lancamento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (aluno_id) REFERENCES alunos(id),
    FOREIGN KEY (disciplina_id) REFERENCES disciplinas(id),
    FOREIGN KEY (professor_id) REFERENCES professores(id),
    FOREIGN KEY (turma_id) REFERENCES turmas(id),
    UNIQUE KEY unique_nota (aluno_id, disciplina_id, trimestre, ano_lectivo)
);

-- Inserir dados iniciais
INSERT INTO administradores (nome_completo, email, senha) VALUES 
'Administrador Sistema', 'admin@escola.mz', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO disciplinas (nome, codigo) VALUES 
('Português', 'PORT'),
('Matemática', 'MAT'),
('História', 'HIST'),
('Geografia', 'GEO'),
('Biologia', 'BIO'),
('Física', 'FIS'),
('Química', 'QUI'),
('Inglês', 'ING'),
('Educação Física', 'EDF'),
('Educação Visual', 'EDV');

INSERT INTO turmas (nome, classe, ano_lectivo) VALUES 
('8ª A', 8, 2026),
('8ª B', 8, 2026),
('9ª A', 9, 2026),
('9ª B', 9, 2026),
('10ª A', 10, 2026),
('10ª B', 10, 2026),
('11ª A', 11, 2026),
('11ª B', 11, 2026),
('12ª A', 12, 2026),
('12ª B', 12, 2026);
