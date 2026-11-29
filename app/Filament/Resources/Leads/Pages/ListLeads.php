<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Actions\CreateManualLead;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\Project;
use App\Services\LeadRuleViolation;
use App\Support\Permissions;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addLead')->label('Add lead')->icon('heroicon-o-user-plus')
                ->visible(fn () => auth()->user()->can(Permissions::LEADS_MANAGE))
                ->modalDescription('For people who message or call you outside the website: Facebook, WhatsApp, phone or referrals.')
                ->schema([
                    TextInput::make('name')->required()->maxLength(150),
                    TextInput::make('phone')->label('Mobile number')->tel()->required()->maxLength(20),
                    Select::make('channel')->label('Where did they contact you?')->required()
                        ->options(collect(CreateManualLead::CHANNELS)->map(fn ($c) => $c[2])->all()),
                    Select::make('project_id')->label('Project they asked about')->searchable()
                        ->options(fn () => Project::query()->orderBy('name')->pluck('name', 'id')->all()),
                    TextInput::make('campaign')->label('Campaign (optional)')->maxLength(100)->placeholder('e.g. kanchan_dec')
                        ->helperText('Use the same name as in the ad link so reports group correctly.'),
                    Textarea::make('message')->label('What they said / notes')->rows(3)->maxLength(1000),
                    Checkbox::make('consent')->label('This person contacted us and agreed to be called back')->accepted()->required(),
                ])
                ->action(function (Action $action, array $data): void {
                    try {
                        $lead = app(CreateManualLead::class)($data, auth()->user());
                    } catch (LeadRuleViolation $e) {
                        Notification::make()->title($e->getMessage())->danger()->send();
                        $action->halt();

                        return;
                    }
                    Notification::make()->title($lead->wasRecentlyCreated ? 'Lead added' : 'This person is already a lead; the new message was added to it')->success()->send();
                }),
        ];
    }
}
