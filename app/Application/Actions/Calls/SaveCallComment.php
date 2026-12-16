<?php

declare(strict_types=1);

namespace App\Application\Actions\Calls;

use App\Application\DTOs\Calls\CallScope;
use App\Models\CallComment;

/**
 * One comment per call per site (.NET CallsController.SaveComment): an existing comment is
 * updated (blank clears it); a new one is only stored when it has text.
 */
final class SaveCallComment
{
    public function handle(CallScope $scope, string $callId, string $text): ?CallComment
    {
        $text = trim($text);
        $comment = CallComment::query()->where('site', $scope->site->id)->where('vcc_unique_id', $callId)->first();

        if ($comment === null && $text === '') {
            return null;
        }

        $comment ??= new CallComment(['vcc_unique_id' => $callId, 'site' => $scope->site->id]);
        $comment->fill(['comment' => $text, 'updated_by' => $scope->username])->save();

        return $comment;
    }
}
