<?php

namespace App\Filament\Resources\Courses;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\RelationManagers\SessionsRelationManager;
use App\Filament\Support\PaymentAccountFields;
use App\Filament\Support\TranslatableFields;
use App\Filament\Support\Uploads;
use App\Models\AreaImage;
use App\Models\Course;
use App\Models\CourseDocument;
use App\Models\CourseSample;
use App\Models\Instructor;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\ViewField;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CourseResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'คอร์สและรอบเรียน';

    protected static ?string $modelLabel = 'คอร์ส';

    protected static ?string $pluralModelLabel = 'คอร์สเรียน';

    protected static ?int $navigationSort = 2;

    public const BADGES = ['none' => 'ไม่มี (คอร์สฟรีแสดง "เรียนฟรี" ให้เอง)', 'new' => 'ใหม่', 'free' => 'เรียนฟรี'];

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Tabs::make('course')->persistTabInQueryString()->tabs([
                    Tab::make('ข้อมูลคอร์ส')->schema([
                        TranslatableFields::make('title', 'ชื่อคอร์ส', maxLength: 150),
                        Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])->schema([
                            TextInput::make('slug')
                                ->label('ชื่อในลิงก์')
                                ->helperText('ภาษาอังกฤษ เช่น watercolor-basic')
                                ->prefix('/courses/')
                                ->required()
                                ->alphaDash()
                                ->notIn(['registered'])
                                ->maxLength(120)
                                ->unique(ignoreRecord: true)
                                ->columnSpan(['sm' => 2]),
                            TextInput::make('hours')->label('จำนวนชั่วโมง')->numeric()->minValue(0)->maxValue(999)->step(0.5)->default(0),
                            TextInput::make('capacity')->label('ที่นั่งต่อรอบ (ค่าเริ่มต้น)')->numeric()->integer()->minValue(1)->maxValue(500)->default(10)->required()->live(onBlur: true),
                            Select::make('badge')->label('ป้ายบนการ์ด')->options(self::BADGES)->default('none')->selectablePlaceholder(false)->columnSpan(['sm' => 2]),
                            Toggle::make('is_published')
                                ->label('แสดงบนหน้าเว็บ')
                                ->helperText('ปิดไว้ระหว่างเตรียมข้อมูล')
                                ->inline(false),
                        ]),
                        self::priceSection(),
                        // The cover, how it sits in the course card and page head, and a preview of both.
                        Grid::make(['default' => 1, 'lg' => 2])->schema([
                            Group::make([
                                FileUpload::make('image_path')
                                    ->label('รูปหน้าปก')
                                    ->image()
                                    ->acceptedFileTypes(Uploads::IMAGE_TYPES)
                                    ->disk('public')
                                    ->directory('courses')
                                    ->maxSize(4096)
                                    ->imageEditor()
                                    ->live(),
                                ToggleButtons::make('image_fit')
                                    ->label('การแสดงรูป')
                                    ->helperText('เต็มรูป: เห็นทั้งรูป ไม่ถูกตัด เหมาะกับโปสเตอร์ที่มีข้อความ')
                                    ->options(AreaImage::FITS)
                                    ->default('cover')
                                    ->dehydrateStateUsing(fn ($state) => array_key_exists((string) $state, AreaImage::FITS) ? $state : 'cover')
                                    ->inline()
                                    ->live(),
                                ToggleButtons::make('image_focus')
                                    ->label('จุดที่ให้เห็น')
                                    ->helperText('ส่วนของรูปที่จะไม่ถูกตัดออก')
                                    ->options(AreaImage::FOCUSES)
                                    ->default('c')
                                    ->dehydrateStateUsing(fn ($state) => array_key_exists((string) $state, AreaImage::FOCUSES) ? $state : 'c')
                                    ->columns(['default' => 3])
                                    ->gridDirection('row') // rows of top / middle / bottom, as on the picture
                                    ->live()
                                    ->visible(fn (Get $get) => $get('image_fit') !== 'contain'),
                            ]),
                            ViewField::make('image_preview')
                                ->label('ตัวอย่างบนหน้าเว็บ')
                                ->view('filament.course-image-preview')
                                ->viewData(fn (Get $get) => [
                                    'url' => AreaResource::previewUrl($get('image_path')),
                                    'whole' => $get('image_fit') === 'contain',
                                    'position' => AreaImage::positionOf($get('image_focus')),
                                ])
                                ->dehydrated(false),
                        ]),
                        TranslatableFields::make('description', 'คำอธิบายสั้น', textarea: true, required: false, maxLength: 1000),
                        TranslatableFields::make('audience', 'เหมาะสำหรับ', textarea: true, required: false, maxLength: 500),
                        TranslatableFields::make('outline', 'สิ่งที่จะได้เรียนรู้ (บรรทัดละ 1 ข้อ)', textarea: true, required: false, maxLength: 3000),
                    ]),

                    Tab::make('กำหนดการ')->schema([
                        TranslatableFields::inRepeater(
                            Repeater::make('agendaItems')
                                ->label('กำหนดการในวันเรียน')
                                ->relationship()
                                ->orderColumn('sort_order')
                                ->reorderable()
                                ->defaultItems(0)
                                ->addActionLabel('เพิ่มช่วงเวลา')
                                ->itemLabel(fn (array $state) => trim(($state['start_time'] ?? '').' '.($state['activity']['th'] ?? '')) ?: null)
                                ->collapsible()
                                ->schema([
                                    Grid::make(2)->schema([
                                        TimePicker::make('start_time')->label('เริ่ม')->seconds(false),
                                        TimePicker::make('end_time')->label('ถึง')->seconds(false)->after('start_time'),
                                    ]),
                                    TranslatableFields::make('activity', 'กิจกรรม', maxLength: 255),
                                ]),
                            ['activity'],
                        ),
                    ]),

                    Tab::make('ผู้สอน')->schema([
                        Select::make('instructors')
                            ->label('ผู้สอนในคอร์สนี้')
                            ->helperText('เพิ่มหรือแก้ข้อมูลผู้สอนได้ที่เมนู "ผู้สอน"')
                            ->multiple()
                            ->relationship('instructors', 'id', modifyQueryUsing: fn (Builder $query) => $query->orderBy('sort_order'))
                            ->getOptionLabelFromRecordUsing(fn (Instructor $record) => $record->name.($record->is_active ? '' : ' (ปิดการแสดง)'))
                            ->preload(),
                    ]),

                    Tab::make('สถานที่และการชำระเงิน')->schema([
                        TranslatableFields::make('venue', 'สถานที่เรียน', required: false, maxLength: 255),
                        Grid::make(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('lat')->label('ละติจูด')->helperText('สำหรับปุ่มเปิด Google Maps')->numeric()->minValue(-90)->maxValue(90),
                            TextInput::make('lng')->label('ลองจิจูด')->numeric()->minValue(-180)->maxValue(180),
                        ]),
                        Section::make('บัญชีรับเงิน')
                            ->description('ผู้สมัครเลือกบัญชีที่โอนเองในหน้าสมัคร · คอร์สที่มีค่าเรียนจะรับสมัครได้เมื่อมีบัญชีที่เปิดใช้งานอย่างน้อย 1 บัญชี')
                            ->schema([
                                PaymentAccountFields::picker(fn (Get $get) => in_array($get('price_mode'), ['single', 'group', 'both'], true) && $get('is_published')),
                            ]),
                    ]),

                    Tab::make('ตัวอย่างผลงาน')->schema([
                        TranslatableFields::inRepeater(
                            Repeater::make('samples')
                                ->label('ตัวอย่างผลงานและสื่อการสอน')
                                ->relationship()
                                ->orderColumn('sort_order')
                                ->reorderable()
                                ->defaultItems(0)
                                ->maxItems(CourseSample::MAX_PER_COURSE)
                                ->addActionLabel('เพิ่มตัวอย่าง')
                                ->collapsible()
                                ->itemLabel(fn (array $state) => $state['title']['th'] ?? null)
                                ->schema([
                                    Select::make('kind')
                                        ->label('ประเภท')
                                        ->options(['file' => 'ไฟล์ (รูปหรือ PDF)', 'video' => 'ลิงก์วิดีโอ'])
                                        ->default('file')
                                        ->selectablePlaceholder(false)
                                        ->live(),
                                    TranslatableFields::make('title', 'ชื่อตัวอย่าง', required: false, maxLength: 150),
                                    FileUpload::make('file_path')
                                        ->label('ไฟล์')
                                        ->disk('public')
                                        ->directory('courses/samples')
                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                                        ->maxSize(10240)
                                        ->storeFileNamesIn('filename')
                                        ->visible(fn (Get $get) => $get('kind') !== 'video')
                                        ->required(fn (Get $get) => $get('kind') !== 'video'),
                                    TextInput::make('video_url')
                                        ->label('ลิงก์วิดีโอ')
                                        ->placeholder('https://www.youtube.com/watch?v=…')
                                        ->url()
                                        ->startsWith(['https://', 'http://'])
                                        ->maxLength(255)
                                        ->visible(fn (Get $get) => $get('kind') === 'video')
                                        ->required(fn (Get $get) => $get('kind') === 'video'),
                                ]),
                            ['title'],
                        ),
                    ]),

                    Tab::make('เอกสารคอร์ส')->schema([
                        TranslatableFields::inRepeater(
                            Repeater::make('documents')
                                ->label('ไฟล์รายละเอียดคอร์ส (PDF)')
                                ->helperText('แสดงใต้กำหนดการในหน้าคอร์สนี้ · เกิน 3 ไฟล์จะเลื่อนดูในกล่อง · PDF ไม่เกิน 100 MB ต่อไฟล์')
                                ->relationship()
                                ->orderColumn('sort_order')
                                ->reorderable()
                                ->defaultItems(0)
                                ->maxItems(CourseDocument::MAX_PER_COURSE)
                                ->addActionLabel('เพิ่มไฟล์ PDF')
                                ->collapsible()
                                ->itemLabel(fn (array $state) => ($state['title']['th'] ?? null) ?: ($state['filename'] ?? null))
                                ->schema([
                                    TranslatableFields::make('title', 'ชื่อที่แสดง (เว้นว่างได้ จะใช้ชื่อไฟล์)', required: false, maxLength: 150),
                                    FileUpload::make('file_path')
                                        ->label('ไฟล์ PDF')
                                        ->disk('public')
                                        ->directory('courses/documents')
                                        ->acceptedFileTypes(['application/pdf'])
                                        ->maxSize(102400)
                                        ->storeFileNamesIn('filename')
                                        ->required(),
                                ]),
                            ['title'],
                        ),
                    ]),
                ]),
            ]);
    }

    /**
     * Fees: free, single (per person), group (per group of group_size people) or both.
     * Fields a mode does not use are hidden; Course::saving() clears what they held.
     */
    private static function priceSection(): Section
    {
        $uses = fn (string ...$modes) => fn (Get $get) => in_array($get('price_mode'), $modes, true);

        return Section::make('ค่าเรียน')
            ->description('ราคากลุ่มคือราคาสำหรับ 1 กลุ่ม ผู้สมัครแบบกลุ่มจะจองที่นั่งเท่าจำนวนท่านในกลุ่ม')
            ->schema([
                ToggleButtons::make('price_mode')
                    ->label('รูปแบบราคา')
                    ->options(Course::PRICE_MODES)
                    ->default('free')
                    ->required()
                    ->inline()
                    ->live(),
                Grid::make(['default' => 1, 'sm' => 3])->schema([
                    TextInput::make('price')
                        ->label('ราคาเดี่ยว')
                        ->suffix('บาท / ท่าน')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(1000000)
                        ->required($uses('single', 'both'))
                        ->visible($uses('single', 'both'))
                        ->live(onBlur: true),
                    TextInput::make('group_price')
                        ->label('ราคากลุ่ม')
                        ->suffix('บาท / กลุ่ม')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(1000000)
                        ->required($uses('group', 'both'))
                        ->visible($uses('group', 'both'))
                        ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                            $full = (float) $get('price') * (int) $get('group_size');
                            if ($get('price_mode') === 'both' && $full > 0 && (float) $value > $full) {
                                $fail('ราคากลุ่มต้องไม่เกินราคาเดี่ยว × จำนวนท่าน ('.money_text($full).' บาท)');
                            }
                        }),
                    TextInput::make('group_size')
                        ->label('จำนวนท่านต่อกลุ่ม')
                        ->suffix('ท่าน')
                        ->numeric()
                        ->integer()
                        ->minValue(2)
                        ->maxValue(fn (Get $get) => max(2, (int) $get('capacity')))
                        ->validationMessages(['max' => 'จำนวนท่านต่อกลุ่มต้องไม่เกินที่นั่งต่อรอบ'])
                        ->required($uses('group', 'both'))
                        ->visible($uses('group', 'both'))
                        ->live(onBlur: true),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'sessions as upcoming_sessions_count' => fn (Builder $q) => $q->upcoming(),
                'registrations as open_requests_count' => fn (Builder $q) => $q->whereIn('status', ['pending', 'waitlist']),
                'registrations',
            ]))
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')->label('รูป')->disk('public')->square()->visibleFrom('md'),
                TextColumn::make('title')
                    ->label('คอร์ส')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Course $record) => $record->priceSummary()
                        .((float) $record->hours > 0 ? ' · '.(float) $record->hours.' ชม.' : '')),
                TextColumn::make('upcoming_sessions_count')->label('รอบที่จะมาถึง')->alignCenter()->visibleFrom('md'),
                TextColumn::make('view_count')
                    ->label('เข้าดู / ถูกใจ / แชร์')
                    ->formatStateUsing(fn (Course $record) => number_format($record->view_count).' / '.number_format($record->like_count).' / '.number_format($record->share_count))
                    ->sortable()
                    ->alignCenter()
                    ->visibleFrom('lg'),
                TextColumn::make('open_requests_count')
                    ->label('คำขอรอจัดการ')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state ? 'warning' : 'gray')
                    ->visibleFrom('lg'),
                ToggleColumn::make('is_published')
                    ->label('แสดงบนเว็บ')
                    ->beforeStateUpdated(function (Course $record, $state) {
                        if ($state && ! $record->isFree() && ! $record->acceptsPayment()) {
                            Notification::make()->title('ใส่บัญชีรับเงินก่อน')->body('คอร์สนี้มีค่าเรียน ผู้สมัครจะส่งคำขอไม่ได้ถ้ายังไม่มีบัญชีที่เปิดใช้งาน (เพิ่มที่เมนู ระบบ → บัญชีรับชำระเงิน)')->warning()->send();
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make()->label('แก้ไข'),
                DeleteAction::make()
                    ->label('ลบ')
                    ->visible(fn (Course $record) => $record->registrations_count === 0)
                    ->modalDescription('ลบได้เฉพาะคอร์สที่ยังไม่มีผู้สมัคร ไฟล์เอกสารคอร์สจะถูกลบด้วย ถ้าแค่ไม่อยากแสดง ให้ปิดสวิตช์ "แสดงบนเว็บ" แทน'),
            ]);
    }

    public static function getRelations(): array
    {
        return [SessionsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}
