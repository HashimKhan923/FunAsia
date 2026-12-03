<?php

namespace App\Modules\Radio\Contracts;

interface Stations
{
    /**
     * Active stations added in /admin, in order.
     *
     * @return list<array{id: string, name: string, stream: string, logo: string|null, genre: string|null, description: string|null}>
     */
    public function active(): array;

    /**
     * One voice ad that is on air today, for the web player; null when there is none.
     *
     * @return array{name: string, url: string|null, stream: string, played: string}|null
     */
    public function adForPlayer(): ?array;

    /**
     * Presenters with a photo, the one on air first, then through the week.
     *
     * @return list<array{title: string, host: string, photo: string, days: string, time: string, zone: string, on_air: bool}>
     */
    public function presenters(): array;

    /**
     * Today's shows in order.
     *
     * @return list<array{title: string, host: string|null, station: string, time: string, zone: string, on_air: bool, description: string|null}>
     */
    public function today(): array;
}
