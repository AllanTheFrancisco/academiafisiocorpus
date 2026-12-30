-- Estrutura inicial do site da Academia Fisio Corpus (SQLite)

CREATE TABLE usuarios (
  id INTEGER PRIMARY KEY,
  nome TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  senha_hash TEXT NOT NULL,
  papel TEXT NOT NULL DEFAULT 'editor' CHECK (papel IN ('admin','editor')),
  ativo INTEGER NOT NULL DEFAULT 1 CHECK (ativo IN (0,1)),
  criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tentativas_login (
  id INTEGER PRIMARY KEY,
  chave TEXT NOT NULL,            -- hash do e-mail ou do IP; nunca o valor puro
  criado_em INTEGER NOT NULL
);
CREATE INDEX idx_tentativas ON tentativas_login (chave, criado_em);

CREATE TABLE configuracoes (
  chave TEXT PRIMARY KEY,
  valor TEXT NOT NULL DEFAULT ''
);

CREATE TABLE horarios (
  id INTEGER PRIMARY KEY,
  dia INTEGER NOT NULL CHECK (dia BETWEEN 1 AND 7),   -- 1 = segunda ... 7 = domingo
  abre TEXT NOT NULL,
  fecha TEXT NOT NULL,
  CHECK (abre < fecha),
  UNIQUE (dia, abre)
);

CREATE TABLE imagens (
  id INTEGER PRIMARY KEY,
  arquivo TEXT NOT NULL UNIQUE,
  largura INTEGER NOT NULL,
  altura INTEGER NOT NULL,
  alt TEXT NOT NULL DEFAULT '',
  legenda TEXT NOT NULL DEFAULT '',
  origem TEXT NOT NULL DEFAULT '',                    -- uso interno, não aparece no site
  uso TEXT NOT NULL DEFAULT 'interno' CHECK (uso IN ('capa','galeria','interno')),
  ordem INTEGER NOT NULL DEFAULT 0,
  publicado INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0,1)),
  atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE modalidades (
  id INTEGER PRIMARY KEY,
  nome TEXT NOT NULL,
  descricao TEXT NOT NULL DEFAULT '',
  imagem_id INTEGER REFERENCES imagens(id) ON DELETE SET NULL,
  ordem INTEGER NOT NULL DEFAULT 0,
  publicado INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0,1)),
  atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE planos (
  id INTEGER PRIMARY KEY,
  nome TEXT NOT NULL,
  preco_centavos INTEGER CHECK (preco_centavos IS NULL OR preco_centavos > 0),
  periodicidade TEXT NOT NULL DEFAULT '',
  condicoes TEXT NOT NULL DEFAULT '',
  ordem INTEGER NOT NULL DEFAULT 0,
  publicado INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0,1)),
  atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE plano_beneficios (
  id INTEGER PRIMARY KEY,
  plano_id INTEGER NOT NULL REFERENCES planos(id) ON DELETE CASCADE,
  texto TEXT NOT NULL,
  ordem INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX idx_beneficios ON plano_beneficios (plano_id);
CREATE TABLE plano_modalidade (
  plano_id INTEGER NOT NULL REFERENCES planos(id) ON DELETE CASCADE,
  modalidade_id INTEGER NOT NULL REFERENCES modalidades(id) ON DELETE CASCADE,
  PRIMARY KEY (plano_id, modalidade_id)
);

CREATE TABLE profissionais (
  id INTEGER PRIMARY KEY,
  nome TEXT NOT NULL,
  funcao TEXT NOT NULL DEFAULT '',
  cref TEXT NOT NULL DEFAULT '',
  bio TEXT NOT NULL DEFAULT '',
  imagem_id INTEGER REFERENCES imagens(id) ON DELETE SET NULL,
  ordem INTEGER NOT NULL DEFAULT 0,
  publicado INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0,1)),
  atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE profissional_especialidades (
  id INTEGER PRIMARY KEY,
  profissional_id INTEGER NOT NULL REFERENCES profissionais(id) ON DELETE CASCADE,
  texto TEXT NOT NULL,
  ordem INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX idx_especialidades ON profissional_especialidades (profissional_id);

CREATE TABLE comodidades (
  id INTEGER PRIMARY KEY,
  nome TEXT NOT NULL,
  ordem INTEGER NOT NULL DEFAULT 0,
  publicado INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0,1)),
  atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE perguntas (
  id INTEGER PRIMARY KEY,
  pergunta TEXT NOT NULL,
  resposta TEXT NOT NULL DEFAULT '',
  ordem INTEGER NOT NULL DEFAULT 0,
  publicado INTEGER NOT NULL DEFAULT 0 CHECK (publicado IN (0,1)),
  atualizado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE auditoria (
  id INTEGER PRIMARY KEY,
  usuario_id INTEGER REFERENCES usuarios(id) ON DELETE SET NULL,
  acao TEXT NOT NULL,
  entidade TEXT NOT NULL,
  registro_id INTEGER,
  criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
