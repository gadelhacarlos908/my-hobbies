# Changelog

Todas as mudanças relevantes do projeto ficam registradas neste arquivo.

O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/), e o projeto usa [Versionamento Semântico](https://semver.org/lang/pt-BR/). Enquanto a versão começar com `0.`, o sistema está em desenvolvimento e pode mudar sem aviso. Cada versão `0.x` corresponde a uma fase do plano de desenvolvimento.

## [Não lançado]

### Adicionado
- README com a apresentação do projeto, o passo a passo para rodar localmente e o roadmap.
- Registro das decisões de arquitetura em `docs/decisoes/` (ADRs 0001 a 0018).
- Este CHANGELOG.

## [0.3.0] - 2026-12-05

Fase 3: funcionalidades por categoria.

### Adicionado
- Filtros e ordenação por coluna nas listas das três categorias, guardados na sessão.
- Paginação no servidor nas listas principais, com 20 registros por página.
- MyFun:
  - sessões de consumo, com o tempo de cada vez que o item foi jogado, lido ou assistido;
  - situação alterada pela tela "Atualizar", com review e data de conclusão só para itens concluídos ou abandonados;
  - MyStats com totais por situação, média das notas, concluídos e horas por categoria.
- MyBody:
  - tipo de atividade no hobby (musculação, corrida, caminhada, ciclismo, natação, luta ou outro);
  - métricas estruturadas por tipo, em JSONB, como exercícios com séries e carga ou distância;
  - MyStats com resumo por hobby, evolução de carga por exercício, distâncias e ritmo.
- MySkills:
  - metas de tempo, de número de sessões ou de concluir algo, com progresso por dia, semana, mês ou período;
  - MyStats com sequência de dias seguidos (streak), recorde, horas por mês, média por sessão e maior pausa.
- Campos de tempo no formato HH:MM, com formatação automática ao sair do campo.
- Fuso horário configurável (`APP_TIMEZONE`).

### Alterado
- O MyStats fica dentro de cada módulo, e não no hub.
- Funções auxiliares reorganizadas em `src/funcoes/`.

### Corrigido
- Avisos do PHP 8.5 ("null como índice de array") em listas e estatísticas.
- Data de "hoje" errada à noite nas regras que dependem do dia, porque o servidor rodava em UTC.

## [0.2.0] - 2026-11-07

Fase 2: autenticação e segurança.

### Adicionado
- Cadastro, login e logout de usuários, com a senha guardada por `password_hash`.
- Recuperação de senha por e-mail, com token de uso único válido por 1 hora.
- Envio de e-mail com msmtp e Mailpit para o ambiente local.
- Proteção CSRF em todos os formulários.
- Limite de 5 tentativas de login em 15 minutos.
- Hub inicial (myHub) com os três módulos.
- Configuração por variáveis de ambiente (`.env`), com o modelo `.env.example`.
- Registro de erros em `tmp/erroDB`, com uma mensagem genérica para o usuário.
- Seções Mangás/HQs e Músicas no MyFun.

### Alterado
- Código reorganizado em camadas: fluxo em `public/`, SQL em `src/db/` e HTML em `src/front/`.
- Só a pasta `public/` fica acessível pelo navegador.

### Segurança
- Cada usuário passa a ver apenas os próprios dados.
- Sessão com regeneração de ID no login e cookie `HttpOnly` e `SameSite=Lax`.
- Credenciais do banco retiradas do código e movidas para o `.env`.

## [0.1.0] - 2026-11-01

Fase 1: ambiente e CRUD base.

### Adicionado
- Ambiente Docker com PHP 8.5 e Apache, e PostgreSQL 16.
- Conexão com o banco pela extensão `pgsql`.
- Migrations SQL numeradas e o script `sql/migrar.sh`, que aplica só as pendentes.
- Modelo do banco com usuários, hobbies e as tabelas de consumo, atividades físicas e estudo e prática.
- CRUD das três categorias: MyFun (consumo), MyBody (atividade física) e MySkills (estudo e prática).

### Alterado
- Acesso ao banco trocado de PDO para a extensão `pgsql` (`pg_connect`).

### Removido
- Tabelas de tags, que saíram do escopo.

[Não lançado]: https://github.com/gadelhacarlos908/my-hobbies/compare/v0.3.0...HEAD
[0.3.0]: https://github.com/gadelhacarlos908/my-hobbies/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/gadelhacarlos908/my-hobbies/compare/v0.1.0...v0.2.0
[0.1.0]: https://github.com/gadelhacarlos908/my-hobbies/releases/tag/v0.1.0
