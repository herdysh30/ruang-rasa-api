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
    }
}
