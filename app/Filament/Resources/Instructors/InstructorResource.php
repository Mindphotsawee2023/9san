<?php

namespace App\Filament\Resources\Instructors;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Instructors\Pages\CreateInstructor;
use App\Filament\Resources\Instructors\Pages\EditInstructor;
use App\Filament\Resources\Instructors\Pages\ListInstructors;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\Instructor;
use App\Models\InstructorFile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use UnitEnum;

class InstructorResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Instructor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'ผู้สอน';

    protected static ?string $modelLabel = 'ผู้สอน';

    protected static ?string $pluralModelLabel = 'ผู้สอน';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TranslatableFields::make('name', 'ชื่อผู้สอน', maxLength: 150),
                TranslatableFields::make('position', 'ตำแหน่งหรือความเชี่ยวชาญ', required: false, maxLength: 150),
                TranslatableFields::make('background', 'ประวัติโดยย่อ', textarea: true, required: false, maxLength: 1500),
                TranslatableFields::make('skills', 'ทักษะ (บรรทัดละ 1 ข้อ)', textarea: true, required: false, maxLength: 1500),
                FileUpload::make('portrait_path')
                    ->label('รูปผู้สอน')
                    ->image()
                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                    ->avatar()
                    ->disk('public')
                    ->directory('instructors')
                    ->maxSize(2048)
                    ->imageEditor(),
                TranslatableFields::inRepeater(
                    Repeater::make('certificates')
                        ->label('ใบรับรอง/เกียรติบัตร')
                        ->helperText('แสดงในหน้าคอร์สที่ผู้สอนคนนี้สอน · เกิน 5 รายการจะเลื่อนดูในกล่อง · รูปหรือ PDF ไม่เกิน 5 MB ต่อไฟล์ · ไฟล์รายละเอียดคอร์สแนบที่หน้าแก้ไขคอร์ส แท็บ "เอกสารคอร์ส"')
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->reorderable()
                        ->defaultItems(0)
                        ->maxItems(InstructorFile::MAX_PER_KIND)
                        ->addActionLabel('เพิ่มใบรับรอง')
                        ->collapsible()
                        ->itemLabel(fn (array $state) => ($state['title']['th'] ?? null) ?: ($state['filename'] ?? null))
                        ->schema([
                            Hidden::make('kind')->default(InstructorFile::CERTIFICATE),
                            TranslatableFields::make('title', 'ชื่อที่แสดง (เว้นว่างได้ จะใช้ชื่อไฟล์)', required: false, maxLength: 150),
                            FileUpload::make('file_path')
                                ->label('ไฟล์')
                                ->disk('public')
                                ->directory('instructors/certificates')
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                                ->maxSize(5120)
                                ->storeFileNamesIn('filename')
                                ->required(),
                        ]),
                    ['title'],
                ),
                Toggle::make('is_active')->label('แสดงบนหน้าเว็บ')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('courses'))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('portrait_path')->label('รูป')->disk('public')->circular()->visibleFrom('sm'),
                TextColumn::make('name')
                    ->label('ชื่อ')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Instructor $record) => $record->position),
                TextColumn::make('courses_count')->label('สอนกี่คอร์ส')->alignCenter()->visibleFrom('md'),
                ToggleColumn::make('is_active')->label('แสดงบนเว็บ'),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                self::deleteAction(),
            ]);
    }

    /**
     * Deleting removes the instructor from every course and deletes their files. Not allowed while
     * they are the only instructor shown on a published course that still has a session to come.
     */
    public static function deleteAction(): DeleteAction
    {
        $blocking = fn (Instructor $record) => $record->blockingCourses();

        return DeleteAction::make()
            ->label('ลบ')
            ->modalHeading(fn (Instructor $record) => $blocking($record)->isNotEmpty()
                ? 'ลบผู้สอนไม่ได้'
                : 'ลบผู้สอน '.$record->name)
            ->modalIcon(fn (Instructor $record) => $blocking($record)->isNotEmpty() ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedTrash)
            ->modalDescription(fn (Instructor $record) => self::deleteNotice($record, $blocking($record)))
            ->modalSubmitAction(fn (Instructor $record, Action $action) => $blocking($record)->isNotEmpty() ? false : $action->label('ลบ'))
            ->modalCancelActionLabel(fn (Instructor $record) => $blocking($record)->isNotEmpty() ? 'ปิด' : 'ยกเลิก')
            ->before(function (DeleteAction $action, Instructor $record) use ($blocking) {
                // Checked again on submit: a course may have opened while the box was open.
                if ($blocking($record)->isNotEmpty()) {
                    Notification::make()
                        ->danger()
                        ->title('ลบผู้สอนไม่ได้')
                        ->body('ผู้สอนคนนี้เป็นผู้สอนคนเดียวของคอร์สที่ยังเปิดอยู่ กรุณาเพิ่มผู้สอนคนอื่นในคอร์สนั้นก่อน')
                        ->send();
                    $action->cancel();
                }
            })
            ->successNotificationTitle('ลบผู้สอนแล้ว');
    }

    private static function deleteNotice(Instructor $record, Collection $blocking): HtmlString
    {
        $item = fn (string $text) => '<li style="margin-top:.25rem">• '.$text.'</li>';
        $courseLink = fn ($course) => '<a href="'.e(CourseResource::getUrl('edit', ['record' => $course])).'" style="text-decoration:underline;font-weight:600">'.e($course->title).'</a>';

        if ($blocking->isNotEmpty()) {
            $rows = $blocking->map(fn ($course) => $item($courseLink($course).($course->next_date ? ' (รอบถัดไป '.e(display_date(Carbon::parse($course->next_date), 'j M')).')' : '')))->implode('');

            return new HtmlString(
                '<p>'.e($record->name).' เป็นผู้สอนคนเดียวของคอร์สที่ยังเปิดรับสมัคร:</p>'
                .'<ul style="margin:.5rem 0">'.$rows.'</ul>'
                .'<p style="margin-top:.5rem">กรุณาเพิ่มผู้สอนคนอื่นในคอร์สนี้ก่อน หรือปิดสวิตช์ "แสดงบนเว็บ" ถ้าแค่ไม่อยากแสดง</p>'
            );
        }

        $courses = $record->coursesWithOthers();
        $parts = [];
        if ($courses->isNotEmpty()) {
            $rows = $courses->map(fn ($course) => $item(e($course->title).' <span style="opacity:.7">('.match (true) {
                ! $course->is_published => 'ไม่ได้เผยแพร่',
                $course->others_count > 0 => 'ยังมีผู้สอนอีก '.$course->others_count.' คน',
                default => 'จะไม่มีผู้สอน',
            }.')</span>'))->implode('');
            $parts[] = '<p>ชื่อจะหายจาก '.$courses->count().' คอร์ส:</p><ul style="margin:.5rem 0">'.$rows.'</ul>';
        }

        $counts = array_filter([
            'รูป' => (int) filled($record->portrait_path),
            'ใบรับรอง' => max($record->certificates()->count(), (int) filled($record->certificate_path)),
        ]);
        if ($counts) {
            $parts[] = '<p style="margin-top:.5rem">ไฟล์ของผู้สอนคนนี้จะถูกลบด้วย: '.collect($counts)->map(fn ($n, $label) => $label.' '.$n)->implode(', ').'</p>';
        }
        $parts[] = '<p style="margin-top:.5rem">ลบแล้วกู้คืนไม่ได้ ถ้าแค่ไม่อยากแสดง ให้ปิดสวิตช์ "แสดงบนเว็บ" แทน</p>';

        return new HtmlString(implode('', $parts));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstructors::route('/'),
            'create' => CreateInstructor::route('/create'),
            'edit' => EditInstructor::route('/{record}/edit'),
        ];
    }
}
