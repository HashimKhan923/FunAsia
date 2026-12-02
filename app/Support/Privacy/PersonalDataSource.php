<?php

namespace App\Support\Privacy;

use App\Models\User;

/**
 * One module's part of "Download my data" (CCPA/CPRA right to know, PIPEDA access,
 * Quebec Law 25 portability). Modules register implementations with the
 * container tag PersonalData::TAG, so no module reads another's tables.
 */
interface PersonalDataSource
{
    /** Section name in the export, e.g. "ads". */
    public function section(): string;

    /** @return array<int|string, mixed> */
    public function export(User $user): array;
}
