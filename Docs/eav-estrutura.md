# EAV no ArtsaShop

O **EAV (Entity-Attribute-Value)** é o modelo que permite um produto ter atributos dinâmicos
(voltagem, cor, tamanho, material...) sem alterar a estrutura da tabela principal de produtos.

A estrutura se divide em duas partes:

- **Definição**: grupos de atributos, atributos e as opções de cada atributo por grupo.
- **Valores**: os dados de cada produto.

Todos os grupos/atributos do sistema ficam no módulo `Modules/Eav`, com os models e
repositories em `app/Models` e `lib/Idea/Framework/src/Repository/Eav`.

## Diagrama

```
eav_attributes_set (Grupo de Atributos)
      │  attribute_set_id
      ├──────────────► eav_attributes_category ──► catalog_category_entity (Categoria)
      │
      ├──────────────► eav_entity_attribute (atributo configurado no grupo)
      │                       │  entity_attribute_id
      │                       ├──────► eav_entity_attribute_options (opções do atributo no grupo)
      │                       │
      │                       └──────► eav_attributes (definição global do atributo)
      │
      └──────────────► catalog_product_attributes (valores por produto)
                              └──► catalog_product (Produto)
```

## Tabelas

### 1. `eav_attributes_set` — Grupos de Atributos

| Coluna | Tipo | Descrição |
|---|---|---|
| `attribute_set_id` | int PK | ID do grupo |
| `attribute_set_key` | varchar(45) | **Identificador único** do grupo |
| `attribute_set_name` | varchar(255) | Nome do grupo (pode ser um caminho: `Brinquedos > Ar Livre > Camas Elásticas`) |
| `stemming_words` | text null | Palavras-chave para categorização automática de produtos (microserviço futuro) |
| `product_qty` | int default 0 | Total de produtos cadastrados no grupo |
| `product_qty_stock` | int default 0 | Total de produtos em estoque |
| `product_qty_disable` | int default 0 | Total de produtos desabilitados |
| `product_qty_excluded` | int default 0 | Total de produtos excluídos do site |
| `is_default` | tinyint(1) default 0 | Marca o grupo como padrão para novos produtos |
| `is_category` | tinyint(1) default 0 | Gera automaticamente a árvore de categorias a partir do nome |
| `status` | tinyint(1) default 0 | Grupo ativo/inativo |
| `created_at` / `updated_at` | timestamp | |

**Sobre `product_qty_excluded`**: um produto **não deve ser excluído fisicamente** do banco.
Em integrações com Marketplaces (Casas Bahia, Americanas, Magalu...) o produto precisa continuar
existindo mesmo fora do site. Por isso o produto tem `is_excluded` e este contador acompanha
os excluídos do grupo.

**Sobre `is_category`**: quando ligado, o `attribute_set_name` gera a árvore de categorias.
Exemplo: o grupo `Brinquedos e Hobbies > Ar Livre e Playground > Camas Elásticas` cria:

```
Brinquedos e Hobbies
  └── Ar Livre e Playground
        └── Camas Elásticas
```

Este comportamento ainda será validado se permanece no sistema.

### 2. `eav_attributes` — Definição dos Atributos

Guarda a definição global do atributo, **não os valores**.

| Coluna | Tipo | Descrição |
|---|---|---|
| `attribute_id` | int PK | ID do atributo |
| `attribute_code` | varchar(255) | Código único (ex.: `main_color`, `voltage`) |
| `attribute_label` | varchar(255) | Nome exibido (ex.: `Cor Principal`) |
| `slug_key` | varchar(255) null | Slug do label |
| `note` | text null | Observação de uso interno |
| `is_system` | tinyint(1) default 0 | Atributo de sistema: pertence a **todos** os grupos |
| `is_global` | tinyint(1) default 1 | |
| `is_filterable` | tinyint(1) default 1 | Usado nos filtros do site |
| `created_at` / `updated_at` | timestamp | |

### 3. `eav_entity_attribute` — Atributo configurado no Grupo

É aqui que o atributo ganha configuração **por grupo**: um mesmo atributo pode estar em
vários grupos com comportamentos diferentes. Também guarda o tipo do campo.

| Coluna | Tipo | Descrição |
|---|---|---|
| `entity_attribute_id` | int PK | ID da configuração |
| `attribute_set_id` | int | Grupo |
| `attribute_id` | int | Atributo |
| `frontend_input` | varchar(255) null | Tipo do campo: `text`, `textarea`, `boolean`, `select`, `select-options` |
| `sort_order` | smallint default 0 | Ordem no formulário |
| `is_visible` | tinyint(1) default 0 | Visível no site |
| `is_searchable` | tinyint(1) default 0 | Usado na busca |
| `is_required` | tinyint(1) | Obrigatório no cadastro |
| `default_value` | longtext null | Valor padrão |
| `values` | longtext null | Espelho das opções — **não é a fonte de verdade** |
| `created_at` / `updated_at` | timestamp | |

**Exemplo da variação por grupo** (`main_color`):

- No grupo *Eletrodomésticos*: Vermelho, Azul, Amarelo
- No grupo *Decoração*: Cúrcuma Verde com Lilás, Amarelo Ouro, Azul Céu

O atributo é o mesmo (`attribute_id`), mas as opções são diferentes em cada grupo.

### 4. `eav_entity_attribute_options` — Fonte de verdade das opções

| Coluna | Tipo | Descrição |
|---|---|---|
| `eav_attribute_option_id` | int PK | ID da opção |
| `attribute_set_id` | int | Grupo |
| `attribute_id` | int | Atributo |
| `entity_attribute_id` | int | Configuração do atributo no grupo |
| `option_name` | varchar(255) | Nome exibido (ex.: `Vermelho`) |
| `option_value` | varchar(45) | Valor interno usado no produto |
| `sort_order` | smallint | Ordem |
| `is_default` | tinyint(1) default 0 | Opção padrão |

Os valores possíveis de um atributo `select`/`select-options` **vivem aqui**. A coluna
`eav_entity_attribute.values` apenas replica os nomes e não deve ser usada como referência.

### 5. `catalog_product_attributes` — Valores por Produto

| Coluna | Tipo | Descrição |
|---|---|---|
| `relacional_id` | int PK | |
| `attribute_set_id` | int | Grupo do produto |
| `attribute_id` | int | Atributo |
| `product_id` | int | Produto |
| `attribute_code` | varchar(255) | Código do atributo |
| `value` | varchar(255) null | Valor. Para selects, referencia `option_value` |
| `serialized_value` | varchar(255) null | Valor serializado (múltiplos valores) |

### 6. `eav_attributes_category` — Grupo ↔ Categoria

| Coluna | Tipo | Descrição |
|---|---|---|
| `eav_attribute_set_id` | int PK/FK | Grupo de atributos |
| `eav_category_products_id` | int PK/FK | Categoria (`catalog_category_entity.entity_id`) |

Liga um grupo de atributos às categorias do sistema. É a partir dela que o sistema resolve
a categoria "final" de um produto (usada em URL Rewrite, breadcrumbs e menu). As FKs são
`ON DELETE CASCADE` nos dois lados.

## Regras importantes

1. **Produto depende do grupo de atributos.** Sem o grupo não se sabe quais atributos o
   produto possui (voltagem, tamanho...). Por isso a exclusão de um grupo implica a exclusão
   dos produtos dele.
2. **Produtos não devem ser apagados fisicamente do banco** por causa das integrações com
   marketplaces: usar `is_excluded` / `product_qty_excluded`.
3. **Opções de select**: fonte de verdade é `eav_entity_attribute_options`; `values` é apenas espelho.
4. **Mesmo atributo, grupos diferentes**: configuração (`eav_entity_attribute`) e opções são por grupo.

## Models e Repositories

| Model | Tabela | Repository |
|---|---|---|
| `EavAttributesSet` | `eav_attributes_set` | `EavAttributeSetRepository` |
| `EavAttribute` | `eav_attributes` | `EavAttributesRepository` |
| `EavEntityAttribute` | `eav_entity_attribute` | `EavEntityAttributeRepository` |
| `EavEntityAttributeOption` | `eav_entity_attribute_options` | `EavEntityAttributeOptionRepository` |
| `EavAttributesCategory` | `eav_attributes_category` | `EavAttributesCategoryRepository` |
| `CatalogProductAttribute` | `catalog_product_attributes` | `CatalogProductAttributeRepository` |
