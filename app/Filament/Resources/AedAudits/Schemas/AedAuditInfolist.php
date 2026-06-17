<?php

namespace App\Filament\Resources\AedAudits\Schemas;

use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AedAuditInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Audit')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('device.serial')->label('Device serial'),
                            TextEntry::make('auditor.name')->label('Technician')->placeholder('—'),
                            TextEntry::make('completedBy.name')->label('Completed by')->placeholder('—'),
                            TextEntry::make('audit_date')->label('Date test completed')->date(),
                            TextEntry::make('next_audit_date')->date()->placeholder('—'),
                            TextEntry::make('qid_cost_centre_po')->label('QID / Cost Centre / PO')->placeholder('—'),
                            TextEntry::make('testing_location')->placeholder('—'),
                            TextEntry::make('mounting')->placeholder('—'),
                            TextEntry::make('location_housed')->label('Location / housed')->placeholder('—'),
                            TextEntry::make('manufacture_date')->date()->placeholder('—'),
                        ]),
                    ]),

                Section::make('Physical conditions')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('device_condition')->badge()->placeholder('—'),
                            TextEntry::make('device_storage')->badge()->placeholder('—'),
                            TextEntry::make('signage')->badge()->placeholder('—'),
                            TextEntry::make('battery_lot_serial')->label('Battery lot / serial')->placeholder('—'),
                            TextEntry::make('battery_expiry_date')->date()->placeholder('—'),
                            TextEntry::make('battery_expired_or_expiring')->label('Battery expiring')->badge()->placeholder('—'),
                            TextEntry::make('pads_lot_no')->label('Pads lot no')->placeholder('—'),
                            TextEntry::make('pads_expiry_date')->date()->placeholder('—'),
                            TextEntry::make('pads_expired_or_expiring')->label('Pads expiring')->badge()->placeholder('—'),
                            TextEntry::make('additional_pads')->badge()->placeholder('—'),
                            TextEntry::make('additional_pads_lot_no')->label('Additional pads lot no')->placeholder('—'),
                            TextEntry::make('additional_pads_expiry_date')->date()->placeholder('—'),
                            TextEntry::make('monthly_checks')->badge()->placeholder('—'),
                        ]),
                    ]),

                Section::make('Test completion')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('overall_test_result')->badge()->placeholder('—'),
                            TextEntry::make('status_indicator')->badge()->placeholder('—'),
                            TextEntry::make('audible_alerts')->badge()->placeholder('—'),
                            TextEntry::make('aed_kit_complete')->badge()->placeholder('—'),
                            TextEntry::make('consumables_replaced')->badge()->placeholder('—'),
                            TextEntry::make('next_test_due_label')->badge()->placeholder('—'),
                            TextEntry::make('recorded_joules')->placeholder('—'),
                            TextEntry::make('billed_at')->label('Billed')->dateTime('Y-m-d H:i')->placeholder('Pending billing'),
                        ]),
                        TextEntry::make('notes')->placeholder('—')->columnSpanFull(),
                    ]),

                Section::make('Photos')
                    ->schema([
                        Grid::make(3)->schema([
                            ImageEntry::make('joules_photo')->label('Evidence of joules test')->disk('public')->placeholder('—'),
                            ImageEntry::make('battery_photo')->label('Battery')->disk('public')->placeholder('—'),
                            ImageEntry::make('pads_photo')->label('Pads')->disk('public')->placeholder('—'),
                            ImageEntry::make('aed_front_photo')->label('AED — front')->disk('public')->placeholder('—'),
                            ImageEntry::make('aed_back_photo')->label('AED — back')->disk('public')->placeholder('—'),
                        ]),
                    ]),
            ]);
    }
}
