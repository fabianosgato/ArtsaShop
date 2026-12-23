# Refatoração dos Repositórios

> **Status:** planejado para uma versão futura
> **Escopo:** `lib/Idea/Framework/src/Repository/` e chamadores em `app/` e `Modules/`

## Objetivo

Reduzir a concentração de responsabilidades nos repositórios e trocar as chamadas
estáticas por uma API mais legível e testável (facade por repositório), sem quebrar
os módulos que já consomem essas classes.

## Cenário atual

- 63 repositórios no core, todos estáticos (`Repository::metodo(...)`).
- Contrato base em `Idea\Framework\Contracts\RepositoryInterface`
  (`all`, `create`, `firstOrCreate`, `find`, `update`, `delete`, `loadModel`).
- Alguns repositórios muito grandes, com várias responsabilidades:

| Repositório | Linhas |
|---|---|
| `Catalog/CatalogProductsRepository` | ~917 |
| `Catalog/CatalogCategoryRepository` | ~608 |
| `Sales/SalesOrderRepository` | ~523 |
| `SearchRepository` | ~443 |
| `Catalog/CatalogProductAttributeRepository` | ~428 |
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
CatalogProductsRepository
├── CatalogProductQueryRepository      # consultas/listagens/joins
├── CatalogProductPriceRepository      # preços
├── CatalogProductMediaRepository      # imagens/mídia
├── CatalogProductStockRepository      # estoque/status
└── CatalogProductRelationRepository   # categorias, tags, lojas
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
        return \Idea\Framework\Repository\Catalog\CatalogProductQueryRepository::class;
    }
}
```

Uso: `CatalogProduct::getProductById($id)`.

3. **Alternativa complementar (menos classes)**: *real-time facades* do Laravel,
   encaminhando para o repositório registrado no container:

```php
use Facades\Idea\Framework\Repository\Catalog\CatalogProductQueryRepository;

CatalogProductQueryRepository::getProductById($id);
```

4. **Container**: registrar os repositórios como singletons no
   `IdeaFrameworkServiceProvider`, mantendo os métodos estáticos durante a transição.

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
