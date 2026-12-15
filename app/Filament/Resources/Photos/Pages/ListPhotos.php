<?php

namespace App\Filament\Resources\Photos\Pages;

use App\Filament\Resources\Photos\PhotoResource;
use App\Filament\Support\Uploads;
use App\Models\Photo;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPhotos extends ListRecords
{
    protected static string $resource = PhotoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadMany')
                ->label('เพิ่มหลายรูป')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('เพิ่มหลายรูปพร้อมกัน')
                ->modalDescription('ทุกรูปจะอยู่ในพื้นที่หรือหมวดเดียวกัน ชื่อและคำบรรยายเพิ่มทีหลังได้')
                ->modalSubmitActionLabel('เพิ่มรูป')
                ->schema([
                    FileUpload::make('paths')
                        ->label('รูป (สูงสุด 20 รูป)')
                        ->image()
                        ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                        ->multiple()
                        ->maxFiles(20)
                        ->required()
                        ->disk('public')
                        ->directory('gallery')
                        ->maxSize(6144)
                        ->panelLayout('grid'),
                    PhotoResource::placementFields(),
                ])
                ->action(function (array $data) {
                    $order = (int) Photo::max('sort_order');
                    foreach (array_values($data['paths']) as $path) {
                        Photo::create([
                            'path' => $path,
                            'area_id' => $data['area_id'] ?? null,
                            'photo_topic_id' => $data['photo_topic_id'] ?? null,
                            'sort_order' => ++$order,
                        ]);
                    }

                    Notification::make()
                        ->title('เพิ่มแล้ว '.count($data['paths']).' รูป')
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('เพิ่มทีละรูป')->color('gray'),
        ];
    }
}
