<?php

namespace App\Repositories\Contracts;

use App\Enums\SocialPlatform;
use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface MessageTemplateRepositoryInterface
{
    /**
     * @return Collection<int, MessageTemplate>
     */
    public function allForUser(User $user): Collection;

    /**
     * Templates this user can actually send on the given platform.
     *
     * @return Collection<int, MessageTemplate>
     */
    public function usableOn(User $user, SocialPlatform $platform): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(User $user, array $attributes): MessageTemplate;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(MessageTemplate $template, array $attributes): MessageTemplate;

    public function delete(MessageTemplate $template): void;
}
