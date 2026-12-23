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
namespace Idea\Framework\Contracts\Seo;

interface SeoAware
{
    public function getSeoObject(): string;
    public function getSeoObjectId(): string|int;
    public function getDefaultTitle(): string;
    public function getDefaultDescription(): ?string;
    public function getDefaultNoIndex(): bool;
    public function getDefaultNoFollow(): bool;
}
