<?php

namespace App\Policies;

use App\Models\PortfolioItem;
use App\Models\User;

class PortfolioItemPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('portfolio.view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, PortfolioItem $portfolioItem): bool
    {
        return $user->hasPermission('portfolio.view');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('portfolio.create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, PortfolioItem $portfolioItem): bool
    {
        return $user->hasPermission('portfolio.update');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, PortfolioItem $portfolioItem): bool
    {
        return $user->hasPermission('portfolio.delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, PortfolioItem $portfolioItem): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, PortfolioItem $portfolioItem): bool
    {
        return false;
    }

    public function publish(User $user, PortfolioItem $portfolioItem): bool
    {
        return $user->hasPermission('portfolio.publish');
    }

    public function manageImages(User $user, PortfolioItem $portfolioItem): bool
    {
        return $user->hasPermission('portfolio.manage_images');
    }
}
