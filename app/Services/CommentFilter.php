<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Checks user-written text (comments, replies) against the unwanted_comment_words list. */
class CommentFilter
{
    /** Longest text the comments/replies tables can hold (varchar 255). */
    const MAX_LENGTH = 255;

    public static function containsUnwantedWord(string $text): bool
    {
        $unwanted = DB::table('unwanted_comment_words')->pluck('word')
            ->map(function ($word) { return mb_strtolower(trim($word)); })
            ->filter()
            ->flip();

        if ($unwanted->isEmpty()) {
            return false;
        }

        // Split on anything that isn't a letter or digit, so "word!" or "word," is still caught.
        foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if ($unwanted->has($word)) {
                return true;
            }
        }

        return false;
    }
}
