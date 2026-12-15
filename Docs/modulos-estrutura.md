# Módulos do ArtsaShop

O projeto utiliza **`nwidart/laravel-modules`** para arquitetura modular. Cada módulo é independente com seus próprios controllers, models, services, repositories, views, routes, migrations, providers e testes.

---

## Lista de Módulos

| Módulo | Alias | Status | Descrição |
|--------|-------|--------|-----------|
| **Eav** | `eav` | Ativo | Entity-Attribute-Value — Atributos dinâmicos para produtos |
| **System** | `system` | Ativo | Configurações globais do sistema |
| **Brands** | `brands` | Ativo | Cadastro de Marcas de produtos |
| **Catalog** | `catalog` | Ativo | Produtos, categorias, atributos, mídia, estoque, preços |
| **CatalogSearch** | `catalogsearch` | Ativo | Busca no site (frontend) |
| **Checkout** | `checkout` | Ativo | Fluxo de compra (carrinho, cliente, endereço, pagamento, pedido) |
| **Cms** | `cms` | Ativo | Páginas institucionais (Quem Somos, Política de Privacidade, etc.) |
| **Customers** | `customers` | Ativo | Gestão de clientes |
| **Payments** | `payments` | Ativo | Gateways de pagamento (Strategy Pattern) — PIX, Cartão, Boleto |
| **Reports** | `reports` | **Parcial** | Relatórios (implementado: pedidos, logs, preços, pesos) |
| **Review** | `review` | **Parcial** | Reviews de Produtos e Marcas (API only) |
| **Sales** | `sales` | Ativo | Pedidos, orçamentos (quotes), emails, eventos |
| **SalesRules** | `salesrules` | Ativo | Promoções, regras de desconto |
| **Site** | `site` | **Parcial** | Controle da Home page (CRUD básico) |

---

## Rotas por Módulo

### **Catalog** (`Modules/Catalog/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/catalog/categories` | `CategoriesController@index` | `wsdadm.categories` | Lista categorias |
| GET | `/wsdadm/catalog/products` | `ProductController@index` | `wsdadm.catalog.products` | Lista produtos |
| POST | `/wsdadm/catalog/products/reorder-images` | `ProductController@reorderImages` | `wsdadm.catalog.products.reorderImages` | Reordena imagens |
| GET | `/wsdadm/catalog/products/insert` | `ProductController@insert` | `wsdadm.catalog.products.insert` | Novo produto |
| GET | `/wsdadm/catalog/products/show/{id}` | `ProductController@show` | `wsdadm.catalog.products.show` | Ver produto |
| GET | `/wsdadm/catalog/products/edit/{id}` | `ProductController@edit` | `wsdadm.catalog.products.edit` | Editar produto |

#### API (`/api/v1/catalog`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `CatalogProductController@index` | `api.v1.catalog.product.index` | Lista produtos |
| POST | `/` | `CatalogProductController@store` | `api.v1.catalog.product.store` | Criar produto |
| PUT | `/` | `CatalogProductController@update` | `api.v1.catalog.product.update` | Atualizar produto |
| PUT | `/update-images` | `CatalogProductController@updateImages` | `api.v1.catalog.product.updateImages` | Atualizar imagens |
| GET | `/product` | `CatalogProductController@show` | `api.v1.catalog.product.product` | Ver produto |

---

### **Eav** (`Modules/Eav/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/eav/attributeset` | `AttributeSetController@index` | `wsdadm.eav.attributeset` | Lista attribute sets |
| GET | `/wsdadm/eav/attributeset/ajax` | `AttributeSetController@ajax` | `wsdadm.eav.attributeset.ajax` | AJAX attribute sets |
| GET | `/wsdadm/eav/attributeset/insert` | `AttributeSetController@insert` | `wsdadm.eav.attributeset.insert` | Novo attribute set |
| GET | `/wsdadm/eav/attributeset/edit/{id}` | `AttributeSetController@edit` | `wsdadm.eav.attributeset.edit` | Editar attribute set |
| GET | `/wsdadm/eav/attributeset/delete/{id}` | `AttributeSetController@delete` | `wsdadm.eav.attributeset.delete` | Excluir attribute set |
| GET | `/wsdadm/eav/attributeset/attributes/{id}` | `AttributeSetController@attributes` | `wsdadm.eav.attributeset.attributes` | Atributos do set |
| POST | `/wsdadm/eav/attributeset/save` | `AttributeSetController@save` | `wsdadm.eav.attributeset.save` | Salvar attribute set |
| GET | `/wsdadm/eav/attributes/{attributeSetId}` | `EavAttributesController@index` | `wsdadm.eav.attribute` | Lista atributos |
| GET | `/wsdadm/eav/attributes/insert/{attributeSetId}` | `EavAttributesController@insert` | `wsdadm.eav.attribute.insert` | Novo atributo |
| GET | `/wsdadm/eav/attributes/edit/{attributeSetId}/{id}` | `EavAttributesController@edit` | `wsdadm.eav.attribute.edit` | Editar atributo |
| GET | `/wsdadm/eav/attributes/delete/{attributeSetId}/{id}` | `EavAttributesController@delete` | `wsdadm.eav.attribute.delete` | Excluir atributo |

#### API (`/api/v1/attribute-sets`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `AttributeSetController@index` | `api.v1.attributes-set.index` | Lista |
| POST | `/` | `AttributeSetController@store` | `api.v1.attributes-set.store` | Criar |
| PUT | `/` | `AttributeSetController@update` | `api.v1.attributes-set.update` | Atualizar |
| GET | `/{id}` | `AttributeSetController@show` | `api.v1.attribute-set.show` | Ver |

---

### **Brands** (`Modules/Brands/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/brands` | `BrandsController@index` | `wsdadm.brands` | Lista marcas |
| GET | `/wsdadm/brands/insert` | `BrandsController@insert` | `wsdadm.brands.insert` | Nova marca |
| GET | `/wsdadm/brands/edit/{id}` | `BrandsController@edit` | `wsdadm.brands.edit` | Editar marca |

#### API (`/api/v1/brands`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `CatalogBrandController@index` | `api.v1.catalog.brand.index` | Lista marcas |
| POST | `/` | `CatalogBrandController@store` | `api.v1.catalog.brand.store` | Criar marca |
| PUT | `/{key}` | `CatalogBrandController@update` | `api.v1.catalog.brand.update` | Atualizar marca |
| DELETE | `/` | `CatalogBrandController@destroy` | `api.v1.catalog.brand.delete` | Excluir marca |

---

### **Cms** (`Modules/Cms/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/cms/page` | `PagesController@index` | `wsdadm.cms.pages` | Lista páginas |
| GET | `/wsdadm/cms/page/edit/{id}` | `PagesController@edit` | `wsdadm.cms.pages.edit` | Editar página |
| GET | `/wsdadm/cms/page/insert` | `PagesController@insert` | `wsdadm.cms.pages.insert` | Nova página |
| GET | `/wsdadm/cms/blocks` | `BlocksController@index` | `wsdadm.cms.blocks` | Lista blocos |
| GET | `/wsdadm/cms/blocks/edit/{id}` | `BlocksController@edit` | `wsdadm.cms.blocks.edit` | Editar bloco |
| GET | `/wsdadm/cms/blocks/insert` | `BlocksController@insert` | `wsdadm.cms.blocks.insert` | Novo bloco |
| GET | `/wsdadm/cms/banners` | `BannersController@index` | `wsdadm.cms.banners` | Lista banners |
| GET | `/wsdadm/cms/banners/edit/{id}` | `BannersController@edit` | `wsdadm.cms.banners.edit` | Editar banner |
| GET | `/wsdadm/cms/banners/insert` | `BannersController@insert` | `wsdadm.cms.banners.insert` | Novo banner |
| GET | `/wsdadm/cms/faq` | `FaqController@index` | `wsdadm.cms.faq` | Lista FAQ |
| GET | `/wsdadm/cms/faq/edit/{id}` | `FaqController@edit` | `wsdadm.cms.faq.edit` | Editar FAQ |
| GET | `/wsdadm/cms/faq/insert` | `FaqController@insert` | `wsdadm.cms.faq.insert` | Novo FAQ |

#### API
> Nenhuma rota API implementada (arquivo vazio)

---

### **Checkout** (`Modules/Checkout/routes/`)

#### Web (Frontend)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| POST | `/checkout/cart/addToCart` | `CartController@addToCart` | `checkout.addTo` | Adicionar ao carrinho |
| POST | `/checkout/cart/add-to-cart-ajax` | `CartController@addToCartAjax` | `cart.add.ajax` | Adicionar via AJAX |
| POST | `/checkout/cart/remove` | `CartController@removeItemCart` | `cart.remove` | Remover item |
| POST | `/checkout/cart/remove-ajax` | `CartController@removeItemCartAjax` | `cart.remove.ajax` | Remover via AJAX |
| GET | `/checkout/cart/clearCart` | `CartController@clearCart` | `checkout.clear` | Limpar carrinho |
| GET | `/checkout/cart` | `CartController@cart` | `checkout.cart` | Página do carrinho |
| POST | `/checkout/cart/updatePost` | `CartController@updatePost` | `checkout.cart.updatePost` | Atualizar carrinho |
| GET | `/checkout/cart/top-cart` | `CartController@topCart` | `checkout.cart.top-cart` | Mini carrinho |
| GET | `/checkout/onepage` | `CheckoutController@index` | `checkout.onepage.index` | Início checkout |
| GET | `/checkout/onepage/information` | `CheckoutController@information` | `checkout.onepage.information` | Dados cliente |
| GET | `/checkout/onepage/addresses` | `CheckoutController@addresses` | `checkout.onepage.addresses` | Endereços |
| GET | `/checkout/onepage/payment` | `CheckoutController@payment` | `checkout.onepage.payment` | Pagamento |
| GET | `/checkout/onepage/success/id/{id}` | `CheckoutController@success` | `checkout.onepage.success` | Sucesso |
| GET | `/checkout/onepage/fail` | `CheckoutController@fail` | `checkout.onepage.fail` | Falha |
| POST | `/checkout/onepage/identify` | `CheckoutPostController@identifyPost` | `checkout.onepage.identify.post` | Login POST |
| POST | `/checkout/onepage/informationPost` | `CheckoutPostController@informationPost` | `checkout.onepage.information.post` | Dados POST |
| POST | `/checkout/onepage/addressesPost` | `CheckoutPostController@addressesPost` | `checkout.onepage.addresses.post` | Endereços POST |
| POST | `/checkout/onepage/ajax-discount` | `CheckoutPostController@ajaxDiscount` | `checkout.onepage.ajax-discount` | Aplicar desconto |
| POST | `/checkout/onepage/placeOrder` | `CheckoutPostController@placeOrder` | `checkout.onepage.placeOrder.post` | Finalizar pedido |

#### API
> Nenhuma rota API implementada (arquivo vazio)

---

### **Customers** (`Modules/Customers/routes/`)

#### Web (Frontend)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/customer/acount/login` | `AccountController@login` | `account.login` | Login |
| GET | `/customer/acount/create` | `AccountController@create` | `account.create` | Cadastro |
| POST | `/customer/acount/check-email` | `CustomerController@checkEmail` | `account.checkEmail` | Verificar email |
| GET | `/customer/acount/reset-password/{token}` | `AccountController@resetPassword` | `account.resetPassword` | Reset senha |
| POST | `/customer/acount/reset-password-post` | `CustomerController@resetPasswordPost` | `account.resetPassword.post` | Reset senha POST |
| GET | `/customer/acount/forgotpassword` | `AccountController@forgotpassword` | `account.forgotpassword` | Esqueci senha |
| POST | `/customer/acount/forgotpassword-post` | `CustomerController@forgotpasswordPost` | `account.forgotpassword.post` | Esqueci senha POST |
| POST | `/customer/acount/loginPost` | `CustomerController@loginPost` | `account.loginPost` | Login POST |
| POST | `/customer/acount/createpost` | `CustomerController@createpost` | `account.createpost` | Cadastro POST |
| POST | `/customer/acount/wishlist` | `WishlistController@addWishlist` | `account.wishlist.add` | Adicionar favorito |
| POST | `/customer/acount/wishlist-remove` | `WishlistController@removeWishlist` | `account.wishlist.remove` | Remover favorito |
| GET | `/customer/acount/auth/{provider}` | `SocialAuthController@redirect` | `account.social.redirect` | Social login |
| GET | `/customer/acount/auth/{provider}/callback` | `SocialAuthController@callback` | `account.social.callback` | Social callback |
| GET | `/customer/acount/complete-profile` | `AccountController@completeProfile` | `account.completeProfile` | Completar perfil |
| POST | `/customer/acount/complete-profile-post` | `CustomerController@completeProfilePost` | `account.completeProfile.post` | Completar perfil POST |

#### Web (Frontend - Área do Cliente - `auth.customer`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/customer/acount/index` | `AccountController@index` | `account.index` | Dashboard cliente |
| GET | `/customer/acount/edit` | `AccountController@edit` | `account.edit` | Editar perfil |
| GET | `/customer/acount/address` | `AccountController@address` | `account.address` | Lista endereços |
| GET | `/customer/acount/address-create` | `AccountController@addressCreate` | `account.addressCreate` | Novo endereço |
| GET | `/customer/acount/address-edit/{id}` | `AccountController@addressEdit` | `account.addressedit` | Editar endereço |
| GET | `/customer/acount/orders` | `AccountController@orders` | `account.orders` | Meus pedidos |
| GET | `/customer/acount/wishlist` | `WishlistController@index` | `account.wishlist.index` | Favoritos |
| GET | `/customer/acount/logout` | `CustomerController@logout` | `account.logout` | Logout |
| POST | `/customer/acount/editpost` | `CustomerController@editPost` | `account.editpost` | Editar perfil POST |
| POST | `/customer/acount/address-create-post` | `CustomerController@addressCreatePost` | `account.addressCreate.post` | Novo endereço POST |
| POST | `/customer/acount/address-edit-post` | `CustomerController@addressEditPost` | `account.addressedit.post` | Editar endereço POST |

#### API
> Nenhuma rota API implementada (arquivo vazio)

---

### **Payments** (`Modules/Payments/routes/`)

#### Web
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/payments/pay/test-payment` | `PaymentsController@testPayment` | `payments.test` | Teste pagamento |
| GET | `/payments/pay/{orderId}` | `PaymentsController@pay` | `payments.pay` | Refazer pagamento |
| GET | `/payments/status/{orderId}` | `PaymentsController@validatePayment` | `payments.validatePayment` | Validar pagamento |
| POST | `/payments/redirect` | `PaymentsController@redirect` | `payments.redirect` | Redirect gateway |
| POST | `/payments/callback` | `PaymentsController@callback` | `payments.callback` | Callback gateway |

#### API (`/api/v1/payments`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `PaymentsController@index` | `payments.index` | Lista |
| POST | `/` | `PaymentsController@store` | `payments.store` | Criar |
| GET | `/{id}` | `PaymentsController@show` | `payments.show` | Ver |
| PUT | `/{id}` | `PaymentsController@update` | `payments.update` | Atualizar |
| DELETE | `/{id}` | `PaymentsController@destroy` | `payments.destroy` | Excluir |

---

### **Sales** (`Modules/Sales/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/sales/orders` | `SalesController@index` | `wsdadm.orders` | Lista pedidos |
| GET | `/wsdadm/sales/orders/view/{id}` | `SalesController@view` | `wsdadm.orders.view` | Ver pedido |
| GET | `/wsdadm/sales/orders/show/{id}` | `SalesController@show` | `wsdadm.orders.show` | Mostrar pedido |

#### Web (Frontend - `auth.customer`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/sales/order/index/{id}` | `SalesOrderController@index` | `sales.order.index` | Detalhes pedido cliente |

#### API (`/api/v1/sales/order`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `ApiSalesOrderController@index` | `api.v1.sales.order.index` | Lista pedidos |
| GET | `/details` | `ApiSalesOrderController@details` | `api.v1.sales.order.details` | Detalhes pedido |
| POST | `/update` | `ApiSalesOrderController@update` | `api.v1.sales.order.update` | Atualizar pedido |

#### API (`/api/v1/sales/quote`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `ApiSalesQuoteController@index` | `api.v1.sales.quote.index` | Lista quotes |
| POST | `/update` | `ApiSalesQuoteController@updateQuote` | `api.v1.sales.quote.update` | Atualizar quote |

---

### **SalesRules** (`Modules/SalesRules/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/sales-rules` | `SalesRulesController@index` | `wsdadm.sales-rules` | Lista regras |
| GET | `/wsdadm/sales-rules/insert` | `SalesRulesController@insert` | `wsdadm.sales-rules.insert` | Nova regra |
| GET | `/wsdadm/sales-rules/edit/{id}` | `SalesRulesController@edit` | `wsdadm.sales-rules.edit` | Editar regra |

#### API (`/api/v1/salesrules`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `SalesRulesController@index` | `salesrules.index` | Lista |
| POST | `/` | `SalesRulesController@store` | `salesrules.store` | Criar |
| GET | `/{id}` | `SalesRulesController@show` | `salesrules.show` | Ver |
| PUT | `/{id}` | `SalesRulesController@update` | `salesrules.update` | Atualizar |
| DELETE | `/{id}` | `SalesRulesController@destroy` | `salesrules.destroy` | Excluir |

---

### **CatalogSearch** (`Modules/CatalogSearch/routes/`)

#### Web (Frontend)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/catalogsearch/result` | `CatalogSearchController@result` | `catalogsearch.result` | Resultado busca |
| GET | `/catalogsearch/suggestions` | `CatalogSearchController@suggestions` | `catalogsearch.suggestions` | Sugestões autocomplete |

#### API (`/api/v1/catalogsearch`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `CatalogSearchController@index` | `catalogsearch.index` | Lista |
| POST | `/` | `CatalogSearchController@store` | `catalogsearch.store` | Criar |
| GET | `/{id}` | `CatalogSearchController@show` | `catalogsearch.show` | Ver |
| PUT | `/{id}` | `CatalogSearchController@update` | `catalogsearch.update` | Atualizar |
| DELETE | `/{id}` | `CatalogSearchController@destroy` | `catalogsearch.destroy` | Excluir |

---

### **System** (`Modules/System/routes/`)

#### Web (Admin - `wsdadm`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/wsdadm/sysstore` | `SysStoreController@index` | `wsdadm.sysstore` | Lojas |
| GET | `/wsdadm/sysstore/edit/{id}` | `SysStoreController@edit` | `wsdadm.sysstore.edit` | Editar loja |
| GET | `/wsdadm/sysstore/insert` | `SysStoreController@insert` | `wsdadm.sysstore.insert` | Nova loja |
| GET | `/wsdadm/sysconfig` | `SettingsController@index` | `wsdadm.sysconfig` | Configurações |
| POST | `/wsdadm/sysconfig/save` | `SettingsController@save` | `wsdadm.sysconfig.save` | Salvar config |
| GET | `/wsdadm/sysgroups` | `SysGroupController@index` | `wsdadm.sysgroups` | Grupos |
| GET | `/wsdadm/sysgroups/insert` | `SysGroupController@insert` | `wsdadm.sysgroups.insert` | Novo grupo |
| GET | `/wsdadm/sysgroups/edit/{id}` | `SysGroupController@edit` | `wsdadm.sysgroups.edit` | Editar grupo |
| POST | `/wsdadm/sysgroups/save` | `SysGroupController@save` | `wsdadm.sysgroups.save` | Salvar grupo |
| GET | `/wsdadm/sysusers` | `SysUserController@index` | `wsdadm.sysusers` | Usuários |
| GET | `/wsdadm/sysusers/insert` | `SysUserController@insert` | `wsdadm.sysusers.insert` | Novo usuário |
| GET | `/wsdadm/sysusers/edit/{id}` | `SysUserController@edit` | `wsdadm.sysusers.edit` | Editar usuário |
| POST | `/wsdadm/sysusers/save` | `SysUserController@save` | `wsdadm.sysusers.save` | Salvar usuário |
| GET | `/wsdadm/sysmodules` | `SysModulesController@index` | `wsdadm.sysmodules` | Módulos |
| GET | `/wsdadm/sysmodules/insert` | `SysModulesController@insert` | `wsdadm.sysmodules.insert` | Novo módulo |
| GET | `/wsdadm/sysmodules/edit/{id}` | `SysModulesController@edit` | `wsdadm.sysmodules.edit` | Editar módulo |
| POST | `/wsdadm/sysmodules/save` | `SysModulesController@save` | `wsdadm.sysmodules.save` | Salvar módulo |
| GET | `/wsdadm/sysmenus/{moduleId}` | `SysModuleMenusController@index` | `wsdadm.sysmenu` | Menus |
| GET | `/wsdadm/sysmenus/insert/{moduleId}` | `SysModuleMenusController@insert` | `wsdadm.sysmenu.insert` | Novo menu |
| GET | `/wsdadm/sysmenus/edit/{moduleId}/{id}` | `SysModuleMenusController@edit` | `wsdadm.sysmenu.edit` | Editar menu |
| GET | `/wsdadm/product-status` | `CatalogProductStatusController@index` | `wsdadm.product-status` | Status produto |
| GET | `/wsdadm/product-status/insert` | `CatalogProductStatusController@insert` | `wsdadm.product-status.insert` | Novo status |
| GET | `/wsdadm/product-status/edit/{id}` | `CatalogProductStatusController@edit` | `wsdadm.product-status.edit` | Editar status |
| POST | `/wsdadm/product-status/save` | `CatalogProductStatusController@save` | `wsdadm.product-status.save` | Salvar status |
| GET | `/wsdadm/carriers` | `SysCarrierController@index` | `wsdadm.carriers` | Transportadoras |
| GET | `/wsdadm/carriers/insert` | `SysCarrierController@insert` | `wsdadm.carriers.insert` | Nova transportadora |
| GET | `/wsdadm/carriers/edit/{id}` | `SysCarrierController@edit` | `wsdadm.carriers.edit` | Editar transportadora |
| POST | `/wsdadm/carriers/save` | `SysCarrierController@save` | `wsdadm.carriers.save` | Salvar transportadora |
| GET | `/wsdadm/seo-config` | `SeoConfigController@index` | `wsdadm.seo-config` | SEO Config |
| GET | `/wsdadm/seo-config/edit/{id}` | `SeoConfigController@edit` | `wsdadm.seo-config.edit` | Editar SEO |
| GET | `/wsdadm/seo-config/insert` | `SeoConfigController@insert` | `wsdadm.seo-config.insert` | Novo SEO |

#### API (`/api/v1/stores`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `StoreController@index` | `api.v1.store.index` | Lista lojas |

---

### **Reports** (`Modules/Reports/routes/`)

#### Web (Admin)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/reports/orders` | `ReportsController@orders` | `reports.orders` | Relatório pedidos |
| GET | `/reports/orders-view/{id}` | `ReportsController@orderReportView` | `reports.orders-view` | Ver relatório pedido |
| GET | `/reports/orders-show/{id}` | `ReportsController@orderReportShow` | `reports.orders-show` | Mostrar relatório pedido |
| GET | `/reports/logs` | `ReportsController@logs` | `reports.logs` | Relatório logs |
| GET | `/reports/fob-custom` | `ReportsController@fobCustom` | `reports.fob-custom` | Preços customizados |
| GET | `/reports/incorrect-weight` | `ReportsController@incorrectWeight` | `reports.incorrect-weight` | Pesos incorretos |

#### API (`/api/v1/report/logs`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| PUT | `/` | `LogsController@store` | `api.v1.report.logs.store` | Criar log |

---

### **Review** (`Modules/Review/routes/`)

#### Web
> Nenhuma rota web implementada (arquivo vazio)

#### API (`/api/v1/reviews`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `ReviewController@index` | `review.index` | Lista reviews |
| POST | `/` | `ReviewController@store` | `review.store` | Criar review |
| GET | `/{id}` | `ReviewController@show` | `review.show` | Ver review |
| PUT | `/{id}` | `ReviewController@update` | `review.update` | Atualizar review |
| DELETE | `/{id}` | `ReviewController@destroy` | `review.destroy` | Excluir review |

---

### **Site** (`Modules/Site/routes/`)

#### Web
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/sites` | `SiteController@index` | `site.index` | Lista |
| GET | `/sites/create` | `SiteController@create` | `site.create` | Criar |
| POST | `/sites` | `SiteController@store` | `site.store` | Salvar |
| GET | `/sites/{id}` | `SiteController@show` | `site.show` | Ver |
| GET | `/sites/{id}/edit` | `SiteController@edit` | `site.edit` | Editar |
| PUT | `/sites/{id}` | `SiteController@update` | `site.update` | Atualizar |
| DELETE | `/sites/{id}` | `SiteController@destroy` | `site.destroy` | Excluir |

#### API (`/api/v1/sites`)
| Método | URI | Controller | Name | Descrição |
|--------|-----|------------|------|-----------|
| GET | `/` | `SiteController@index` | `site.index` | Lista |
| POST | `/` | `SiteController@store` | `site.store` | Criar |
| GET | `/{id}` | `SiteController@show` | `site.show` | Ver |
| PUT | `/{id}` | `SiteController@update` | `site.update` | Atualizar |
| DELETE | `/{id}` | `SiteController@destroy` | `site.destroy` | Excluir |

---

## Estrutura Interna por Módulo

### **Eav** (`Modules/Eav/`)
```
app/
├── Enums/           # Enumeradores do EAV
├── Http/            # Controllers, Requests
├── Livewire/        # Componentes Livewire (admin)
├── Providers/       # EavServiceProvider
├── Services/        # EavAttributeSetService, etc.
└── Transformers/    # API Resources/Transformers
```
**Responsabilidade:** Implementação completa de EAV (Entity-Attribute-Value) para atributos dinâmicos de produtos. Permite diferentes tipos de produtos sem alterar a tabela principal.

---

### **System** (`Modules/System/`)
```
app/
├── Http/            # Controllers, Requests
├── Livewire/        # Componentes Livewire (configurações admin)
├── Providers/       # SystemServiceProvider
├── Services/        # Serviços de configuração
└── Transformers/    # Transformers
```
**Responsabilidade:** Configurações globais do sistema (lojas, URLs, SEO, etc.).

---

### **Brands** (`Modules/Brands/`)
```
app/
├── Http/            # Controllers, Requests
├── Livewire/        # Componentes Livewire (CRUD marcas no admin)
├── Providers/       # BrandsServiceProvider
└── Services/        # CatalogProductBrandService
```
**Responsabilidade:** Cadastro e gestão de marcas de produtos.

---

### **Catalog** (`Modules/Catalog/`) — *Maior módulo*
```
app/
├── Concerns/        # Traits/Concerns reutilizáveis
├── Filament/        # Resources, Pages, Widgets do Filament (admin)
├── Http/            # Controllers, Requests
├── Jobs/            # ProcessCatalogProductQueue, etc.
├── Livewire/        # Components (Categories/, Products/)
├── Providers/       # CatalogServiceProvider
├── Services/        # CatalogProductService, CatalogCategoryProductService,
│                    # CatalogProductAttributeService, CatalogProductMediaService,
│                    # CatalogProductQueueService
├── Tasks/           # Tasks assíncronas
├── Transformers/    # API Resources
└── View/            # View composers, components
```
**Responsabilidade:** Catálogo completo — Produtos, Categorias, Atributos EAV, Imagens/Mídia, Estoque, Preços, Pesos, Paginação. Integra com EAV para atributos dinâmicos.

---

### **CatalogSearch** (`Modules/CatalogSearch/`)
```
app/
├── DTO/             # Data Transfer Objects
├── Http/            # Controllers (busca frontend)
├── Providers/       # CatalogSearchServiceProvider
├── Services/        # Serviços de busca (Elasticsearch/Meilisearch/DB)
└── View/            # View components de busca
```
**Responsabilidade:** Busca no frontend da loja (autocomplete, filtros, resultados).

---

### **Checkout** (`Modules/Checkout/`)
```
app/
├── DTO/             # CartItemDTO
├── Http/            # Controllers (checkout flow)
├── Providers/       # CheckoutServiceProvider
├── Services/        # CheckoutCartService, StockService
├── Validators/      # Validações de checkout
└── View/            # View components (carrinho, mini-cart)
```
**Responsabilidade:** Fluxo integrado de compra — Carrinho, Itens, Cliente, Endereço, Métodos de Pagamento, Descontos, Pedido, Processamento. Lógica de negócio em Services.

---

### **Cms** (`Modules/Cms/`)
```
app/
├── Http/            # Controllers (páginas institucionais)
├── Livewire/        # Componentes Livewire (admin)
├── Providers/       # CmsServiceProvider
└── View/            # View components (renderização de páginas)
```
**Responsabilidade:** Páginas estáticas/institucionais — "Quem Somos", "Institucional", "Política de Privacidade", etc.

---

### **Customers** (`Modules/Customers/`)
```
app/
├── Http/            # Controllers (área do cliente, admin)
├── Providers/       # CustomersServiceProvider
└── Services/        # Serviços de cliente
```
**Responsabilidade:** Gestão de clientes — cadastro, endereços, pedidos, wishlist, autenticação frontend.

---

### **Payments** (`Modules/Payments/`) — *Strategy Pattern*
```
app/
├── Concerns/        # Traits compartilhados
├── Contracts/       # Interfaces (PaymentGateway, PaymentMethod)
├── Exceptions/      # Exceções customizadas
├── Facade/          # Facade para acesso fácil
├── Gateways/        # AbstractGateway, IpagGateway, PagarMeGateway, configs
├── Http/            # Controllers (callbacks, redirects)
├── Manager/         # PaymentManager (factory/strategy)
├── Methods/         # AbstractMethod, IpagPixMethod, IpagCreditCardMethod,
│                    # IpagBoletoMethod, PagarMePixMethod, PagarMeCreditCardMethod,
│                    # PagarMeBoletoMethod
└── Providers/       # PaymentsServiceProvider
```
**Responsabilidade:** Integração com gateways (Ipag, PagarMe) usando **Strategy Pattern**. Suporta PIX, Cartão, Boleto. Descontos por método. Fluxos assíncronos. Retorno de gateway isolado da lógica de pedido.

---

### **Reports** (`Modules/Reports/`)
```
app/
├── Http/            # Controllers
├── Livewire/        # Componentes Livewire (dashboards/relatórios)
└── Providers/       # ReportsServiceProvider
```
**Status:** **Parcial** — Relatórios implementados: pedidos, logs, preços customizados, pesos incorretos. Falta dashboards/relatórios gerenciais.

---

### **Review** (`Modules/Review/`)
```
app/
├── Enums/           # Status de review, tipos
├── Http/            # Controllers
├── Providers/       # ReviewServiceProvider
└── Services/        # ReviewService
```
**Status:** **Parcial** — Apenas API implementada. Falta frontend, moderação, emails.

---

### **Sales** (`Modules/Sales/`)
```
app/
├── Concerns/        # Traits
├── Emails/          # Mailable classes (confirmação, status, etc.)
├── Events/          # Eventos (OrderCreated, OrderPaid, etc.)
├── Http/            # Controllers (admin + frontend)
├── Listeners/       # Event Listeners
├── Livewire/        # Componentes (admin: orders, quotes)
├── Providers/       # SalesServiceProvider
├── Services/        # SalesQuoteService, SalesOrderService, etc.
├── Transformers/    # API Resources
└── View/            # View components
```
**Responsabilidade:** Pedidos (Orders), Orçamentos (Quotes), Emails transacionais, Eventos de domínio, Histórico, Status de pagamento/entrega.

---

### **SalesRules** (`Modules/SalesRules/`)
```
app/
├── Http/            # Controllers
├── Livewire/        # Componentes (regras de promoção no admin)
├── Providers/       # SalesRulesServiceProvider
└── Services/        # Promoção/Desconto services
```
**Responsabilidade:** Regras de promoção — cupons, descontos por quantidade, "compre X leve Y", frete grátis, condições por cliente/produto/categoria.

---

### **Site** (`Modules/Site/`)
```
app/
├── Http/            # Controllers (homepage)
└── Providers/       # SiteServiceProvider
```
**Status:** **Parcial** — CRUD básico implementado (web + API). Falta integração com homepage/banners/vitrines.

---

## Padrões Arquiteturais Comuns

| Padrão | Onde Aplicado |
|--------|---------------|
| **Service Layer** | Todos os módulos (`Services/`) — regras de negócio |
| **Repository Pattern** | Via `Idea\Framework\Repository\*` — acesso a dados |
| **DTO** | `Checkout`, `CatalogSearch` — transferência tipada |
| **Strategy Pattern** | `Payments` — Gateways e Métodos intercambiáveis |
| **EAV** | `Eav` + `Catalog` — Atributos dinâmicos |
| **Event/Listener** | `Sales` — OrderCreated, OrderPaid, etc. |
| **Jobs/Queue** | `Catalog` (ProcessCatalogProductQueue), `Checkout` |
| **Filament Resources** | `Catalog`, `Brands`, `Customers`, `Sales`, `SalesRules`, `Cms` — Admin UI |
| **Livewire Components** | Todos — Admin e Frontend reativo |
| **Transformers/API Resources** | `Catalog`, `Sales`, `Eav`, `System` — API responses |

---

## Integração entre Módulos

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   Catalog   │────▶│   Eav       │◀───│  Brands     │
│ (Produtos)  │     │ (Atributos) │     │ (Marcas)    │
└──────┬──────┘     └─────────────┘     └─────────────┘
       │
       ▼
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│  Checkout   │────▶│  Payments   │────▶│   Sales     │
│ (Carrinho,  │     │ (Gateway,   │     │ (Pedidos,   │
│  Checkout)  │     │  Strategy)  │     │  Quotes)    │
└──────┬──────┘     └─────────────┘     └──────┬──────┘
       │                                       │
       ▼                                       ▼
┌─────────────┐                         ┌─────────────┐
│ Customers   │                         │ SalesRules  │
│ (Cliente,   │                         │ (Promoções, │
│  Endereços) │                         │  Descontos) │
└─────────────┘                         └─────────────┘
```

---

## Módulos Base (`lib/Idea/Framework`)

O projeto possui dependências locais em `lib/`:
- `lib/Idea/Framework` — Core compartilhado (Repositories base, AbstractService, ServiceCache, etc.)
- `lib/alperenersoy/filament-export` — Exportação Filament customizada

Estes são incluídos via `composer.json` como repositórios `path` com `symlink: true`.

---

## Status de Implementação Atualizado

| Módulo | Web (Admin) | Web (Frontend) | API | Observações |
|--------|-------------|----------------|-----|-------------|
| **Eav** | ✅ Completo | — | ✅ Completo | CRUD Attribute Sets + Attributes |
| **System** | ✅ Completo | — | ✅ Básico | Lojas, Configs, Users, Menus, Carriers, SEO |
| **Brands** | ✅ Completo | — | ✅ Completo | CRUD marcas |
| **Catalog** | ✅ Completo | — | ✅ Básico | Produtos, Categorias (admin only) |
| **CatalogSearch** | — | ✅ Completo | ✅ Completo | Busca + Sugestões |
| **Checkout** | — | ✅ Completo | — | Carrinho + Onepage checkout |
| **Cms** | ✅ Completo | — | — | Pages, Blocks, Banners, FAQ |
| **Customers** | — | ✅ Completo | — | Login, Conta, Endereços, Wishlist, Social |
| **Payments** | ✅ Callbacks | ✅ Fluxo pagamento | ✅ Completo | Strategy Pattern (Ipag, PagarMe) |
| **Reports** | ✅ Parcial | — | ✅ Logs | Pedidos, Logs, Preços, Pesos |
| **Review** | — | — | ✅ Completo | Apenas API |
| **Sales** | ✅ Completo | ✅ Meus pedidos | ✅ Completo | Orders + Quotes |
| **SalesRules** | ✅ Completo | — | ✅ Completo | Regras de desconto |
| **Site** | ✅ Resource | — | ✅ Resource | CRUD básico |

---

> **Atualizado em:** 2026-12-15  
> **Projeto:** ArtsaShop (ecommerce-laravel)  
> **Package:** `nwidart/laravel-modules` v13
