<?php

namespace App\Repositories\Eloquent;

use App\Enums\SocialPlatform;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Repositories\Contracts\MessageTemplateRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class MessageTemplateRepository implements MessageTemplateRepositoryInterface
{
    public function allForUser(User $user): Collection
    {
        return MessageTemplate::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();
    }

    public function usableOn(User $user, SocialPlatform $platform): Collection
    {
        return MessageTemplate::query()
            ->where('user_id', $user->id)
            ->usableOn($platform)
            ->orderBy('name')
            ->get();
    }

    public function create(User $user, array $attributes): MessageTemplate
    {
        return MessageTemplate::query()->create([...$attributes, 'user_id' => $user->id]);
    }

    public function update(MessageTemplate $template, array $attributes): MessageTemplate
    {
        $template->update($attributes);

        return $template->refresh();
    }

    public function delete(MessageTemplate $template): void
    {
        $template->delete();
    }
}
