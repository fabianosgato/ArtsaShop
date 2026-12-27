# Correções da Auditoria — Catálogo/EAV, Payments e Reports

**Versão:** 1.8.5-2  
**Base:** commit `c081fbe` (Refatoração dos repositórios do Catalog/EAV)  
**Autorização:** Usuário autorizou explicitamente ("Sim, pode corrigir")  
**Status:** Implementado e validado — sem novo commit automático

---

## Objetivo

Corrigir os achados apontados na auditoria:

1. Os 2 métodos EAV inexistentes (`getPaginationAttributeSets` e `getSystemAttributes`)
2. Os 3 imports de repositórios inexistentes em Payments/Reports
3. As lacunas de testes
4. O ajuste multi-store (escopo `store` em consultas de grupo de atributos)

Preservar assinaturas públicas, compatibilidade e comportamento onde possível. Validar com `php -l` e `php artisan test`.

---

## Alterações Aplicadas

### 1. Método EAV inexistente — `AttributeSetController::index`

**Arquivo:** `Modules/Eav/app/Http/Controllers/Api/AttributeSetController.php`

**Problema:** A linha 43 chamava `EavAttributeSetRepository::getPaginationAttributeSets($perPage)`, método que não existe. O método existente é `getAttributeSets(int $perPage = 20): LengthAwarePaginator`.

**Correção:**
```php
// Antes
$resultData = EavAttributeSetRepository::getPaginationAttributeSets($perPage);

// Depois
$resultData = EavAttributeSetRepository::getAttributeSets($perPage);
```

**Rota impactada:** `GET /api/v1/attribute-sets` (nome `api.v1.attributes-set.index` em `Modules/Eav/routes/api.php`).

---

### 2. Novo método `EavAttributesRepository::getSystemAttributes()`

**Arquivo:** `lib/Idea/Framework/src/Repository/Eav/EavAttributesRepository.php`

**Problema:** `Modules/Eav/app/Livewire/Form/EavAttributeSetForm.php:147` chamava `EavAttributesRepository::getSystemAttributes()`, método inexistente. O form espera itens com campos de `eav_attributes` + `eav_entity_attribute` e usa acesso misto `$attribute['campo']` / `$attribute->campo`.

**Correção:** Implementado o método usando `getData()` (que já faz o join necessário com `eav_entity_attribute`), filtrando `eav_attributes.is_system = true` e deduplicando por `attribute_id` via `unique('attribute_id')->values()`.

```php
public static function getSystemAttributes(): \Illuminate\Database\Eloquent\Collection
{
    return self::getData()
        ->where('eav_attributes.is_system', true)
        ->get()
        ->unique('attribute_id')
        ->values();
}
```

**Uso:** Fluxo de criação de attribute set pelo `EavAttributeSetForm::saveData()` — novos grupos herdam os atributos padrão do sistema.

---

### 3. Código morto removido — `PagarmeRecipient.php`

**Arquivo:** `Modules/Payments/app/Gateways/Pagarme/PagarmeRecipient.php` → **DELETADO**

**Justificativa:**
- Classe sem uso: `grep PagarmeRecipient` encontra apenas a própria classe.
- Importa `App\Models\ClinicPaymentAccount`, `App\Models\ClinicsEntity` e `Idea\Framework\Repository\Clinics\ClinicPaymentAccountRepository` — nenhum desses models/repositórios/migrações existe no projeto.
- Morta desde o commit inicial `d554713` (histórico confirma: apenas a própria classe a referencia).

**Decisão:** Remoção do arquivo morto, conforme a diretriz para falhas legadas sem domínio/base correspondente.

---

### 4. Relatórios quebrados — `ReportsController` + rotas + grid

**Arquivos alterados:**

#### a) `Modules/Reports/app/Http/Controllers/ReportsController.php`
- Removido import `Idea\Framework\Repository\Reports\ReportOrderRepository` (inexistente).
- `orderReportView($id)`: substituído `ReportOrderRepository::getData(orderId: ...)` por consulta ao domínio Sales:
  ```php
  'historics' => SalesOrderHistoryRespository::getData()
      ->where('order_id', $order->order_id)
      ->orderBy('created_at', 'asc')
      ->get()->toArray()
  ```
  Base: `SalesOrderHistory` (model existente, tabela `sales_order_history`) + `SalesOrderHistoryRespository` (repositório existente).
- Adicionado `orderReportShow($id)` como alias de `orderReportView()`, corrigindo a rota `reports.orders-show` que referenciava método inexistente.
- Removido método `incorrectWeight()` e seu import.

#### b) `Modules/Reports/routes/wsdadm.php`
- Removida rota `/incorrect-weight` → `ReportsController@incorrectWeight` (nome `reports.incorrect-weight`).
- Mantida rota `/orders-show/{id}` → `orderReportShow` (agora existente).

#### c) `Modules/Reports/app/Livewire/Grids/ReportIncorrectWeightGrid.php` → **DELETADO**

**Justificativa:** Usava `ReportIncorrectWeightRepository::getData()` e referenciava colunas da tabela `report_incorrect_weights` (mean_weight_default, deviation_weight_default, etc.) que não existem — nem migração, nem model, nem repositório. Código obsoleto sem domínio/tabela correspondente.

---

### 5. Ajuste multi-store — escopo `store`

**Arquivos alterados:**

#### a) `lib/Idea/Framework/src/Repository/Catalog/Product/CatalogProductReadRepository.php`
**Método:** `getProductsByAttributeSetId(int $attributeSetId): array`

**Problema:** A consulta aplicava o global scope `store` do model `CatalogProduct`, que filtra produtos apenas pela loja corrente (`currentStore`). Ao listar/excluir produtos de um grupo de atributos a partir de outra loja, produtos de outras lojas não eram encontrados.

**Correção:** Adicionado `->withoutGlobalScope('store')`:
```php
public static function getProductsByAttributeSetId(int $attributeSetId): array
{
    return self::loadModel()::query()
        ->withoutGlobalScope('store')
        ->where('attribute_set_id', '=', $attributeSetId)
        ->get()
        ->toArray();
}
```

#### b) `lib/Idea/Framework/src/Repository/Catalog/Product/CatalogProductsWriteRepository.php`
**Método:** `deleteByAttributeSet(int $eavAttributeSetId): void`

**Problema:** Mesmo problema acima — ao excluir produtos de um grupo de atributos a partir de outra loja, o produto ficava órfão (não encontrado pelo escopo de loja).

**Correção:** Adicionado `->withoutGlobalScope('store')` na consulta que lista os produtos do grupo. A exclusão final de cada produto já usava `withoutGlobalScope('store')` via `deleteProduct()`.

---

**### 6. Novos Testes (6 arquivos, 20 testes, 51 assertions)

| Arquivo | Testes | Cobertura |
|---------|--------|-----------|
| `tests/Feature/Eav/EavAttributesRepositoryGetSystemAttributesTest.php` | 3 | `getSystemAttributes()`: filtra `is_system`, deduplica por `attribute_id`, retorna vazio |
| `tests/Feature/Eav/EavAttributeSetFormLivewireTest.php` | 2 | Criação e atualização de attribute set pelo form Livewire; herança de atributos do sistema |
| `tests/Feature/Eav/EavAttributeSetMultiStoreTest.php` | 2 | `getProductsByAttributeSetId` e `deleteByAttributeSet` ignoram escopo de loja atual |
| `tests/Feature/Catalog/CatalogProductAttributeBatchTest.php` | 5 | `updateAttributesBatch()`: cria, atualiza, ignora produto/set desconhecidos, array vazio |
| `tests/Feature/Catalog/CatalogProductMediaStorePricesRepositoryTest.php` | 4 | CRUD de mídia, loja do produto, `getPriceRange()` com/sem categoria |
| `tests/Feature/Catalog/CatalogSearchTest.php` | 4 | `SearchRepository::searchProductsPagination`, rotas `catalogsearch.result` e `catalogsearch.suggestions` |**

---

## Validação

### `php -l` (sintaxe)
Todos os arquivos alterados passaram sem erros:
- `Modules/Eav/app/Http/Controllers/Api/AttributeSetController.php`
- `lib/Idea/Framework/src/Repository/Eav/EavAttributesRepository.php`
- `Modules/Reports/app/Http/Controllers/ReportsController.php`
- `lib/Idea/Framework/src/Repository/Catalog/Product/CatalogProductReadRepository.php`
- `lib/Idea/Framework/src/Repository/Catalog/Product/CatalogProductsWriteRepository.php`
- Todos os 6 novos arquivos de teste

### `php artisan test` (suíte completa)
```
tests: 330
passed: 324
skipped: 6
risky: 1
failures: 0
errors: 0
assertions: 886
```

**Comparação com baseline (commit c081fbe):**
- Antes: 310 testes, 304 passed, 6 skipped, 1 risky, 0 falhas, 835 assertions
- Depois: 330 testes, 324 passed, 6 skipped, 1 risky, 0 falhas, 886 assertions
- **+20 testes, +51 assertions, 0 regressões**

---

## Padrão Preservado

Cada repositório acessa diretamente apenas o próprio model; operações de outro domínio são delegadas ao repositório responsável:
- `ReportsController` agora usa `SalesOrderHistoryRespository` (domínio Sales) para o histórico de pedidos, em vez do inexistente `ReportOrderRepository` (domínio Reports).
- `CatalogProductAttributeRepository::updateAttributesBatch()` valida produto via `CatalogProductsRepository` e attribute set via `EavAttributeSetRepository` (sem consultas diretas a modelos de outros domínios).
- `EavAttributeSetRepository::updateAllProducts()` continua usando `CatalogProductReadRepository::getProductsByAttributeSetId()`.

---

## Arquivos no Working Tree

**Modificados:**
- `Modules/Eav/app/Http/Controllers/Api/AttributeSetController.php`
- `lib/Idea/Framework/src/Repository/Eav/EavAttributesRepository.php`
- `Modules/Reports/app/Http/Controllers/ReportsController.php`
- `lib/Idea/Framework/src/Repository/Catalog/Product/CatalogProductReadRepository.php`
- `lib/Idea/Framework/src/Repository/Catalog/Product/CatalogProductsWriteRepository.php`
- `Modules/Reports/routes/wsdadm.php`

**Removidos:**
- `Modules/Payments/app/Gateways/Pagarme/PagarmeRecipient.php`
- `Modules/Reports/app/Livewire/Grids/ReportIncorrectWeightGrid.php`

**Novos (testes):**
- `tests/Feature/Eav/EavAttributesRepositoryGetSystemAttributesTest.php`
- `tests/Feature/Eav/EavAttributeSetFormLivewireTest.php`
- `tests/Feature/Eav/EavAttributeSetMultiStoreTest.php`
- `tests/Feature/Catalog/CatalogProductAttributeBatchTest.php`
- `tests/Feature/Catalog/CatalogProductMediaStorePricesRepositoryTest.php`
- `tests/Feature/Catalog/CatalogSearchTest.php`

---

**Nota:** Nenhum commit foi criado automaticamente, conforme instrução. Revisar o working tree e criar commit quando desejado.
