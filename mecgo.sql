-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Tempo de geração: 11/12/2026 às 00:16
-- Versão do servidor: 10.4.32-MariaDB
-- Versão do PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Banco de dados: `mecgo`
--

-- --------------------------------------------------------

--
-- Estrutura para tabela `avaliacao`
--

CREATE TABLE `avaliacao` (
  `id_avaliacao` int(11) NOT NULL,
  `id_chamado` int(11) NOT NULL,
  `id_avaliador` int(11) NOT NULL,
  `id_avaliado` int(11) NOT NULL,
  `nota` int(1) NOT NULL,
  `comentario` varchar(500) DEFAULT NULL,
  `criado_em` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `avaliacao`
--

INSERT INTO `avaliacao` (`id_avaliacao`, `id_chamado`, `id_avaliador`, `id_avaliado`, `nota`, `comentario`, `criado_em`) VALUES
(1, 9, 4, 1, 4, NULL, '0000-00-00 00:00:00'),
(2, 9, 1, 4, 5, 'top', '0000-00-00 00:00:00'),
(3, 10, 4, 5, 5, NULL, '0000-00-00 00:00:00'),
(4, 10, 5, 4, 5, NULL, '0000-00-00 00:00:00'),
(5, 11, 4, 5, 5, NULL, '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- Estrutura para tabela `chamado`
--

CREATE TABLE `chamado` (
  `id_chamado` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_veiculo` int(11) NOT NULL,
  `id_prestador` int(11) DEFAULT NULL,
  `avaria` enum('pneu','bateria','guincho','pane','chaveiro','inspecao') NOT NULL,
  `descricao` varchar(500) DEFAULT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `status` enum('aguardando','orcamento_enviado','deslocamento','em_atendimento','concluido','cancelado') NOT NULL DEFAULT 'aguardando',
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `lat_prestador` decimal(10,7) DEFAULT NULL,
  `lng_prestador` decimal(10,7) DEFAULT NULL,
  `pos_atualizada_em` datetime DEFAULT NULL,
  `cancelado_em` datetime DEFAULT NULL,
  `cancelado_por` enum('CLIENTE','PRESTADOR','SISTEMA') DEFAULT NULL,
  `motivo_cancelamento` varchar(255) DEFAULT NULL,
  `taxa_cancelamento` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `chamado`
--

INSERT INTO `chamado` (`id_chamado`, `id_cliente`, `id_veiculo`, `id_prestador`, `avaria`, `descricao`, `latitude`, `longitude`, `status`, `criado_em`, `lat_prestador`, `lng_prestador`, `pos_atualizada_em`, `cancelado_em`, `cancelado_por`, `motivo_cancelamento`, `taxa_cancelamento`) VALUES
(1, 1, 2, NULL, 'pneu', 'Pneu furado', -5.0330200, -42.4610300, '', '2026-11-24 19:10:07', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(2, 1, 2, 4, 'bateria', 'Bateria descarregada', -5.0412000, -42.8034000, 'concluido', '2026-11-27 22:14:45', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(3, 1, 1, 4, 'guincho', 'Guincho', -5.0412000, -42.8034000, 'concluido', '2026-11-27 22:18:19', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(4, 1, 2, 4, 'pane', 'Troca de óleo e filtro', -5.0330200, -42.4610300, 'concluido', '2026-11-27 22:39:32', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(5, 1, 2, 4, 'pane', 'Chaveiro veicular', -5.0412000, -42.8034000, 'concluido', '2026-11-27 22:44:44', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(6, 1, 2, 4, 'pneu', 'Pneu furado', -5.0412000, -42.8034000, 'concluido', '2026-11-30 19:09:01', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(7, 1, 2, 4, 'pneu', 'Pneu furado', -5.0412000, -42.8034000, 'concluido', '2026-11-30 19:22:34', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(8, 1, 2, 4, 'pane', 'Troca de óleo e filtro', -5.0330200, -42.4610300, 'concluido', '2026-11-30 19:50:22', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(9, 1, 2, 4, 'pneu', 'Trazeiro', -5.0330200, -42.4610300, 'concluido', '2026-11-30 20:00:27', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(10, 5, 3, 4, 'pneu', NULL, -5.0330200, -42.4610300, 'concluido', '2026-12-04 20:01:50', NULL, NULL, NULL, NULL, NULL, NULL, 0.00),
(11, 5, 3, 4, 'guincho', NULL, -5.0330200, -42.4610300, 'concluido', '2026-12-04 20:31:28', -5.0330205, -42.4610329, '2026-12-04 20:35:35', NULL, NULL, NULL, 0.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `cliente`
--

INSERT INTO `cliente` (`id_cliente`) VALUES
(1),
(5);

-- --------------------------------------------------------

--
-- Estrutura para tabela `disputa`
--

CREATE TABLE `disputa` (
  `id_disputa` int(11) NOT NULL,
  `id_chamado` int(11) NOT NULL,
  `aberto_por` enum('CLIENTE','PRESTADOR') NOT NULL,
  `motivo` varchar(500) NOT NULL,
  `decisao` enum('aberta','estornar_cliente','liberar_prestador','mais_info') NOT NULL DEFAULT 'aberta',
  `criada_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `mensagem`
--

CREATE TABLE `mensagem` (
  `id_mensagem` int(11) NOT NULL,
  `id_chamado` int(11) NOT NULL,
  `id_remetente` int(11) DEFAULT NULL,
  `conteudo` text NOT NULL,
  `tipo` enum('texto','sistema') NOT NULL DEFAULT 'texto',
  `enviada_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `mensagem`
--

INSERT INTO `mensagem` (`id_mensagem`, `id_chamado`, `id_remetente`, `conteudo`, `tipo`, `enviada_em`) VALUES
(1, 1, NULL, 'lucas enviou um orçamento de R$ 50,00 (chegada em 10 min).', 'sistema', '2026-11-24 20:54:11'),
(2, 1, NULL, 'Orçamento de R$ 50,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-24 20:54:40'),
(3, 1, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-24 20:55:14'),
(4, 1, NULL, 'oi', 'texto', '2026-11-24 20:57:02'),
(5, 2, NULL, 'lucas enviou um orçamento de R$ 150,00 (chegada em 15 min).', 'sistema', '2026-11-27 22:15:03'),
(6, 2, NULL, 'Orçamento de R$ 150,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-27 22:15:13'),
(7, 2, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-27 22:15:49'),
(8, 3, NULL, 'lucas enviou um orçamento de R$ 77,00 (chegada em 15 min).', 'sistema', '2026-11-27 22:18:30'),
(9, 3, NULL, 'Orçamento de R$ 77,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-27 22:18:39'),
(10, 3, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-27 22:19:04'),
(11, 4, NULL, 'lucas enviou um orçamento de R$ 80,00 (chegada em 15 min).', 'sistema', '2026-11-27 22:39:50'),
(12, 4, NULL, 'Orçamento de R$ 80,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-27 22:39:57'),
(13, 4, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-27 22:40:12'),
(14, 5, NULL, 'lucas enviou um orçamento de R$ 50,00 (chegada em 15 min).', 'sistema', '2026-11-27 22:44:55'),
(15, 5, NULL, 'Orçamento de R$ 50,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-27 22:45:00'),
(16, 5, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-30 19:04:42'),
(17, 6, NULL, 'lucas enviou um orçamento de R$ 70,00 (chegada em 15 min).', 'sistema', '2026-11-30 19:09:34'),
(18, 6, NULL, 'Orçamento de R$ 70,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-30 19:09:47'),
(19, 6, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-30 19:10:37'),
(20, 7, NULL, 'lucas enviou um orçamento de R$ 80,00 (chegada em 15 min).', 'sistema', '2026-11-30 19:28:15'),
(21, 7, NULL, 'Orçamento de R$ 80,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-30 19:28:23'),
(22, 7, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-30 19:29:42'),
(23, 8, NULL, 'lucas enviou um orçamento de R$ 150,00 (chegada em 15 min).', 'sistema', '2026-11-30 19:51:12'),
(24, 8, NULL, 'Orçamento de R$ 150,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-30 19:51:19'),
(25, 8, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-30 19:51:39'),
(26, 9, NULL, 'lucas enviou um orçamento de R$ 30,00 (chegada em 15 min).', 'sistema', '2026-11-30 20:00:56'),
(27, 9, NULL, 'Orçamento de R$ 30,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-11-30 20:01:03'),
(28, 9, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-11-30 20:01:18'),
(29, 9, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:01:31'),
(30, 8, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:01'),
(31, 7, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:02'),
(32, 6, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:04'),
(33, 5, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:05'),
(34, 4, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:07'),
(35, 3, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:09'),
(36, 2, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-11-30 20:02:10'),
(37, 10, NULL, 'lucas enviou um orçamento de R$ 25,00 (chegada em 15 min).', 'sistema', '2026-12-04 20:02:07'),
(38, 10, NULL, 'Orçamento de R$ 25,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-12-04 20:02:14'),
(39, 10, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-12-04 20:02:39'),
(40, 10, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-12-04 20:03:12'),
(41, 11, NULL, 'lucas enviou um orçamento de R$ 78,00 (chegada em 15 min).', 'sistema', '2026-12-04 20:31:57'),
(42, 11, NULL, 'Orçamento de R$ 78,00 aceito pelo motorista. Prestador em deslocamento.', 'sistema', '2026-12-04 20:32:01'),
(43, 11, NULL, 'O mecânico chegou ao local e iniciou o atendimento.', 'sistema', '2026-12-04 20:33:03'),
(44, 11, NULL, 'Serviço marcado como concluído pelo mecânico.', 'sistema', '2026-12-04 20:35:36');

-- --------------------------------------------------------

--
-- Estrutura para tabela `negociacao`
--

CREATE TABLE `negociacao` (
  `id_negociacao` int(11) NOT NULL,
  `id_orcamento` int(11) NOT NULL,
  `id_chamado` int(11) NOT NULL,
  `autor` enum('CLIENTE','PRESTADOR') NOT NULL,
  `id_autor` int(11) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `mensagem` varchar(255) DEFAULT NULL,
  `status` enum('pendente','aceita','recusada','contraposta') NOT NULL DEFAULT 'pendente',
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estrutura para tabela `orcamento`
--

CREATE TABLE `orcamento` (
  `id_orcamento` int(11) NOT NULL,
  `id_chamado` int(11) NOT NULL,
  `id_prestador` int(11) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `tempo_estimado` varchar(50) DEFAULT NULL,
  `observacao` varchar(300) DEFAULT NULL,
  `status` enum('pendente','aceito','recusado') NOT NULL DEFAULT 'pendente',
  `criado_em` datetime NOT NULL DEFAULT current_timestamp(),
  `valor_original` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `orcamento`
--

INSERT INTO `orcamento` (`id_orcamento`, `id_chamado`, `id_prestador`, `valor`, `tempo_estimado`, `observacao`, `status`, `criado_em`, `valor_original`) VALUES
(2, 2, 4, 150.00, '15 min', NULL, 'aceito', '2026-11-27 22:15:03', NULL),
(3, 3, 4, 77.00, '15 min', NULL, 'aceito', '2026-11-27 22:18:30', NULL),
(4, 4, 4, 80.00, '15 min', NULL, 'aceito', '2026-11-27 22:39:50', NULL),
(5, 5, 4, 50.00, '15 min', NULL, 'aceito', '2026-11-27 22:44:55', NULL),
(6, 6, 4, 70.00, '15 min', 'levo chave', 'aceito', '2026-11-30 19:09:34', NULL),
(7, 7, 4, 80.00, '15 min', NULL, 'aceito', '2026-11-30 19:28:15', NULL),
(8, 8, 4, 150.00, '15 min', NULL, 'aceito', '2026-11-30 19:51:12', NULL),
(9, 9, 4, 30.00, '15 min', 'Levo as chaves', 'aceito', '2026-11-30 20:00:56', NULL),
(10, 10, 4, 25.00, '15 min', 'levo chave', 'aceito', '2026-12-04 20:02:07', NULL),
(11, 11, 4, 78.00, '15 min', NULL, 'aceito', '2026-12-04 20:31:57', NULL);

-- --------------------------------------------------------

--
-- Estrutura para tabela `pagamento`
--

CREATE TABLE `pagamento` (
  `id_pagamento` int(11) NOT NULL,
  `id_chamado` int(11) NOT NULL,
  `id_orcamento` int(11) NOT NULL,
  `valor_total` decimal(10,2) NOT NULL,
  `taxa_mecgo` decimal(10,2) NOT NULL,
  `valor_prestador` decimal(10,2) NOT NULL,
  `metodo` enum('PIX','CARTAO') NOT NULL,
  `status` enum('retido_custodia','liberado','estornado') NOT NULL DEFAULT 'retido_custodia',
  `pago_em` datetime NOT NULL DEFAULT current_timestamp(),
  `valor_estornado` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `pagamento`
--

INSERT INTO `pagamento` (`id_pagamento`, `id_chamado`, `id_orcamento`, `valor_total`, `taxa_mecgo`, `valor_prestador`, `metodo`, `status`, `pago_em`, `valor_estornado`) VALUES
(1, 2, 2, 150.00, 15.00, 135.00, 'PIX', 'retido_custodia', '2026-11-27 22:15:37', 0.00),
(2, 6, 6, 70.00, 7.00, 63.00, 'PIX', 'retido_custodia', '2026-11-30 19:10:12', 0.00),
(3, 9, 9, 30.00, 3.00, 27.00, 'CARTAO', 'retido_custodia', '2026-11-30 20:01:27', 0.00),
(4, 10, 10, 25.00, 2.50, 22.50, 'PIX', 'retido_custodia', '2026-12-04 20:03:07', 0.00),
(5, 11, 11, 78.00, 7.80, 70.20, 'PIX', 'retido_custodia', '2026-12-04 20:33:19', 0.00);

-- --------------------------------------------------------

--
-- Estrutura para tabela `prestador`
--

CREATE TABLE `prestador` (
  `id_prestador` int(11) NOT NULL,
  `empresa` varchar(100) DEFAULT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `categorias` varchar(150) NOT NULL,
  `raio_km` int(11) NOT NULL DEFAULT 30,
  `bio` varchar(500) DEFAULT NULL,
  `foto_perfil` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `prestador`
--

INSERT INTO `prestador` (`id_prestador`, `empresa`, `cnpj`, `categorias`, `raio_km`, `bio`, `foto_perfil`) VALUES
(4, 'Si mast', NULL, 'pneu,bateria,guincho,mecanica,inspecao', 30, 'topo tudo', 'uploads/prestadores/perfil_6b0a2a0a0f7099.68610541.jpeg');

-- --------------------------------------------------------

--
-- Estrutura para tabela `prestador_portfolio`
--

CREATE TABLE `prestador_portfolio` (
  `id_foto` int(11) NOT NULL,
  `id_prestador` int(11) NOT NULL,
  `caminho_arquivo` varchar(255) NOT NULL,
  `enviado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `prestador_portfolio`
--

INSERT INTO `prestador_portfolio` (`id_foto`, `id_prestador`, `caminho_arquivo`, `enviado_em`) VALUES
(3, 4, 'uploads/prestadores/port_6b0a2a0a0fe285.94660898.jpg', '2026-11-27 22:10:34');

-- --------------------------------------------------------

--
-- Estrutura para tabela `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nome` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `cpf` varchar(14) NOT NULL,
  `telefone` varchar(15) NOT NULL,
  `senha` varchar(255) NOT NULL,
  `tipo` enum('CLIENTE','PRESTADOR','ADMIN') NOT NULL,
  `status` enum('ativo','pendente','suspenso') NOT NULL DEFAULT 'ativo',
  `aceite_lgpd_em` datetime NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Despejando dados para a tabela `usuario`
--

INSERT INTO `usuario` (`id_usuario`, `nome`, `email`, `cpf`, `telefone`, `senha`, `tipo`, `status`, `aceite_lgpd_em`, `criado_em`) VALUES
(1, 'Carlos Cauã', 'mc.caua.carlos@gmail.com', '103.111.133-62', '(86) 99492-0901', '$2y$10$uIMwxa7b48hzkzOXoAc8Guh428pTDhVbUniK4XZYDXulyBxP7mBvG', 'ADMIN', 'ativo', '2026-11-24 19:08:22', '2026-11-24 19:08:22'),
(4, 'lucas', 'lucas@gmail.com', '111.111.111-62', '(86)99809-2323', '$2y$10$quJVtHymepYsm99Zn6x1IetCDoO6WXz7iLW7pubKqWbPRcBbOf9/G', 'PRESTADOR', 'ativo', '2026-11-27 22:10:34', '2026-11-27 22:10:34'),
(5, 'carlos', 'carlos@gmail.com', '111.222.333-55', '(86)9949-39876', '$2y$10$wg1oP4vBt/mlXqDeXtuxce6KNslweYJv4xLfHs3sG2n6d0Dx1mlFq', 'CLIENTE', 'ativo', '2026-12-04 19:56:01', '2026-12-04 19:56:01');

-- --------------------------------------------------------

--
-- Estrutura para tabela `veiculo`
--

CREATE TABLE `veiculo` (
  `id_veiculo` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `tipo` enum('Carro','Moto') NOT NULL DEFAULT 'Carro',
  `placa` varchar(8) NOT NULL,
  `marca` varchar(50) NOT NULL,
  `modelo` varchar(80) NOT NULL,
  `ano` int(11) NOT NULL,
  `cor` varchar(30) NOT NULL,
  `criado_em` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Despejando dados para a tabela `veiculo`
--

INSERT INTO `veiculo` (`id_veiculo`, `id_cliente`, `tipo`, `placa`, `marca`, `modelo`, `ano`, `cor`, `criado_em`) VALUES
(1, 1, 'Carro', '213FRTY', 'Fiat', 'Strada', 2026, 'Prata', '2026-11-24 19:08:45'),
(2, 1, 'Moto', '341MKLS', 'Honda', 'Fan 160', 2024, 'Preto', '2026-11-24 19:09:31'),
(3, 5, 'Carro', '424MPE', 'Fiat', 'Argo', 2021, 'Vermelho', '2026-12-04 19:57:35');

--
-- Índices para tabelas despejadas
--

--
-- Índices de tabela `avaliacao`
--
ALTER TABLE `avaliacao`
  ADD PRIMARY KEY (`id_avaliacao`),
  ADD KEY `id_chamado` (`id_chamado`),
  ADD KEY `id_avaliador` (`id_avaliador`),
  ADD KEY `id_avaliado` (`id_avaliado`);

--
-- Índices de tabela `chamado`
--
ALTER TABLE `chamado`
  ADD PRIMARY KEY (`id_chamado`),
  ADD KEY `fk_chamado_cliente` (`id_cliente`),
  ADD KEY `fk_chamado_veiculo` (`id_veiculo`),
  ADD KEY `fk_chamado_prestador` (`id_prestador`);

--
-- Índices de tabela `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`);

--
-- Índices de tabela `disputa`
--
ALTER TABLE `disputa`
  ADD PRIMARY KEY (`id_disputa`),
  ADD KEY `fk_disputa_chamado` (`id_chamado`);

--
-- Índices de tabela `mensagem`
--
ALTER TABLE `mensagem`
  ADD PRIMARY KEY (`id_mensagem`),
  ADD KEY `fk_mensagem_chamado` (`id_chamado`),
  ADD KEY `fk_mensagem_remetente` (`id_remetente`);

--
-- Índices de tabela `negociacao`
--
ALTER TABLE `negociacao`
  ADD PRIMARY KEY (`id_negociacao`),
  ADD KEY `id_orcamento` (`id_orcamento`),
  ADD KEY `id_chamado` (`id_chamado`);

--
-- Índices de tabela `orcamento`
--
ALTER TABLE `orcamento`
  ADD PRIMARY KEY (`id_orcamento`),
  ADD KEY `fk_orcamento_chamado` (`id_chamado`),
  ADD KEY `fk_orcamento_prestador` (`id_prestador`);

--
-- Índices de tabela `pagamento`
--
ALTER TABLE `pagamento`
  ADD PRIMARY KEY (`id_pagamento`),
  ADD UNIQUE KEY `id_chamado` (`id_chamado`),
  ADD KEY `fk_pagamento_orcamento` (`id_orcamento`);

--
-- Índices de tabela `prestador`
--
ALTER TABLE `prestador`
  ADD PRIMARY KEY (`id_prestador`);

--
-- Índices de tabela `prestador_portfolio`
--
ALTER TABLE `prestador_portfolio`
  ADD PRIMARY KEY (`id_foto`),
  ADD KEY `fk_portfolio_prestador` (`id_prestador`);

--
-- Índices de tabela `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `cpf` (`cpf`);

--
-- Índices de tabela `veiculo`
--
ALTER TABLE `veiculo`
  ADD PRIMARY KEY (`id_veiculo`),
  ADD KEY `fk_veiculo_cliente` (`id_cliente`);

--
-- AUTO_INCREMENT para tabelas despejadas
--

--
-- AUTO_INCREMENT de tabela `avaliacao`
--
ALTER TABLE `avaliacao`
  MODIFY `id_avaliacao` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `chamado`
--
ALTER TABLE `chamado`
  MODIFY `id_chamado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `disputa`
--
ALTER TABLE `disputa`
  MODIFY `id_disputa` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `mensagem`
--
ALTER TABLE `mensagem`
  MODIFY `id_mensagem` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT de tabela `negociacao`
--
ALTER TABLE `negociacao`
  MODIFY `id_negociacao` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de tabela `orcamento`
--
ALTER TABLE `orcamento`
  MODIFY `id_orcamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de tabela `pagamento`
--
ALTER TABLE `pagamento`
  MODIFY `id_pagamento` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `prestador_portfolio`
--
ALTER TABLE `prestador_portfolio`
  MODIFY `id_foto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de tabela `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de tabela `veiculo`
--
ALTER TABLE `veiculo`
  MODIFY `id_veiculo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restrições para tabelas despejadas
--

--
-- Restrições para tabelas `avaliacao`
--
ALTER TABLE `avaliacao`
  ADD CONSTRAINT `avaliacao_ibfk_1` FOREIGN KEY (`id_chamado`) REFERENCES `chamado` (`id_chamado`) ON DELETE CASCADE,
  ADD CONSTRAINT `avaliacao_ibfk_2` FOREIGN KEY (`id_avaliador`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `avaliacao_ibfk_3` FOREIGN KEY (`id_avaliado`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Restrições para tabelas `chamado`
--
ALTER TABLE `chamado`
  ADD CONSTRAINT `fk_chamado_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_chamado_prestador` FOREIGN KEY (`id_prestador`) REFERENCES `prestador` (`id_prestador`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_chamado_veiculo` FOREIGN KEY (`id_veiculo`) REFERENCES `veiculo` (`id_veiculo`) ON DELETE CASCADE;

--
-- Restrições para tabelas `cliente`
--
ALTER TABLE `cliente`
  ADD CONSTRAINT `fk_cliente_usuario` FOREIGN KEY (`id_cliente`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Restrições para tabelas `disputa`
--
ALTER TABLE `disputa`
  ADD CONSTRAINT `fk_disputa_chamado` FOREIGN KEY (`id_chamado`) REFERENCES `chamado` (`id_chamado`) ON DELETE CASCADE;

--
-- Restrições para tabelas `mensagem`
--
ALTER TABLE `mensagem`
  ADD CONSTRAINT `fk_mensagem_chamado` FOREIGN KEY (`id_chamado`) REFERENCES `chamado` (`id_chamado`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mensagem_remetente` FOREIGN KEY (`id_remetente`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL;

--
-- Restrições para tabelas `orcamento`
--
ALTER TABLE `orcamento`
  ADD CONSTRAINT `fk_orcamento_chamado` FOREIGN KEY (`id_chamado`) REFERENCES `chamado` (`id_chamado`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_orcamento_prestador` FOREIGN KEY (`id_prestador`) REFERENCES `prestador` (`id_prestador`) ON DELETE CASCADE;

--
-- Restrições para tabelas `pagamento`
--
ALTER TABLE `pagamento`
  ADD CONSTRAINT `fk_pagamento_chamado` FOREIGN KEY (`id_chamado`) REFERENCES `chamado` (`id_chamado`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pagamento_orcamento` FOREIGN KEY (`id_orcamento`) REFERENCES `orcamento` (`id_orcamento`) ON DELETE CASCADE;

--
-- Restrições para tabelas `prestador`
--
ALTER TABLE `prestador`
  ADD CONSTRAINT `fk_prestador_usuario` FOREIGN KEY (`id_prestador`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Restrições para tabelas `prestador_portfolio`
--
ALTER TABLE `prestador_portfolio`
  ADD CONSTRAINT `fk_portfolio_prestador` FOREIGN KEY (`id_prestador`) REFERENCES `prestador` (`id_prestador`) ON DELETE CASCADE;

--
-- Restrições para tabelas `veiculo`
--
ALTER TABLE `veiculo`
  ADD CONSTRAINT `fk_veiculo_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
