<?php

namespace App\Providers;

use App\Database\Connectors\DwhRedshiftConnector;
use App\Database\Connectors\GssSafePostgresConnector;
use App\Models\CctvData;
use Illuminate\Database\Connection;
use Illuminate\Database\PostgresConnection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register ChatbotRuleService as singleton
        $this->app->singleton(\App\Services\Besigma\BesigmaTunnelService::class);
        $this->app->singleton(\App\Services\ChatbotRuleService::class);
        $this->app->bind(
            \App\Services\Dms\DmsDashboardDataSource::class,
            \App\Services\DmsMonitoring\DmsAlertMonitoringDataReader::class
        );

        $this->app->bind(
            \App\Services\ControlRoom\Reference\LocationReaderContract::class,
            \App\Services\ControlRoom\Reference\LocationReader::class
        );

        $this->app->bind('db.connector.pgsql', GssSafePostgresConnector::class);
        $this->app->bind('db.connector.redshift', DwhRedshiftConnector::class);
        Connection::resolverFor('redshift', function ($connection, $database, $prefix, $config) {
            return new PostgresConnection($connection, $database, $prefix, $config);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->ensureOpenSslCaBundle();
        $this->app->make(\App\Services\Besigma\BesigmaTunnelService::class)->applyRuntimeConfig();

        // 🔑 Force HTTPS untuk semua URL (asset, action form, redirect) bila
        // production, APP_URL https, atau FORCE_HTTPS=true. Di belakang
        // proxy/WAF yang memutus TLS, request terbaca http dan action form
        // ikut http → Chrome memberi peringatan "information ... not secure".
        if ($this->app->environment('production')
            || str_starts_with((string) config('app.url'), 'https://')
            || config('app.force_https')) {
            URL::forceScheme('https');
        }

        Schema::defaultStringLength(191);
        
        // Share control room data to sidebar
        View::composer('layouts.sidebarWmsAdmin', function ($view) {
            $controlRooms = CctvData::select('control_room')
                ->whereNotNull('control_room')
                ->where('control_room', '!=', '')
                ->distinct()
                ->orderBy('control_room')
                ->get()
                ->map(function ($item) {
                    $controlRoom = $item->control_room;
                    $cctvList = CctvData::where('control_room', $controlRoom)
                        ->orderBy('nama_cctv')
                        ->get(['id', 'no_cctv', 'nama_cctv', 'lokasi_pemasangan', 'status', 'kondisi', 'link_akses']);
                    
                    return [
                        'name' => $controlRoom,
                        'cctv_count' => $cctvList->count(),
                        'cctv_list' => $cctvList->map(function ($cctv) {
                            return [
                                'id' => $cctv->id,
                                'no_cctv' => $cctv->no_cctv,
                                'nama_cctv' => $cctv->nama_cctv,
                                'lokasi_pemasangan' => $cctv->lokasi_pemasangan,
                                'status' => $cctv->status,
                                'kondisi' => $cctv->kondisi,
                                'link_akses' => $cctv->link_akses,
                            ];
                        })->toArray(),
                    ];
                });
            
            $view->with('controlRooms', $controlRooms);
        });

        // Badge jumlah (navnum) di sidebar OASe: total event & finding belum
        // closed, di-scope per akses user yang sama dengan Event Planner /
        // Findings & CAPA (lihat App\Services\OASe\OaseAccessScope), meniru
        // nav-eventcount/nav-findcount pada public/theme-viho/index.html.
        View::composer('layouts.oase.sidebar', function ($view) {
            $user = auth()->user();

            if (!$user) {
                $view->with(['navEventCount' => 0, 'navFindCount' => 0]);

                return;
            }

            $scope = new \App\Services\OASe\OaseAccessScope($user);

            $navEventCount = \App\Models\OASe\OaseEvent::query()
                ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
                ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->where('assessor_user_id', $user->getKey()))
                ->count();

            // Findings & CAPA SELALU dibatasi ke event milik user yang login
            // (lihat OaseFindingController), lepas dari permission — badge-nya
            // harus mengikuti aturan yang sama supaya tidak selisih dengan isi
            // halamannya.
            $navFindCount = \App\Models\OASe\OaseFinding::query()
                ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
                ->whereHas('event', fn ($eq) => $eq->where('assessor_user_id', $user->getKey()))
                ->where('status', '!=', 'closed')
                ->count();

            $view->with(['navEventCount' => $navEventCount, 'navFindCount' => $navFindCount]);
        });

        \App\Models\ControlRoom\SchedulePlan::observe(\App\Observers\ControlRoom\SchedulePlanObserver::class);
    }

    /**
     * Pastikan OpenSSL punya CA bundle (sering kosong di Laragon Windows),
     * supaya STARTTLS SMTP tidak gagal "certificate verify failed".
     */
    private function ensureOpenSslCaBundle(): void
    {
        if (ini_get('openssl.cafile')) {
            return;
        }

        $candidates = [
            'C:\\laragon\\etc\\ssl\\cacert.pem',
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'cacert.pem',
        ];

        foreach ($candidates as $caFile) {
            if (is_file($caFile)) {
                ini_set('openssl.cafile', $caFile);
                break;
            }
        }
    }
}