<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\CourseMenuGroup;
use App\Models\CourseMenuItem;
use App\Models\Photo;
use App\Models\ServicePurpose;
use App\Models\Setting;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Defaults taken from V455 (assets/workspace-model.js and admin.html).
 * Safe to run again: every row is matched by its code or key.
 */
class StarterDataSeeder extends Seeder
{
    public function run(): void
    {
        User::where('username', 'admin')->update(['role' => User::ROLE_OWNER]);

        $this->seedTimeSlots();
        $this->seedAreas();
        $this->seedCourseMenu();
        $this->seedBookingSettings();
        $this->seedHomeContent();
        $this->seedGallery();
        $this->seedContact();
    }

    /** V455 gallery (two real photos of the pond pavilion) plus the Tava garden photo. */
    private function seedGallery(): void
    {
        if (Photo::exists()) {
            return;
        }

        $pavilion = Area::where('code', 'w1')->value('id');
        $beforeRenovation = ['th' => 'ภาพถ่ายสถานที่จริงก่อนปรับปรุง', 'en' => 'Real photo, before renovation', 'zh' => '实景照片（改造前）'];

        $photos = [
            [$pavilion, 'images/pavilion-outside.jpg', ['th' => 'ศาลากลางน้ำ · ภายนอก', 'en' => 'Pond pavilion · outside', 'zh' => '水中凉亭 · 外部'], $beforeRenovation, true],
            [$pavilion, 'images/pavilion-inside.jpg', ['th' => 'ศาลากลางน้ำ · ภายใน', 'en' => 'Pond pavilion · inside', 'zh' => '水中凉亭 · 内部'], $beforeRenovation, false],
            [null, 'images/tava-garden-real.webp', ['th' => 'มุมหนึ่งท่ามกลางกอไผ่', 'en' => 'A corner among the bamboo', 'zh' => '竹林一角'], ['th' => 'ภาพจริงจากสวน Tava', 'en' => 'A real photograph from Tava', 'zh' => 'Tava 花园实景'], false],
        ];

        foreach ($photos as $i => [$areaId, $path, $title, $caption, $cover]) {
            Photo::create([
                'area_id' => $areaId,
                'path' => $path,
                'title' => $title,
                'caption' => $caption,
                'is_cover' => $cover,
                'sort_order' => $i + 1,
            ]);
        }
    }

    /** Contact details start empty, as in V455; the owner fills them in from the admin panel. */
    private function seedContact(): void
    {
        if (Setting::where('group', 'pages')->where('key', 'contact')->doesntExist()) {
            Setting::put('pages', 'contact', [
                'map_url' => '',
                'line_url' => '',
                'line_id' => '',
                'phone' => '',
                'route' => ['th' => '', 'en' => '', 'zh' => ''],
            ]);
        }
    }

    private function seedHomeContent(): void
    {
        $welcome = [
            'heading' => ['th' => 'จากความทรงจำ...สู่พื้นที่แห่งความหมาย', 'en' => 'From memories to a place of meaning', 'zh' => '从回忆到有意义的空间'],
            'body' => [
                'th' => "สวนแห่งนี้เริ่มต้นจากความฝันเล็ก ๆ ที่เคยมีร่วมกัน ระหว่างทางมีทั้งความสุข ความหวัง และการเปลี่ยนแปลงที่ไม่เคยคาดคิด เมื่อคนที่เคยร่วมเดินทางต้องจากไปก่อน ความฝันนั้นยังไม่สิ้นสุด\n\nฉันค่อย ๆ สร้างสวนแห่งนี้ขึ้นอีกครั้ง ด้วยความตั้งใจที่จะให้ธรรมชาติและความเรียบง่ายเป็นส่วนหนึ่งของชีวิต และอยากแบ่งปันพื้นที่เล็ก ๆ นี้ให้กับผู้ที่กำลังมองหาความสงบ\n\nคุณอาจมาที่นี่เพื่อทำงาน อ่านหนังสือ จิบกาแฟ หรือเพียงนั่งฟังเสียงลม ไม่จำเป็นต้องรีบไปไหน ไม่จำเป็นต้องทำอะไรให้สำเร็จในทุกช่วงเวลา\n\nฉันหวังว่าคุณจะได้พบช่วงเวลาที่มีความหมายในแบบของตัวเอง และนำความสบายใจหรือแรงบันดาลใจเล็ก ๆ กลับไปด้วย",
                'en' => "This garden began with a small dream once shared. Along the way came happiness, hope and unexpected change. When my companion passed away before the dream was complete, the dream itself did not end.\n\nI slowly built this garden anew, with the intention of making nature and simplicity part of life and sharing this little space with those seeking peace.\n\nYou may come to work, read, enjoy a coffee or simply listen to the wind. There is no need to rush or achieve something in every moment.\n\nI hope you find meaningful moments of your own and leave with a little peace or inspiration.",
                'zh' => "这座花园始于一个曾经共同拥有的小梦想。一路上有快乐、希望和意想不到的变化。当同行的人在梦想实现之前离去，梦想并没有结束。\n\n我慢慢重建这座花园，希望让自然与简单成为生活的一部分，并与寻求宁静的人分享这个小小的空间。\n\n您可以来工作、阅读、喝咖啡，或只是静静地听风。无需匆忙，也不必每时每刻都有所成就。\n\n愿您找到属于自己的有意义的时光，带着一点平静或灵感离开。",
            ],
            'caption' => ['th' => 'ภาพจริงจากสวน Tava — มุมหนึ่งท่ามกลางกอไผ่', 'en' => 'A real photograph from Tava — a corner among the bamboo', 'zh' => 'Tava 花园实景——竹林一角'],
            'image' => 'images/tava-garden-real.webp',
            'signature' => 'Pannee Khon',
            'role' => ['th' => 'เจ้าของสวน', 'en' => 'Garden owner', 'zh' => '园主'],
            'invite_title' => ['th' => 'ให้วันนี้มีเวลาสักช่วงหนึ่งที่เป็นของคุณ', 'en' => 'Make a little time for yourself today', 'zh' => '今天，留一点属于自己的时间'],
            'invite_body' => ['th' => 'เลือกมุมโปรดและช่วงเวลาที่เหมาะกับคุณ เราเปิดรับผู้มาเยือนด้วยการจองล่วงหน้า เพื่อรักษาความสงบและความเป็นส่วนตัว', 'en' => 'Choose your favourite spot and time. We welcome visitors by advance reservation to preserve peace and privacy.', 'zh' => '选择您喜欢的空间和时间。为保持宁静和私密，我们采用提前预约方式接待访客。'],
            'reserve_label' => ['th' => 'เลือกพื้นที่และช่วงเวลาของคุณ', 'en' => 'Choose your space and time', 'zh' => '选择空间与时间'],
            'gallery_label' => ['th' => 'ทำความรู้จักสวนของเรา', 'en' => 'Explore our garden', 'zh' => '了解我们的花园'],
        ];

        $purpose = [
            'heading' => ['th' => 'วัตถุประสงค์การให้บริการ', 'en' => 'Our service objectives', 'zh' => '服务宗旨'],
            'intro' => ['th' => 'พื้นที่สวนส่วนตัวที่สร้างขึ้นเพื่อให้ผู้คนได้มีช่วงเวลาของตนเอง ท่ามกลางธรรมชาติ ความสงบ และบรรยากาศที่ไม่เร่งรีบ', 'en' => 'A private garden created for people to enjoy time of their own, surrounded by nature, peace and an unhurried atmosphere.', 'zh' => '一座私人花园，让人们在大自然的宁静与从容中享受自己的时光。'],
            'closing' => ['th' => 'เราไม่ได้สร้างเพียงสถานที่ แต่เราตั้งใจสร้างช่วงเวลาที่มีความหมายให้กับผู้มาเยือน', 'en' => 'We aim to create not just a place, but meaningful moments for every visitor.', 'zh' => '我们不仅创造一个场所，更希望为每位访客创造有意义的时光。'],
        ];

        foreach (['owner_welcome' => $welcome, 'purpose' => $purpose] as $key => $value) {
            if (Setting::where('group', 'pages')->where('key', $key)->doesntExist()) {
                Setting::put('pages', $key, $value);
            }
        }

        if (ServicePurpose::exists()) {
            return;
        }

        $items = [
            [['พื้นที่สำหรับการทำงาน', 'A space to work', '工作空间'], ['นั่งทำงาน อ่านหนังสือ เขียนงาน และใช้ความคิดอย่างมีสมาธิ', 'Work, read, write and think in a calm setting.', '在宁静的环境中工作、阅读、写作和思考。']],
            [['พื้นที่สำหรับการพักผ่อน', 'A space to rest', '休憩空间'], ['สัมผัสธรรมชาติ ผ่อนคลาย และเติมพลังให้กับตนเอง', 'Enjoy nature, unwind and recharge.', '亲近自然，放松身心，恢复活力。']],
            [['พื้นที่สำหรับการเรียนรู้', 'A space to learn', '学习空间'], ['แลกเปลี่ยนความรู้ ประสบการณ์ และค้นพบสิ่งใหม่ ๆ', 'Exchange knowledge and experiences, and discover new things.', '交流知识与经验，探索新事物。']],
            [['พื้นที่สำหรับสร้างแรงบันดาลใจ', 'A space for inspiration', '灵感空间'], ['เชื่อมโยงตนเองกับธรรมชาติ ความคิด และความหมายของการใช้ชีวิต', 'Reconnect with nature, your thoughts and the meaning of life.', '重新连接自然、思想与生活的意义。']],
        ];

        foreach ($items as $i => [$title, $description]) {
            ServicePurpose::create([
                'title' => array_combine(['th', 'en', 'zh'], $title),
                'description' => array_combine(['th', 'en', 'zh'], $description),
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function seedTimeSlots(): void
    {
        // [code, start, end, hours, price, th, en, zh]
        $slots = [
            ['h09', '09:00', '10:00', 1, 80, '09:00–10:00', '09:00–10:00', '09:00–10:00'],
            ['h10', '10:00', '11:00', 1, 80, '10:00–11:00', '10:00–11:00', '10:00–11:00'],
            ['h11', '11:00', '12:00', 1, 80, '11:00–12:00', '11:00–12:00', '11:00–12:00'],
            ['h13', '13:00', '14:00', 1, 80, '13:00–14:00', '13:00–14:00', '13:00–14:00'],
            ['h14', '14:00', '15:00', 1, 80, '14:00–15:00', '14:00–15:00', '14:00–15:00'],
            ['h15', '15:00', '16:00', 1, 80, '15:00–16:00', '15:00–16:00', '15:00–16:00'],
            ['morning', '09:00', '12:00', 3, 200, 'ช่วงเช้า 09:00–12:00', 'Morning 09:00–12:00', '上午 09:00–12:00'],
            ['afternoon', '13:00', '16:00', 3, 200, 'ช่วงบ่าย 13:00–16:00', 'Afternoon 13:00–16:00', '下午 13:00–16:00'],
            ['full', '09:00', '16:00', 6, 350, 'เต็มวัน 09:00–16:00 (พัก 12:00–13:00)', 'Full day 09:00–16:00 (break 12:00–13:00)', '全天 09:00–16:00（12:00–13:00 休息）'],
        ];

        foreach ($slots as $i => [$code, $start, $end, $hours, $price, $th, $en, $zh]) {
            TimeSlot::updateOrCreate(['code' => $code], [
                'label' => ['th' => $th, 'en' => $en, 'zh' => $zh],
                'start_time' => $start,
                'end_time' => $end,
                'hours' => $hours,
                'price' => $price,
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function seedAreas(): void
    {
        $areas = [
            ['w1', 'Water Moments', 'พื้นที่ทำงานริมน้ำ', '水边时光', 'pond-pavilion'],
            ['w2', 'Green Moments', 'พื้นที่ทำงานกลางสวน', '绿意时光', null],
            ['w3', 'Quiet Moments', 'พื้นที่ทำงานมุมสงบ', '静谧时光', null],
            ['w4', 'Creative Moments', 'พื้นที่ทำงานสร้างสรรค์', '创意时光', null],
        ];

        foreach ($areas as $i => [$code, $en, $th, $zh, $legacy]) {
            Area::updateOrCreate(['code' => $code], [
                'name' => ['th' => $en, 'en' => $en, 'zh' => $en],
                'description' => ['th' => $th, 'en' => $en, 'zh' => $zh],
                'capacity' => 1,
                'is_active' => true,
                'legacy_code' => $legacy,
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function seedCourseMenu(): void
    {
        // The migration already made these two groups; this keeps a fresh seed complete either way.
        $groups = [];
        foreach ([
            'equipment' => [1, 'อุปกรณ์การเรียน', 'Course equipment', '课程用具'],
            'refreshment' => [2, 'เครื่องดื่มและอาหารว่าง', 'Drinks and snacks', '饮品和小吃'],
        ] as $key => [$sort, $th, $en, $zh]) {
            $groups[$key] = CourseMenuGroup::firstOrCreate(['key' => $key], [
                'title' => ['th' => $th, 'en' => $en, 'zh' => $zh],
                'sort_order' => $sort,
            ])->id;
        }

        // [key, group, free, th, en, zh]
        $items = [
            ['gardenEquipment', 'equipment', true, 'อุปกรณ์ที่มีในสวน', 'Equipment in the garden', '园内用具'],
            ['learnerEquipment', 'equipment', true, 'อุปกรณ์ที่ผู้เรียนต้องเตรียม', 'What learners should bring', '学员需自备物品'],
            ['water', 'refreshment', false, 'น้ำเปล่า', 'Water', '饮用水'],
            ['soda', 'refreshment', false, 'น้ำอัดลม', 'Soft drink', '汽水'],
            ['blackCoffee', 'refreshment', false, 'กาแฟดำ', 'Black coffee', '黑咖啡'],
            ['toast', 'refreshment', false, 'ขนมปังปิ้ง', 'Toast', '烤面包'],
            ['snacks', 'refreshment', false, 'ขนมขบเคี้ยว', 'Snacks', '零食'],
        ];

        foreach ($items as $i => [$key, $group, $free, $th, $en, $zh]) {
            CourseMenuItem::firstOrCreate(['key' => $key], [
                'group_id' => $groups[$group],
                'is_free' => $free,
                'title' => ['th' => $th, 'en' => $en, 'zh' => $zh],
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function seedBookingSettings(): void
    {
        $defaults = [
            // วันที่เปิดให้จอง 0=อาทิตย์ … 6=เสาร์ (V455: อาทิตย์ พฤหัส ศุกร์ เสาร์)
            'open_days' => [0, 4, 5, 6],
            'booking_window_days' => 90,
            'payment_note' => [
                'th' => 'ชำระเงินหลังเจ้าของสวนแจ้งรายละเอียด หากชำระแล้วสามารถแนบหลักฐานได้',
                'en' => 'Please pay after the garden owner sends the details. You can attach proof of payment once paid.',
                'zh' => '请在园主发送详情后付款，付款后可上传凭证。',
            ],
            'cancellation_policy' => [
                'th' => 'กรณีผู้รับบริการขอยกเลิกการจองหลังจากชำระเงินแล้ว ทางสวนขอสงวนสิทธิ์ไม่คืนเงินค่าจองที่ชำระแล้ว เว้นแต่กรณีที่ต้องคืนเงินตามกฎหมาย หากทางสวนเป็นฝ่ายยกเลิกหรือไม่สามารถให้บริการได้ ทางสวนจะติดต่อผู้จองเพื่อดำเนินการคืนเงินหรือเปลี่ยนวันตามที่ตกลงกัน',
                'en' => 'If you cancel after paying, the garden reserves the right not to refund the booking fee, except where a refund is required by law. If the garden cancels or cannot provide the service, we will contact you to refund or reschedule as agreed.',
                'zh' => '付款后如您取消预订，本园保留不退还已付预订费的权利，法律规定须退款的情况除外。如因本园原因取消或无法提供服务，我们将联系您办理退款或按约定改期。',
            ],
        ];

        foreach ($defaults as $key => $value) {
            if (Setting::where('group', 'booking')->where('key', $key)->doesntExist()) {
                Setting::put('booking', $key, $value);
            }
        }
    }
}
