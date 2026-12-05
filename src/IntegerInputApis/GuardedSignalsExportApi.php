<?php

declare(strict_types=1);

namespace Plainrouter\IntegerInputApis;

use Plainrouter\IntegerInputGuard;

/** Generated from spec/openapi.json by scripts/generate-php-integer-apis.mjs. */
class GuardedSignalsExportApi extends \Plainrouter\OpenAPI\Api\SignalsExportApi
{
    public function getConversionJourneysRequest($workspace, $account_id = null, $from = null, $to = null, $model = 'position_based', $lookback = 90, $level = 'platform', $conversion_kinds = null, $limit = 50, $cursor = null, string $contentType = self::contentTypes['getConversionJourneys'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/conversion-journeys', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getConversionJourneysRequest(...func_get_args());
    }

    public function getCacByChannelRequest($workspace, $account_id = null, $from = null, $to = null, $model = 'position_based', $lookback = 90, $level = 'platform', $conversion_kind = 'subscribed', string $contentType = self::contentTypes['getCacByChannel'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/cac-by-channel', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getCacByChannelRequest(...func_get_args());
    }

    public function getArrivalsComparisonRequest($workspace, $account_id = null, $days = 7, $months = null, string $contentType = self::contentTypes['getArrivalsComparison'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/arrivals-comparison', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getArrivalsComparisonRequest(...func_get_args());
    }

    public function getMonthlyStatementsRequest($workspace, $from = null, $to = null, $limit = 12, string $contentType = self::contentTypes['getMonthlyStatements'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/monthly-statements', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getMonthlyStatementsRequest(...func_get_args());
    }

    public function getReportRowsChannelsRequest($workspace, $account_id = null, $from = null, $to = null, $model = 'position_based', $lookback = 90, $level = 'platform', $conversion_kind = 'subscribed', string $contentType = self::contentTypes['getReportRowsChannels'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/report-rows/channels', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getReportRowsChannelsRequest(...func_get_args());
    }

    public function getReportRowsMonthlyStatementsRequest($workspace, $from = null, $to = null, $limit = 12, string $contentType = self::contentTypes['getReportRowsMonthlyStatements'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/report-rows/monthly-statements', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getReportRowsMonthlyStatementsRequest(...func_get_args());
    }

    public function getReportRowsArrivalsWindowRequest($workspace, $account_id = null, $days = 7, $months = null, string $contentType = self::contentTypes['getReportRowsArrivalsWindow'][0])
    {
        IntegerInputGuard::assertArguments('GET /workspaces/{workspace}/admin/report-rows/arrivals-window', self::class, __FUNCTION__, func_get_args(), null, []);
        return parent::getReportRowsArrivalsWindowRequest(...func_get_args());
    }
}
