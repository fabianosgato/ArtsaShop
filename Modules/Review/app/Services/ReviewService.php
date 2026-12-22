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
namespace Modules\Review\Services;

use App\Models\Review;
use App\Models\ReviewEntity;
use Idea\Framework\Repository\Reviews\ReviewEntityRepository;
use Idea\Framework\Repository\Reviews\ReviewLikeRepository;
use Idea\Framework\Repository\Reviews\ReviewRepository;
use Idea\Framework\Services\AbstractService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Review\Enums\ReviewStatus;
use RuntimeException;

class ReviewService extends AbstractService
{

    /**
     * Limite de avaliações por cliente/item
     */
    public const MAX_REVIEWS_PER_CUSTOMER = 2;

    /**
     * Retorna a entidade de review pelo código (product/brand)
     * @param string $entityCode
     * @return \App\Models\ReviewEntity
     */
    public function getEntity(string $entityCode): ReviewEntity
    {

        $reviewEntity = ReviewEntityRepository::getEntity(entity: $entityCode);

        if (!$reviewEntity) {
            throw new InvalidArgumentException("Entidade de avaliação inválida: {$entityCode}.");
        }

        return $reviewEntity;

    }

    /**
     * Cria a avaliação (compra verificada, limite de 2 e status pendente)
     * @param array $data
     * @return \App\Models\Review
     * @throws \Throwable
     */
    public function createReview(array $data): Review
    {

        return DB::transaction(function () use ($data) {

            $reviewEntity = $this->getEntity($data['entity']);

            $entityPkValue = (int) $data['entity_pk_value'];
            $customerId = (int) $data['customer_id'];
            $storeId = (int) ($data['store_id'] ?? 0);

            if ($storeId <= 0) {
                throw new InvalidArgumentException('Loja não informada para a avaliação.');
            }

            // Compra verificada
            if (!ReviewRepository::customerHasPurchased($customerId, $reviewEntity, $entityPkValue)) {
                throw new InvalidArgumentException('Você precisa ter comprado este item para avaliá-lo.');
            }

            // Limite de avaliações por cliente/item
            if (ReviewRepository::countByCustomer($customerId, $reviewEntity->entity_id, $entityPkValue) >= self::MAX_REVIEWS_PER_CUSTOMER) {
                throw new InvalidArgumentException('Limite de ' . self::MAX_REVIEWS_PER_CUSTOMER . ' avaliações por item atingido.');
            }

            return ReviewRepository::createReview([
                'entity_id' => $reviewEntity->entity_id,
                'entity_pk_value' => $entityPkValue,
                'customer_id' => $customerId,
                'store_id' => $storeId,
                'status_id' => ReviewStatus::PENDING->value,
                'nickname' => $data['nickname'],
                'title' => $data['title'],
                'detail' => $data['detail'] ?? '',
                'rating' => (int) $data['rating'],
                'likes_count' => 0,
            ]);

        });

    }

    /**
     * Modera a avaliação (aprovar/rejeitar)
     * @param int $reviewId
     * @param int $statusId
     * @return \App\Models\Review
     */
    public function moderate(int $reviewId, int $statusId): Review
    {

        $review = ReviewRepository::find($reviewId);

        if (!$review) {
            throw new RuntimeException("Avaliação inexistente com o ID {$reviewId}!");
        }

        $status = ReviewStatus::fromId($statusId);

        if (!$status) {
            throw new InvalidArgumentException("Status de avaliação inválido: {$statusId}.");
        }

        $review->update(['status_id' => $status->value]);

        return $review->refresh();

    }

    /**
     * Curte/Descurte a avaliação (1 like por cliente)
     * @param int $reviewId
     * @param int $customerId
     * @return array{liked: bool, likes_count: int}
     * @throws \Throwable
     */
    public function toggleLike(int $reviewId, int $customerId): array
    {

        return DB::transaction(function () use ($reviewId, $customerId) {

            $review = ReviewRepository::find($reviewId);

            if (!$review) {
                throw new RuntimeException("Avaliação inexistente com o ID {$reviewId}!");
            }

            $liked = ReviewLikeRepository::isLiked($reviewId, $customerId);

            if ($liked) {
                ReviewLikeRepository::deleteLike($reviewId, $customerId);
            } else {
                ReviewLikeRepository::createLike($reviewId, $customerId);
            }

            // Recontagem mantém o contador consistente
            $count = ReviewLikeRepository::countByReview($reviewId);

            $review->update(['likes_count' => $count]);

            return [
                'liked' => !$liked,
                'likes_count' => $count,
            ];

        });

    }

    /**
     * Exclui a avaliação
     * @param int $reviewId
     * @return bool
     */
    public function deleteReview(int $reviewId): bool
    {

        $review = ReviewRepository::find($reviewId);

        if (!$review) {
            throw new RuntimeException("Avaliação inexistente com o ID {$reviewId}!");
        }

        return (bool) $review->delete();

    }

    /**
     * Retorna as avaliações aprovadas de uma entidade
     * @param \App\Models\ReviewEntity $reviewEntity
     * @param int $entityIdValue
     * @param int $perPage
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getReviewsFrom(
        ReviewEntity $reviewEntity,
        int $entityIdValue,
        int $perPage = 20
    ): LengthAwarePaginator
    {

        return ReviewRepository::getReviewsFromEntity(
            $reviewEntity,
            $entityIdValue,
            $perPage
        );

    }

    /**
     * Média das notas aprovadas de uma entidade
     * @param \App\Models\ReviewEntity $reviewEntity
     * @param int $entityIdValue
     * @return float
     */
    public function getAverageRating(ReviewEntity $reviewEntity, int $entityIdValue): float
    {
        return ReviewRepository::getAverageRating(
            entityId: $reviewEntity->entity_id,
            entityPkValue: $entityIdValue
        );
    }

}
