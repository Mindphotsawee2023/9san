<?php

namespace App\Filament\Resources\CourseRegistrations;

use App\Filament\Resources\CourseRegistrations\Pages\ListCourseRegistrations;
use App\Filament\Resources\CourseRegistrations\Pages\ViewCourseRegistration;
use App\Filament\Support\SlipCheckUi;
use App\Filament\Support\SlipPreview;
use App\Models\Course;
use App\Models\CourseRegistration;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CourseRegistrationResource extends Resource
{
    protected static ?string $model = CourseRegistration::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'คอร์สเรียน';

    protected static ?string $navigationLabel = 'คำขอสมัครเรียน';

    protected static ?string $modelLabel = 'คำขอสมัครเรียน';

    protected static ?string $pluralModelLabel = 'คำขอสมัครเรียน';

    protected static ?string $slug = 'course-registrations';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['course', 'session', 'latestSlipCheck']);
    }

    /** Unread sign-ups, so new ones are noticed from any page. */
    public static function getNavigationBadge(): ?string
    {
        $count = CourseRegistration::unread()->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'คำขอที่ยังไม่ได้เปิดอ่าน';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'name', 'phone'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (CourseRegistration $record) => static::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('ไม่มีคำขอในหมวดนี้')
            ->columns([
                TextColumn::make('name')
                    ->label('ผู้สมัคร')
                    ->searchable(['name', 'phone', 'code'])
                    ->weight(fn (CourseRegistration $record) => $record->read_at ? null : 'bold')
                    ->description(fn (CourseRegistration $record) => ($record->read_at ? '' : 'ใหม่ · ').$record->phone)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('สถานะ')
                    ->badge()
                    ->formatStateUsing(fn ($state) => RegistrationActions::STATUS_LABELS[$state] ?? $state)
                    ->color(fn ($state) => RegistrationActions::statusColor($state)),
                TextColumn::make('course.title')
                    ->label('คอร์ส / รอบ')
                    ->description(fn (CourseRegistration $record) => $record->status === 'waitlist'
                        ? 'รอรอบเรียนใหม่'
                        : RegistrationActions::sessionLabel($record->session).($record->isGroup() ? ' · กลุ่ม '.$record->seats.' ท่าน' : ''))
                    ->wrap()
                    ->visibleFrom('md'),
                TextColumn::make('payment_status')
                    ->label('ชำระเงิน')
                    ->badge()
                    ->formatStateUsing(fn ($state) => RegistrationActions::PAYMENT_LABELS[$state] ?? $state)
                    ->color(fn ($state) => RegistrationActions::paymentColor($state))
                    ->visibleFrom('lg'),
                SlipCheckUi::column()->visibleFrom('lg'),
                TextColumn::make('created_at')
                    ->label('ส่งเมื่อ')
                    ->sortable()
                    ->formatStateUsing(fn ($state) => display_date($state, 'j M', false).' '.$state->format('H:i'))
                    ->visibleFrom('xl'),
            ])
            ->filters([
                SelectFilter::make('course_id')
                    ->label('คอร์ส')
                    ->options(fn () => Course::orderBy('sort_order')->get()->pluck('title', 'id')),
                SlipCheckUi::filter(),
            ])
            ->recordActions([
                RegistrationActions::confirm()->button()->size(Size::Small)->label('ยืนยัน'),
                ActionGroup::make(array_slice(RegistrationActions::all(), 1))->tooltip('คำสั่งเพิ่มเติม'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        // Filament passes the value by parameter name, so it must be called $state.
        $dateTime = fn ($state) => $state ? display_date($state, 'j M').' '.$state->format('H:i') : '—';

        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('คอร์สและรอบเรียน')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('code')->label('รหัส')->copyable()->copyMessage('คัดลอกรหัสแล้ว')->weight('bold'),
                        TextEntry::make('status')
                            ->label('สถานะ')
                            ->badge()
                            ->formatStateUsing(fn ($state) => RegistrationActions::STATUS_LABELS[$state] ?? $state)
                            ->color(fn ($state) => RegistrationActions::statusColor($state)),
                        TextEntry::make('course.title')->label('คอร์ส')->placeholder('—'),
                        TextEntry::make('session_label')
                            ->label('รอบเรียน')
                            ->state(fn (CourseRegistration $record) => $record->status === 'waitlist'
                                ? 'แจ้งความสนใจ รอรอบเรียนใหม่'
                                : RegistrationActions::sessionLabel($record->session)),
                        TextEntry::make('pricing')
                            ->label('แบบการสมัคร')
                            ->visible(fn (CourseRegistration $record) => $record->status !== 'waitlist')
                            ->badge()
                            ->color(fn (CourseRegistration $record) => $record->isGroup() ? 'info' : 'gray')
                            ->state(fn (CourseRegistration $record) => $record->isGroup() ? 'กลุ่ม '.$record->seats.' ท่าน (จอง '.$record->seats.' ที่นั่ง)' : 'เดี่ยว (1 ที่นั่ง)'),
                        TextEntry::make('seats_left')
                            ->label('ที่นั่งในรอบนี้')
                            ->visible(fn (CourseRegistration $record) => $record->session !== null)
                            ->state(fn (CourseRegistration $record) => 'ว่าง '.$record->session->seatsLeft().' จาก '.$record->session->capacity.' ที่'),
                    ]),

                Section::make('ผู้สมัคร')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('name')->label('ชื่อ'),
                        TextEntry::make('phone')
                            ->label('โทรศัพท์')
                            ->url(fn (CourseRegistration $record) => 'tel:'.preg_replace('/[^\d+]/', '', $record->phone))
                            ->color('primary')
                            ->copyable(),
                        TextEntry::make('line_id')->label('LINE ID')->placeholder('—')->copyable(),
                        TextEntry::make('note')->label('ข้อความจากผู้สมัคร')->placeholder('—'),
                    ]),

                Section::make('การชำระเงิน')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpan(['lg' => 2])
                    ->visible(fn (CourseRegistration $record) => $record->payment_required)
                    ->schema([
                        TextEntry::make('amount')->label('ค่าเรียน')
                            ->formatStateUsing(fn ($state, CourseRegistration $record) => money_text($state).' บาท'.($record->isGroup() ? ' / กลุ่ม '.$record->seats.' ท่าน' : '')),
                        TextEntry::make('payment_status')
                            ->label('สถานะการชำระ')
                            ->badge()
                            ->formatStateUsing(fn ($state) => RegistrationActions::PAYMENT_LABELS[$state] ?? $state)
                            ->color(fn ($state) => RegistrationActions::paymentColor($state)),
                        TextEntry::make('payment_account_label')
                            ->label('โอนเข้าบัญชี')
                            ->placeholder('ไม่ได้ระบุ'),
                        TextEntry::make('payment_checked_at')
                            ->label('ตรวจโดย')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state, CourseRegistration $record) => SlipCheckUi::byWhom($record->paymentChecker, $state)),
                        TextEntry::make('public_name_consent')
                            ->label('แสดงชื่อในรายชื่อผู้เรียน')
                            ->formatStateUsing(fn ($state) => $state ? 'ยินยอม (แสดงชื่อย่อ)' : 'ไม่ยินยอม'),
                        SlipCheckUi::entry()
                            ->visible(fn (CourseRegistration $record) => filled($record->slip_path) && auth()->user()?->hasAbility('slips.verify')),
                        TextEntry::make('slip_path')
                            ->label('สลิป')
                            ->placeholder('ยังไม่ได้แนบ')
                            ->columnSpanFull()
                            ->visible(fn () => auth()->user()?->hasAbility('slips.verify'))
                            ->formatStateUsing(fn ($state, CourseRegistration $record) => SlipPreview::html(route('admin.slips.registration', $record), $state)),
                    ]),

                Section::make('ประวัติ')
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('created_at')->label('ส่งคำขอ')->formatStateUsing($dateTime),
                        TextEntry::make('read_at')->label('เปิดอ่านครั้งแรก')->placeholder('—')->formatStateUsing($dateTime),
                        TextEntry::make('confirmed_at')
                            ->label('ยืนยันโดย')
                            ->placeholder('—')
                            ->formatStateUsing(fn ($state, CourseRegistration $record) => SlipCheckUi::byWhom($record->confirmer, $state)),
                        TextEntry::make('completed_at')->label('เรียนจบ')->placeholder('—')->formatStateUsing($dateTime),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseRegistrations::route('/'),
            'view' => ViewCourseRegistration::route('/{record}'),
        ];
    }
}
