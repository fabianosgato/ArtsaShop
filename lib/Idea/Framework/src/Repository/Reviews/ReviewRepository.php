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

namespace Idea\Framework\Repository\Reviews;

use App\Models\Review;
use App\Models\ReviewEntity;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Review\Enums\ReviewStatus;

class ReviewRepository extends AbstractRepository
{

    protected static $model = Review::class;

    /**
     * Retorna as reviews aprovadas de uma entidade
     * @param \App\Models\ReviewEntity $reviewEntity
     * @param int $entityIdValue
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getReviewsFromEntity(
        ReviewEntity $reviewEntity,
        int $entityIdValue,
        int $perPage = 20
    ): LengthAwarePaginator
    {

        return self::getData()
            ->where(
                column: 'entity_id',
                operator:'=',
                value: $reviewEntity->entity_id
            )->where(
                column: 'entity_pk_value',
                operator:'=',
                value: $entityIdValue
            )->where(
                column: 'status_id',
                operator:'=',
                value: ReviewStatus::APPROVED->value
            )
            ->orderByDesc('created_at')
            ->paginate($perPage);

    }

    /**
     * Listagem das reviews para o admin (com filtros)
     * @param int|null $statusId
     * @param int|null $entityId
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function getPaginationReviews(
        ?int $statusId = null,
        ?int $entityId = null,
        int $perPage = 20
    ): LengthAwarePaginator
    {

        return self::getData()
            ->when($statusId, fn($query) => $query->where('status_id', '=', $statusId))
            ->when($entityId, fn($query) => $query->where('entity_id', '=', $entityId))
            ->orderByDesc('review_id')
            ->paginate($perPage);

    }

    /**
     * Média das notas aprovadas de uma entidade
     * @param int $entityId
     * @param int $entityPkValue
     * @return float
     */
    public static function getAverageRating(int $entityId, int $entityPkValue): float
    {

        $average = self::getData()
            ->where('entity_id', '=', $entityId)
            ->where('entity_pk_value', '=', $entityPkValue)
            ->where('status_id', '=', ReviewStatus::APPROVED->value)
            ->avg('rating');

        return round((float) $average, 2);

    }

    /**
     * Conta as reviews do cliente para uma entidade
     * @param int $customerId
     * @param int $entityId
     * @param int $entityPkValue
     * @return int
     */
    public static function countByCustomer(int $customerId, int $entityId, int $entityPkValue): int
    {

        return self::getData()
            ->where('customer_id', '=', $customerId)
            ->where('entity_id', '=', $entityId)
            ->where('entity_pk_value', '=', $entityPkValue)
            ->count();

    }

    /**
     * Valida se o cliente comprou o produto (ou algum produto da marca)
     * @param int $customerId
     * @param \App\Models\ReviewEntity $reviewEntity
     * @param int $entityPkValue
     * @return bool
     */
    public static function customerHasPurchased(
        int $customerId,
        ReviewEntity $reviewEntity,
        int $entityPkValue
    ): bool
    {

        $query = DB::table('sales_order_customer')
            ->join('sales_order_item', 'sales_order_item.order_id', '=', 'sales_order_customer.order_id')
            ->where('sales_order_customer.customer_id', '=', $customerId);

        if ($reviewEntity->entity_code === 'product') {

            $query->where('sales_order_item.product_id', '=', $entityPkValue);

        } elseif ($reviewEntity->entity_code === 'brand') {

            $query->join('catalog_product', 'catalog_product.product_id', '=', 'sales_order_item.product_id')
                ->where('catalog_product.brand_id', '=', $entityPkValue);

        } else {
            return false;
        }

        return $query->exists();

    }

    /**
     * Cria a review diretamente (permite mais de uma do mesmo cliente)
     * @param array $attributes
     * @return \App\Models\Review
     */
    public static function createReview(array $attributes): Review
    {
        return self::loadModel()::query()->create($attributes);
    }

}
