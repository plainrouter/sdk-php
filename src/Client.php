<?php

declare(strict_types=1);

namespace Plainrouter;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\ClientInterface;
use InvalidArgumentException;
use Plainrouter\IntegerInputApis\GuardedActionAuditExportApiApi;
use Plainrouter\IntegerInputApis\GuardedActionDryRunApiApi;
use Plainrouter\IntegerInputApis\GuardedActionProposalApiApi;
use Plainrouter\IntegerInputApis\GuardedActionRuleApiApi;
use Plainrouter\IntegerInputApis\GuardedAttributionRecordApi;
use Plainrouter\IntegerInputApis\GuardedCookieDeclarationApi;
use Plainrouter\IntegerInputApis\GuardedCreativeApi;
use Plainrouter\IntegerInputApis\GuardedCredentialWorkspaceApi;
use Plainrouter\IntegerInputApis\GuardedLaunchPolicyApi;
use Plainrouter\IntegerInputApis\GuardedOperationsApi;
use Plainrouter\IntegerInputApis\GuardedSignalsExportApi;
use Plainrouter\OpenAPI\Api\ActionAuditExportApiApi;
use Plainrouter\OpenAPI\Api\ActionDryRunApiApi;
use Plainrouter\OpenAPI\Api\ActionProposalApiApi;
use Plainrouter\OpenAPI\Api\ActionReadApiApi;
use Plainrouter\OpenAPI\Api\ActionRuleApiApi;
use Plainrouter\OpenAPI\Api\AgentContextApi;
use Plainrouter\OpenAPI\Api\AttributionRecordApi;
use Plainrouter\OpenAPI\Api\CookieDeclarationApi;
use Plainrouter\OpenAPI\Api\CreativeApi;
use Plainrouter\OpenAPI\Api\CredentialWorkspaceApi;
use Plainrouter\OpenAPI\Api\DeploymentPlanApi;
use Plainrouter\OpenAPI\Api\LaunchPolicyApi;
use Plainrouter\OpenAPI\Api\MetaInventoryExposureApi;
use Plainrouter\OpenAPI\Api\OperationsApi;
use Plainrouter\OpenAPI\Api\SignalsExportApi;
use Plainrouter\OpenAPI\Configuration;

/**
 * Compact entry point for the Plainrouter API.
 *
 * Each service property exposes a generated operation group through the shared
 * JSON and redirect policy; generated models and namespace classes remain in
 * Plainrouter\OpenAPI.
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://plainrouter.com/api/v1';

    public readonly ActionProposalApiApi $actions;

    public readonly ActionDryRunApiApi $actionDryRun;

    public readonly ActionReadApiApi $actionReads;

    public readonly ActionRuleApiApi $actionRules;

    public readonly AgentContextApi $agentContext;

    public readonly AttributionRecordApi $attributionRecords;

    public readonly ActionAuditExportApiApi $auditEvents;

    public readonly CookieDeclarationApi $cookieDeclarations;

    public readonly CreativeApi $creatives;

    public readonly Events $events;

    public readonly MetaInventoryExposureApi $inventory;

    public readonly LaunchPolicyApi $launchPolicies;

    public readonly OperationsApi $operations;

    public readonly DeploymentPlanApi $plans;

    public readonly SignalsExportApi $signalsExports;

    public readonly CredentialWorkspaceApi $workspaces;

    public readonly Configuration $configuration;

    /**
     * @param  string|null  $token  Bearer token required by the operation, or null for zero-auth endpoints.
     * @param  float  $timeout  Request timeout in seconds; ignored when $httpClient is supplied.
     */
    public function __construct(
        ?string $token = null,
        string $baseUrl = self::DEFAULT_BASE_URL,
        float $timeout = 30.0,
        ?string $userAgent = null,
        ?ClientInterface $httpClient = null,
        ?string $accept = null,
    ) {
        $this->configuration = (new Configuration)
            ->setHost(self::validatedBaseUrl($baseUrl))
            ->setUserAgent($userAgent ?? 'plainrouter-php/'.Version::SDK);

        if ($token !== null && $token !== '') {
            $this->configuration->setAccessToken($token);
        }

        $httpClient = new JsonResponseClient($httpClient ?? new HttpClient(['timeout' => $timeout]), $accept, $this->configuration->getHost());

        $this->actions = new GuardedActionProposalApiApi($httpClient, $this->configuration);
        $this->actionDryRun = new GuardedActionDryRunApiApi($httpClient, $this->configuration);
        $this->actionReads = new ActionReads($httpClient, $this->configuration);
        $this->actionRules = new GuardedActionRuleApiApi($httpClient, $this->configuration);
        $this->agentContext = new AgentContext($httpClient, $this->configuration);
        $this->attributionRecords = new GuardedAttributionRecordApi($httpClient, $this->configuration);
        $this->auditEvents = new GuardedActionAuditExportApiApi($httpClient, $this->configuration);
        $this->cookieDeclarations = new GuardedCookieDeclarationApi($httpClient, $this->configuration);
        $this->creatives = new GuardedCreativeApi($httpClient, $this->configuration);
        $this->events = new Events($httpClient, $this->configuration);
        $this->launchPolicies = new GuardedLaunchPolicyApi($httpClient, $this->configuration);
        $this->inventory = new Inventory($httpClient, $this->configuration);
        $this->operations = new GuardedOperationsApi($httpClient, $this->configuration);
        $this->plans = new Plans($httpClient, $this->configuration);
        $this->signalsExports = new GuardedSignalsExportApi($httpClient, $this->configuration);
        $this->workspaces = new GuardedCredentialWorkspaceApi($httpClient, $this->configuration);
    }

    private static function validatedBaseUrl(string $baseUrl): string
    {
        $parts = parse_url($baseUrl);

        if (
            $parts === false
            || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || ! isset($parts['host'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new InvalidArgumentException('baseUrl must be an absolute HTTP(S) URL without a query or fragment');
        }

        return rtrim($baseUrl, '/');
    }
}
