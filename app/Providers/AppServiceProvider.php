<?php

namespace App\Providers;

use App\Authorization\CanonicalRoles;
use App\Models\Deal;
use App\Models\Pipeline;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Observers\DealObserver;
use App\Observers\PipelineObserver;
use App\Observers\ScheduleObserver;
use App\Observers\TaskObserver;
use App\Observers\TicketAttachmentObserver;
use App\Observers\TicketObserver;
use App\Observers\TicketReplyObserver;
use App\Policies\RolePolicy;
use BezhanSalleh\PanelSwitch\PanelSwitch;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Task::observe(TaskObserver::class);
        Schedule::observe(ScheduleObserver::class);
        Pipeline::observe(PipelineObserver::class);
        Deal::observe(DealObserver::class);
        Ticket::observe(TicketObserver::class);
        TicketReply::observe(TicketReplyObserver::class);
        TicketAttachment::observe(TicketAttachmentObserver::class);

        Role::updating(function (Role $role): void {
            if ($role->isDirty('name')
                && in_array($role->getOriginal('name'), CanonicalRoles::all(), true)) {
                throw new RuntimeException(
                    "Cannot rename canonical role '{$role->getOriginal('name')}'."
                );
            }
        });

        Role::deleting(function (Role $role): void {
            if (in_array($role->name, CanonicalRoles::all(), true)) {
                throw new RuntimeException(
                    "Cannot delete canonical role '{$role->name}'."
                );
            }
        });

        Gate::policy(Role::class, RolePolicy::class);

        PanelSwitch::configureUsing(function (PanelSwitch $panelSwitch): void {
            $panelSwitch
                ->modalHeading('Switch portal')
                ->modalWidth('sm')
                ->slideOver()
                ->labels([
                    'admin' => 'Admin',
                    'hr' => 'HR',
                    'candidate' => 'Candidate',
                    'student' => 'Student',
                ])
                ->icons([
                    'admin' => 'heroicon-o-squares-2x2',
                    'hr' => 'heroicon-o-user-group',
                    'candidate' => 'heroicon-o-user-plus',
                    'student' => 'heroicon-o-academic-cap',
                ])
                ->iconSize(24);
        });
    }
}
