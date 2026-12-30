# Site da Academia Fisio Corpus

Site vitrine com painel para a própria academia atualizar planos, equipe, horários e fotos.

**Tecnologia:** PHP 8.2+ e SQLite, sem framework e sem dependências para instalar. Roda em hospedagem compartilhada comum, o banco é um arquivo só e não há servidor de banco para manter.

## Modo vitrine

O projeto vem com `SITE_LOGIN=nao`: sem link para o portal do aluno, sem link de gestão e com `/painel` respondendo 404. Para ligar tudo, use `SITE_LOGIN=sim` no `.env` e publique, no painel, a pergunta "Já sou aluno. Onde acesso minha conta?", que está em rascunho. As seções sobre o painel abaixo valem com ele ligado.

## Rodar no seu computador

Precisa de PHP com as extensões `pdo_sqlite`, `gd` (com WebP), `mbstring`, `fileinfo` e, para girar fotos de celular, `exif`.

```bash
cp .env.example .env         # troque APP_AMBIENTE para local e APP_URL para http://127.0.0.1:8000
php -S 127.0.0.1:8000 -t public public/index.php
```

O banco nasce no primeiro acesso, já com os dados confirmados.

## Criar o primeiro administrador

Não existe usuário nem senha padrão. Escolha um caminho:

- **Com terminal:** `php bin/criar-acesso.php admin`. A senha não aparece na tela.
- **Sem terminal:** gere uma chave de 64 caracteres (`php -r "echo bin2hex(random_bytes(32));"` no seu computador), coloque em `CHAVE_INSTALACAO` no `.env` do servidor e abra `/painel/instalar`. A página some assim que o primeiro acesso existe. Depois, apague a chave do `.env`.

O painel fica em `/painel`. Para outras pessoas, use `php bin/criar-acesso.php editor`. O editor cuida de planos, equipe, fotos e textos; só o admin muda contato e horários ou exclui itens. Senha esquecida: `php bin/trocar-senha.php email@exemplo.com`.

## Publicar

1. Use hospedagem com Apache ou LiteSpeed, PHP 8.2+ e HTTPS.
2. Envie a pasta inteira e aponte o domínio para `public/`. Se não der, o `.htaccess` da raiz redireciona para lá.
3. Crie o `.env` com `APP_AMBIENTE=producao` e o `APP_URL` real. Em produção o login só funciona com HTTPS.
4. Dê ao PHP permissão de escrita em `storage/` e `public/uploads/`.
5. Confira que `https://seu-dominio/.env` e `https://seu-dominio/storage/site.sqlite` dão erro.
6. Crie o administrador.

Em Nginx os arquivos `.htaccess` não valem: a raiz precisa ser `public/`, com tudo que não for arquivo indo para `index.php`, e sem executar PHP em `uploads/`.

O limite de foto é 8 MB, mas vale o limite do servidor se for menor (`upload_max_filesize`). O arquivo `public/.user.ini` já pede 10 MB onde a hospedagem aceita.

**Backup:** copie `storage/site.sqlite*` e `public/uploads/`. Os dois juntos são todo o conteúdo.

## Editar

| Quero mudar | Onde |
|---|---|
| Planos, preços, equipe, fotos, dúvidas, horários, telefone, título da capa, aviso de feriado | Painel |
| Estrutura da página | `app/views/site.php` |
| Cores, letras, tamanhos | `public/assets/site.css` (o verde é a variável `--verde`, no começo do arquivo) |
| Aberto agora, menu, copiar endereço | `public/assets/site.js` |
| Campos do painel | `ENTIDADES`, em `app/painel.php`, mais uma migração |
| Logotipo e imagem de compartilhamento | `public/assets/logo.png`, `compartilhar.jpg`, `icone-*.png` |

Mudança no banco: crie `database/migrations/004_nome.sql`. Ela é aplicada uma vez, no próximo acesso ou com `php bin/migrar.php`. Não edite uma migração que já rodou.

## Testar

```bash
php tests/teste.php     # 55 testes pelo HTTP, com banco temporário (pede a extensão curl)
php bin/exportar.php    # cópia estática em previa/, sem painel
```

## Segurança

Senhas com `password_hash`; sessão `HttpOnly`, `SameSite=Strict` e `Secure`; CSRF em todo envio; bloqueio de 15 minutos após 5 erros por e-mail ou 20 por IP; papel conferido no servidor a cada requisição; consultas parametrizadas; textos escapados; fotos validadas pelo conteúdo, refeitas em WebP e salvas com nome aleatório; política de conteúdo sem scripts externos. Criações, edições e exclusões ficam na tabela `auditoria`.
