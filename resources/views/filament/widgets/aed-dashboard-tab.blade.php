<div class="flex flex-col gap-6 w-full">
    <div class="w-full">@livewire(\App\Filament\Widgets\AedStatsWidget::class)</div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 w-full">
        <div class="w-full">@livewire(\App\Filament\Widgets\AedManufacturerChartWidget::class)</div>
        <div class="w-full">@livewire(\App\Filament\Widgets\AedUpcomingTestsWidget::class)</div>
    </div>
    <div class="w-full">@livewire(\App\Filament\Widgets\AedRecentTestsWidget::class)</div>
</div>
