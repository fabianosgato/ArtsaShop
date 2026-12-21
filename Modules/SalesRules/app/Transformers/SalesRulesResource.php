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
namespace Modules\SalesRules\Transformers;

use Idea\Framework\Concerns\ResultApiResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesRulesResource extends JsonResource
{

    use ResultApiResponse;

    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return $this->response(
            $this->transformData()
        );
    }

    /**
     * Retorna os dados da regra de desconto (sem o envelope da resposta)
     * @return array
     */
    public function transformData(): array
    {
        return [
            'rule_id' => (int) $this->rule_id,
            'rule_type' => $this->rule_type,
            'code' => $this->code,
            'label' => $this->label,
            'is_active' => (bool) $this->is_active,
            'apply_to' => $this->apply_to,
            'discount_type' => $this->discount_type,
            'discount_value' => (float) $this->discount_value,
            'payment_method' => $this->payment_method,
            'min_subtotal' => $this->min_subtotal !== null ? (float) $this->min_subtotal : null,
            'max_subtotal' => $this->max_subtotal !== null ? (float) $this->max_subtotal : null,
            'max_usage' => (int) $this->max_usage,
            'starts_at' => $this->starts_at?->format('Y-m-d H:i:s'),
            'ends_at' => $this->ends_at?->format('Y-m-d H:i:s'),
            'priority' => (int) $this->priority,
            'targets' => $this->whenLoaded('targets', fn() => $this->targets
                ->map(fn($target) => [
                    'target_type' => $target->target_type,
                    'entity_id' => (int) $target->entity_id,
                    'include_children' => (bool) $target->include_children,
                ])
                ->values()
            ),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

}
