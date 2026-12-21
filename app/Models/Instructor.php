<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

/**
 * Deleting an instructor removes them everywhere: the database drops their place in every
 * course and their file rows; the booted hooks hand "main instructor" to the next one in
 * each course and delete their stored files. An instructor who is the only one shown on a
 * course still taking sign-ups is not deleted (InstructorResource checks blockingCourses()).
 */
class Instructor extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'position', 'background', 'skills'];

    /** Stored files to delete once the row is gone. */
    private array $filesToForget = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(function (Instructor $instructor) {
            $instructor->handOverMainRole();
            $instructor->filesToForget = array_values(array_filter([
                $instructor->portrait_path,
                $instructor->certificate_path,
                ...$instructor->files()->pluck('file_path')->all(),
            ]));
        });

        static::deleted(function (Instructor $instructor) {
            foreach (array_unique($instructor->filesToForget) as $path) {
                InstructorFile::forgetFile($path);
            }
        });
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class)->withPivot('is_primary');
    }

    public function files(): HasMany
    {
        return $this->hasMany(InstructorFile::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(InstructorFile::class)->where('kind', InstructorFile::CERTIFICATE)->orderBy('sort_order');
    }

    /**
     * Published courses with a session still to come where nobody else would be shown as
     * instructor: these need another instructor before this one can go. Each has next_date.
     */
    public function blockingCourses(): Collection
    {
        return $this->courses()
            ->where('courses.is_published', true)
            ->whereHas('sessions', fn ($q) => $q->where('is_active', true)->whereDate('date', '>=', today()))
            ->whereDoesntHave('instructors', fn ($q) => $q->where('instructors.id', '!=', $this->id)->where('instructors.is_active', true))
            ->withMin(['sessions as next_date' => fn ($q) => $q->where('is_active', true)->whereDate('date', '>=', today())], 'date')
            ->orderBy('courses.sort_order')
            ->get();
    }

    /** Every course this instructor is in, with how many other instructors it keeps. */
    public function coursesWithOthers(): Collection
    {
        return $this->courses()
            ->withCount(['instructors as others_count' => fn ($q) => $q->where('instructors.id', '!=', $this->id)])
            ->orderBy('courses.sort_order')
            ->get();
    }

    private function handOverMainRole(): void
    {
        foreach ($this->courses()->wherePivot('is_primary', true)->get() as $course) {
            $next = $course->instructors()
                ->where('instructors.id', '!=', $this->id)
                ->orderByDesc('instructors.is_active')
                ->orderBy('instructors.sort_order')
                ->first();
            if ($next) {
                $course->instructors()->updateExistingPivot($next->id, ['is_primary' => true]);
            }
        }
    }
}
