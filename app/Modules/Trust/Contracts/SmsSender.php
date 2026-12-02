<?php

namespace App\Modules\Trust\Contracts;

interface SmsSender
{
    /** @param  string  $to  E.164, e.g. +12145550147 */
    public function send(string $to, string $message): void;
}
