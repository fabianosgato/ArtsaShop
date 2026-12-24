Executado mais um passo da divisão, com validação.

## Nesta rodada
- `updateProductBrand` → movido para **`CatalogProductBrandRepository`**.
- `updateImageProduct` → movido para **`CatalogProductMediaRepository`**.
- Wrappers mantidos em `CatalogProductsRepository` (nenhum chamador quebra).
- O script de movimentação valida dependências `self::` antes de alterar (aborta se encontrar algo inseguro) e mantém a assinatura original dos wrappers.

Durante a execução detectei e corrigi um wrapper apontando para a classe errada; após a correção, `php -l` e a suíte completa passaram.

## Validação
Suíte completa: **310 testes, 304 passando + 6 skipped, 0 falhas** (`"result":"passed"`).

## Decisão arquitetural
- Validações entre repositórios devem usar os repositórios responsáveis, não consultas diretas ao model (ex.: `CatalogProductAttributeRepository::updateAttributesBatch()` usa `CatalogProductsRepository` e `EavAttributeSetRepository`). Regra registrada em `Docs/refatoracao-repositorios.md` e detalhada em `Docs/repositorios-catalog-padrao.md`.

## Estado atual da divisão do Catalog
| Grupo | Estado |
|---|---|
| Consulta (16 métodos) → `CatalogProductReadRepository` | ✅ |
| Mídia (`updateImageProduct`) → `CatalogProductMediaRepository` | ✅ |
| Marca (`updateProductBrand`) → `CatalogProductBrandRepository` | ✅ |
| Tags (`syncTags` e auxiliares) → `CatalogProductTagRepository` | ✅ (`syncTags` delegado pelo wrapper; `syncProductTags` permanece no wrapper) |
| Atributos (`updateAttributes`, `updateAttributesBatch`, getters) → `CatalogProductAttributeRepository` | ✅ |
| Escrita (`updateAttributeSetProduct`, `updateAttributeSet`, `updateProduct`) → `CatalogProductsWriteRepository` | ✅ (wrappers mantidos) |
| Exclusão (`deleteProduct`, `deleteByAttributeSet`) → `CatalogProductsWriteRepository` | ✅ (wrappers mantidos) |
| Acessos cross-domain (item 8) → repositórios donos | ✅ |
| Remover wrappers | ⏳ |

O padrão adotado nessa divisão está documentado em `Docs/repositorios-catalog-padrao.md`.

## Métodos removidos
- `CatalogProductsRepository::isExist()`: removido do wrapper e ausente em `CatalogProductReadRepository`; nenhum chamador interno restante (revalidado nas classes e referências do projeto).

## Item 8 — acessos diretos a models de outros domínios

- `CatalogProductsRepository` (wrapper) delega `deleteProduct()` e
  `deleteByAttributeSet()` para `CatalogProductsWriteRepository`, que usa os
  repositórios de mídia, lojas, tags, fila, categorias, preços, atributos, SEO e
  URL Rewrite.
- `CatalogProductBrandRepository` passou a usar `CatalogProductReadRepository`
  (`countByBrandId`), `CatalogProductsWriteRepository` (`updateProductBrand`),
  `SysUrlRewriteRepository` e `SeoPageRepository`.
- `CatalogProductStatusRepository::deleteStatus()` usa
  `CatalogProductReadRepository::countByStatusId()`.
- `CatalogProductMediaRepository` delega `updateImageProduct()` para
  `CatalogProductsWriteRepository` e deixou de declarar o tipo `CatalogProduct`.
- `CatalogProductAttributeRepository::updateAttributesBatch()` usa os
  repositórios de EAV (`EavAttributesRepository`, `EavEntityAttributeRepository`,
  `EavEntityAttributeOptionRepository`, `EavAttributeSetRepository`).
- `CatalogCategoryRepository` delega relações de categoria-produto, atributos
  EAV, SEO e URL Rewrite aos repositórios donos em `getMenuCategories()` e
  `deleteCategory()`.
- `CatalogProductCategoryRepository::saveOrUpdate()` aceita ID do produto (ou
  objeto, por compatibilidade) sem depender do model `CatalogProduct`.
- `EavAttributeSetRepository::updateAllProducts()` usa
  `CatalogProductReadRepository::getProductsByAttributeSetId()`.
- `EavAttributesCategoryRepository::deleteCategoryByAttributeSet()` delega para
  `CatalogCategoryRepository`.
- `CmsPageRepository::deletePage()` usa `SysUrlRewriteRepository` e
  `SeoPageRepository`.
- `SearchRepository` delega a query de produtos e o filtro de categorias para
  `CatalogProductReadRepository` e `CatalogCategoryRepository`.
- `EavAttributeSetService::deleteAttributeSet()` passou a usar
  `SeoPageRepository::deleteByObject()` e `SysUrlRewriteRepository::deleteByTarget()`.

## Validação (item 8)
- `php -l` nos arquivos PHP alterados: sem erros.
- Busca por acessos diretos a models de outros domínios nos repositórios do
  Catalog/EAV: sem ocorrências.
- Suíte completa: **310 testes, 304 passando + 6 skipped, 1 risky, 0 falhas/erros, 835 assertions**.
