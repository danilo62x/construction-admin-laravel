# ObraPanel — Obras & Construção / Laravel

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

Painel de gestão de obras em Laravel 11 + Filament v3 (real). Projetos com cronograma/progresso, tarefas e despesas por obra (relation managers), equipe e clientes, busca global e widgets.

## Destaques

- Projetos & obras com cronograma e progresso
- Tarefas e despesas por obra (relation managers)
- Equipe e clientes com busca global
- Ações condicionais (iniciar/concluir obra)
- Widgets: obras por status, custo total, gráfico

## Telas em destaque

- Dashboard: KPIs e widgets
- CRUD: Forms, tabelas, filtros
- Detalhes: Infolist + relation managers

## Stack

- Laravel 11
- PHP 8.4
- Filament v3
- Livewire
- Alpine.js
- Tailwind CSS 4
- Vite

## Requisitos

- PHP 8.2 ou mais novo, com Composer
- Node.js 20 ou mais novo, com npm
- MySQL/MariaDB, ou SQLite para rodar rápido localmente

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

O `.env.example` aponta para MySQL. Crie o banco e preencha as variáveis `DB_*` antes do migrate, ou troque para SQLite com `DB_CONNECTION=sqlite` removendo as outras linhas `DB_*` (o arquivo `database/database.sqlite` já vem no repositório).

Durante o desenvolvimento, use `npm run dev` no lugar de `npm run build` para ter hot reload dos assets.

Conta de demonstração:

- `admin@example.com` / `password`

## Estrutura do projeto

```
app/
├── Filament/  Auth, Pages, Resources, Widgets
├── Http/  Controllers
├── Models/
├── Providers/  Filament
resources/  css/, js/, views/
routes/  console.php, web.php
```

## Outras tecnologias

Este template também existe em outras 4 tecnologias. Todas são gratuitas:

- React 19: https://github.com/danilo62x/construction-admin-react
- Vue 3: https://github.com/danilo62x/construction-admin-vue3
- Angular 19: https://github.com/danilo62x/construction-admin-angular
- HTML estático: https://github.com/danilo62x/construction-admin-html

Mais templates gratuitos (painéis admin, sistemas por segmento e apps Flutter): https://github.com/danilo62x?tab=repositories

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
