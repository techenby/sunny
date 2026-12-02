<?php

namespace App\Support;

final class ProblemNote
{
    /**
     * @return array{kind: 'offline', title: string, message: string}
     */
    public static function offline(?string $extra = null): array
    {
        return ['kind' => 'offline', 'title' => Offline::TITLE, 'message' => Offline::ADVICE.($extra === null ? '' : ' '.$extra)];
    }

    /**
     * @return array{kind: 'unsent', title: string, message: string}
     */
    public static function unsent(string $title, string $message): array
    {
        return ['kind' => 'unsent', 'title' => $title, 'message' => $message];
    }

    /**
     * @return array{kind: 'failed', title: string, message: string}
     */
    public static function failed(string $title, string $message): array
    {
        return ['kind' => 'failed', 'title' => $title, 'message' => $message];
    }
}
