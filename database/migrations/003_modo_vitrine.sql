-- O site passa a ser só vitrine: a pergunta sobre o portal vira rascunho (não é apagada).
UPDATE perguntas SET publicado = 0 WHERE pergunta = 'Já sou aluno. Onde acesso minha conta?';
