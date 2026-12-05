<?php

declare(strict_types=1);

namespace Plainrouter\Tests;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Plainrouter\Client;
use Plainrouter\Events;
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
use Plainrouter\OpenAPI\Api\EventApi;
use Plainrouter\OpenAPI\Api\LaunchPolicyApi;
use Plainrouter\OpenAPI\Api\MetaInventoryExposureApi;
use Plainrouter\OpenAPI\Api\OperationsApi;
use Plainrouter\OpenAPI\Api\SignalsExportApi;
use Plainrouter\OpenAPI\ApiException;
use Plainrouter\OpenAPI\Model\ActionPolicyRead;
use Plainrouter\OpenAPI\Model\CreateEvent202Response;
use Plainrouter\OpenAPI\Model\CreativeUrlImportRead;
use Plainrouter\OpenAPI\Model\StoreCreativeFromUrlRequest;
use Plainrouter\OpenAPI\Model\StoreCreativeFromUrlRequestTags;
use Plainrouter\OpenAPI\ObjectSerializer;
use Plainrouter\Version;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

final class ClientTest extends TestCase
{
    private const VALID_CAPTURED_AT = '2026-08-19T12:34:56.123456+02:00';

    private const ACCEPTED = '{"event_id":"event-123","duplicate":false,"warnings":[]}';

    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    public function test_exposes_service_groups_and_the_configuration(): void
    {
        $properties = array_map(
            static fn ($property): string => $property->getName(),
            (new ReflectionClass(Client::class))->getProperties(),
        );
        sort($properties);

        $expectedProperties = [
            'actions',
            'actionDryRun',
            'actionReads',
            'actionRules',
            'agentContext',
            'attributionRecords',
            'auditEvents',
            'configuration',
            'cookieDeclarations',
            'creatives',
            'events',
            'inventory',
            'launchPolicies',
            'operations',
            'plans',
            'signalsExports',
            'workspaces',
        ];
        sort($expectedProperties);
        $this->assertSame($expectedProperties, $properties);

        $client = new Client;
        $this->assertInstanceOf(ActionProposalApiApi::class, $client->actions);
        $this->assertInstanceOf(ActionDryRunApiApi::class, $client->actionDryRun);
        $this->assertInstanceOf(ActionReadApiApi::class, $client->actionReads);
        $this->assertInstanceOf(ActionRuleApiApi::class, $client->actionRules);
        $this->assertInstanceOf(AgentContextApi::class, $client->agentContext);
        $this->assertInstanceOf(AttributionRecordApi::class, $client->attributionRecords);
        $this->assertInstanceOf(ActionAuditExportApiApi::class, $client->auditEvents);
        $this->assertInstanceOf(CookieDeclarationApi::class, $client->cookieDeclarations);
        $this->assertInstanceOf(CreativeApi::class, $client->creatives);
        $this->assertInstanceOf(EventApi::class, $client->events);
        $this->assertInstanceOf(MetaInventoryExposureApi::class, $client->inventory);
        $this->assertInstanceOf(LaunchPolicyApi::class, $client->launchPolicies);
        $this->assertInstanceOf(OperationsApi::class, $client->operations);
        $this->assertInstanceOf(DeploymentPlanApi::class, $client->plans);
        $this->assertInstanceOf(SignalsExportApi::class, $client->signalsExports);
        $this->assertInstanceOf(CredentialWorkspaceApi::class, $client->workspaces);
    }

    public function test_exposes_the_signed_contract_operations(): void
    {
        $client = new Client;
        $curated = [];

        foreach ((new ReflectionClass(Client::class))->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getName() === 'configuration') {
                continue;
            }

            $curated = array_merge($curated, $this->operationNames(get_class($property->getValue($client))));
        }

        $generated = [];
        $apiFiles = glob(__DIR__.'/../src/OpenAPI/Api/*.php') ?: [];
        foreach ($apiFiles as $apiFile) {
            $api = 'Plainrouter\\OpenAPI\\Api\\'.pathinfo($apiFile, PATHINFO_FILENAME);
            $generated = array_merge($generated, $this->operationNames($api));
        }

        sort($curated);
        sort($generated);

        $missing = array_values(array_diff($generated, $curated));
        $unexpected = array_values(array_diff($curated, $generated));
        $this->assertSame(
            $generated,
            $curated,
            'Curated operations must match generated operations. Missing generated operations: '
                .implode(', ', $missing).'; unexpected curated operations: '.implode(', ', $unexpected),
        );

        $this->assertSame(['actionsApiPropose'], $this->operationNames(ActionProposalApiApi::class));
        $this->assertSame(['actionsApiDryRun'], $this->operationNames(ActionDryRunApiApi::class));
        $this->assertSame(
            ['actionsApiBatch', 'actionsApiDecisionReceipt', 'actionsApiIndex', 'actionsApiPolicy', 'actionsApiShow'],
            $this->operationNames(ActionReadApiApi::class),
        );
        $this->assertSame(
            ['actionsRulesIndex', 'actionsRulesShow', 'actionsRulesStore', 'actionsRulesUpdate'],
            $this->operationNames(ActionRuleApiApi::class),
        );
        $this->assertSame(['agentContext'], $this->operationNames(AgentContextApi::class));
        $this->assertSame(['getAttributionRecord'], $this->operationNames(AttributionRecordApi::class));
        $this->assertSame(['getAuditEvents', 'verifyAuditEvents'], $this->operationNames(ActionAuditExportApiApi::class));
        $this->assertSame(['getCookieDeclaration'], $this->operationNames(CookieDeclarationApi::class));
        $this->assertSame(
            ['launchCreativesIndex', 'launchCreativesShow', 'launchCreativesStatus', 'showCreativeUrlImport', 'storeCreative', 'storeCreativeFromUrl'],
            $this->operationNames(CreativeApi::class),
        );
        $this->assertSame(
            ['launchPoliciesIndex', 'launchPoliciesRetire', 'launchPoliciesStore'],
            $this->operationNames(LaunchPolicyApi::class),
        );
        $this->assertSame(
            ['launchPlansCopy', 'launchPlansExecute', 'launchPlansIndex', 'launchPlansShow', 'launchPlansStore', 'launchPlansUpdate', 'launchPlansValidate'],
            $this->operationNames(DeploymentPlanApi::class),
        );
        $this->assertSame(
            ['createEvent', 'getEvent', 'verifySignalIngestion'],
            $this->operationNames(EventApi::class),
        );
        $this->assertSame(
            [
                'deleteUserData',
                'getEmqReport',
                'getReconciliationReport',
                'listEvents',
                'listEventsByCursor',
                'replayDeliveries',
                'sendTestPurchase',
                'setDestinationTestMode',
            ],
            $this->operationNames(OperationsApi::class),
        );
        $this->assertSame(['getAccountInventory', 'getInventoryMetrics'], $this->operationNames(MetaInventoryExposureApi::class));
        $this->assertSame(
            [
                'getArrivalsComparison',
                'getCacByChannel',
                'getConversionJourneys',
                'getMonthlyStatements',
                'getReportRowsArrivalsWindow',
                'getReportRowsChannels',
                'getReportRowsMonthlyStatements',
            ],
            $this->operationNames(SignalsExportApi::class),
        );
        $this->assertSame(['listWorkspaces'], $this->operationNames(CredentialWorkspaceApi::class));
    }

    public function test_targets_the_vendored_contract_version(): void
    {
        $contract = json_decode(
            (string) file_get_contents(__DIR__.'/../../../spec/openapi.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame($contract['info']['version'], Version::CONTRACT);
    }

    public function test_configures_base_url_token_and_user_agent(): void
    {
        $client = new Client(
            token: 'tracker-secret',
            baseUrl: 'http://localhost:4567/custom/v1/',
            userAgent: 'test-agent/1',
        );

        $this->assertSame('http://localhost:4567/custom/v1', $client->configuration->getHost());
        $this->assertSame('tracker-secret', $client->configuration->getAccessToken());
        $this->assertSame('test-agent/1', $client->configuration->getUserAgent());
        $this->assertSame($client->configuration, $client->events->getConfig());
        $this->assertSame($client->configuration, $client->operations->getConfig());
        $this->assertSame($client->configuration, $client->creatives->getConfig());
        $this->assertSame($client->configuration, $client->plans->getConfig());
        $this->assertSame($client->configuration, $client->launchPolicies->getConfig());
    }

    public function test_uses_safe_defaults(): void
    {
        $client = new Client;

        $this->assertSame(Client::DEFAULT_BASE_URL, $client->configuration->getHost());
        $this->assertSame('plainrouter-php/'.Version::SDK, $client->configuration->getUserAgent());
        $this->assertSame('', $client->configuration->getAccessToken());
    }

    #[DataProvider('ambiguousBaseUrls')]
    public function test_rejects_ambiguous_base_urls(string $baseUrl): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Client(baseUrl: $baseUrl);
    }

    /**
     * @return list<array{string}>
     */
    public static function ambiguousBaseUrls(): array
    {
        return [
            ['plainrouter.com/api/v1'],
            ['https://example.com/api?token=secret'],
            ['https://example.com/api#fragment'],
            ['ftp://example.com/api'],
        ];
    }

    public function test_sends_the_tracker_secret_as_a_bearer_token(): void
    {
        $client = $this->stubbedClient([new Response(401, ['Content-Type' => 'application/json'], '{"message":"Unauthenticated."}')], 'tracker-secret');

        try {
            $client->operations->listEvents();
            $this->fail('Expected an API exception.');
        } catch (ApiException $exception) {
            $this->assertSame(401, $exception->getCode());
        }

        $request = $this->history[0]['request'];
        $this->assertSame('Bearer tracker-secret', $request->getHeaderLine('Authorization'));
        $this->assertSame('/api/v1/dashboard/events', $request->getUri()->getPath());
        $this->assertSame('plainrouter-php/'.Version::SDK, $request->getHeaderLine('User-Agent'));
    }

    public function test_zero_auth_cookie_declaration_does_not_send_an_authorization_header(): void
    {
        $client = $this->stubbedClient([new Response(404, ['Content-Type' => 'application/json'], '{"message":"Not found."}')]);

        try {
            $client->cookieDeclarations->getCookieDeclaration('pk_live_00000000000000000000000000000001');
            $this->fail('Expected an API exception.');
        } catch (ApiException $exception) {
            $this->assertSame(404, $exception->getCode());
        }

        $this->assertFalse($this->history[0]['request']->hasHeader('Authorization'));
    }

    public function test_rejects_visitor_id_without_captured_at_before_making_a_call(): void
    {
        $client = $this->stubbedClient([new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED)], 'tracker-secret');

        try {
            $client->events->createEvent([
                'event_name' => 'Purchase',
                'consent_basis' => 'consent',
                'visitor_id' => 'visitor-123',
            ]);
            $this->fail('Expected the body to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertMatchesRegularExpression('/consent\.captured_at/', $exception->getMessage());
            $this->assertMatchesRegularExpression('/required|missing/', $exception->getMessage());
        }

        $this->assertSame([], $this->history);
    }

    #[DataProvider('invalidCaptureTimes')]
    public function test_rejects_an_invalid_captured_at_before_making_a_call(string $capturedAt): void
    {
        $client = $this->stubbedClient([new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED)], 'tracker-secret');

        try {
            $client->events->createEvent([
                'event_name' => 'Purchase',
                'consent_basis' => 'consent',
                'user_data' => ['em' => 'hashed-email'],
                'consent' => ['captured_at' => $capturedAt],
            ]);
            $this->fail('Expected the body to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertMatchesRegularExpression('/consent\.captured_at/', $exception->getMessage());
            $this->assertMatchesRegularExpression('/invalid|format|ISO/', $exception->getMessage());
        }

        $this->assertSame([], $this->history);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCaptureTimes(): array
    {
        return [
            'space separator' => ['2026-08-19 12:34:56+02:00'],
            'missing offset' => ['2026-08-19T12:34:56'],
            'impossible date' => ['2026-02-30T12:34:56Z'],
            'impossible hour' => ['2026-08-19T24:00:00Z'],
            'seven fraction digits' => ['2026-08-19T12:34:56.1234567Z'],
            'trailing newline' => ["2026-08-19T12:34:56Z\n"],
        ];
    }

    public function test_sends_a_valid_captured_at_byte_identical_to_input(): void
    {
        $client = $this->stubbedClient([new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED)], 'tracker-secret');

        $client->events->createEvent([
            'event_name' => 'Purchase',
            'consent_basis' => 'consent',
            'visitor_id' => 'visitor-123',
            'consent' => ['captured_at' => self::VALID_CAPTURED_AT],
        ]);

        $this->assertStringContainsString(
            '"captured_at":"'.self::VALID_CAPTURED_AT.'"',
            (string) $this->history[0]['request']->getBody(),
        );
    }

    public function test_sends_events_without_identity_when_captured_at_is_absent(): void
    {
        $client = $this->stubbedClient([
            new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED),
            new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED),
        ], 'tracker-secret');

        $client->events->createEvent(['event_name' => 'Purchase', 'consent_basis' => 'consent']);
        $client->events->createEvent([
            'event_name' => 'Purchase',
            'consent_basis' => 'consent',
            'visitor_id' => null,
            'user_data' => null,
        ]);

        $this->assertCount(2, $this->history);
    }

    public function test_validates_the_async_create_event_path_too(): void
    {
        $client = $this->stubbedClient([new Response(202, ['Content-Type' => 'application/json'], self::ACCEPTED)], 'tracker-secret');

        $this->expectException(InvalidArgumentException::class);

        $client->events->createEventAsync([
            'event_name' => 'Purchase',
            'consent_basis' => 'consent',
            'visitor_id' => 'visitor-123',
        ]);
    }

    public function test_returns_a_typed_202_response(): void
    {
        $body = '{"event_id":"event-123","duplicate":false,"warnings":[{"code":"consent_captured_at_invalid","message":"Consent capture time was invalid."}]}';
        $client = $this->stubbedClient([new Response(202, ['Content-Type' => 'application/json'], $body)], 'tracker-secret');

        $result = $client->events->createEvent(['event_name' => 'Purchase', 'consent_basis' => 'consent']);

        $this->assertInstanceOf(CreateEvent202Response::class, $result);
        $this->assertSame('event-123', $result->getEventId());
        $this->assertSame([], $result->listInvalidProperties());
    }

    public function test_policy_model_parses_the_current_response_and_flags_an_invalid_mode(): void
    {
        $data = [
            'id' => null,
            'workspace_id' => 1,
            'execution_mode' => 'full',
            'agent_mode' => 'full',
            'auto_permissions' => [
                'pause' => true,
                'activate_ad' => false,
                'activate_campaign_or_ad_set' => false,
                'lower_budget' => true,
                'raise_budget' => false,
                'upload_image' => true,
                'create_paused_ad' => true,
                'create_or_duplicate_ad_set' => false,
                'create_campaign' => false,
                'create_automation' => false,
                'edit_automation' => false,
                'turn_on_automation' => false,
            ],
            'outcome_check_after_hours' => 24,
            'anomaly_threshold_percent' => '20.00',
        ];

        $policy = ObjectSerializer::deserialize(json_encode(['data' => $data]), ActionPolicyRead::class);
        $this->assertInstanceOf(ActionPolicyRead::class, $policy);
        $this->assertSame([], $policy->getData()->listInvalidProperties());
        $this->assertSame('full', $policy->getData()->getExecutionMode());

        $this->expectException(InvalidArgumentException::class);
        $policy->getData()->setExecutionMode('unknown_mode');
    }

    public function test_store_creative_from_url_returns_202_pending_import(): void
    {
        $pending = [
            'import' => [
                'id' => '01jtest0000000000000000001',
                'status' => 'pending',
                'outcome' => null,
                'creative' => null,
                'error' => null,
                'created_at' => '2026-12-05T12:00:00Z',
                'updated_at' => '2026-12-05T12:00:00Z',
            ],
        ];
        $client = $this->stubbedClient([
            new Response(202, ['Content-Type' => 'application/json'], json_encode($pending, JSON_THROW_ON_ERROR)),
        ], 'creative-writer-test-token');

        $request = new StoreCreativeFromUrlRequest([
            'url' => 'https://cdn.example.test/ad.jpg',
            'source_ref' => 'brief-1',
            'tags' => new StoreCreativeFromUrlRequestTags([
                'generator' => 'studio-a',
                'generator_job' => 'render-42',
            ]),
        ]);
        [$result, $status] = $client->creatives->storeCreativeFromUrlWithHttpInfo(1, $request);

        $this->assertSame(202, $status);
        $this->assertInstanceOf(CreativeUrlImportRead::class, $result);
        $this->assertSame('01jtest0000000000000000001', $result->getImport()->getId());
        $this->assertSame('pending', $result->getImport()->getStatus());
        $this->assertNull($result->getImport()->getOutcome());
        $this->assertNull($result->getImport()->getCreative());
        $this->assertNull($result->getImport()->getError());
        $this->assertSame('POST', $this->history[0]['request']->getMethod());
        $this->assertSame('/api/v1/workspaces/1/admin/creatives/from-url', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('Bearer creative-writer-test-token', $this->history[0]['request']->getHeaderLine('Authorization'));
    }

    public function test_show_creative_url_import_reads_done_and_failed_states(): void
    {
        $done = [
            'import' => [
                'id' => '01jtest0000000000000000001',
                'status' => 'done',
                'outcome' => 'created',
                'creative' => [
                    'id' => '01jtest0000000000000000099',
                    'fingerprint' => 'sha256:abc123',
                    'type' => 'image',
                    'mime_type' => 'image/jpeg',
                    'byte_size' => 4096,
                    'width' => 1080,
                    'height' => 1080,
                    'aspect_ratio' => 1.0,
                    'duration_ms' => null,
                    'original_filename' => 'ad.jpg',
                    'source_ref' => 'brief-1',
                    'tags' => ['generator' => 'studio-a', 'generator_job' => 'render-42'],
                    'status' => 'draft',
                    'created_at' => '2026-12-05T12:00:01Z',
                    'updated_at' => '2026-12-05T12:00:01Z',
                ],
                'error' => null,
                'created_at' => '2026-12-05T12:00:00Z',
                'updated_at' => '2026-12-05T12:00:01Z',
            ],
        ];
        $failed = [
            'import' => [
                'id' => '01jtest0000000000000000002',
                'status' => 'failed',
                'outcome' => null,
                'creative' => null,
                'error' => [
                    'code' => 'content_byte_cap_exceeded',
                    'message' => 'The downloaded file exceeded the size limit.',
                ],
                'created_at' => '2026-12-05T12:00:00Z',
                'updated_at' => '2026-12-05T12:00:02Z',
            ],
        ];
        $client = $this->stubbedClient([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($done, JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode($failed, JSON_THROW_ON_ERROR)),
        ], 'creative-reader-test-token');

        [$doneResult, $doneStatus] = $client->creatives->showCreativeUrlImportWithHttpInfo(1, '01jtest0000000000000000001');
        $this->assertSame(200, $doneStatus);
        $this->assertInstanceOf(CreativeUrlImportRead::class, $doneResult);
        $this->assertSame('done', $doneResult->getImport()->getStatus());
        $this->assertSame('created', $doneResult->getImport()->getOutcome());
        $this->assertSame('01jtest0000000000000000099', $doneResult->getImport()->getCreative()->getId());
        $this->assertNull($doneResult->getImport()->getError());

        [$failedResult, $failedStatus] = $client->creatives->showCreativeUrlImportWithHttpInfo(1, '01jtest0000000000000000002');
        $this->assertSame(200, $failedStatus);
        $this->assertInstanceOf(CreativeUrlImportRead::class, $failedResult);
        $this->assertSame('failed', $failedResult->getImport()->getStatus());
        $this->assertNull($failedResult->getImport()->getCreative());
        $this->assertSame('content_byte_cap_exceeded', $failedResult->getImport()->getError()->getCode());
        $this->assertSame('The downloaded file exceeded the size limit.', $failedResult->getImport()->getError()->getMessage());

        $this->assertSame('/api/v1/workspaces/1/admin/creatives/imports/01jtest0000000000000000001', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('/api/v1/workspaces/1/admin/creatives/imports/01jtest0000000000000000002', $this->history[1]['request']->getUri()->getPath());
    }

    public function test_creative_url_import_model_flags_a_response_missing_required_fields(): void
    {
        $missingImport = ObjectSerializer::deserialize('{}', CreativeUrlImportRead::class);
        $this->assertInstanceOf(CreativeUrlImportRead::class, $missingImport);
        $this->assertContains("'import' can't be null", $missingImport->listInvalidProperties());

        $missingStatus = ObjectSerializer::deserialize('{"import":{"id":"01jtest0000000000000000001"}}', CreativeUrlImportRead::class);
        $this->assertInstanceOf(CreativeUrlImportRead::class, $missingStatus);
        $this->assertContains("'status' can't be null", $missingStatus->getImport()->listInvalidProperties());
    }

    public function test_events_keeps_the_server_capture_time_pattern(): void
    {
        $this->assertSame(
            '/\A(?<datetime>\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2})(?:\.(?<fraction>\d{1,6}))?(?<offset>Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)\z/',
            Events::CAPTURED_AT_PATTERN,
        );
    }

    /**
     * @param  list<Response>  $responses
     */
    private function stubbedClient(array $responses, ?string $token = null): Client
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new Client(token: $token, httpClient: new HttpClient(['handler' => $stack]));
    }

    /**
     * @param  class-string  $api
     * @return list<string>
     */
    private function operationNames(string $api): array
    {
        $names = [];

        foreach ((new ReflectionClass($api))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (str_ends_with($method->getName(), 'WithHttpInfo') && ! str_ends_with($method->getName(), 'AsyncWithHttpInfo')) {
                $names[] = substr($method->getName(), 0, -strlen('WithHttpInfo'));
            }
        }

        sort($names);

        return $names;
    }
}
