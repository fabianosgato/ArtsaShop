<?php

namespace App\Providers;

use App\Listeners\LoadCartAfterLogin;
use App\Listeners\SaveCartBeforeLogout;
use App\Models\SysPersonalAccessToken;
use App\Support\Documents;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        //
        Sanctum::usePersonalAccessTokenModel(SysPersonalAccessToken::class);

        // Regras de documento brasileiro (usadas no cadastro e checkout)
        Validator::extend('cpf', fn($attribute, $value) => Documents::isValidCpf($value));
        Validator::extend('cpf_ou_cnpj', fn($attribute, $value) => Documents::isValidCpfOrCnpj($value));

        // Força o Filament a reconhecer que as classes do Tailwind v4 vêm do seu app.css principal
        FilamentAsset::register([
            Css::make('custom-theme', asset('build/assets/app.css')), // Ajuste se não usar a pasta build padrão
        ]);

        // Força o Filament a renderizar modais e tabelas usando classes flexíveis de espaçamento
        FilamentView::spa();

        Event::listen(
            Login::class,
            LoadCartAfterLogin::class
        );

        Event::listen(
            Logout::class,
            SaveCartBeforeLogout::class
        );

    }

}
