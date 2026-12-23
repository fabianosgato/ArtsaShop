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
namespace Modules\Customers\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Idea\Framework\Repository\Customer\CustomerWishlistEntityRepository;
use Idea\Framework\Seo\Contracts\SeoStaticPage;
use Idea\Framework\Seo\Traits\HasSeoResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class WishlistController extends Controller
{

    use HasSeoResponse;

    /**
     * Página de favoritos do cliente
     * @return \Illuminate\Contracts\View\View|\\Illuminate\Http\RedirectResponse
     */
    public function index()
    {

        // Monta o head da página
        $this->getSeoMetaTags(
            new SeoStaticPage('account_wishlist', 'Meus Favoritos')
        );

        $customer = Auth::guard('customer')->user();

        // Retorna os produtos favoritos do cliente
        $wishlistCatalogProducts = CustomerWishlistEntityRepository::getProduts(
            customerId: $customer->customer_id
        );

        return view('customers::frontend.wishlist', [
            'wishlistCatalogProducts' => $wishlistCatalogProducts
        ]);

    }

    /**
     * Adiciona o produto aos favoritos do cliente
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function addWishlist(Request $request)
    {

        return $this->handleWishlist(
            $request,
            fn(int $customerId, int $productId) => CustomerWishlistEntityRepository::add(
                customerId: $customerId,
                productId: $productId
            ),
            'Produto adicionado aos favoritos!'
        );

    }

    /**
     * Remove o produto dos favoritos do cliente
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function removeWishlist(Request $request)
    {

        return $this->handleWishlist(
            $request,
            fn(int $customerId, int $productId) => CustomerWishlistEntityRepository::remove(
                customerId: $customerId,
                productId: $productId
            ),
            'Produto removido dos favoritos!'
        );

    }

    /**
     * Valida o produto e executa a ação nos favoritos
     * @param \Illuminate\Http\Request $request
     * @param callable $action
     * @param string $message
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function handleWishlist(Request $request, callable $action, string $message)
    {

        // Valida o produto
        $validator = Validator::make($request->all(), [
            'product_id' => ['required', 'integer', 'exists:catalog_product,product_id'],
        ]);

        if ($validator->fails()) {

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator);
        }

        $customer = Auth::guard('customer')->user();

        $action(
            (int) $customer->customer_id,
            (int) $request->get('product_id')
        );

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);

    }

}
