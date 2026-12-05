<?php

namespace App\Livewire\Admin\Dashboard;

use App\Models\ActivityLog;
use App\Models\Client;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('admin::layouts.app')]
#[Title('Dashboard')]
class Overview extends Component
{
    public array $stats = [];
    public array $moduleStats = [];
    public array $chartData = [];
    public array $recentActivity = [];
    public array $recentClients = [];

    public function mount(): void
    {
        if (auth()->user()?->client) {
            $this->redirect(route('client.dashboard'), navigate: true);
            return;
        }

        $this->loadStats();
        $this->loadModuleStats();
        $this->loadChartData();
        $this->loadRecentActivity();
        $this->loadRecentClients();
    }

    private function loadStats(): void
    {
        $clientCount = Client::where('status', 'active')->count();
        $newClientsThisMonth = Client::whereMonth('created_at', now()->month)->count();

        $requestedToursCount = \App\Models\Itinerary::count();
        $newToursThisMonth = \App\Models\Itinerary::whereMonth('created_at', now()->month)->count();

        $leadsThisMonthCount = \App\Models\Lead::whereMonth('created_at', now()->month)->count();
        $leadsTotalCount = \App\Models\Lead::count();

        $logCount = ActivityLog::count();

        $this->stats = [
            [
                'label' => __('Active Clients'),
                'value' => number_format($clientCount),
                'change' => '+' . $newClientsThisMonth . ' ' . __('This month'),
                'positive' => true,
                'icon' => 'users',
                'gradient' => 'gradient-blue',
                'bg' => 'bg-indigo-50 dark:bg-indigo-900/20',
            ],
            [
                'label' => __('Requested Tours'),
                'value' => number_format($requestedToursCount),
                'change' => '+' . $newToursThisMonth . ' ' . __('This month'),
                'positive' => true,
                'icon' => 'globe',
                'gradient' => 'gradient-green',
                'bg' => 'bg-emerald-50 dark:bg-emerald-900/20',
            ],
            [
                'label' => __('Monthly Leads'),
                'value' => number_format($leadsThisMonthCount),
                'change' => round($leadsTotalCount > 0 ? ($leadsThisMonthCount / $leadsTotalCount) * 100 : 0) . ' % ' . __('of total leads'),
                'positive' => true,
                'icon' => 'funnel',
                'gradient' => 'gradient-orange',
                'bg' => 'bg-amber-50 dark:bg-amber-900/20',
            ],
            [
                'label' => __('Activity Logs'),
                'value' => number_format($logCount),
                'change' => ActivityLog::today()->count() . ' ' . __('today'),
                'positive' => null,
                'icon' => 'clipboard-list',
                'gradient' => 'gradient-purple',
                'bg' => 'bg-purple-50 dark:bg-purple-900/20',
            ],
        ];
    }

    private function loadModuleStats(): void
    {
        $user = auth()->user();

        $modules = [
            [
                'label' => __('Destinations'),
                'total' => \App\Models\Destination::count(),
                'sub' => \App\Models\Destination::where('is_active', true)->count() . ' ' . __('active'),
                'icon' => 'map-pin',
                'color' => 'text-emerald-600 bg-emerald-50 dark:bg-emerald-900/30 dark:text-emerald-400',
                'route' => route('admin.destinations.index'),
                'permission' => 'view destinations',
            ],
            [
                'label' => __('Tours & Packages'),
                'total' => \App\Models\Tour::count(),
                'sub' => \App\Models\Tour::whereMonth('created_at', now()->month)->count() . ' ' . __('this month'),
                'icon' => 'globe',
                'color' => 'text-indigo-600 bg-indigo-50 dark:bg-indigo-900/30 dark:text-indigo-400',
                'route' => route('admin.tours.index'),
                'permission' => 'view product',
            ],
            [
                'label' => __('Group Tours'),
                'total' => \App\Models\GroupTour::count(),
                'sub' => \App\Models\GroupTour::where('is_active', true)->count() . ' ' . __('active'),
                'icon' => 'user-group',
                'color' => 'text-sky-600 bg-sky-50 dark:bg-sky-900/30 dark:text-sky-400',
                'route' => route('admin.group-tours.index'),
                'permission' => 'view product',
            ],
            [
                'label' => __('Itineraries'),
                'total' => \App\Models\Itinerary::count(),
                'sub' => \App\Models\Itinerary::whereMonth('created_at', now()->month)->count() . ' ' . __('this month'),
                'icon' => 'map',
                'color' => 'text-amber-600 bg-amber-50 dark:bg-amber-900/30 dark:text-amber-400',
                'route' => route('itineraries.index'),
                'permission' => 'view itineraries',
            ],
            [
                'label' => __('Accommodations'),
                'total' => \App\Models\Accommodation::count(),
                'sub' => \App\Models\Accommodation::where('is_active', true)->count() . ' ' . __('active'),
                'icon' => 'building-office',
                'color' => 'text-teal-600 bg-teal-50 dark:bg-teal-900/30 dark:text-teal-400',
                'route' => route('admin.accommodations.index'),
                'permission' => 'view accommodations',
            ],
            [
                'label' => __('Activities'),
                'total' => \App\Models\Activity::count(),
                'sub' => \App\Models\Activity::where('is_active', true)->count() . ' ' . __('active'),
                'icon' => 'bolt',
                'color' => 'text-orange-600 bg-orange-50 dark:bg-orange-900/30 dark:text-orange-400',
                'route' => route('admin.activities.index'),
                'permission' => 'view tour activities',
            ],
            [
                'label' => __('Animals'),
                'total' => \App\Models\Animal::count(),
                'sub' => __('Wildlife directory'),
                'icon' => 'heart',
                'color' => 'text-rose-600 bg-rose-50 dark:bg-rose-900/30 dark:text-rose-400',
                'route' => route('admin.tours.animals'),
                'permission' => 'view product',
            ],
            [
                'label' => __('CRM Leads'),
                'total' => \App\Models\Lead::count(),
                'sub' => \App\Models\Lead::whereMonth('created_at', now()->month)->count() . ' ' . __('this month'),
                'icon' => 'funnel',
                'color' => 'text-purple-600 bg-purple-50 dark:bg-purple-900/30 dark:text-purple-400',
                'route' => route('crm.leads'),
                'permission' => 'view leads',
            ],
            [
                'label' => __('Estimations'),
                'total' => \App\Models\Estimation::count(),
                'sub' => \App\Models\Estimation::where('status', 'accepted')->count() . ' ' . __('accepted'),
                'icon' => 'document-text',
                'color' => 'text-blue-600 bg-blue-50 dark:bg-blue-900/30 dark:text-blue-400',
                'route' => route('estimations.index'),
                'permission' => 'view estimates',
            ],
            [
                'label' => __('Invoices'),
                'total' => \App\Models\Invoice::count(),
                'sub' => \App\Models\Invoice::where('status', 'paid')->count() . ' ' . __('paid'),
                'icon' => 'banknotes',
                'color' => 'text-green-600 bg-green-50 dark:bg-green-900/30 dark:text-green-400',
                'route' => route('invoices.index'),
                'permission' => 'view invoices',
            ],
            [
                'label' => __('Blog Posts'),
                'total' => \App\Models\Post::count(),
                'sub' => \App\Models\Post::where('is_published', true)->count() . ' ' . __('published'),
                'icon' => 'newspaper',
                'color' => 'text-pink-600 bg-pink-50 dark:bg-pink-900/30 dark:text-pink-400',
                'route' => route('cms.posts.index'),
                'permission' => 'view posts',
            ],
            [
                'label' => __('CMS Pages'),
                'total' => \App\Models\Page::count(),
                'sub' => \App\Models\Page::where('is_published', true)->count() . ' ' . __('published'),
                'icon' => 'document',
                'color' => 'text-slate-600 bg-slate-100 dark:bg-slate-800 dark:text-slate-300',
                'route' => route('cms.pages.index'),
                'permission' => 'view pages',
            ],
            [
                'label' => __('Reviews'),
                'total' => \App\Models\Review::count(),
                'sub' => \App\Models\Review::where('is_published', true)->count() . ' ' . __('published'),
                'icon' => 'star',
                'color' => 'text-yellow-600 bg-yellow-50 dark:bg-yellow-900/30 dark:text-yellow-400',
                'route' => route('cms.reviews.index'),
                'permission' => 'view pages',
            ],
            [
                'label' => __('Newsletter'),
                'total' => \App\Models\NewsletterSubscriber::count(),
                'sub' => \App\Models\NewsletterSubscriber::where('status', 'subscribed')->count() . ' ' . __('subscribed'),
                'icon' => 'envelope',
                'color' => 'text-cyan-600 bg-cyan-50 dark:bg-cyan-900/30 dark:text-cyan-400',
                'route' => route('crm.newsletters'),
                'permission' => 'view newsletters',
            ],
        ];

        $this->moduleStats = collect($modules)
            ->filter(fn ($m) => !$m['permission'] || ($user && $user->can($m['permission'])))
            ->values()
            ->all();
    }

    private function loadChartData(): void
    {
        $months = collect(range(6, 0))->map(function ($i) {
            $date = now()->subMonths($i);
            return [
                'month' => $date->format('M'),
                'clients' => \App\Models\Client::whereYear('created_at', $date->year)
                    ->whereMonth('created_at', $date->month)
                    ->count(),
            ];
        });

        $this->chartData = $months->toArray();
    }

    private function loadRecentActivity(): void
    {
        $this->recentActivity = ActivityLog::with('user')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($log) => [
                'action' => $log->action,
                'description' => $log->description,
                'user' => $log->user?->name ?? 'System',
                'initials' => $log->user?->initials ?? 'SY',
                'time' => $log->created_at->diffForHumans(),
                'ip' => $log->ip_address,
            ])
            ->toArray();
    }

    private function loadRecentClients(): void
    {
        $this->recentClients = \App\Models\Client::with('user')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn($client) => [
                'id' => $client->id,
                'name' => $client->user?->name ?? __('Unknown'),
                'email' => $client->user?->email ?? __('N/A'),
                'initials' => $client->user?->initials ?? '??',
                'status' => $client->status->value,
                'joined' => $client->created_at?->format('M d, Y'),
            ])
            ->toArray();
    }

    public function render()
    {
        return view('livewire.admin.dashboard.overview');
    }
}
