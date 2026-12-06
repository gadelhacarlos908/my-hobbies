# 0018. Enviar e-mails com mail() e msmtp

- Status: Aceita
- Data: 2026-11-07

## Contexto
A recuperação de senha precisa enviar e-mails. No desenvolvimento, os e-mails não devem sair da máquina; em uso real, precisam chegar à caixa de entrada. O projeto não usa bibliotecas externas (ver ADR 0001).

## Decisão
- O PHP envia com a função nativa `mail()`, configurada para entregar ao **msmtp** (`sendmail_path` no `Dockerfile`).
- O `docker/entrypoint.sh` gera a configuração do msmtp a partir das variáveis `SMTP_*` do `.env` sempre que o container inicia.
- No ambiente local, o padrão é o **Mailpit** (container próprio, sem autenticação), que mostra os e-mails em `http://localhost:8025`.
- Para envio real, basta trocar as variáveis pelo servidor SMTP (por exemplo, Gmail com senha de app).
- O endereço dos links enviados vem de `APP_URL` do `.env`, nunca do cabeçalho `Host` da requisição, que pode ser falsificado.

## Alternativas consideradas
- **PHPMailer ou Symfony Mailer:** mais recursos (HTML, anexos, erros detalhados), mas adicionariam dependências do Composer.
- **API de um provedor de e-mail (SendGrid, Mailgun):** confiável em produção, mas exige conta e chaves para um uso pequeno.

## Consequências
- Trocar o servidor de e-mail é só configuração, sem mudar o código.
- `mail()` informa pouco quando o envio falha; o diagnóstico depende do log do msmtp.
- A senha do SMTP fica só no `.env`, que não vai para o Git.
