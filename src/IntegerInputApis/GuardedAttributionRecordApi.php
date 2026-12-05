<?php

declare(strict_types=1);

namespace Plainrouter\IntegerInputApis;

use Plainrouter\IntegerInputGuard;

/** Generated from spec/openapi.json by scripts/generate-php-integer-apis.mjs. */
class GuardedAttributionRecordApi extends \Plainrouter\OpenAPI\Api\AttributionRecordApi
{
    public function getAttributionRecordRequest($workspace, $from, $to, string $contentType = self::contentTypes['getAttributionRecord'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/attribution-record', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getAttributionRecordRequest(...func_get_args());
    }
}
