# Idea Framework

Biblioteca interna do ArtsaShop com o **core compartilhado** entre a loja (frontend),
o painel administrativo (WsdAdmin) e as APIs.

É consumido pelo projeto via *path repository* do Composer
(`lib/Idea/Framework` → `idea/framework`), sem publicação no Packagist.

```
lib/Idea/
├── Framework/          # Core em PHP (src/, config/, resources/)
│   └── composer.json   # Pacote idea/framework (PSR-4 Idea\Framework\)
└── runtimes/           # Runtimes de containers (ex.: 8.3)
```

> Este pacote é **exclusivo do ArtsaShop** e não é reaproveitado em outros projetos.

## O que a lib faz

O `Framework` concentra tudo o que é transversal ao e-commerce:

| Área | Namespace (`Idea\Framework\...`) | O que é |
|---|---|---|
| Repositórios | `Repository` | Base (`AbstractRepository` + `RepositoryInterface`) e 60+ repositórios por domínio: Catalog, Sales, System, EAV, CMS, Customer, Seo, Reviews, Search, Brand, Logs |
| Serviços | `Services` | `AbstractService`, `ServiceCache` (cache por tags com TTL), `SiteMapService`, `IndexerService`, `SeoPageService`, `IdentifyStoreByHostService` e serviços de auth |
| SEO | `Seo` | `SeoManager`, tags (title, description, canonical, robots, OpenGraph, Twitter...), schemas JSON-LD, collections, data/DTOs, factories, traits (`HasSeoResponse`) e análise (`SeoAnalyzerService`) |
| Admin (WsdAdmin) | `Admin` | `AdminController`, `Grid` (Filament Table), `FormComponent` (Filament Form), `MenuBuilderComponent`, `NavigationManager`, `Permissions` |
| Mídia | `Media` | Download, processamento de imagens (Intervention), storage e validação |
| Views | `View` | Componentes de formulário do admin, formulário de produto, breadcrumbs |
| Contratos | `Contracts` | `RepositoryInterface`, `ServiceInterface`, `SeoAware`, contratos de Auth e SEO |
| HTTP | `Http\Middleware` | Middlewares do core (ex.: `SeoRedirectMiddleware`) |
| Concerns | `Concerns` | `ResultApiResponse` (envelope padrão das APIs), validadores, e-mail, busca |
| Infra | `Providers`, `Jobs`, `Apis`, `Exceptions` | Provider do pacote, jobs (ex.: `UpdateAttributeSetProductJob`), `Api` e `Handler` de exceções |
| Helpers | `helpers.php`, `Utils.php`, `IdeaDebug.php` | Funções globais (`getConfigData`, `seo`, `formatPrice`, `getCmsBlock`...), utilitários (CPF/CNPJ, peso cubado, SKU) e debug sem parar a execução |

## Registros principais (models)

Os models ficam em `app/Models` do projeto e são acessados pelos repositórios do core:
`CatalogProduct`, `CatalogCategoryEntity`, `CatalogProductBrand`, `EavAttribute*`,
`SalesOrder*`, `CustomerEntity`, `CmsPage/Block/Banner/Faq`, `SeoPage/MetaTag/...`,
`SysModule/Menu/Group/User/Store`, `Review*`.

## Cache e configuração

- Configuração central em `config/idea.php`:
  - `cache.types`: tags e TTL (ex.: `catalog_products`, `catalog_category`, `seo-meta`, `homepage`, `banners` eterno...)
  - `images.images_sizes`: tamanhos gerados para imagens de produto
- `ServiceCache` valida tags e usa `Cache::tags()` apenas quando o driver suporta tags
  (`redis`, `memcached`, `array`, `dynamodb`); em outros drivers usa cache simples.

## Convenções

- Repositórios extends `AbstractRepository` e declaram `protected static $model`.
- Serviços extends `AbstractService` (recebe `ServiceCache`).
- `$fillable` dos models define o que pode ser persistido; `AbstractRepository::update()`
  respeita o `$fillable` (mass assignment protection).
- `create()` = insert real; `firstOrCreate()` = upsert explícito.
- Rotas por módulo: `web.php` (frontend), `api.php` (API) e `wsdadm.php` (admin).

## Testes

Os testes do core rodam pela suíte da raiz (`tests/Feature/Idea/**`,
`tests/Unit/**`). Veja a decisão registrada em `Docs/idea-framework-core.md`.

## Requisitos

- PHP `^8.2` (o app usa 8.3)
- Laravel 11, 12 ou 13 (`illuminate/contracts` e `illuminate/support`)
- `ext-simplexml`
