<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * One sample course so the course pages can be reviewed before real data is imported.
 * Content comes from the V455 free workshop. Not run by DatabaseSeeder; run with
 *   php artisan db:seed --class=DemoCourseSeeder
 * Remove it later from the admin panel (or delete the course with slug life-story-ai).
 */
class DemoCourseSeeder extends Seeder
{
    public function run(): void
    {
        if (Course::where('slug', 'life-story-ai')->exists()) {
            return;
        }

        $course = Course::create([
            'slug' => 'life-story-ai',
            'title' => [
                'th' => 'บางเรื่องราว…มีเพียงคุณเท่านั้นที่เล่าได้',
                'en' => 'Some stories only you can tell',
                'zh' => '有些故事，只有你能讲述',
            ],
            'description' => [
                'th' => 'เรื่องเล่าชีวิตของฉัน: เมื่อ AI ช่วยเปลี่ยนความทรงจำให้กลายเป็นตัวหนังสือ ชวนผู้ใกล้เกษียณและผู้เกษียณมาบันทึกประสบการณ์ชีวิตหนึ่งเรื่อง โดยใช้ AI ช่วยเรียบเรียงอย่างอบอุ่นและเคารพข้อเท็จจริงของผู้เล่า ไม่ต้องเขียนเก่ง ไม่ต้องมีพื้นฐาน AI ผู้สอนช่วยทีละขั้น',
                'en' => 'My life story: when AI helps turn memories into words. Pre-retirees and retirees are invited to record one life experience, with AI helping to arrange it warmly and faithfully to the facts. No writing skills or AI background needed — the instructor guides you step by step.',
                'zh' => '我的人生故事：当 AI 帮助把回忆化为文字。邀请即将退休和已退休的朋友记录一段人生经历，由 AI 温暖而忠实地协助整理。无需写作功底或 AI 基础，讲师将一步步带领。',
            ],
            'outline' => [
                'th' => "เลือกหนึ่งความทรงจำที่อยากเก็บไว้\nเล่าเรื่องด้วยเสียงหรือข้อความ\nใช้ AI ช่วยเรียบเรียงโดยไม่แต่งเหตุการณ์\nตรวจแก้และเก็บเรื่องเล่าฉบับแรกของตนเอง",
                'en' => "Choose one memory you want to keep\nTell it by voice or text\nLet AI arrange it without inventing events\nReview it and keep your first story",
                'zh' => "选择一段想要珍藏的回忆\n用语音或文字讲述\n让 AI 协助整理，不虚构情节\n校对并保存你的第一篇故事",
            ],
            'audience' => ['th' => 'ผู้ใกล้เกษียณ ผู้เกษียณ และผู้สนใจทุกท่าน', 'en' => 'Pre-retirees, retirees and anyone interested', 'zh' => '即将退休者、退休人士及所有感兴趣的朋友'],
            'hours' => 2,
            'capacity' => 6,
            'price' => 0,
            'badge' => 'free',
            'image_path' => 'images/course-garden-class.jpg',
            'venue' => ['th' => 'สวน Moments along the way จังหวัดเพชรบุรี', 'en' => 'Moments along the way garden, Phetchaburi', 'zh' => 'Moments along the way 花园，佛丕府'],
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $agenda = [
            ['13:00', '13:15', 'เปิดความทรงจำ: ทุกชีวิตมีเรื่องเล่า', 'Opening memories: every life has a story', '打开回忆：每个人都有故事'],
            ['13:15', '13:35', 'เลือกหนึ่งเรื่องจากชีวิตที่อยากบันทึก', 'Choose one life story to record', '选择一段想记录的人生故事'],
            ['13:35', '14:05', 'ฝึกพูดหรือพิมพ์ ให้ AI ช่วยจัดลำดับ', 'Speak or type, and let AI help order it', '练习口述或打字，让 AI 协助梳理'],
            ['14:05', '14:40', 'ปรับภาษา ตรวจข้อเท็จจริง และตั้งชื่อเรื่อง', 'Polish the language, check facts and title it', '润色语言、核对事实并命名'],
            ['14:40', '15:00', 'จัดเก็บเรื่องเล่า และเลือกเรื่องถัดไป', 'Save your story and pick the next one', '保存故事并选择下一篇'],
        ];
        foreach ($agenda as $i => [$start, $end, $th, $en, $zh]) {
            $course->agendaItems()->create([
                'start_time' => $start,
                'end_time' => $end,
                'activity' => ['th' => $th, 'en' => $en, 'zh' => $zh],
                'sort_order' => $i + 1,
            ]);
        }

        // Two Saturdays ahead, so the sessions stay in the future when the demo is seeded.
        $first = today()->next(6)->addWeek();
        foreach ([$first, $first->copy()->addWeeks(2)] as $date) {
            $course->sessions()->create([
                'date' => $date,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'capacity' => 6,
            ]);
        }
    }
}
