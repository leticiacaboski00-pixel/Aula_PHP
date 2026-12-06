SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS universidade_fadas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE universidade_fadas;

DROP TABLE IF EXISTS alunos;
DROP TABLE IF EXISTS cursos;
DROP TABLE IF EXISTS categorias_fada;

CREATE TABLE categorias_fada (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL UNIQUE,
  descricao VARCHAR(200) NULL
) ENGINE=InnoDB;

CREATE TABLE cursos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL UNIQUE,
  descricao TEXT NULL,
  carga_horaria INT NOT NULL,
  categoria_id INT NOT NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (categoria_id) REFERENCES categorias_fada(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE alunos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  telefone VARCHAR(15) NOT NULL,
  rua VARCHAR(100) NOT NULL,
  numero INT NOT NULL,
  categoria_id INT NOT NULL,
  curso_id INT NOT NULL,
  periodo ENUM('Manhã','Tarde','Noite') NOT NULL,
  status ENUM('ativo','cancelado') NOT NULL DEFAULT 'ativo',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_aluno_curso (nome, curso_id),
  FOREIGN KEY (categoria_id) REFERENCES categorias_fada(id) ON DELETE RESTRICT,
  FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO categorias_fada (nome, descricao) VALUES
('Fadas das Flores','Guardiãs dos jardins e da natureza'),
('Fadas da Água','Senhoras dos rios, lagos e orvalho'),
('Fadas da Luz','Portadoras da luz das estrelas e da lua'),
('Fadas da Noite','Mestras dos sonhos e das sombras gentis'),
('Fadas do Fogo','Domadoras de brasas e chamas encantadas');

INSERT INTO cursos (nome, descricao, carga_horaria, categoria_id) VALUES
('Poções de Cura Floral','Preparo de elixires curativos com pétalas e seiva mágica',60,1),
('Elixires de Orvalho','Destilação de orvalho encantado em poções de clareza',50,2),
('Poções de Luz Estelar','Captura e engarrafamento de luz de estrelas',70,3),
('Poções do Sono Profundo','Infusões de sonhos tranquilos e lúcidos',40,4),
('Poções de Chama Gentil','Aquecimento mágico e poções de coragem',55,5),
('Alquimia de Pólen Dourado','Poções de energia a partir de pólen raro',45,1),
('Poções de Maré Encantada','Poções de transformação aquática',65,2),
('Poções do Brilho Lunar','Poções de beleza e intuição sob a lua',60,3);

INSERT INTO alunos (nome,email,telefone,rua,numero,categoria_id,curso_id,periodo) VALUES
('Lírio Pétala','lirio@fadas.com','41999990001','Rua das Margaridas',12,1,1,'Manhã'),
('Nerina Gota','nerina@fadas.com','41999990002','Rua do Riacho',45,2,2,'Tarde'),
('Aurora Brilho','aurora@fadas.com','41999990003','Av. das Estrelas',100,3,3,'Noite'),
('Selene Sombra','selene@fadas.com','41999990004','Rua da Lua',7,4,4,'Noite'),
('Brasa Faísca','brasa@fadas.com','41999990005','Rua do Vulcão',88,5,5,'Tarde'),
('Jasmim Orvalho','jasmim@fadas.com','41999990006','Rua das Rosas',23,1,6,'Manhã'),
('Marina Onda','marina@fadas.com','41999990007','Rua da Maré',31,2,7,'Manhã'),
('Estela Prata','estela@fadas.com','41999990008','Rua do Luar',5,3,8,'Tarde');
