# Refatoração dos Repositórios

> **Status:** em andamento — Catalog parcialmente dividido; demais módulos planejados
> **Escopo:** `lib/Idea/Framework/src/Repository/` e chamadores em `app/` e `Modules/`
> **Padrão atual do Catalog:** `Docs/repositorios-catalog-padrao.md`

## Objetivo

Reduzir a concentração de responsabilidades nos repositórios e trocar as chamadas
estáticas por uma API mais legível e testável (facade por repositório), sem quebrar
os módulos que já consomem essas classes.

## Cenário encontrado (antes da divisão)

- 63 repositórios no core, originalmente todos estáticos (`Repository::metodo(...)`).
- Contrato base em `Idea\Framework\Contracts\RepositoryInterface`
  (`all`, `create`, `firstOrCreate`, `find`, `update`, `delete`, `loadModel`).
- Alguns repositórios muito grandes, com várias responsabilidades:

| Repositório | Linhas |
|---|---|
| `Catalog/CatalogProductsRepository` | ~414 (wrapper) |
| `Catalog/Category/CatalogCategoryRepository` | ~611 |
| `Catalog/Product/CatalogProductReadRepository` | ~591 |
| `Sales/SalesOrderRepository` | ~523 |
| `Catalog/Attribute/CatalogProductAttributeRepository` | ~432 |
| `Eav/EavAttributeSetRepository` | ~355 |

## Problemas

1. **Muitas responsabilidades por classe**: consultas, regras de negócio, montagem de
   joins, escrita e integração externa no mesmo arquivo.
2. **Chamadas estáticas**: dificultam testes (sem mock de métodos estáticos),
   escondem dependências e não permitem substituir a implementação.
3. **Acoplamento**: controllers, services e jobs dependem direto da classe concreta.
4. **Contrato amplo**: o `RepositoryInterface` mistura leitura, escrita e acesso ao model.

## Arquitetura proposta

1. **Quebra por responsabilidade** (exemplo):

```
CatalogProductsRepository                    # wrapper de compatibilidade
├── Product/CatalogProductReadRepository     # consultas/listagens/joins
├── Product/CatalogProductsWriteRepository   # escrita de produto
├── Prices/CatalogProductPricesRepository    # preços
├── Media/CatalogProductMediaRepository      # imagens/mídia
├── Status/CatalogProductStatusRepository    # status
├── Brand/CatalogProductBrandRepository      # marcas
├── Category/CatalogCategoryRepository       # categorias
├── Attribute/CatalogProductAttributeRepository # atributos do produto
├── Tags/CatalogProductTagRepository         # tags
├── Store/CatalogProductStoreRepository      # lojas
└── Queue/CatalogProductQueueRepository      # fila de processamento
```

```
SalesOrderRepository
├── SalesOrderQueryRepository
├── SalesOrderItemRepository
├── SalesOrderAddressRepository
└── SalesOrderStatusRepository
```

2. **Facade por repositório**:

```php
namespace Idea\Framework\Facades;

use Illuminate\Support\Facades\Facade;

class CatalogProduct extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository::class;
    }
}
```

Uso: `CatalogProduct::getProductById($id)`.

3. **Alternativa complementar (menos classes)**: *real-time facades* do Laravel,
   encaminhando para o repositório registrado no container:

```php
use Facades\Idea\Framework\Repository\Catalog\Product\CatalogProductReadRepository;

CatalogProductReadRepository::getProductById($id);
```

4. **Container**: registrar os repositórios como singletons no
   `IdeaFrameworkServiceProvider`, mantendo os métodos estáticos durante a transição.

## Regra arquitetural: acesso a dados exclusivamente via repositórios

Cada repositório é dono do seu model/tabela e deve ser o único ponto de acesso aos
dados daquele domínio. Services, controllers, jobs, componentes e **outros
repositórios** não devem consultar models do Eloquent diretamente.

- Exemplo prático: `CatalogProductAttributeRepository::updateAttributesBatch()`
  valida o produto com `CatalogProductsRepository` e o attribute set com
  `EavAttributeSetRepository`, em vez de usar `CatalogProduct::find()` ou
  `EavAttributesSet::find()` diretamente.
- Isso preserva a responsabilidade de cada repositório, centraliza regras e
  consultas e permite evoluir a implementação (joins, escopos, cache, testes)
  sem espalhar dependência do model.
- Se o método disponível no repositório não atender à validação (por exemplo,
  uma consulta com joins que não deve ser usada para checar existência), crie
  ou ajuste um método adequado no **próprio repositório** (ex.: `exists`/`find`)
  em vez de voltar a consultar o model diretamente.
- Essa regra vale também para validações de existência: não reverter para
  `Model::find()`/`Model::query()` dentro de outro repositório.
- No Catalog/EAV, os acessos cross-domain foram migrados para os repositórios
  donos (exclusões de produto, marca, categoria, status e attribute set; SEO;
  URL Rewrite; busca e validações entre domínios). O detalhamento está em
  `Docs/repositorios-catalog-padrao.md`.

## Migração em etapas (por módulo)

1. **Base**: criar facades e registrar no container; os métodos estáticos continuam
   funcionando (facade apenas encaminha).
2. **Piloto**: refatorar um domínio pequeno (ex.: `Brand` ou `Cms`) e validar a suíte.
3. **Domínio grande**: quebrar `CatalogProductsRepository` e migrar Catalog.
4. **Sales**: quebrar `SalesOrderRepository` e migrar o checkout/Sales.
5. **Demais**: repetir por módulo, mantendo a suíte verde entre cada etapa.
6. **Limpeza final**: remover métodos estáticos, ajustar o `RepositoryInterface`
   (separar em contratos de leitura/escrita) e a documentação.

## Riscos e cuidados

- Chamadas estáticas espalhadas em controllers, services, jobs, Livewire, Filament e migrations de dados.
- Testes dependentes de estado do banco (a facade mockável ajuda a reduzir isso).
- Cada etapa deve rodar a suíte completa antes de seguir.
- Não alterar comportamento durante a migração: apenas mover código e trocar a forma de chamada.

## Critérios de conclusão

- Nenhum repositório acima de ~300 linhas.
- Nenhuma chamada estática de repositório nos módulos.
- Testes de unidade dos repositórios (sem depender do banco quando possível).
- `RepositoryInterface` dividido por responsabilidade (leitura/escrita).
