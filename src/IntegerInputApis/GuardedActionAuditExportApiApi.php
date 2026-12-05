<?php

declare(strict_types=1);

namespace Plainrouter\IntegerInputApis;

use Plainrouter\IntegerInputGuard;

/** Generated from spec/openapi.json by scripts/generate-php-integer-apis.mjs. */
class GuardedActionAuditExportApiApi extends \Plainrouter\OpenAPI\Api\ActionAuditExportApiApi
{
    public function getAuditEventsRequest($workspace, $limit = 100, $cursor = null, $from = null, $to = null, string $contentType = self::contentTypes['getAuditEvents'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/audit-events', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getAuditEventsRequest(...func_get_args());
    }

    public function verifyAuditEventsRequest($workspace, string $contentType = self::contentTypes['verifyAuditEvents'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/audit-events/verify', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::verifyAuditEventsRequest(...func_get_args());
    }
}
