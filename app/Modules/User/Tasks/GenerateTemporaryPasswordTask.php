<?php

declare(strict_types=1);

namespace App\Modules\User\Tasks;

use App\Tasks\BaseTask;

final class GenerateTemporaryPasswordTask extends BaseTask
{
    /**
     * Без похожих символов (0/O, 1/l/I): пароль диктуют голосом или перепечатывают с экрана
     */
    private const LOWER  = 'abcdefghijkmnpqrstuvwxyz';
    private const UPPER  = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const DIGITS = '23456789';

    private const GROUPS       = 3;
    private const GROUP_LENGTH = 4;

    /**
     * Вида «Kx7m-Pq4t-9vWz»: 12 случайных символов (~68 бит), проходит правила пароля
     * (буквы в обоих регистрах и цифры)
     */
    public function run(): string
    {
        $alphabet = self::LOWER . self::UPPER . self::DIGITS;

        do {
            $chars = '';

            for ($i = 0; $i < self::GROUPS * self::GROUP_LENGTH; $i++) {
                $chars .= $alphabet[\random_int(0, \strlen($alphabet) - 1)];
            }
        } while (
            \strpbrk($chars, self::LOWER) === false
            || \strpbrk($chars, self::UPPER) === false
            || \strpbrk($chars, self::DIGITS) === false
        );

        return \implode('-', \str_split($chars, self::GROUP_LENGTH));
    }
}
