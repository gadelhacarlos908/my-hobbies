# 0009. Proteger formulários, login e recuperação de senha

- Status: Aceita
- Data: 2026-11-07

## Contexto
A fase 2 trouxe contas de usuário. O sistema passa a guardar dados pessoais e precisa cobrir os riscos principais do OWASP Top 10: injeção, XSS, CSRF e falhas de autenticação.

## Decisão
- **Senhas:** guardadas com `password_hash()` e conferidas com `password_verify()`.
- **Sessão:** o ID é regenerado no login (`session_regenerate_id`), e o cookie é `HttpOnly` e `SameSite=Lax`.
- **CSRF:** todo POST precisa trazer o token da sessão (`csrf_campo()`); a conferência fica em `src/includes/app.php`, antes de qualquer página.
- **Força bruta:** depois de 5 senhas erradas em 15 minutos para o mesmo e-mail, o login fica bloqueado até a janela passar (tabela `tentativas_login`).
- **Recuperação de senha:** o link do e-mail traz um token aleatório de uso único, válido por 1 hora. O banco guarda só o hash SHA-256 do token (tabela `tokens_redefinicao_senha`).
- **Isolamento:** toda consulta filtra pelo `usuario_id`, e os cadastros usam `INSERT ... SELECT`, que só grava se o hobby for do usuário.
- **Saída:** todo valor exibido passa por `h()` (`htmlspecialchars`).

## Alternativas consideradas
- **Bloquear por IP em vez de por e-mail:** um atacante troca de IP facilmente, e vários usuários podem compartilhar o mesmo IP.
- **Guardar o token de senha em texto:** quem lesse o banco poderia usar o link do e-mail.

## Consequências
- Todo formulário novo precisa de `csrf_campo()`; sem ele, o POST é recusado com erro 400.
- Pendência conhecida: trocar a senha ainda não encerra as outras sessões abertas do usuário.
