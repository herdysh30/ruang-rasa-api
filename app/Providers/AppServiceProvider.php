<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Journal;
use App\Models\User;
use App\Policies\ArticlePolicy;
use App\Policies\CommentPolicy;
use App\Policies\JournalPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;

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
        Gate::policy(Journal::class, JournalPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('post-journal', function (Request $request) {
            return Limit::perMinute(5)->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json(['message' => 'Terlalu banyak permintaan untuk membuat jurnal. Silakan coba lagi nanti.'], 429);
                });
        });

        RateLimiter::for('post-article', function (Request $request) {
            return Limit::perMinute(3)->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json(['message' => 'Terlalu banyak permintaan untuk membuat artikel. Silakan coba lagi nanti.'], 429);
                });
        });

        RateLimiter::for('post-comment', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json(['message' => 'Terlalu banyak permintaan untuk mengirim komentar. Silakan coba lagi nanti.'], 429);
                });
        });
    }
}
