# 0017. Usar Apache (php:8.5-apache) em vez de Nginx com PHP-FPM

- Status: Aceita
- Data: 2026-08-31

## Contexto
O plano de desenvolvimento sugere Nginx com PHP-FPM no ambiente local. O ambiente profissional em que o projeto se apoia usa Apache com o módulo do PHP, e um dos objetivos do projeto é a especialização nesse mesmo padrão de infraestrutura.

## Decisão
O ambiente usa a imagem oficial `php:8.5-apache`, com o Apache servindo apenas a pasta `public/` (`APACHE_DOCUMENT_ROOT`). PHP e servidor web ficam no mesmo container.

## Alternativas consideradas
- **Nginx com PHP-FPM:** proposto pelo plano e muito usado no mercado; exige dois containers e a configuração do FastCGI. Não foi adotado por não ser o padrão do trabalho.

## Consequências
- O projeto reproduz o ambiente do dia a dia profissional.
- O ambiente local tem um container a menos e menos configuração.
- O plano prevê o Nginx como proxy reverso com HTTPS na fase 5. As duas coisas são compatíveis: o Nginx pode ficar na frente do container do Apache. A escolha final fica para essa fase.
