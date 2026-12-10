<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Competition;
use App\Models\CompetitionAnswer;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionQuestion;
use App\Models\KhatmahPlan;
use App\Models\KhatmahScheduleItem;
use App\Models\Mosque;
use App\Models\PlatformRole;
use App\Models\QuestionOption;
use App\Models\RamadanSeason;
use App\Models\Role;
use App\Models\UserProfile;
use App\Modules\Quran\Domain\DivisionUnit;
use App\Modules\Quran\Domain\QuranStructure;
use App\Modules\Ramadan\Application\ProposeAyahSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Arabic demo data for local testing: mosques in several states, Ramadan
 * seasons with khatmah schedules, competitions in every lifecycle stage with
 * attempts and a leaderboard, and announcements inside and outside their
 * publication window. Dates are relative to now, so the demo stays current.
 *
 * Local only: the accounts must already exist in a local Supabase Auth
 * (scripts/local/create-demo-users.mjs). Re-running replaces the demo
 * mosques and everything under them.
 *
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, UserProfile> */
    private array $users = [];

    private Carbon $now;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('The demo seeder runs only when APP_ENV=local.');
        }

        $this->call(AccessControlSeeder::class);
        $this->now = Carbon::now('UTC')->startOfMinute();

        Model::unguarded(function (): void {
            DB::transaction(function (): void {
                $this->profiles();
                Mosque::query()->whereIn('slug', array_column($this->mosqueDefinitions(), 'slug'))->delete();

                $mosques = [];
                foreach ($this->mosqueDefinitions() as $key => $definition) {
                    $mosques[$key] = Mosque::query()->create($definition + [
                        'country_code' => 'SA',
                        'timezone' => 'Asia/Riyadh',
                        'created_by' => $this->users['platform_admin']->getKey(),
                    ]);
                }

                $this->memberships($mosques);
                $this->follows($mosques);
                $this->seasons($mosques);
                $this->competitions($mosques);
                $this->announcements($mosques);
            });
        });

        $this->command?->info('Arabic demo data is ready. Accounts are listed in database/seeders/demo/accounts.json.');
    }

    private function profiles(): void
    {
        $accounts = json_decode((string) file_get_contents(__DIR__.'/demo/accounts.json'), true)['accounts'];
        $authIds = DB::table('auth.users')
            ->whereIn('email', array_column($accounts, 'email'))
            ->pluck('id', 'email');

        $missing = array_diff(array_column($accounts, 'email'), $authIds->keys()->all());
        if ($missing !== []) {
            throw new RuntimeException('Create the demo accounts first (scripts/local/create-demo-users.mjs). Missing: '.implode(', ', $missing));
        }

        foreach ($accounts as $account) {
            $profile = UserProfile::query()->firstOrNew(['auth_user_id' => $authIds[$account['email']]]);
            $profile->display_name = $account['name'];
            $profile->preferred_locale = 'ar';
            $profile->save();
            $this->users[$account['key']] = $profile;
        }

        $platformAdmin = PlatformRole::query()->where('code', 'platform_admin')->firstOrFail();
        DB::table('platform_user_roles')->insertOrIgnore([
            'user_profile_id' => $this->users['platform_admin']->getKey(),
            'platform_role_id' => $platformAdmin->getKey(),
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    private function mosqueDefinitions(): array
    {
        return [
            'noor' => [
                'name' => 'جامع النور',
                'slug' => 'jame-al-noor-riyadh',
                'description' => 'جامع حيّ يقيم صلاة التراويح والقيام في رمضان، ودروسًا أسبوعية في السيرة والفقه، وحلقات لتحفيظ القرآن الكريم للصغار والكبار.',
                'address_text' => 'حي الملقا، طريق أنس بن مالك',
                'city' => 'الرياض',
                'latitude' => 24.8058,
                'longitude' => 46.6203,
                'status' => 'active',
            ],
            'rahma' => [
                'name' => 'مسجد الرحمة',
                'slug' => 'masjid-al-rahma-jeddah',
                'description' => 'مسجد يخدم أهالي الحي ويقيم برنامج ختمة جماعية ومسابقات ثقافية للأسر.',
                'address_text' => 'حي الروضة، شارع الأمير سلطان',
                'city' => 'جدة',
                'latitude' => 21.5626,
                'longitude' => 39.1553,
                'status' => 'active',
            ],
            'taqwa' => [
                'name' => 'جامع التقوى',
                'slug' => 'jame-al-taqwa-dammam',
                'description' => 'جامع يقيم صلاة الجمعة والتراويح، ويعلن عن الدروس والأنشطة عبر التطبيق.',
                'address_text' => 'حي الفيصلية',
                'city' => 'الدمام',
                'latitude' => 26.4207,
                'longitude' => 50.0888,
                'status' => 'active',
            ],
            'huda' => [
                'name' => 'مسجد الهدى',
                'slug' => 'masjid-al-huda-madinah',
                'description' => 'مسجد صغير في حيّ سكني، تقام فيه الصلوات الخمس ودرس أسبوعي بعد المغرب.',
                'address_text' => 'حي قباء',
                'city' => 'المدينة المنورة',
                'latitude' => 24.4392,
                'longitude' => 39.6172,
                'status' => 'active',
            ],
            'furqan' => [
                'name' => 'مسجد الفرقان',
                'slug' => 'masjid-al-furqan-abha',
                'description' => 'طلب انضمام جديد بانتظار مراجعة إدارة المنصة.',
                'address_text' => 'حي المنسك',
                'city' => 'أبها',
                'latitude' => 18.2164,
                'longitude' => 42.5053,
                'status' => 'pending',
            ],
            'salam' => [
                'name' => 'مسجد السلام',
                'slug' => 'masjid-al-salam-taif',
                'description' => 'موقوف مؤقتًا لتحديث بيانات المسجد.',
                'address_text' => 'حي الشهداء',
                'city' => 'الطائف',
                'latitude' => 21.2703,
                'longitude' => 40.4158,
                'status' => 'suspended',
            ],
        ];
    }

    /** @param array<string, Mosque> $mosques */
    private function memberships(array $mosques): void
    {
        $roles = Role::query()->pluck('id', 'code');
        $grants = [
            ['noor', 'noor_admin', 'mosque_admin'],
            ['noor', 'noor_content', 'content_manager'],
            ['rahma', 'rahma_admin', 'mosque_admin'],
            ['rahma', 'noor_content', 'content_manager'],
            ['taqwa', 'taqwa_admin', 'mosque_admin'],
            ['huda', 'taqwa_admin', 'mosque_admin'],
        ];

        foreach ($grants as [$mosque, $user, $role]) {
            $mosques[$mosque]->memberships()->create([
                'user_profile_id' => $this->users[$user]->getKey(),
                'role_id' => $roles[$role],
                'status' => 'active',
                'created_by' => $this->users['platform_admin']->getKey(),
            ]);
        }
    }

    /** @param array<string, Mosque> $mosques */
    private function follows(array $mosques): void
    {
        $follows = [
            'w1' => ['noor', 'rahma', 'taqwa'],
            'w2' => ['noor', 'rahma'],
            'w3' => ['noor', 'huda'],
            'w4' => ['rahma'],
            'w5' => ['noor', 'taqwa'],
            'w6' => ['noor', 'rahma', 'huda'],
            'w7' => ['taqwa'],
            'w8' => ['noor'],
        ];

        foreach ($follows as $user => $keys) {
            foreach ($keys as $offset => $key) {
                DB::table('mosque_follows')->insert([
                    'mosque_id' => $mosques[$key]->getKey(),
                    'user_profile_id' => $this->users[$user]->getKey(),
                    'created_at' => $this->now->copy()->subDays(20 - $offset),
                ]);
            }
        }
    }

    /** @param array<string, Mosque> $mosques */
    private function seasons(array $mosques): void
    {
        $creator = $this->users['noor_content']->getKey();

        // Past Ramadan kept as public history.
        $past = $this->season($mosques['noor'], 'رمضان 1447هـ', 1447, '2026-02-18', 30, 'archived');
        $this->plan($past, 'ختمة التراويح', 'جزء كل ليلة في صلاة التراويح.', $this->oneJuzPerNight(30), 'published', $creator);

        // Upcoming Ramadan, published with a full schedule.
        $next = $this->season($mosques['noor'], 'رمضان 1448هـ', 1448, '2027-02-08', 30, 'published');
        $this->plan($next, 'ختمة التراويح', 'جزء كل ليلة في صلاة التراويح، مع دعاء الختم ليلة التاسع والعشرين.', $this->oneJuzPerNight(30), 'published', $creator);

        // A running program that includes today, so "today" is highlighted in the app.
        $running = $this->season($mosques['rahma'], 'برنامج الختمة الجماعية (تجريبي)', null, $this->now->copy()->setTimezone('Asia/Riyadh')->subDays(4)->toDateString(), 30, 'published');
        $this->plan($running, 'ختمة بالآيات في خمسة عشر يومًا', 'حصتان يوميًا بنطاقات آيات متوازنة حسب صفحات المصحف: الأولى بعد الفجر والثانية بعد العشاء.', $this->balancedAyahRanges(15, ['fajr', 'isha']), 'published', $creator);
        $this->plan($running, 'خطة القيام (مسودة)', 'مسودة لم تُنشر بعد.', array_slice($this->oneJuzPerNight(30), 0, 10), 'draft', $creator);

        // Draft season, visible to staff only.
        $draft = $this->season($mosques['taqwa'], 'رمضان 1448هـ', 1448, '2027-02-08', 30, 'draft');
        $this->plan($draft, 'ختمة التراويح', null, $this->oneJuzPerNight(30), 'draft', $this->users['taqwa_admin']->getKey());
    }

    private function season(Mosque $mosque, string $label, ?int $hijriYear, string $start, int $days, string $status): RamadanSeason
    {
        return RamadanSeason::query()->create([
            'mosque_id' => $mosque->getKey(),
            'label' => $label,
            'hijri_year' => $hijriYear,
            'start_date' => $start,
            'end_date' => Carbon::parse($start)->addDays($days - 1)->toDateString(),
            'timezone' => $mosque->timezone,
            'status' => $status,
            'created_by' => $this->users['noor_content']->getKey(),
        ]);
    }

    /** @param list<array{day: int, slot: string, juz?: int, ayah_start?: int, ayah_end?: int, note: ?string}> $items */
    private function plan(RamadanSeason $season, string $name, ?string $description, array $items, string $status, string $creator): void
    {
        $plan = KhatmahPlan::query()->create([
            'season_id' => $season->getKey(),
            'name' => $name,
            'description' => $description,
            'status' => $status,
            'published_at' => $status === 'published' ? $this->now : null,
            'created_by' => $creator,
        ]);

        $start = Carbon::parse($season->start_date);
        $order = [];
        foreach ($items as $item) {
            $order[$item['day']] = ($order[$item['day']] ?? 0) + 1;
            KhatmahScheduleItem::query()->create([
                'plan_id' => $plan->getKey(),
                'day_number' => $item['day'],
                'schedule_date' => $start->copy()->addDays($item['day'] - 1)->toDateString(),
                'prayer_slot' => $item['slot'],
                'display_order' => $order[$item['day']],
                'juz_start' => $item['juz'] ?? $item['juz_start'],
                'juz_end' => $item['juz'] ?? $item['juz_end'],
                'ayah_start' => $item['ayah_start'] ?? null,
                'ayah_end' => $item['ayah_end'] ?? null,
                'reading_reference' => isset($item['juz']) ? 'الجزء '.$item['juz'] : null,
                'notes' => $item['note'],
            ]);
        }
    }

    /** @return list<array{day: int, slot: string, juz: int, note: ?string}> */
    private function oneJuzPerNight(int $nights): array
    {
        return array_map(fn (int $day): array => [
            'day' => $day,
            'slot' => 'isha',
            'juz' => $day,
            'note' => match ($day) {
                1 => 'أول ليلة من صلاة التراويح.',
                21 => 'بداية العشر الأواخر وصلاة القيام.',
                29 => 'ليلة دعاء ختم القرآن الكريم.',
                default => null,
            },
        ], range(1, $nights));
    }

    /**
     * Exact ayah ranges (ADR-013) balanced by mushaf page, as the admin's
     * automatic distribution proposes them.
     *
     * @param  list<string>  $sessions
     * @return list<array<string, mixed>>
     */
    private function balancedAyahRanges(int $days, array $sessions): array
    {
        $quran = app(QuranStructure::class);
        $rows = app(ProposeAyahSchedule::class)->propose(1, $days, $sessions, DivisionUnit::Page);

        return array_map(function (array $row) use ($quran, $days): array {
            $start = $quran->globalPosition($row['ayah_start']['surah'], $row['ayah_start']['ayah']);
            $end = $quran->globalPosition($row['ayah_end']['surah'], $row['ayah_end']['ayah']);

            return [
                'day' => $row['day_number'],
                'slot' => $row['prayer_slot'],
                'ayah_start' => $start,
                'ayah_end' => $end,
                'juz_start' => $quran->divisionOf(DivisionUnit::Juz, $start),
                'juz_end' => $quran->divisionOf(DivisionUnit::Juz, $end),
                'note' => $row['day_number'] === $days && $row['prayer_slot'] === 'isha' ? 'ختم القرآن الكريم ودعاء الختم.' : null,
            ];
        }, $rows);
    }

    /** @param array<string, Mosque> $mosques */
    private function competitions(array $mosques): void
    {
        $now = $this->now;

        // Open now: worshippers can take part.
        $open = $this->competition($mosques['noor'], [
            'title' => 'مسابقة السيرة النبوية',
            'description' => 'أسئلة قصيرة في السيرة النبوية. لكل مشارك محاولتان، وتُعلن النتائج بعد انتهاء المسابقة.',
            'status' => 'scheduled',
            'starts_at' => $now->copy()->subDays(2),
            'ends_at' => $now->copy()->addDays(5),
            'results_reveal_at' => $now->copy()->addDays(6),
            'max_attempts' => 2,
            'shuffle_options' => true,
            'published_at' => $now->copy()->subDays(3),
        ], $this->seerahQuestions());
        $this->attempts($open, ['w2' => [1, 1, 0, 1, 1], 'w6' => [1, 1, 1, 1, 0]], $now->copy()->subDay());

        // Results published: leaderboard and answer review are visible.
        $finished = $this->competition($mosques['noor'], [
            'title' => 'مسابقة رمضان الثقافية',
            'description' => 'مسابقة عامة عن شهر رمضان وأحكامه العامة وتاريخه.',
            'status' => 'results_published',
            'starts_at' => $now->copy()->subDays(14),
            'ends_at' => $now->copy()->subDays(9),
            'results_reveal_at' => $now->copy()->subDays(8),
            'max_attempts' => 1,
            'published_at' => $now->copy()->subDays(15),
            'closed_at' => $now->copy()->subDays(9),
            'results_published_at' => $now->copy()->subDays(8),
        ], $this->ramadanQuestions());
        $this->attempts($finished, [
            'w1' => [1, 1, 1, 1, 1, 1],
            'w3' => [1, 1, 1, 1, 1, 0],
            'w5' => [1, 1, 1, 1, 1, 0],
            'w6' => [1, 0, 1, 1, 0, 1],
            'w8' => [1, 1, 0, 0, 1, 0],
            'w2' => [0, 1, 0, 1, 0, 0],
        ], $now->copy()->subDays(12));

        // Scheduled for later.
        $this->competition($mosques['rahma'], [
            'title' => 'مسابقة الأسرة الرمضانية',
            'description' => 'مسابقة للأسر تبدأ بعد ثلاثة أيام.',
            'status' => 'scheduled',
            'starts_at' => $now->copy()->addDays(3),
            'ends_at' => $now->copy()->addDays(10),
            'results_reveal_at' => $now->copy()->addDays(11),
            'max_attempts' => 1,
            'published_at' => $now->copy()->subDay(),
        ], $this->ramadanQuestions());

        // Draft, staff only.
        $this->competition($mosques['rahma'], [
            'title' => 'مسابقة أركان الإسلام (مسودة)',
            'description' => 'قيد الإعداد.',
            'status' => 'draft',
            'starts_at' => $now->copy()->addDays(20),
            'ends_at' => $now->copy()->addDays(27),
            'max_attempts' => 1,
        ], array_slice($this->ramadanQuestions(), 0, 3));

        // Closed, results not yet published: the admin can publish them.
        $closed = $this->competition($mosques['taqwa'], [
            'title' => 'مسابقة المعلومات العامة',
            'description' => 'انتهت المسابقة وتُراجع الإجابات قبل إعلان النتائج.',
            'status' => 'closed',
            'starts_at' => $now->copy()->subDays(6),
            'ends_at' => $now->copy()->subDays(2),
            'results_reveal_at' => $now->copy()->subDay(),
            'max_attempts' => 1,
            'published_at' => $now->copy()->subDays(7),
            'closed_at' => $now->copy()->subDays(2),
        ], $this->seerahQuestions());
        $this->attempts($closed, ['w1' => [1, 1, 1, 0, 1], 'w5' => [1, 0, 1, 1, 1], 'w7' => [1, 1, 1, 1, 1]], $now->copy()->subDays(4));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array{text: string, type: string, points: string, explanation: ?string, options: list<string>, correct: int}>  $questions
     */
    private function competition(Mosque $mosque, array $attributes, array $questions): Competition
    {
        $competition = Competition::query()->create($attributes + [
            'mosque_id' => $mosque->getKey(),
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'created_by' => $this->users['noor_content']->getKey(),
        ]);

        foreach ($questions as $index => $question) {
            $model = CompetitionQuestion::query()->create([
                'competition_id' => $competition->getKey(),
                'question_text' => $question['text'],
                'question_type' => $question['type'],
                'points' => $question['points'],
                'display_order' => $index + 1,
                'explanation' => $question['explanation'],
            ]);
            foreach ($question['options'] as $position => $text) {
                QuestionOption::query()->create([
                    'question_id' => $model->getKey(),
                    'option_text' => $text,
                    'display_order' => $position + 1,
                    'is_correct' => $position === $question['correct'],
                ]);
            }
        }

        return $competition;
    }

    /**
     * Submitted attempts; each pattern lists 1 for a correct and 0 for a wrong
     * answer per question, in display order.
     *
     * @param  array<string, list<int>>  $patterns
     */
    private function attempts(Competition $competition, array $patterns, Carbon $firstSubmission): void
    {
        $questions = CompetitionQuestion::query()
            ->where('competition_id', $competition->getKey())
            ->orderBy('display_order')
            ->with('options')
            ->get();
        $maxScore = (float) $questions->sum('points');

        $minute = 0;
        foreach ($patterns as $user => $pattern) {
            $submitted = $firstSubmission->copy()->addMinutes($minute += 37);
            $attempt = CompetitionAttempt::query()->create([
                'competition_id' => $competition->getKey(),
                'user_profile_id' => $this->users[$user]->getKey(),
                'attempt_number' => 1,
                'status' => 'submitted',
                'started_at' => $submitted->copy()->subMinutes(6),
                'submitted_at' => $submitted,
                'score' => 0,
                'max_score' => $maxScore,
            ]);

            $score = 0.0;
            foreach ($questions as $index => $question) {
                $correct = (bool) ($pattern[$index] ?? 0);
                $option = $question->options->first(fn (QuestionOption $option): bool => $option->is_correct === $correct);
                $points = $correct ? (float) $question->points : 0.0;
                $score += $points;
                CompetitionAnswer::query()->create([
                    'attempt_id' => $attempt->getKey(),
                    'question_id' => $question->getKey(),
                    'selected_option_id' => $option?->getKey(),
                    'is_correct' => $correct,
                    'awarded_points' => $points,
                    'answered_at' => $submitted->copy()->subMinutes(1),
                ]);
            }
            $attempt->update(['score' => $score]);
        }
    }

    /** @return list<array{text: string, type: string, points: string, explanation: ?string, options: list<string>, correct: int}> */
    private function seerahQuestions(): array
    {
        return [
            ['text' => 'ما أول مسجد بُني في الإسلام؟', 'type' => 'single_choice', 'points' => '2.00', 'explanation' => 'بُني مسجد قباء عند وصول النبي ﷺ إلى المدينة مهاجرًا.', 'options' => ['المسجد النبوي', 'مسجد قباء', 'المسجد الحرام', 'مسجد القبلتين'], 'correct' => 1],
            ['text' => 'في أي عام ميلادي كانت الهجرة النبوية إلى المدينة؟', 'type' => 'single_choice', 'points' => '2.00', 'explanation' => 'كانت الهجرة سنة 622م، ومنها بدأ التقويم الهجري.', 'options' => ['610م', '622م', '630م', '632م'], 'correct' => 1],
            ['text' => 'كانت غزوة بدر الكبرى في شهر رمضان.', 'type' => 'true_false', 'points' => '1.00', 'explanation' => 'وقعت غزوة بدر في السابع عشر من رمضان في السنة الثانية للهجرة.', 'options' => ['صح', 'خطأ'], 'correct' => 0],
            ['text' => 'في أي سنة هجرية كان فتح مكة؟', 'type' => 'single_choice', 'points' => '2.00', 'explanation' => 'كان فتح مكة في شهر رمضان من السنة الثامنة للهجرة.', 'options' => ['السنة الثانية', 'السنة الخامسة', 'السنة الثامنة', 'السنة العاشرة'], 'correct' => 2],
            ['text' => 'كانت القبلة الأولى للمسلمين المسجد الأقصى.', 'type' => 'true_false', 'points' => '1.00', 'explanation' => 'صلى المسلمون نحو بيت المقدس قبل تحويل القبلة إلى الكعبة المشرفة.', 'options' => ['صح', 'خطأ'], 'correct' => 0],
        ];
    }

    /** @return list<array{text: string, type: string, points: string, explanation: ?string, options: list<string>, correct: int}> */
    private function ramadanQuestions(): array
    {
        return [
            ['text' => 'كم عدد أجزاء القرآن الكريم؟', 'type' => 'single_choice', 'points' => '1.00', 'explanation' => 'يُقسم المصحف إلى ثلاثين جزءًا، ولذلك يُقرأ في رمضان جزء كل ليلة.', 'options' => ['عشرون', 'ثلاثون', 'أربعون', 'ستون'], 'correct' => 1],
            ['text' => 'كم عدد سور القرآن الكريم؟', 'type' => 'single_choice', 'points' => '1.00', 'explanation' => 'عدد سور القرآن الكريم مئة وأربع عشرة سورة.', 'options' => ['110', '114', '120', '99'], 'correct' => 1],
            ['text' => 'تُصلّى صلاة التراويح بعد صلاة العشاء.', 'type' => 'true_false', 'points' => '1.00', 'explanation' => null, 'options' => ['صح', 'خطأ'], 'correct' => 0],
            ['text' => 'ما أطول سورة في القرآن الكريم؟', 'type' => 'single_choice', 'points' => '2.00', 'explanation' => 'سورة البقرة هي أطول سور القرآن الكريم.', 'options' => ['سورة آل عمران', 'سورة النساء', 'سورة البقرة', 'سورة المائدة'], 'correct' => 2],
            ['text' => 'تُخرج زكاة الفطر قبل صلاة عيد الفطر.', 'type' => 'true_false', 'points' => '1.00', 'explanation' => null, 'options' => ['صح', 'خطأ'], 'correct' => 0],
            ['text' => 'في أي سنة هجرية فُرض صيام رمضان؟', 'type' => 'single_choice', 'points' => '2.00', 'explanation' => 'فُرض صيام رمضان في السنة الثانية للهجرة.', 'options' => ['السنة الأولى', 'السنة الثانية', 'السنة الرابعة', 'السنة السادسة'], 'correct' => 1],
        ];
    }

    /** @param array<string, Mosque> $mosques */
    private function announcements(array $mosques): void
    {
        $now = $this->now;
        $items = [
            ['noor', 'موعد صلاة التراويح', 'تبدأ صلاة التراويح بعد صلاة العشاء بنصف ساعة، وتُقرأ فيها ختمة كاملة خلال الشهر بإذن الله.', 'published', $now->copy()->subDays(3), $now->copy()->addDays(25)],
            ['noor', 'درس السيرة الأسبوعي', 'يُقام درس في السيرة النبوية كل يوم اثنين بعد صلاة المغرب في المصلى الرئيسي. الدعوة عامة للجميع.', 'published', $now->copy()->subDay(), null],
            ['noor', 'تسجيل حلقات تحفيظ القرآن', 'فُتح باب التسجيل في حلقات تحفيظ القرآن الكريم للفصل القادم للبنين والبنات من سن السابعة. يُرجى مراجعة إدارة المسجد.', 'published', $now->copy()->subHours(6), $now->copy()->addDays(14)],
            ['noor', 'إفطار صائم', 'يسر المسجد دعوتكم للمشاركة في مشروع إفطار صائم طوال شهر رمضان.', 'published', $now->copy()->addDays(2), $now->copy()->addDays(40)],
            ['noor', 'صيانة دورات المياه', 'انتهت أعمال الصيانة، شكرًا لتعاونكم.', 'published', $now->copy()->subDays(20), $now->copy()->subDays(10)],
            ['noor', 'مسودة: برنامج الاعتكاف', 'تفاصيل برنامج الاعتكاف في العشر الأواخر ستُعلن لاحقًا.', 'draft', null, null],
            ['rahma', 'برنامج الختمة الجماعية', 'انطلق برنامج الختمة الجماعية: حصتان يوميًا بنطاقات آيات محددة، الأولى بعد الفجر والثانية بعد العشاء. تابعوا جدول اليوم في التطبيق.', 'published', $now->copy()->subDays(4), $now->copy()->addDays(11)],
            ['rahma', 'مسابقة الأسرة الرمضانية', 'تبدأ مسابقة الأسرة بعد ثلاثة أيام، وفيها جوائز للأسر المشاركة.', 'published', $now->copy()->subHours(2), $now->copy()->addDays(10)],
            ['rahma', 'إعلان قديم مؤرشف', 'تم تغيير موعد الدرس.', 'archived', $now->copy()->subDays(30), null],
            ['taqwa', 'خطبة الجمعة', 'موضوع خطبة الجمعة القادمة: فضل العشر الأواخر من رمضان.', 'published', $now->copy()->subHours(12), $now->copy()->addDays(3)],
            ['taqwa', 'إعلان نتائج المسابقة', 'تُعلن نتائج مسابقة المعلومات العامة قريبًا بعد مراجعة الإجابات.', 'published', $now->copy()->subDay(), $now->copy()->addDays(7)],
            ['huda', 'درس بعد المغرب', 'درس أسبوعي في آداب المسجد كل خميس بعد صلاة المغرب.', 'published', $now->copy()->subDays(5), null],
        ];

        foreach ($items as [$mosque, $title, $body, $status, $publishAt, $expiresAt]) {
            Announcement::query()->create([
                'mosque_id' => $mosques[$mosque]->getKey(),
                'title' => $title,
                'body' => $body,
                'status' => $status,
                'publish_at' => $publishAt,
                'expires_at' => $expiresAt,
                // Demo pushes stay off: no device tokens or FCM project locally.
                'notify_followers' => false,
                'created_by' => $this->users['noor_content']->getKey(),
            ]);
        }
    }
}
