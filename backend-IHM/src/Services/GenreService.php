<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\GenreRepository;

final class GenreService
{
    public function __construct(private readonly GenreRepository $genres)
    {
    }

    /** @return array<int, string> */
    public function list(string $lang): array
    {
        return $this->genres->names($lang);
    }
}
