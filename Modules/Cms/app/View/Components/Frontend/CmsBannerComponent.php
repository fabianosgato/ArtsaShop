<?php
/**
 * Fabiano Gato
 *
 * NOTICE OF LICENSE
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 *
 * É concedida permissão, gratuitamente, a qualquer pessoa que obtenha uma cópia
 * deste software e arquivos de documentação associados
 *
 *****************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
namespace Modules\Cms\View\Components\Frontend;

use Idea\Framework\Repository\Cms\CmsBannerRepository;
use Idea\Framework\Services\ServiceCache;
use Illuminate\View\Component;
use Illuminate\View\View;

class CmsBannerComponent extends Component
{

    private string $bannerLocal;

    public $banners;

    /**
     * Create a new component instance.
     */
    public function __construct($bannerLocal, $limit = 1)
    {

        // Retorna o local do banner para identificar a view que sera usada
        $this->bannerLocal = $bannerLocal;

        // Inicializa a variavel de Banners
        $this->banners = null;

        // Retorna a rota do sistema (pode não existir fora do contexto web)
        $request = request()->route()?->getName();

        if (($request == 'index.home') && $bannerLocal) {

            $this->banners = app(ServiceCache::class)->remember(
                cacheKey: "banner_home_{$bannerLocal}",
                tags:['homepage'],
                closure:function () use ($bannerLocal, $limit) {
                    return CmsBannerRepository::getData()
                        ->where('is_active', '=', 1)
                        ->where('banner_type', '=', 'banner_home')
                        ->where('banner_local', '=', $bannerLocal)
                        ->whereNotNull('image')
                        ->orderBy('banner_order')
                        ->limit($limit)
                        ->get();
                }
            );

        }

    }

    /**
     * Get the view/contents that represent the component.
     */
    public function render(): View|string
    {
        if ($this->bannerLocal == 'banner_main_top') {
            return view('cms::components.frontend/cms-banner-main-top-component');
        } else if ($this->bannerLocal == 'banner_main_upper') {
            return view('cms::components.frontend/cms-banner-main-upper-component');
        } else if ($this->bannerLocal == 'banner_main_bottom') {
            return view('cms::components.frontend/cms-banner-main-upper-component');
        } else if ($this->bannerLocal == 'banner_middle_home') {
            return view('cms::components.frontend/cms-banner-middle-home-component');
        } else if ($this->bannerLocal == 'banner_bottom_home_one') {
            return view('cms::components.frontend/cms-banner-main-upper-component');
        } else if ($this->bannerLocal == 'banner_bottom_home_two') {
            return view('cms::components.frontend/cms-banner-main-upper-component');
        } else if ($this->bannerLocal == 'banner_bottom_home_tree') {
            return view('cms::components.frontend/cms-banner-main-upper-component');
        }

        // Local sem view mapeada (ex.: banner de categoria)
        return '';
    }
}
