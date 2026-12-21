<?php

namespace App\Filament\Resources\CourseMenuGroups;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\CourseMenuGroups\Pages\CreateCourseMenuGroup;
use App\Filament\Resources\CourseMenuGroups\Pages\EditCourseMenuGroup;
use App\Filament\Resources\CourseMenuGroups\Pages\ListCourseMenuGroups;
use App\Filament\Resources\CourseMenuItems\CourseMenuItemResource;
use App\Filament\Support\TranslatableFields;
use App\Models\CourseMenuGroup;
use App\Models\CourseMenuItem;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Groups of amenities on the course pages; the owner can add their own. */
class CourseMenuGroupResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = CourseMenuGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'กลุ่มสิ่งอำนวยความสะดวก';

    protected static ?string $modelLabel = 'กลุ่ม';

    protected static ?string $pluralModelLabel = 'กลุ่มสิ่งอำนวยความสะดวก';

    protected static ?string $slug = 'course-menu-groups';

    protected static ?int $navigationSort = 5;

    /** Items counted on the old heading rows too would block a delete for nothing. */
    private static function itemCount(CourseMenuGroup $record): int
    {
        return $record->items()->listed()->count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('title', 'ชื่อกลุ่ม', maxLength: 100),
                Toggle::make('is_active')
                    ->label('แสดงบนหน้าเว็บ')
                    ->helperText('ปิดแล้วรายการทั้งกลุ่มจะไม่แสดงบนหน้าคอร์ส')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'items as free_count' => fn ($q) => $q->listed()->where('is_free', true),
                'items as paid_count' => fn ($q) => $q->listed()->where('is_free', false),
            ]))
            ->columns([
                TextColumn::make('title')->label('ชื่อกลุ่ม')->wrap(),
                TextColumn::make('free_count')->label('ไม่มีค่าใช้จ่าย')->suffix(' รายการ')->alignEnd(),
                TextColumn::make('paid_count')->label('มีค่าใช้จ่าย')->suffix(' รายการ')->alignEnd(),
                ToggleColumn::make('is_active')->label('แสดง'),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                self::deleteAction(),
            ]);
    }

    /** A group that still holds items cannot go: the owner moves or deletes them first. */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->label('ลบ')
            ->modalHeading(fn (CourseMenuGroup $record) => self::itemCount($record) > 0 ? 'ลบกลุ่มนี้ไม่ได้' : 'ลบกลุ่ม '.$record->getTranslation('title', 'th'))
            ->modalDescription(fn (CourseMenuGroup $record) => ($count = self::itemCount($record)) > 0
                ? "กลุ่มนี้ยังมี {$count} รายการ ย้ายไปกลุ่มอื่นหรือลบรายการเหล่านั้นที่เมนู \"สิ่งอำนวยความสะดวก\" ก่อน"
                : 'ลบแล้วกู้คืนไม่ได้')
            ->modalIcon(fn (CourseMenuGroup $record) => self::itemCount($record) > 0 ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedTrash)
            ->modalSubmitAction(fn (CourseMenuGroup $record, Action $action) => self::itemCount($record) > 0 ? false : $action)
            ->modalCancelActionLabel(fn (CourseMenuGroup $record) => self::itemCount($record) > 0 ? 'ปิด' : 'ยกเลิก')
            ->extraModalFooterActions(fn (CourseMenuGroup $record) => self::itemCount($record) > 0 ? [
                Action::make('openItems')
                    ->label('ไปที่รายการ')
                    ->url(CourseMenuItemResource::getUrl('index', ['filters' => ['group_id' => ['value' => $record->id]]])),
            ] : [])
            ->before(function (CourseMenuGroup $record, DeleteAction $action) {
                if (self::itemCount($record) > 0) {
                    Notification::make()->danger()->title('ลบกลุ่มนี้ไม่ได้')->body('กลุ่มนี้ยังมีรายการอยู่')->send();
                    $action->cancel();
                }
            })
            // The unused old heading row of a built-in group still points here: let it go free.
            ->using(function (CourseMenuGroup $record) {
                $record->items()->whereIn('key', CourseMenuItem::HEADING_KEYS)->update(['group_id' => null]);

                return $record->delete();
            })
            ->successNotificationTitle('ลบกลุ่มแล้ว');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseMenuGroups::route('/'),
            'create' => CreateCourseMenuGroup::route('/create'),
            'edit' => EditCourseMenuGroup::route('/{record}/edit'),
        ];
    }
}
