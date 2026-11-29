<?php

declare(strict_types=1);

namespace App\Modules\CallLink\Tasks;

use App\Tasks\BaseTask;
use Illuminate\Support\Str;

final class GenerateCallLinkCodeTask extends BaseTask
{
    /**
     * 12 символов [A-Za-z0-9]. Колонка сравнивает без учёта регистра (utf8mb4_unicode_ci), так что
     * стойкость — около 62 бит: подобрать перебором всё равно нельзя.
     */
    private const LENGTH = 12;

    public function run(): string
    {
        return Str::random(self::LENGTH);
    }
}
