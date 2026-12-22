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
namespace Modules\Review\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Review\Http\Requests\CustomerReviewStoreRequest;
use Modules\Review\Services\ReviewService;

class ReviewController extends Controller
{

    /**
     * Cria a avaliação do cliente autenticado
     * @param \Modules\Review\Http\Requests\CustomerReviewStoreRequest $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function store(CustomerReviewStoreRequest $request)
    {

        $customer = Auth::guard('customer')->user();

        try {

            $review = app(ReviewService::class)->createReview(array_merge(
                $request->validated(),
                [
                    'customer_id' => (int) $customer->customer_id,
                    'store_id' => (int) (app('currentStore')->store_id ?? 0),
                ]
            ));

            $message = 'Avaliação enviada! Ela será exibida após aprovação.';

            $payload = [
                'success' => true,
                'message' => $message,
                'review' => $review,
            ];

        } catch (\Throwable $e) {

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['review' => $e->getMessage()]);

        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($payload);
        }

        return back()->with('success', $message);

    }

    /**
     * Curte/Descurte a avaliação
     * @param int $reviewId
     * @return \Illuminate\Http\JsonResponse
     */
    public function like(int $reviewId)
    {

        $customer = Auth::guard('customer')->user();

        try {

            $result = app(ReviewService::class)->toggleLike(
                $reviewId,
                (int) $customer->customer_id
            );

            return response()->json(array_merge(['success' => true], $result));

        } catch (\Throwable $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);

        }

    }

}
