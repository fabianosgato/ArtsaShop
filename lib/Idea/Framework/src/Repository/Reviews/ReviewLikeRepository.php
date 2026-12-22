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

use App\Models\ReviewLike;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Database\Eloquent\Model;

class ReviewLikeRepository extends AbstractRepository
{

    protected static $model = ReviewLike::class;

    /**
     * Valida se o cliente curtiu a review
     * @param int $reviewId
     * @param int $customerId
     * @return bool
     */
    public static function isLiked(int $reviewId, int $customerId): bool
    {
        return self::getData()
            ->where('review_id', '=', $reviewId)
            ->where('customer_id', '=', $customerId)
            ->exists();
    }

    /**
     * Insere o like do cliente
     * @param int $reviewId
     * @param int $customerId
     * @return \Illuminate\Database\Eloquent\Model
     */
    public static function createLike(int $reviewId, int $customerId): Model
    {
        return self::loadModel()::query()->create([
            'review_id' => $reviewId,
            'customer_id' => $customerId,
        ]);
    }

    /**
     * Remove o like do cliente
     * @param int $reviewId
     * @param int $customerId
     * @return int
     */
    public static function deleteLike(int $reviewId, int $customerId): int
    {
        return self::getData()
            ->where('review_id', '=', $reviewId)
            ->where('customer_id', '=', $customerId)
            ->delete();
    }

    /**
     * Conta os likes de uma review
     * @param int $reviewId
     * @return int
     */
    public static function countByReview(int $reviewId): int
    {
        return self::getData()
            ->where('review_id', '=', $reviewId)
            ->count();
    }

}
