-- Frase curta acima do nome de cada modalidade e textos novos da capa.
-- Os UPDATE só tocam no que ainda está com o texto original: nada editado no painel é perdido.
ALTER TABLE modalidades ADD COLUMN chamada TEXT NOT NULL DEFAULT '';
UPDATE modalidades SET chamada = 'Força e constância' WHERE nome = 'Musculação';
UPDATE modalidades SET chamada = 'Movimento e variedade' WHERE nome = 'Treino híbrido';
UPDATE configuracoes SET valor = 'O próximo passo é seu.'
  WHERE chave = 'titulo_capa' AND valor = 'Venha treinar no prédio azul da Moacyr Schiavo';
UPDATE configuracoes SET valor = 'Mais movimento na sua rotina.' || char(10) || 'Mais tempo para cuidar de você.' || char(10) || 'Vem para a Fisio Corpus.'
  WHERE chave = 'texto_capa' AND valor LIKE 'Musculação e treino híbrido em Duartina. Passe para conhecer%';
