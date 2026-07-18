-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 22-Maio-2026 às 20:13
-- Versão do servidor: 10.4.32-MariaDB
-- versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `helpdesk_ia`
--

-- --------------------------------------------------------

--
-- Estrutura da tabela `ameacas_hash`
--

CREATE TABLE `ameacas_hash` (
  `id` int(11) NOT NULL,
  `sha256` varchar(64) NOT NULL,
  `nome_ameaca` varchar(255) NOT NULL,
  `tipo` varchar(100) NOT NULL,
  `nivel_risco` enum('baixo','medio','alto','critico') NOT NULL DEFAULT 'medio',
  `descricao` text DEFAULT NULL,
  `fonte` varchar(255) DEFAULT NULL,
  `data_adicao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `ameacas_hash`
--

INSERT INTO `ameacas_hash` (`id`, `sha256`, `nome_ameaca`, `tipo`, `nivel_risco`, `descricao`, `fonte`, `data_adicao`) VALUES
(1, 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', 'Trojan.Exemplo.A', 'trojan', 'alto', 'Exemplo de trojan comum usado para teste de deteção por hash.', 'Exemplo interno', '2026-05-16 12:58:06'),
(2, '7B4291E612B52C767CD6D0BCBD6C00D66340B61B9B2BF86DD1EADC02E8B5C28F', 'Ransomware.Exemplo.B', 'ransomware', 'critico', 'Exemplo de ransomware para testes de correspondência.', 'Exemplo interno', '2026-05-16 12:58:06'),
(3, '497101662DF6096CAB65F089EC8391ABF48701D2A8AD41EF1F91EC55C584C029', 'Worm.ExemploC', 'worm', 'medio', 'Teste de um worm', NULL, '2026-05-17 13:17:46');

-- --------------------------------------------------------

--
-- Estrutura da tabela `faq`
--

CREATE TABLE `faq` (
  `id` int(11) NOT NULL,
  `pergunta` varchar(255) NOT NULL,
  `resposta` text NOT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `ativo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `faq`
--

INSERT INTO `faq` (`id`, `pergunta`, `resposta`, `categoria`, `ativo`) VALUES
(1, 'Como ligar o projetor?', 'Ligue o cabo HDMI ao computador, escolha a entrada correta no projetor e depois pressione as teclas Windows + P para duplicar ou expandir o ecrã.', 'Projetores', 1),
(2, 'Como aceder ao Wi-Fi da escola?', 'Abra as definições de rede, escolha a rede Wi-Fi da escola e introduza o nome de utilizador e a palavra-passe fornecidos pelos serviços informáticos.', 'Rede', 1),
(3, 'Como instalar a impressora no computador?', 'Aceda às definições de impressoras, selecione adicionar impressora e instale o driver recomendado pela escola ou empresa.', 'Impressoras', 1),
(4, 'Como alterar a palavra-passe da conta?', 'Entre na plataforma da conta institucional, abra as definições do perfil e escolha a opção para alterar a palavra-passe.', 'Contas', 1),
(5, 'Como entrar na plataforma online?', 'Aceda ao portal oficial, introduza o seu utilizador e palavra-passe e confirme se a ligação à internet está ativa.', 'Plataformas', 1),
(6, 'Como aceder ao e-mail institucional?', 'Entre com a conta atribuída pela escola através do portal Microsoft 365 ou webmail indicado.', 'E-mail', 1);

-- --------------------------------------------------------

--
-- Estrutura da tabela `historico_perguntas`
--

CREATE TABLE `historico_perguntas` (
  `id` int(11) NOT NULL,
  `pergunta_utilizador` text NOT NULL,
  `faq_encontrada_id` int(11) DEFAULT NULL,
  `score` int(11) DEFAULT NULL,
  `data_hora` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `historico_perguntas`
--

INSERT INTO `historico_perguntas` (`id`, `pergunta_utilizador`, `faq_encontrada_id`, `score`, `data_hora`) VALUES
(1, 'Como ligar o projetor?', 1, 10, '2026-05-14 10:41:03'),
(2, 'Como aceder ao wi-fi da escola?', 2, 13, '2026-05-14 10:41:50'),
(3, 'Não consigo ter internet na escola.', 2, 3, '2026-05-14 14:04:00'),
(4, 'A impressora não funciona.', 3, 5, '2026-05-14 14:04:21'),
(6, 'Como formatar o computador todo?', 1, 4, '2026-05-14 14:06:19'),
(7, 'Como enviar um email?', NULL, 1, '2026-05-14 14:21:18'),
(8, 'Como ligar o projetor da sala?', 1, 10, '2026-05-14 14:21:43'),
(11, 'Como instalar o Microsoft Office no computador da escola?', NULL, 4, '2026-05-14 14:29:35'),
(12, 'Como formatar o computador?', NULL, 1, '2026-05-14 14:30:01'),
(13, 'Como acedo ao site da escola?', NULL, 2, '2026-05-14 14:30:58'),
(15, 'Como ligar o computador?', NULL, 4, '2026-05-14 14:37:37'),
(17, 'Como ligar a Internet da escola?', 2, 6, '2026-05-15 11:56:43'),
(18, 'Como ligar um projetor?', 1, 6, '2026-05-20 09:32:42'),
(21, 'Como ligar o projetor?', 1, 6, '2026-05-20 09:49:51'),
(22, 'Como fazer login no word?', NULL, 1, '2026-05-20 09:50:04');

-- --------------------------------------------------------

--
-- Estrutura da tabela `historico_seguranca`
--

CREATE TABLE `historico_seguranca` (
  `id` int(11) NOT NULL,
  `caminho_pasta` varchar(500) NOT NULL,
  `total_ficheiros` int(11) NOT NULL,
  `ficheiros_suspeitos` int(11) NOT NULL,
  `resumo` text DEFAULT NULL,
  `data_analise` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `historico_seguranca`
--

INSERT INTO `historico_seguranca` (`id`, `caminho_pasta`, `total_ficheiros`, `ficheiros_suspeitos`, `resumo`, `data_analise`) VALUES
(2, 'D:\\Disco Dados', 437, 0, 'Nenhum ficheiro suspeito encontrado.', '2026-05-16 16:01:25'),
(9, 'C:\\Users\\Asus\\Documents\\PastaTeste', 20, 1, 'Foram encontrados 1 ficheiro(s) suspeito(s).', '2026-05-17 08:49:33'),
(12, 'C:\\Users\\Asus\\Documents\\PastaTeste', 20, 1, 'Foram encontrados 1 ficheiros suspeitos.', '2026-05-17 13:12:05'),
(13, 'C:\\Users\\Asus\\Documents\\PastaTeste', 20, 2, 'Foram encontrados 2 ficheiros suspeitos.', '2026-05-17 13:18:11');

-- --------------------------------------------------------

--
-- Estrutura da tabela `historico_seguranca_ameaca`
--

CREATE TABLE `historico_seguranca_ameaca` (
  `id` int(11) NOT NULL,
  `historico_id` int(11) NOT NULL,
  `ameaca_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `historico_seguranca_ameaca`
--

INSERT INTO `historico_seguranca_ameaca` (`id`, `historico_id`, `ameaca_id`) VALUES
(2, 9, 2),
(3, 12, 2),
(4, 13, 2),
(5, 13, 3);

-- --------------------------------------------------------

--
-- Estrutura da tabela `palavra_chave`
--

CREATE TABLE `palavra_chave` (
  `id` int(11) NOT NULL,
  `faq_id` int(11) NOT NULL,
  `palavra` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Extraindo dados da tabela `palavra_chave`
--

INSERT INTO `palavra_chave` (`id`, `faq_id`, `palavra`) VALUES
(1, 1, 'ligar'),
(2, 1, 'projetor'),
(3, 1, 'hdmi'),
(4, 1, 'ecrã'),
(5, 1, 'duplicar'),
(6, 2, 'wifi'),
(7, 2, 'wi-fi'),
(8, 2, 'rede'),
(9, 2, 'internet'),
(10, 2, 'ligação'),
(11, 3, 'impressora'),
(12, 3, 'driver'),
(13, 3, 'instalar'),
(14, 3, 'imprimir'),
(15, 3, 'dispositivo'),
(16, 4, 'password'),
(17, 4, 'palavra-passe'),
(18, 4, 'conta'),
(19, 4, 'login'),
(20, 4, 'credenciais'),
(21, 5, 'plataforma'),
(22, 5, 'portal'),
(23, 5, 'entrar'),
(24, 5, 'acesso'),
(25, 5, 'online'),
(26, 6, 'email'),
(27, 6, 'e-mail'),
(28, 6, 'outlook'),
(29, 6, 'webmail'),
(30, 6, 'Micorsoft'),
(31, 2, 'Escola');

--
-- Índices para tabelas despejadas
--

--
-- Índices para tabela `ameacas_hash`
--
ALTER TABLE `ameacas_hash`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sha256` (`sha256`),
  ADD KEY `idx_nome_ameaca` (`nome_ameaca`),
  ADD KEY `idx_tipo` (`tipo`);

--
-- Índices para tabela `faq`
--
ALTER TABLE `faq`
  ADD PRIMARY KEY (`id`);

--
-- Índices para tabela `historico_perguntas`
--
ALTER TABLE `historico_perguntas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_historico_faq` (`faq_encontrada_id`);

--
-- Índices para tabela `historico_seguranca`
--
ALTER TABLE `historico_seguranca`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_data_analise` (`data_analise`);

--
-- Índices para tabela `historico_seguranca_ameaca`
--
ALTER TABLE `historico_seguranca_ameaca`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_historico_ameaca` (`historico_id`,`ameaca_id`),
  ADD KEY `idx_historico_id` (`historico_id`),
  ADD KEY `idx_ameaca_id` (`ameaca_id`);

--
-- Índices para tabela `palavra_chave`
--
ALTER TABLE `palavra_chave`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_palavra_faq` (`faq_id`);

--
-- AUTO_INCREMENT de tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `ameacas_hash`
--
ALTER TABLE `ameacas_hash`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `faq`
--
ALTER TABLE `faq`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de tabela `historico_perguntas`
--
ALTER TABLE `historico_perguntas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de tabela `historico_seguranca`
--
ALTER TABLE `historico_seguranca`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de tabela `historico_seguranca_ameaca`
--
ALTER TABLE `historico_seguranca_ameaca`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `palavra_chave`
--
ALTER TABLE `palavra_chave`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- Restrições para despejos de tabelas
--

--
-- Limitadores para a tabela `historico_perguntas`
--
ALTER TABLE `historico_perguntas`
  ADD CONSTRAINT `fk_historico_faq` FOREIGN KEY (`faq_encontrada_id`) REFERENCES `faq` (`id`) ON DELETE SET NULL;

--
-- Limitadores para a tabela `historico_seguranca_ameaca`
--
ALTER TABLE `historico_seguranca_ameaca`
  ADD CONSTRAINT `fk_hist_ameaca_ameaca` FOREIGN KEY (`ameaca_id`) REFERENCES `ameacas_hash` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hist_ameaca_historico` FOREIGN KEY (`historico_id`) REFERENCES `historico_seguranca` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Limitadores para a tabela `palavra_chave`
--
ALTER TABLE `palavra_chave`
  ADD CONSTRAINT `fk_palavra_faq` FOREIGN KEY (`faq_id`) REFERENCES `faq` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
