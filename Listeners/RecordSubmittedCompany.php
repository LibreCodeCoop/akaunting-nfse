<?php

// SPDX-FileCopyrightText: 2026 LibreCode coop and contributors
// SPDX-License-Identifier: AGPL-3.0-or-later

declare(strict_types=1);

namespace Modules\Nfse\Listeners;

use Illuminate\Http\Request;
use Illuminate\Routing\Events\RouteMatched;

/**
 * Akaunting's IdentifyCompany middleware replaces the submitted company_id
 * with the selected company. Keep what the client sent, so a certificate meant
 * for one company is rejected instead of being stored in another.
 */
final class RecordSubmittedCompany
{
    private const ATTRIBUTE = 'nfse.submitted_company_ids';

    public function record(RouteMatched $event): void
    {
        $name = (string) $event->route->getName();
        if (!str_contains($name, 'nfse.settings.company-profiles.')) {
            return;
        }

        $request = $event->request;
        $body = $request->isJson() ? $request->json() : $request->request;
        $submitted = [];
        foreach ([$body->all(), $request->query->all()] as $input) {
            if (array_key_exists('company_id', $input)) {
                $submitted[] = $input['company_id'];
            }
        }
        $request->attributes->set(self::ATTRIBUTE, $submitted);
    }

    /** Put the submitted value back, preferring one that differs from the selected company. */
    public static function restore(Request $request, int $selectedCompanyId): void
    {
        $submitted = $request->attributes->get(self::ATTRIBUTE);
        if (!is_array($submitted)) {
            return;
        }
        if ($submitted === []) {
            $request->offsetUnset('company_id');

            return;
        }

        foreach ($submitted as $companyId) {
            if (!is_scalar($companyId) || (string) $companyId !== (string) $selectedCompanyId) {
                $request->merge(['company_id' => $companyId]);

                return;
            }
        }
        $request->merge(['company_id' => $submitted[0]]);
    }
}
