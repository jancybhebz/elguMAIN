<?php

namespace App\Services;

use App\Models\CimsRegistryModel;
use App\Services\Fleet\FleetService;
use App\Services\Ims\ImsService;
use App\Services\Waterworks\WaterworksService;
use Config\Services;
use Throwable;

class DashboardService
{
    public const DEFAULT_LATITUDE = 14.3653;
    public const DEFAULT_LONGITUDE = 121.4847;
    public const DEFAULT_LOCATION_LABEL = 'Paete, Laguna';

    /**
     * Extract a friendly first name from the authenticated user's profile.
     */
    public function extractFirstName(?array $user): string
    {
        if (! is_array($user)) {
            return 'User';
        }

        $fullname = trim((string) ($user['fullname'] ?? ''));
        if ($fullname !== '') {
            $parts = preg_split('/\s+/u', $fullname, -1, PREG_SPLIT_NO_EMPTY);
            if (is_array($parts) && $parts !== []) {
                return $parts[0];
            }
        }

        $username = trim((string) ($user['username'] ?? ''));
        if ($username !== '') {
            if (str_contains($username, '@')) {
                $local = trim((string) strstr($username, '@', true));
                if ($local !== '') {
                    return $local;
                }
            }

            return $username;
        }

        return 'User';
    }

    /**
     * Collect accessible top-level module slugs for the user's role.
     *
     * @return array<string, true>
     */
    public function getAccessibleModules(array $menuCategories, int $roleId): array
    {
        if ($roleId <= 0) {
            return [];
        }

        helper('menu');
        $modules = [];
        foreach ($menuCategories as $category) {
            $categoryId = (int) ($category['menuCategoryID'] ?? $category['id'] ?? 0);
            if ($categoryId <= 0 || ! function_exists('getMenu')) {
                continue;
            }

            foreach (getMenu($categoryId, $roleId) as $menu) {
                $url = trim((string) ($menu['url'] ?? ''), '/');
                if ($url === '') {
                    continue;
                }

                $firstSegment = strtolower(explode('/', $url)[0]);
                $modules[$firstSegment] = true;
            }
        }

        return $modules;
    }

    /**
     * Build role-aware KPI cards, recent transactions, and quick actions for the main dashboard.
     */
    public function getSummaryForUser(?array $user, array $menuCategories): array
    {
        $roleId  = (int) ($user['role'] ?? $user['role_id'] ?? 0);
        $modules = $this->getAccessibleModules($menuCategories, $roleId);

        $kpis               = [];
        $recentTransactions = [];
        $quickActions       = [];

        if (isset($modules['transaction-documents'])) {
            try {
                $tdms = (new TransactionDocumentService())->dashboard();
                $open = (int) ($tdms['open'] ?? 0);
                $overdue = (int) ($tdms['overdue'] ?? 0);
                $kpis[] = [
                    'module'   => 'transaction-documents',
                    'title'    => 'Open Transactions',
                    'value'    => number_format($open),
                    'subtitle' => $overdue > 0 ? number_format($overdue) . ' past SLA' : 'All within SLA',
                    'icon'     => 'file-text',
                    'tone'     => $overdue > 0 ? 'warning' : 'primary',
                    'url'      => 'transaction-documents',
                ];
                $recentTransactions = array_slice((array) ($tdms['recent'] ?? []), 0, 6);
                $quickActions[] = ['label' => 'Transaction & Documents', 'icon' => 'file-text', 'url' => 'transaction-documents'];
            } catch (Throwable) {
                // Ignore if module tables are unavailable
            }
        }

        if (isset($modules['cims'])) {
            try {
                $cims = (new CimsRegistryModel())->dashboardStats();
                $activeCitizens = (int) ($cims['citizens']['active'] ?? 0);
                $households = (int) ($cims['households'] ?? 0);
                $kpis[] = [
                    'module'   => 'cims',
                    'title'    => 'Registered Citizens',
                    'value'    => number_format($activeCitizens),
                    'subtitle' => number_format($households) . ' active households',
                    'icon'     => 'users',
                    'tone'     => 'info',
                    'url'      => 'cims',
                ];
                $quickActions[] = ['label' => 'CIMS Registry', 'icon' => 'users', 'url' => 'cims'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['treasury'])) {
            try {
                $treasury = (new TreasuryService())->dashboard();
                $today = (float) ($treasury['today'] ?? 0);
                $month = (float) ($treasury['month'] ?? 0);
                $kpis[] = [
                    'module'   => 'treasury',
                    'title'    => 'Collections Today',
                    'value'    => '₱' . number_format($today, 2),
                    'subtitle' => '₱' . number_format($month, 2) . ' this month',
                    'icon'     => 'dollar-sign',
                    'tone'     => 'success',
                    'url'      => 'treasury',
                ];
                $quickActions[] = ['label' => 'Treasury & Finance', 'icon' => 'dollar-sign', 'url' => 'treasury'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['business-permits'])) {
            try {
                $bp = (new BusinessPermitService())->dashboard();
                $activePermits = (int) ($bp['active_permits'] ?? 0);
                $openCases = (int) ($bp['open_cases'] ?? 0);
                $kpis[] = [
                    'module'   => 'business-permits',
                    'title'    => 'Active Business Permits',
                    'value'    => number_format($activePermits),
                    'subtitle' => number_format($openCases) . ' open cases',
                    'icon'     => 'briefcase',
                    'tone'     => 'primary',
                    'url'      => 'business-permits',
                ];
                $quickActions[] = ['label' => 'Business Permits', 'icon' => 'briefcase', 'url' => 'business-permits'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['waterworks'])) {
            try {
                $ww = (new WaterworksService())->dashboard();
                $activeAccounts = (int) ($ww['active'] ?? 0);
                $openRequests = (int) ($ww['open_requests'] ?? 0);
                $kpis[] = [
                    'module'   => 'waterworks',
                    'title'    => 'Waterworks Accounts',
                    'value'    => number_format($activeAccounts),
                    'subtitle' => number_format($openRequests) . ' open service requests',
                    'icon'     => 'droplet',
                    'tone'     => 'info',
                    'url'      => 'waterworks',
                ];
                $quickActions[] = ['label' => 'Waterworks', 'icon' => 'droplet', 'url' => 'waterworks'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['ims'])) {
            try {
                $ims = (new ImsService())->dashboard();
                $openRequests = (int) ($ims['open_requests'] ?? $ims['openRequests'] ?? 0);
                $overdueRequests = (int) ($ims['overdue_requests'] ?? $ims['overdueRequests'] ?? 0);
                $kpis[] = [
                    'module'   => 'ims',
                    'title'    => 'Open IT Requests',
                    'value'    => number_format($openRequests),
                    'subtitle' => $overdueRequests > 0 ? number_format($overdueRequests) . ' overdue' : 'On schedule',
                    'icon'     => 'monitor',
                    'tone'     => $overdueRequests > 0 ? 'danger' : 'secondary',
                    'url'      => 'ims',
                ];
                $quickActions[] = ['label' => 'IMS Workspace', 'icon' => 'monitor', 'url' => 'ims'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['public-market'])) {
            try {
                $pm = (new PublicMarketService())->dashboard();
                $occupied = (int) ($pm['occupied'] ?? 0);
                $stalls = (int) ($pm['stalls'] ?? 0);
                $kpis[] = [
                    'module'   => 'public-market',
                    'title'    => 'Occupied Market Stalls',
                    'value'    => number_format($occupied) . ' / ' . number_format($stalls),
                    'subtitle' => number_format((int) ($pm['expiring'] ?? 0)) . ' leases expiring soon',
                    'icon'     => 'shopping-bag',
                    'tone'     => 'primary',
                    'url'      => 'public-market',
                ];
                $quickActions[] = ['label' => 'Public Market', 'icon' => 'shopping-bag', 'url' => 'public-market'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['fleet'])) {
            try {
                $fleet = (new FleetService())->get_dashboard_summary();
                $activeTrips = (int) ($fleet['active_trip_tickets'] ?? 0);
                $activeVehicles = (int) ($fleet['active_vehicles'] ?? 0);
                $kpis[] = [
                    'module'   => 'fleet',
                    'title'    => 'Active Trip Tickets',
                    'value'    => number_format($activeTrips),
                    'subtitle' => number_format($activeVehicles) . ' active vehicles',
                    'icon'     => 'truck',
                    'tone'     => 'secondary',
                    'url'      => 'fleet',
                ];
                $quickActions[] = ['label' => 'Fleet Management', 'icon' => 'truck', 'url' => 'fleet'];
            } catch (Throwable) {
            }
        }

        return [
            'kpis'               => $kpis,
            'recentTransactions' => $recentTransactions,
            'quickActions'       => array_slice($quickActions, 0, 8),
        ];
    }

    /**
     * Fetch current weather via Open-Meteo with 10-minute caching and safe fallback.
     */
    public function getWeather(?float $lat = null, ?float $lon = null): array
    {
        $isCustomLocation = $this->isValidCoordinates($lat, $lon);
        $targetLat = $isCustomLocation ? (float) $lat : self::DEFAULT_LATITUDE;
        $targetLon = $isCustomLocation ? (float) $lon : self::DEFAULT_LONGITUDE;
        $locationLabel = $isCustomLocation ? 'Your Current Location' : self::DEFAULT_LOCATION_LABEL;

        $cacheKey = sprintf('dashboard_weather_%s_%s', number_format($targetLat, 2, '.', ''), number_format($targetLon, 2, '.', ''));
        $cache = Services::cache();
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            $cached['locationLabel']    = $locationLabel;
            $cached['isCustomLocation'] = $isCustomLocation;

            return $cached;
        }

        try {
            $client = Services::curlrequest(['timeout' => 5]);
            $response = $client->get('https://api.open-meteo.com/v1/forecast', [
                'query' => [
                    'latitude'  => number_format($targetLat, 4, '.', ''),
                    'longitude' => number_format($targetLon, 4, '.', ''),
                    'current'   => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                    'timezone'  => 'auto',
                ],
                'http_errors' => false,
            ]);

            if ($response->getStatusCode() !== 200) {
                return $this->unavailableWeather($locationLabel, $isCustomLocation);
            }

            $payload = json_decode((string) $response->getBody(), true);
            $current = is_array($payload['current'] ?? null) ? $payload['current'] : null;
            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                return $this->unavailableWeather($locationLabel, $isCustomLocation);
            }

            $wmo = self::mapWmoWeatherCode((int) ($current['weather_code'] ?? -1));
            $result = [
                'available'        => true,
                'temperature'      => round((float) $current['temperature_2m'], 1),
                'unit'             => '°C',
                'condition'        => $wmo['label'],
                'icon'             => $wmo['icon'],
                'humidity'         => isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
                'windSpeed'        => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                'locationLabel'    => $locationLabel,
                'isCustomLocation' => $isCustomLocation,
                'updatedAt'        => (string) ($current['time'] ?? date('H:i')),
            ];

            $cache->save($cacheKey, $result, 600);

            return $result;
        } catch (Throwable) {
            return $this->unavailableWeather($locationLabel, $isCustomLocation);
        }
    }

    public function isValidCoordinates(?float $lat, ?float $lon): bool
    {
        if ($lat === null || $lon === null) {
            return false;
        }

        if (is_nan($lat) || is_nan($lon)) {
            return false;
        }

        return $lat >= -90.0 && $lat <= 90.0 && $lon >= -180.0 && $lon <= 180.0;
    }

    /**
     * Map Open-Meteo WMO weather interpretation codes to human labels and Feather icons.
     *
     * @return array{label: string, icon: string}
     */
    public static function mapWmoWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['label' => 'Clear sky', 'icon' => 'sun'],
            in_array($code, [1, 2], true) => ['label' => 'Partly cloudy', 'icon' => 'cloud'],
            $code === 3 => ['label' => 'Overcast', 'icon' => 'cloud'],
            in_array($code, [45, 48], true) => ['label' => 'Foggy', 'icon' => 'cloud'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['label' => 'Drizzle', 'icon' => 'cloud-drizzle'],
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => ['label' => 'Rainy', 'icon' => 'cloud-rain'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['label' => 'Snow', 'icon' => 'cloud-snow'],
            in_array($code, [95, 96, 99], true) => ['label' => 'Thunderstorm', 'icon' => 'cloud-lightning'],
            default => ['label' => 'Weather update', 'icon' => 'cloud'],
        };
    }

    private function unavailableWeather(string $locationLabel, bool $isCustomLocation): array
    {
        return [
            'available'        => false,
            'temperature'      => null,
            'unit'             => '°C',
            'condition'        => 'Weather unavailable',
            'icon'             => 'cloud-off',
            'humidity'         => null,
            'windSpeed'        => null,
            'locationLabel'    => $locationLabel,
            'isCustomLocation' => $isCustomLocation,
            'updatedAt'        => date('H:i'),
        ];
    }
}
