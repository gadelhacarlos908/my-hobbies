# MyHobbies

Sistema web pessoal para organizar e acompanhar a evolução de hobbies: o que você consome, os treinos que faz e o que estuda ou pratica.

![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Status](https://img.shields.io/badge/status-em%20desenvolvimento-yellow)

> **Status:** em desenvolvimento. Fase 3 de 5 concluída (veja o [Roadmap](#roadmap)).

## Sumário

- [Sobre o projeto](#sobre-o-projeto)
- [Funcionalidades](#funcionalidades)
- [Tecnologias](#tecnologias)
- [Como rodar localmente](#como-rodar-localmente)
- [Estrutura de pastas](#estrutura-de-pastas)
- [Roadmap](#roadmap)
- [Documentação](#documentação)
- [Autor](#autor)

## Sobre o projeto

O MyHobbies reúne, num só lugar, o registro de três tipos de hobby:

- **MyFun:** consumo (games, filmes, livros, mangás/HQs, séries e músicas);
- **MyBody:** atividade física (musculação, corrida, luta, natação...);
- **MySkills:** estudo e prática (instrumento, idioma, programação...).

É também um **projeto de estudo**, para evoluir de desenvolvedor júnior a pleno seguindo um plano de cinco fases. A proposta é construir tudo "na mão", sem framework, para entender o que os frameworks fazem por baixo: roteamento, sessão, segurança, acesso ao banco e consultas SQL avançadas.

## Funcionalidades

**Conta e segurança**
- Cadastro, login e logout, com senha guardada por `password_hash`.
- Recuperação de senha por e-mail, com token de uso único guardado como hash.
- Proteção CSRF em todos os formulários e limite de 5 tentativas de login em 15 minutos.
- Cada usuário vê apenas os próprios dados.

**MyFun (consumo)**
- Catálogo por seção, com situação (quero, em andamento, concluído, abandonado) e tipo.
- Histórico de avaliações (nota, review e data de conclusão).
- Sessões de consumo, com o tempo de cada vez que o item foi jogado, lido ou assistido.
- MyStats: totais por situação, média das notas, concluídos e horas por categoria.

**MyBody (atividade física)**
- Treinos com duração e intensidade, e métricas próprias de cada tipo de atividade (por exemplo, séries e carga na musculação e distância na corrida), guardadas em JSONB.
- MyStats: resumo por hobby, evolução de carga por exercício, distâncias e ritmo.

**MySkills (estudo e prática)**
- Sessões de prática, com duração e o que foi praticado.
- Metas de tempo, de número de sessões ou de concluir algo, com progresso por dia, semana, mês ou período.
- MyStats: sequência de dias seguidos (streak), recorde, horas por mês e maior pausa.

**Em todas as listas:** filtros, ordenação por coluna e paginação no servidor.

## Tecnologias

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8.5, sem framework, com a extensão `pgsql` |
| Banco de dados | PostgreSQL 16 (JSONB, window functions) |
| Frontend | HTML, CSS e JavaScript puros |
| Servidor | Apache (imagem oficial `php:8.5-apache`) |
| E-mail | msmtp (Mailpit no ambiente local) |
| Infraestrutura | Docker e Docker Compose |

## Como rodar localmente

### Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) com Docker Compose
- [Git](https://git-scm.com/)

### Passo a passo

1. **Clone o repositório**

   ```bash
   git clone https://github.com/gadelhacarlos908/my-hobbies.git
   cd my-hobbies
   ```

2. **Crie o arquivo de configuração** a partir do modelo:

   ```bash
   cp .env.example .env
   ```

   Abra o `.env` e defina pelo menos `POSTGRES_USER` e `POSTGRES_PASSWORD`. As outras variáveis já vêm prontas para o ambiente local e estão explicadas no próprio arquivo.

3. **Suba os containers**

   ```bash
   docker compose up -d --build
   ```

4. **Crie as tabelas** aplicando as migrations:

   ```bash
   docker compose exec postgres sh /sql/migrar.sh
   ```

   O script aplica só as migrations pendentes, então pode ser rodado de novo sempre que houver uma migration nova.

5. **Acesse**

   | Serviço | Endereço |
   |---|---|
   | Sistema | <http://localhost:8080> |
   | Mailpit (e-mails enviados pelo sistema) | <http://localhost:8025> |

   Crie sua conta na tela inicial e comece a usar.

### E-mail

No ambiente local, os e-mails (como o de recuperação de senha) não saem da sua máquina: eles ficam no Mailpit, em <http://localhost:8025>.

Para enviar e-mails reais, troque as variáveis `SMTP_*` do `.env` pelas do seu provedor. Com o Gmail, use `SMTP_HOST=smtp.gmail.com`, `SMTP_PORT=587`, `SMTP_TLS=on` e uma [senha de app](https://support.google.com/accounts/answer/185833) em `SMTP_PASSWORD`. Depois, recrie o container com `docker compose up -d`.

### Problemas comuns

- **Erro na tela:** o sistema mostra só uma mensagem genérica. O detalhe fica em `tmp/erroDB`.
- **Fuso horário:** o "hoje" das metas usa `APP_TIMEZONE` do `.env` (padrão `America/Sao_Paulo`).

## Estrutura de pastas

```
my-hobbies/
├── public/            # Única pasta acessível pelo navegador: uma página PHP por módulo, CSS e JS
├── src/
│   ├── includes/      # app.php: inicialização comum (sessão, CSRF, tratamento de erros)
│   ├── db/            # Consultas SQL de cada módulo (sem HTML)
│   ├── front/         # Templates HTML (sem SQL)
│   └── funcoes/       # Funções auxiliares (filtros, paginação, estatísticas, e-mail...)
├── config/            # Configurações lidas do .env
├── sql/
│   ├── migrations/    # Alterações do banco, numeradas e aplicadas em ordem
│   └── migrar.sh      # Aplica as migrations pendentes
├── docker/            # Script de inicialização do container
├── tmp/               # Log de erros (fora do Git)
├── Dockerfile
└── docker-compose.yml
```

Cada página segue o caminho `public/` (fluxo da página) → `src/db/` (dados) → `src/front/` (HTML). O detalhe está em [docs/arquitetura.md](docs/arquitetura.md).

## Roadmap

- [x] **Fase 1: Ambiente e CRUD base.** Docker, migrations e cadastro de hobbies.
- [x] **Fase 2: Autenticação e segurança.** Login, recuperação de senha, CSRF e isolamento por usuário.
- [x] **Fase 3: Funcionalidades por categoria.** Filtros, estatísticas, métricas em JSONB, metas, streak e paginação.
- [ ] **Fase 4: API REST e frontend moderno.** API em PHP puro, autenticação por token, SPA com dashboard e gráficos.
- [ ] **Fase 5: Infraestrutura e deploy.** VPS, Nginx com HTTPS, deploy automatizado e backup.

## Documentação

- [Diário de desenvolvimento](docs/diario.md): o que foi feito e aprendido em cada etapa.
- [Decisões de arquitetura](docs/decisoes/): por que cada escolha técnica foi feita (ADRs).
- [Arquitetura](docs/arquitetura.md): camadas e caminho de uma requisição.
- [CHANGELOG](CHANGELOG.md): mudanças de cada versão.

## Autor

Desenvolvido por [@gadelhacarlos908](https://github.com/gadelhacarlos908).
