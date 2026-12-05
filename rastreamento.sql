-- Rode uma vez no phpMyAdmin (aba SQL), banco mecgo
ALTER TABLE chamado
  ADD COLUMN lat_prestador DECIMAL(10,7) NULL,
  ADD COLUMN lng_prestador DECIMAL(10,7) NULL,
  ADD COLUMN pos_atualizada_em DATETIME NULL;

-- Garanta também os status usados pelo fluxo:
ALTER TABLE chamado MODIFY status
  ENUM('aguardando','orcamento_enviado','deslocamento','em_atendimento','concluido','cancelado')
  NOT NULL DEFAULT 'aguardando';
