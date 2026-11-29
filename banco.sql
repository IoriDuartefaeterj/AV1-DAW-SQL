CREATE DATABASE IF NOT EXISTS jogo
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE jogo;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS perguntas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('multipla_escolha', 'texto') NOT NULL,
    enunciado TEXT NOT NULL,
    resposta_texto TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS opcoes_pergunta (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pergunta_id INT NOT NULL,
    ordem INT NOT NULL,
    texto VARCHAR(255) NOT NULL,
    correta TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_pergunta_opcoes
        FOREIGN KEY (pergunta_id) REFERENCES perguntas(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
