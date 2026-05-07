# API de Debitos Veiculares (Laravel)

API para consulta e simulacao de pagamento de debitos veiculares com fallback entre provedores externos, normalizacao de payload e regras de negocio separadas por camadas.

## Stack

- PHP 8.2+
- Laravel 11
- brick/math para precisao decimal e arredondamento HALF_UP
- PHPUnit

## Como rodar

1. Instale dependencias:

```bash
composer install
```

2. Suba a API local:

```bash
php artisan serve
```

3. Execute testes:

```bash
composer test
```

## Endpoint

- `POST /api/veiculos/debitos`
- Body:

```json
{
  "placa": "ABC1234"
}
```

## Documentacao da API

Com o servidor rodando em `http://127.0.0.1:8000`:

- Scalar: `http://127.0.0.1:8000/scalar.html`
- OpenAPI JSON: `http://127.0.0.1:8000/docs/openapi.json`
- Demo: `https://dok-hometest.azurewebsites.net/scalar.html`

## Arquitetura e padroes

Foi aplicada uma separacao inspirada em Ports & Adapters (Hexagonal):

- Integracao (adapters):
  - `ProviderAAdapter` (JSON)
  - `ProviderBAdapter` (XML, incluindo `debts` vazio via `<debts/>`)
- Dominio:
  - tipos de debito, excecoes de dominio
- Aplicacao:
  - `DebtSimulationService` (orquestracao + fallback)
  - `InterestCalculator` (juros simples)
  - `PaymentSimulator` (PIX e cartao com Price)

Padroes usados:

- Strategy: provedores externos implementam a porta `ExternalDebtProvider`.
- Adapter: conversao de JSON/XML para modelo canonico.
- Fallback chain: tentativa sequencial na ordem configurada (`config/debt.php`).

## Regras implementadas

- Data de referencia fixa UTC: `2024-05-10T00:00:00Z`.
- Juros simples:
  - IPVA: `0.33%` ao dia com teto de `20%` sobre o valor original (teto aplicado ao juros).
  - MULTA: `1%` ao dia sem teto.
- Arredondamento monetario HALF_UP com 2 casas.
- Valores monetarios retornados como string decimal.
- Pagamentos:
  - PIX com 5% de desconto por opcao (TOTAL e cada parcial).
  - Cartao: 1x, 6x e 12x.
  - 6x/12x usando PMT Price a `2.5%` a.m.
- Pagamento parcial por tipo: `SOMENTE_<TIPO>`.

## Tratamento de erro

- `400 {"error":"invalid_plate"}` para placa invalida.
- `400 {"error":"unknown_fields"}` para JSON com campos nao permitidos.
- `413 {"error":"payload_too_large"}` para body acima de 1 MiB.
- `422 {"error":"unknown_debt_type","type":"<TIPO>"}` para tipo desconhecido.
- `503 {"error":"all_providers_unavailable"}` quando todos os provedores falham.

## Simulacao de falha/fallback

Configuracao em `config/debt.php`:

- `debt.provider_a.fail = true|false`
- `debt.provider_b.fail = true|false`
- ordem de tentativa: `debt.provider_order`

Resiliencia implementada:

- Retry com backoff exponencial por provedor:
  - `debt.resilience.retry.max_attempts`
  - `debt.resilience.retry.base_delay_ms`
  - `debt.resilience.retry.max_delay_ms`
  - `debt.resilience.retry.backoff_multiplier`
- Circuit breaker por provedor:
  - `debt.resilience.circuit_breaker.enabled`
  - `debt.resilience.circuit_breaker.failure_threshold`
  - `debt.resilience.circuit_breaker.cooldown_seconds`

Quando o circuito esta aberto, o provedor e pulado e o fluxo segue para o proximo da ordem configurada.

## Logs estruturados e LGPD

No fallback, falhas de provedor sao logadas com:

- nome do provedor
- motivo da falha
- placa mascarada (`ABC****`)

## Casos de borda cobertos por testes

- zero debitos (lista vazia / `<debts/>`)
- fallback com falha parcial
- indisponibilidade total de provedores
- tipo desconhecido
- debito nao vencido
- placa invalida
- JSON com campos desconhecidos

## Estrategia para dados divergentes entre provedores

Neste projeto, a estrategia atual e explicita e configuravel em `debt.divergence.strategy`.

- Estrategia implementada: `lowest_total`
- Comportamento: consulta todos os provedores disponiveis (respeitando retry/circuit breaker) e seleciona o payload com menor soma de `valor` original dos debitos.
- Em caso de empate, mantem o primeiro da lista de providers configurada em `debt.provider_order`.

Observabilidade:

- Ao resolver divergencia, gera log estruturado `provider_divergence_resolved` com estrategia aplicada, provider escolhido e total selecionado.

## Trade-offs

- Conciliar por menor valor protege o pagador em cenarios divergentes, mas pode divergir da fonte oficialmente mais confiavel em alguns contextos regulatorios.
- Retry/backoff e circuit breaker foram implementados no servico de aplicacao com chaves de cache por provedor.

## Divergencias do enunciado

- Quando ha tipo desconhecido, a resposta retorna `error` e tambem `type` para facilitar diagnostico.
- No caso de zero debitos, a API retorna opcao TOTAL com `0.00` e nao gera opcoes parciais.

## Melhorias futuras

- Cache curto por placa para reduzir carga em provedores.
- Suportar outras estrategias de divergencia (ex.: `highest_total`, `provider_priority`) por configuracao.
- Deploy automatizado Github Actions
