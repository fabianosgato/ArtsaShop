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
 ******************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
namespace Idea\Framework\Seo\Tags;

use Idea\Framework\Seo\Data\SeoPageData;

class OpenGraphTag extends AbstractSeoTag
{

    protected array $tags = [];

    protected function handle(SeoPageData $data): void
    {
        $ogImages = $data->getOgImages(); // Array de imagens

        $this->tags = [
            'og:locale' => $data->ogLocale ?? 'pt_BR',
            'og:type' => $data->ogType ?? 'website',
            'og:title' => $data->ogTitle ?: $data->title,
            'og:description' => $data->ogDescription ?: $data->description,
            'og:url' => $data->ogUrl ?: $data->canonicalUrl,
            'og:site_name' => $data->ogSiteName,
            // Múltiplas og:image - Open Graph suporta múltiplas tags com mesma property
            'og:image' => $ogImages,
            'og:image:alt' => $data->ogImageAlt ?: $data->title,
            'og:image:width' => $data->ogImageWidth,
            'og:image:height' => $data->ogImageHeight,
            'og:video' => $data->ogVideo,
            'og:audio' => $data->ogAudio,
        ];
    }

    public function shouldRender(): bool
    {
        return true;
    }

    public function render(): string
    {
        $html = [];

        foreach ($this->tags as $property => $value) {
            if (empty($value)) {
                continue;
            }

            // Se for array (múltiplas og:image), renderiza cada uma
            if (is_array($value)) {
                foreach ($value as $item) {
                    if (!empty($item)) {
                        $html[] = sprintf(
                            '<meta property="%s" content="%s">',
                            $property,
                            $this->escape((string)$item)
                        );
                    }
                }
            } else {
                $html[] = sprintf(
                    '<meta property="%s" content="%s">',
                    $property,
                    $this->escape((string)$value)
                );
            }
        }

        return implode(PHP_EOL, $html);
    }

}