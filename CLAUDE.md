<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

# Sobre o projeto

SaaS de ERP + CRM para lojas de veículos, com foco em seminovos. Reúne estoque, clientes, vendas e financeiro em um só lugar e será vendido para várias lojas (multi-tenant).

- **Usuários:** dono, gerente, vendedor e financeiro da loja.
- **Cliente piloto previsto:** Elite Automóveis (Londrina/PR).
- **Principal concorrente:** Revenda Mais (revendamais.com.br).
- **Maior barreira de venda:** o lojista resiste a abandonar o sistema antigo. Priorize telas simples, cadastro rápido e importação de dados.

## Stack

- PHP com Laravel
- Inertia.js + Vue

Itens marcados com **[proposta]** ainda não foram confirmados. Pergunte antes de implementar algo que dependa deles.

## Estado atual do repositório

Verificado em 16/12/2026. Atualize quando mudar.

- Laravel 13 (PHP `^8.3`), Vite 8, Tailwind CSS 4, PHPUnit 12 e Laravel Pint.
- Inertia 3 e Vue 3 com JavaScript. Páginas em `resources/js/Pages`.
- Componentes: PrimeVue 4 e PrimeIcons 7 (MIT). Não atualize para PrimeVue 5 nem PrimeIcons 8: a licença passou a ser comercial.
- Ambiente local com SQLite e fila `database`. Os testes usam SQLite em memória.

## Comandos

| Comando | Uso |
| --- | --- |
| `composer setup` | Instala dependências, cria o `.env`, roda migrations e gera o build |
| `composer dev` | Ambiente de desenvolvimento |
| `composer test` | Testes |
| `vendor/bin/pint` | Formatação do código PHP |
| `npm run build` | Build do frontend |

## Regras que não podem ser quebradas

1. **Isolamento entre tenants.** Todo dado de negócio pertence a um tenant. Uma loja nunca pode ver dados de outra, nem em telas, buscas, relatórios, arquivos, filas ou exportações.
2. **Dinheiro nunca em `float`.** Use inteiro em centavos ou `decimal`.
3. **Cada veículo é único.** Não modele como produto com quantidade.
4. **Permissão validada no backend.** Esconder o botão no Vue não basta.
5. **NF-e via API de terceiros.** Não implemente a emissão do zero.

## Arquitetura [proposta]

- Banco único com `tenant_id`, filtrado por global scope em um trait comum, com policies e testes que tentam acessar dados de outro tenant.
- O tenant é a empresa, não a loja: `empresa (tenant) > lojas > usuários e veículos`. Um veículo pode ser transferido entre lojas da mesma empresa.
- Tenant identificado por subdomínio.
- Log de auditoria em mudanças de preço, status e venda. Soft deletes nas entidades principais.
- Pacotes: `spatie/laravel-permission` (com teams), `spatie/laravel-activitylog`, `spatie/laravel-medialibrary`.
- Filas com Redis + Horizon para imagens, mensagens, portais e notas fiscais.
- Fotos em S3 ou Cloudflare R2, fora da VPS.
- Assinatura do SaaS por boleto e Pix, via Asaas ou Pagar.me.

## Modelo de domínio [proposta]

- **Veículo:** placa, chassi, Renavam, marca, modelo, versão, ano de fabricação e modelo, km, opcionais, fotos e status (em preparação, disponível, reservado, vendido, devolvido).
- **Custo do veículo:** compra, funilaria, mecânica, higienização, documentação. `margem real = preço de venda - soma dos custos`.
- **Pessoa:** cadastro único para lead, cliente e fornecedor. Quem vende um carro para a loja também é uma pessoa.
- **Negociação:** liga pessoa, veículo de interesse, vendedor e etapa do funil. Uma pessoa pode ter várias.
- **Atividade:** ligação, WhatsApp, visita ou test drive, sempre ligada a uma negociação.
- **Venda:** fecha a negociação e combina várias formas de pagamento: entrada, financiamento e veículo na troca.

**Fluxo da troca:** ao fechar a venda, o carro recebido entra automaticamente no estoque, com custo inicial igual ao valor de avaliação. Venda, baixa do veículo vendido e entrada do carro da troca devem ocorrer na mesma transação de banco.

## Módulos

### Base SaaS

Empresas, lojas, usuários, papéis e permissões, onboarding, planos e assinatura.

### ERP

- **Estoque:** cadastro, fotos, status, custos, margem, tempo em pátio e alerta de carro parado.
- **Avaliação de troca:** valor de avaliação com consulta à FIPE.
- **Vendas:** proposta, venda, contrato de compra e venda e recibo em PDF.
- **Comissões** de vendedores.
- **Financeiro:** contas a pagar e receber, fluxo de caixa, conciliação.
- **Documentação:** transferência, débitos, multas, laudo cautelar.
- **Fiscal:** NF-e de entrada e saída (Focus NFe, NFE.io ou PlugNotas, a definir).
- **Relatórios:** DRE, faturamento, despesas, comissões, giro de estoque.

### CRM

- **Leads** de site, WhatsApp, portais, Instagram e visita à loja, sempre com a origem registrada.
- **Funil kanban:** novo, atendimento, test drive, proposta, financiamento em análise, fechado, perdido (com motivo obrigatório).
- **Agenda:** tarefas, follow-up e alerta de lead parado.
- **Histórico do cliente:** carros vistos, propostas, compras e trocas.
- **Pós-venda:** aniversário da compra e oferta de recompra ou troca.

### Integrações futuras

FIPE, site público da loja gerado pelo estoque, WhatsApp Cloud API, portais (Webmotors, OLX, iCarros, Mercado Livre), assinatura eletrônica, RENAVE, exportação contábil.

## Ordem de construção [proposta]

1. Base SaaS
2. Estoque
3. CRM
4. Vendas, troca, contrato e comissões
5. Financeiro
6. Integrações e fiscal

O MVP cobre a base mínima, estoque com custo e margem, leads e funil, e registro da venda com comissão. Não antecipe funcionalidades de fases seguintes sem pedido.

## Interface e marca

- Visual estiloso, paleta azul e fontes grossas nos títulos.
- Fontes: Unbounded (títulos), Onest (textos e telas).

| Cor | Hex | Uso |
| --- | --- | --- |
| Azul principal | `#1546FF` | Marca e botões |
| Noite | `#0B1F4D` | Textos e fundos escuros |
| Farol | `#DCE6FF` | Painéis e destaques leves |
| Gelo | `#F4F7FF` | Fundo do sistema |
| Terra | `#C8431A` | Só alertas e detalhes |

## Convenções

- Rotas que entregam páginas ficam em `routes/web.php`; ações ficam em `routes/api.php`, com o prefixo `/api` e sessão. Os endereços das rotas são em inglês; os textos da interface, em português.
- Interface, mensagens e documentos em português do Brasil.
- Formatos brasileiros: `R$ 45.900,00`, `16/12/2026`, fuso `America/Sao_Paulo`.
- Nunca use travessão em textos gerados.

## A definir

Banco de dados de produção, TypeScript ou JavaScript no Vue, ferramenta de testes (o repositório traz PHPUnit), idioma dos nomes no código e hospedagem. Não presuma: verifique no repositório ou pergunte, e atualize este arquivo quando houver decisão.
