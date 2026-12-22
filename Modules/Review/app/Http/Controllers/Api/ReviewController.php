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
namespace Modules\Review\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Idea\Framework\Concerns\ResultApiResponse;
use Idea\Framework\Repository\Reviews\ReviewRepository;
use Illuminate\Http\JsonResponse;
use Modules\Review\Http\Requests\ReviewListRequest;
use Modules\Review\Http\Requests\ReviewStoreRequest;
use Modules\Review\Http\Requests\ReviewUpdateRequest;
use Modules\Review\Services\ReviewService;
use RuntimeException;

class ReviewController extends Controller
{

    use ResultApiResponse;

    /**
     * Lista as avaliações aprovadas de uma entidade
     * @param \Modules\Review\Http\Requests\ReviewListRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(ReviewListRequest $request): JsonResponse
    {

        $queryParams = $request->validated();

        try {
            $reviewEntity = app(ReviewService::class)->getEntity($queryParams['entity']);
        } catch (\Throwable $e) {
            return response()->json($this->error($e->getMessage()), 422);
        }

        $service = app(ReviewService::class);

        $reviews = $service->getReviewsFrom(
            reviewEntity: $reviewEntity,
            entityIdValue: (int) $queryParams['entityIdValue'],
            perPage: (int) ($queryParams['perPage'] ?? 20)
        );

        return response()->json(
            array_merge(
                $this->paginatedResponse($reviews),
                [
                    'average_rating' => $service->getAverageRating(
                        $reviewEntity,
                        (int) $queryParams['entityIdValue']
                    ),
                ]
            )
        );

    }

    /**
     * Cria uma avaliação
     * @param \Modules\Review\Http\Requests\ReviewStoreRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(ReviewStoreRequest $request): JsonResponse
    {

        try {

            $review = app(ReviewService::class)->createReview(
                $request->validated()
            );

            return response()->json($this->response($review), 201);

        } catch (\Throwable $e) {

            return response()->json($this->error($e->getMessage()), 422);

        }

    }

    /**
     * Retorna uma avaliação
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id): JsonResponse
    {

        $review = ReviewRepository::find((int) $id);

        if (!$review) {
            return response()->json($this->error("Avaliação inexistente com o ID {$id}!"), 404);
        }

        return response()->json($this->response($review));

    }

    /**
     * Modera a avaliação
     * @param \Modules\Review\Http\Requests\ReviewUpdateRequest $request
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(ReviewUpdateRequest $request, $id): JsonResponse
    {

        try {

            $review = app(ReviewService::class)->moderate(
                (int) $id,
                (int) $request->validated()['status_id']
            );

            return response()->json($this->response($review));

        } catch (RuntimeException $e) {

            return response()->json($this->error($e->getMessage()), 404);

        } catch (\Throwable $e) {

            return response()->json($this->error($e->getMessage()), 422);

        }

    }

    /**
     * Exclui a avaliação
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id): JsonResponse
    {

        try {

            app(ReviewService::class)->deleteReview((int) $id);

            return response()->json($this->response(['review_id' => (int) $id]));

        } catch (RuntimeException $e) {

            return response()->json($this->error($e->getMessage()), 404);

        }

    }

}
