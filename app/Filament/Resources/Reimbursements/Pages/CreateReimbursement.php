<?php

namespace App\Filament\Resources\Reimbursements\Pages;

use App\Enums\ReimbursementStatus;
use App\Filament\Resources\Reimbursements\ReimbursementResource;
use App\Filament\Resources\Reimbursements\Schemas\ReimbursementBulkForm;
use App\Models\Reimbursement;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ReimbursementBatchSubmitted;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as MailNotification;

class CreateReimbursement extends CreateRecord
{
    protected static string $resource = ReimbursementResource::class;

    public function form(Schema $schema): Schema
    {
        return ReimbursementBulkForm::configure($schema);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $userId = (int) ($data['user_id'] ?? auth()->id());
        $submitter = User::with('department')->find($userId);
        $departmentName = $submitter?->department?->name;

        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        if ($items === []) {
            throw new \RuntimeException('At least one expense is required.');
        }

        $created = DB::transaction(function () use ($items, $userId, $departmentName): array {
            $records = [];

            foreach ($items as $item) {
                $records[] = Reimbursement::create([
                    'user_id' => $userId,
                    'department_snapshot' => $departmentName,
                    'expense_date' => $item['expense_date'],
                    'amount' => $item['amount'],
                    'reason' => $item['reason'],
                    'receipt_path' => $item['receipt_path'] ?? null,
                    'status' => ReimbursementStatus::Submitted->value,
                ]);
            }

            return $records;
        });

        $managerEmail = Setting::get('email_manager', config('toc.manager_email', 'manager@tripleonecare.nz'));
        $collection = collect($created);

        MailNotification::route('mail', $managerEmail)
            ->notify(new ReimbursementBatchSubmitted($collection));

        $count = count($created);
        Notification::make()
            ->title($count === 1
                ? 'Reimbursement submitted'
                : "{$count} reimbursements submitted")
            ->success()
            ->send();

        return $created[0];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
