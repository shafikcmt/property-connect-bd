<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\PublishStatus;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\ListingActions;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [self::adLink(), ...ListingActions::all(), DeleteAction::make(), RestoreAction::make()];
    }

    /** The link to paste into a Facebook ad: the campaign page with source tags, so Inquiries show where each lead came from. */
    private static function adLink(): Action
    {
        return Action::make('adLink')->label('Ad link')->icon('heroicon-o-link')->color('gray')
            ->visible(fn ($record) => $record->publish_status === PublishStatus::Published)
            ->modalHeading('Link for your Facebook ad')->modalDescription('Use this link as the ad destination. Change the campaign name for each ad so reports can tell them apart.')
            ->modalSubmitAction(false)->modalCancelActionLabel('Close')
            ->fillForm(fn ($record) => ['url' => route('projects.campaign', $record->slug).'?'.http_build_query(['utm_source' => 'facebook', 'utm_medium' => 'paid_social', 'utm_campaign' => $record->slug.'_'.now()->format('Ymd')])])
            ->schema([TextInput::make('url')->label('Ad destination link')->readOnly()->copyable()]);
    }
}
