<?php

declare(strict_types=1);

namespace Plainrouter\IntegerInputApis;

use Plainrouter\IntegerInputGuard;

/** Generated from spec/openapi.json by scripts/generate-php-integer-apis.mjs. */
class GuardedCredentialWorkspaceApi extends \Plainrouter\OpenAPI\Api\CredentialWorkspaceApi
{
    public function listWorkspacesRequest($limit = 25, $cursor = null, string $contentType = self::contentTypes['listWorkspaces'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::listWorkspacesRequest(...func_get_args());
    }
}
