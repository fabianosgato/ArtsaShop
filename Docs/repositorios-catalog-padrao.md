# Padrão dos Repositórios do Catalog

> **Escopo:** `lib/Idea/Framework/src/Repository/Catalog/`
> **Documentos relacionados:** `Docs/refatoracao-repositorios.md` e `Docs/tasks/catalog-split.md`
> **Status:** padrão em adoção durante a divisão do Catalog

## Objetivo

Documentar como os repositórios do Catalog estão organizados após a divisão do
antigo `CatalogProductsRepository`, quais são as responsabilidades de cada
repositório e as regras para criar ou alterar métodos sem reintroduzir
acoplamento entre domínios.

## Estrutura de diretórios

```
lib/Idea/Framework/src/Repository/Catalog/
├── CatalogProductsRepository.php                 # wrapper de compatibilidade
├── Attribute/
│   └── CatalogProductAttributeRepository.php     # atributos EAV do produto
├── Brand/
│   └── CatalogProductBrandRepository.php         # marcas
├── Category/
│   ├── CatalogCategoryRepository.php             # categorias
│   ├── CatalogCategoryProductRepository.php      # relação categoria-produto
│   └── CatalogProductCategoryRepository.php      # relação produto-categoria
├── Concerns/
│   └── CatalogProductTrait.php                   # colunas padrão de produto
├── Media/
│   └── CatalogProductMediaRepository.php         # imagens/mídia
├── Prices/
│   └── CatalogProductPricesRepository.php        # preços e faixa de preço
├── Product/
│   ├── CatalogProductReadRepository.php          # consultas/listagens/joins
│   └── CatalogProductsWriteRepository.php        # escrita de produto
├── Queue/
│   └── CatalogProductQueueRepository.php         # fila de processamento
├── Status/
│   └── CatalogProductStatusRepository.php        # status
├── Store/
│   └── CatalogProductStoreRepository.php         # lojas
└── Tags/
    └── CatalogProductTagRepository.php           # tags
```

### Responsabilidades

| Repositório | Responsabilidade |
|---|---|
| `CatalogProductsRepository` | Wrapper de compatibilidade; delega consultas, escritas e exclusões aos repositórios especializados e mantém apenas compatibilidade legada. Não deve ganhar regras novas. |
| `CatalogProductReadRepository` | Consultas, paginação, buscas, joins e filtros de produto. |
| `CatalogProductsWriteRepository` | Escrita e exclusão de produto, vínculo com attribute set, marca e imagem principal. |
| `CatalogProductAttributeRepository` | Leitura/gravação dos atributos EAV do produto. |
| `CatalogProductBrandRepository` | Consulta, manutenção e vínculo de marcas com produtos. |
| `CatalogCategoryRepository` | Categorias, árvore, menus, URL e relação com produtos. |
| `CatalogCategoryProductRepository` | Acesso ao model da relação categoria-produto. |
| `CatalogProductCategoryRepository` | Inserção/atualização da relação produto-categoria. |
| `CatalogProductMediaRepository` | Imagens e mídia do produto. |
| `CatalogProductPricesRepository` | Preços do produto e faixa de preço. |
| `CatalogProductQueueRepository` | Fila de processamento de produtos. |
| `CatalogProductStatusRepository` | Status de produto. |
| `CatalogProductStoreRepository` | Relação produto-loja (multi-store). |
| `CatalogProductTagRepository` | Tags do produto e relação produto-tag. |
| `CatalogProductTrait` | Listas de colunas reutilizadas nas consultas de produto. |

## Estrutura de um repositório

Todos os repositórios do Catalog estendem
`Idea\Framework\Repository\AbstractRepository` e declaram o model que
representam em `protected static $model`.

```php
<?php
declare(strict_types=1);

namespace Idea\Framework\Repository\Catalog\Brand;

use App\Models\CatalogProductBrand;
use Idea\Framework\Repository\AbstractRepository;

class CatalogProductBrandRepository extends AbstractRepository
{
    protected static $model = CatalogProductBrand::class;

    public static function getBrand(int $brandId): ?CatalogProductBrand
    {
        return self::find($brandId);
    }
}
```

O `AbstractRepository` fornece operações comuns (`all`, `create`,
`firstOrCreate`, `find`, `update`, `updateOrCreate`, `delete`, `loadModel` e
`getData`). O repositório deve usar esses recursos e o próprio model como base
das consultas do seu domínio.

### Convenções

- Nome da classe: `Catalog<Product/Domain><Responsibility>Repository`, na
  subpasta do domínio (`Product`, `Category`, `Brand`, `Media`, `Prices`,
  `Queue`, `Status`, `Store`, `Tags`, `Attribute`).
- Declarar `$model` e evitar duplicar consultas básicas já oferecidas por
  `AbstractRepository`.
- Usar `self::loadModel()` ou `self::getData()` como ponto de partida das
  queries, em vez de instanciar models por caminho completo.
- Tipar parâmetros e retornos; quando um método pode não encontrar registro,
  declarar retorno nullable (`?Model`) e deixar o chamador tratar o `null`.
- Não mover regras de negócio para o wrapper de compatibilidade.
- Ao extrair um grupo de métodos, preservar assinatura e retorno para manter a
  suíte verde e, quando houver chamadores antigos, manter o wrapper delegando.

### Métodos estáticos e de instância (estado atual)

- A maioria dos repositórios especializados ainda expõe métodos públicos
  `static`, seguindo o padrão legado do projeto.
- `CatalogProductsWriteRepository` foi extraído com métodos de instância
  (`updateAttributeSetProduct`, `updateAttributeSet` e `updateProduct`).
- O wrapper `CatalogProductsRepository` mantém a API antiga com métodos
  `static`, delegando para os repositórios especializados via `app(...)`.
- Em código novo, prefira receber o repositório por injeção de dependência no
  controller/service em vez de chamar a classe diretamente. O método pode ser
  estático no repositório e ainda ser chamado pela instância injetada.

## Wrapper de compatibilidade

O `CatalogProductsRepository` continua sendo o ponto de entrada legado para
produtos. Cada método dele apenas delega para o repositório responsável:

```php
public static function getProductById($productId): ?CatalogProduct
{
    return app(CatalogProductReadRepository::class)->getProductById($productId);
}

public static function updateImageProduct($productId, $images): void
{
    app(CatalogProductMediaRepository::class)->updateImageProduct($productId, $images);
}
```

Regras do wrapper:

- Manter apenas compatibilidade para chamadores antigos. Hoje o wrapper ainda
  concentra `syncProductTags` (que usa a relação de tags) e delega os demais
  métodos, incluindo `deleteProduct` e `deleteByAttributeSet`, para
  `CatalogProductsWriteRepository`.
- Não adicionar lógica de domínio nova; novos métodos devem ir para o
  repositório especializado.
- Os wrappers só podem ser removidos quando todos os chamadores forem migrados
  para os repositórios especializados.
- Alteração de contrato já efetivada: `CatalogProductsRepository::isExist()` foi
  removido do wrapper e também não existe mais em
  `CatalogProductReadRepository`. Não há chamadores internos no projeto; para
  validar a existência de um produto, use `getBaseProduct($sku)` ou
  `getProductBySku($sku)` e verifique o retorno, ou crie um método explícito no
  repositório de leitura se necessário.
- `CatalogCategoryRepository::getCategoriesSearch()` mantém a assinatura
  `(int $level = 0, int $parentId = 0)`.

## Acesso a dados e validações entre repositórios

Cada repositório é dono do seu model/tabela. Services, controllers, jobs,
componentes e outros repositórios não devem consultar models de outro domínio
diretamente.

- Para validar se um produto existe dentro de outro repositório, use um método
  do repositório responsável, por exemplo
  `CatalogProductsRepository::getProductById()` (ou chamada via instância).
- Para validar um attribute set, use
  `EavAttributeSetRepository::getAttributeSet()`.
- Se o método necessário não existir, crie um método claro no repositório dono
  do dado (ex.: `exists`, `find`) em vez de usar `Model::query()` ou
  `Model::find()` de outro domínio.

Exemplo adotado em `CatalogProductAttributeRepository::updateAttributesBatch()`:

```php
$product = app(CatalogProductsRepository::class)->getProductById($productId);
if (!$product) {
    Log::warning('updateAttributesBatch: Product not found', ['product_id' => $productId]);
    return;
}

$attributeSet = app(EavAttributeSetRepository::class)->getAttributeSet($attributeSetId);
if (!$attributeSet) {
    Log::warning('updateAttributesBatch: Attribute set not found', ['attribute_set_id' => $attributeSetId]);
    return;
}
```

Os repositórios do Catalog/EAV não consultam mais models de outros domínios
diretamente. As operações cross-domain foram delegadas aos repositórios donos:

- `CatalogProductsWriteRepository::deleteProduct()` e `deleteByAttributeSet()`
  orquestram a exclusão de produto e delegam cada dado relacionado aos
  repositórios responsáveis (mídia, lojas, tags, fila, categorias, preços,
  atributos, SEO e URL Rewrite).
- `CatalogProductBrandRepository` valida produtos com
  `CatalogProductReadRepository::countByBrandId()`, remove SEO/URL Rewrite pelos
  repositórios donos e delega `updateProductBrand()` para
  `CatalogProductsWriteRepository`.
- `CatalogProductStatusRepository::deleteStatus()` usa
  `CatalogProductReadRepository::countByStatusId()`.
- `CatalogProductMediaRepository::updateImageProduct()` delega a escrita para
  `CatalogProductsWriteRepository`; `getProductImagesData()` recebe um objeto
  genérico, sem depender do model `CatalogProduct`.
- `CatalogProductAttributeRepository::updateAttributesBatch()` usa
  `EavAttributesRepository`, `EavEntityAttributeRepository` e
  `EavEntityAttributeOptionRepository` para atributos, configurações e opções.
- `CatalogCategoryRepository` usa `CatalogCategoryProductRepository` em
  `getMenuCategories()`, repositórios de EAV/URL Rewrite/SEO em
  `deleteCategory()` e expõe `getCategoryIdsIncludingChildren()` para a busca.
- `CatalogProductCategoryRepository::saveOrUpdate()` aceita o ID do produto (ou
  um objeto, por compatibilidade) sem consultar o model `CatalogProduct`.
- `EavAttributeSetRepository::updateAllProducts()` busca os produtos com
  `CatalogProductReadRepository::getProductsByAttributeSetId()`.
- `EavAttributesCategoryRepository::deleteCategoryByAttributeSet()` delega a
  exclusão para `CatalogCategoryRepository`.
- `CmsPageRepository::deletePage()` remove URL Rewrite e SEO via
  `SysUrlRewriteRepository` e `SeoPageRepository`.
- `SearchRepository` delega a query de produtos para
  `CatalogProductReadRepository::getSearchProducts()` e a resolução de
  categorias para `CatalogCategoryRepository::getCategoryIdsIncludingChildren()`.

Ao alterar trechos legados em outros módulos, a direção é a mesma: migrar para o
repositório dono do model em vez de ampliar o acesso direto.

## Uso nos controllers e services

Injetar o repositório no construtor e usar `$this->repositorio->método(...)`:

```php
use Idea\Framework\Repository\Catalog\Brand\CatalogProductBrandRepository;
use Idea\Framework\Repository\Catalog\CatalogProductsRepository;

public function __construct(
    protected CatalogProductBrandRepository $catalogProductBrandRepository,
    protected CatalogProductsRepository $catalogProductsRepository
) {}

public function index(string $brandId)
{
    $brand = $this->catalogProductBrandRepository->getBrand(intval($brandId));

    $products = $this->catalogProductsRepository->getProductsByBrandsPagination(
        brandId: $brand->brand_id,
        perPage: 16
    );
}
```

Chamadas estáticas em código legado continuam funcionando quando o método é
`static`, mas não devem ser introduzidas em fluxos novos quando o repositório
pode ser injetado.

## Checklist para novos métodos/repositórios

1. Identificar o domínio e o model dono do dado.
2. Se for domínio novo, criar a subpasta e a classe estendendo
   `AbstractRepository` com `protected static $model`.
3. Mover a lógica para o repositório responsável, mantendo assinatura e retorno
   sempre que possível.
4. Se houver chamadores antigos, manter o método no wrapper delegando com
   `app(RepositorioEspecializado::class)`.
5. Remover consultas diretas a models de outros domínios e usar o repositório
   dono do dado.
6. Atualizar chamadores para injeção de dependência quando aplicável.
7. Validar com `php -l` nos arquivos alterados e rodar `php artisan test`.
