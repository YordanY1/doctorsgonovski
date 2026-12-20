<?php

namespace Tests\Feature;

use App\Console\Commands\SyncFacebookPosts;
use App\Mail\FacebookSyncFailedMail;
use App\Models\Post;
use App\Support\FacebookPostTitle;
use Database\Factories\PostFactory;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\Concerns\InteractsWithAdminPanel;
use Tests\TestCase;

class SyncFacebookPostsTest extends TestCase
{
    use InteractsWithAdminPanel;
    use RefreshDatabase;

    private const PAGE_ID = '111222333';

    private const PHOTO_ID = '999888777';

    private const TOKEN = 'secret-page-token';

    private const FILLER = 'Редовните профилактични прегледи помагат проблемите да бъдат открити навреме, '
        .'когато лечението е най-лесно и най-ефективно. Запишете своя час в кабинета в Пловдив. '
        .'Нашият екип ще ви посрещне с внимание и ще отговори на всички ваши въпроси.';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.facebook.graph_version' => 'v25.0',
            'services.facebook.page_id' => self::PAGE_ID,
            'services.facebook.page_token' => self::TOKEN,
            'services.facebook.min_length' => 200,
            'services.facebook.category' => 'Новини',
            'services.facebook.alert_email' => 'alerts@example.com',
        ]);

        Storage::fake('public');
        Mail::fake();
        Http::preventStrayRequests();
    }

    public function test_imports_a_long_post_as_a_published_blog_article(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', "🦴 Болки в коляното след 40: кога е време за ортопед? 🩺\n\n".self::FILLER, [
                'attachments' => ['data' => [
                    ['media_type' => 'photo', 'type' => 'photo', 'target' => ['id' => self::PHOTO_ID]],
                ]],
            ]),
        ]]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('Нови статии: 1')
            ->assertSuccessful();

        $post = Post::query()->sole();

        $this->assertSame('Болки в коляното след 40: кога е време за ортопед?', $post->title);
        $this->assertSame('bolki-v-kolianoto-sled-40-koga-e-vreme-za-ortoped', $post->slug);
        $this->assertSame('Новини', $post->excerpt);
        $this->assertSame(self::PAGE_ID.'_1', $post->facebook_post_id);
        $this->assertSame('https://www.facebook.com/'.self::PAGE_ID.'/posts/1', $post->external_url);
        $this->assertFalse($post->is_draft);
        $this->assertSame('2026-03-14 08:30:00', $post->published_at);
        $this->assertSame('2026-03-14 08:30:00', $post->created_at->toDateTimeString());
        $this->assertStringStartsWith('<p>🦴 Болки в коляното', $post->content);

        $this->assertSame('blogs/facebook-'.self::PAGE_ID.'_1.jpg', $post->image);
        Storage::disk('public')->assertExists($post->image);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://scontent.example/photo-2048.jpg');
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/'.self::PAGE_ID.'/posts')
            && $request['access_token'] === self::TOKEN
            && (int) $request['limit'] === 25);

        $this->get(route('blog'))->assertOk()->assertSee($post->title);
    }

    public function test_short_and_text_less_posts_are_skipped(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', 'Почиваме на 24.12 🎄 Весели празници!'),
            $this->facebookPost('2', '', ['message' => null]),
            $this->facebookPost('3', "Нов апарат за ехокардиография\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('прескочени (кратки или без текст): 2')
            ->assertSuccessful();

        $this->assertSame(['Нов апарат за ехокардиография'], Post::query()->pluck('title')->all());
    }

    public function test_running_the_sync_again_does_not_duplicate_posts(): void
    {
        $this->fakeFacebook([[$this->facebookPost('1', "Нов апарат за ехокардиография\n\n".self::FILLER)]], runs: 2);

        $this->artisan('facebook:sync-posts')->assertSuccessful();
        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('Нови статии: 0, вече са на сайта: 0, вече импортирани: 1')
            ->assertSuccessful();

        $this->assertSame(1, Post::query()->count());
    }

    public function test_a_taken_slug_gets_a_numeric_suffix(): void
    {
        PostFactory::new()->create(['title' => 'Съвсем друго заглавие', 'slug' => 'nov-aparat-za-exokardiografiia']);

        $this->fakeFacebook([[$this->facebookPost('1', "Нов апарат за ехокардиография\n\n".self::FILLER)]]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $this->assertSame(
            'nov-aparat-za-exokardiografiia-2',
            Post::query()->where('facebook_post_id', self::PAGE_ID.'_1')->value('slug'),
        );
    }

    public function test_titles_drop_emojis_and_hashtags_and_stay_short(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', '👉 #здраве Днес ще ви разкажем за профилактиката на сърдечно-съдовите заболявания. '
                .'Тя е изключително важна за всеки човек след четиридесетгодишна възраст и не бива да се пренебрегва.'
                ."\n\n".self::FILLER),
            $this->facebookPost('2', str_repeat('много дълъг ред без препинателни знаци ', 12)."\n\n".self::FILLER),
            $this->facebookPost('3', "✨ Нашият екип посреща нова колега – д-р\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $titles = Post::query()->orderBy('facebook_post_id')->pluck('title')->all();

        $this->assertSame('Днес ще ви разкажем за профилактиката на сърдечно-съдовите заболявания', $titles[0]);
        $this->assertStringEndsWith('…', $titles[1]);
        $this->assertLessThanOrEqual(FacebookPostTitle::MAX_LENGTH, mb_strlen($titles[1]));
        $this->assertSame('Нашият екип посреща нова колега – д-р', $titles[2]);

        foreach ($titles as $title) {
            $this->assertTrue(mb_check_encoding($title, 'UTF-8'), "Broken UTF-8 in title: {$title}");
        }
    }

    public function test_long_titles_end_where_they_read_as_a_whole_instead_of_with_an_ellipsis(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', '🫀 Д-р Гоновска взе участие в EACVI 2026 – конгреса на Европейската асоциация по '
                .'сърдечно-съдова образна диагностика към Европейското дружество по кардиология (ESC).'."\n\n".self::FILLER),
            $this->facebookPost('2', 'Д-р Иванка Кулевска-Гоновска взе участие в научния симпозиум „Въведение в '
                .'електрофизиологията“, организиран от Дружеството на кардиолозите в България и водещи специалисти.'
                ."\n\n".self::FILLER),
            $this->facebookPost('3', 'Зимата наближава! Как студеното време влияе на сърцето, ставите и цялостното ни здраве '
                .'и какво можем да направим, за да се предпазим през студените месеци на годината'."\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $this->assertSame([
            'Д-р Гоновска взе участие в EACVI 2026',
            'Д-р Иванка Кулевска-Гоновска взе участие в научния симпозиум „Въведение в електрофизиологията“',
            'Зимата наближава! Как студеното време влияе на сърцето',
        ], Post::query()->orderBy('facebook_post_id')->pluck('title')->all());
    }

    public function test_titles_cut_with_an_ellipsis_by_earlier_imports_are_shortened_once(): void
    {
        $content = '<p>Д-р Гоновска взе участие в EACVI 2026 – конгреса на Европейската асоциация по '
            .'сърдечно-съдова образна диагностика към Европейското дружество по кардиология (ESC).<br>'
            .'Милано, Италия</p>';
        $cut = PostFactory::new()->create([
            'title' => 'Д-р Гоновска взе участие в EACVI 2026 – конгреса на Европейската асоциация по сърдечно-съдова…',
            'slug' => 'd-r-gonovska-eacvi',
            'content' => $content,
            'facebook_post_id' => self::PAGE_ID.'_1',
        ]);
        $edited = PostFactory::new()->create([
            'title' => 'Заглавие, написано в админа',
            'content' => $content,
            'facebook_post_id' => self::PAGE_ID.'_2',
        ]);
        $handWritten = PostFactory::new()->create(['title' => 'Статия от сайта…', 'content' => $content]);

        (require database_path('migrations/2026_12_20_131135_shorten_cut_facebook_post_titles.php'))->up();

        $this->assertSame('Д-р Гоновска взе участие в EACVI 2026', $cut->fresh()->title);
        $this->assertSame('d-r-gonovska-eacvi', $cut->fresh()->slug);
        $this->assertSame('Заглавие, написано в админа', $edited->fresh()->title);
        $this->assertSame('Статия от сайта…', $handWritten->fresh()->title);
    }

    public function test_post_text_is_escaped_and_links_become_clickable(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', "Важно съобщение\nвтори ред <script>alert(1)</script>\n\n"
                .'Вижте "https://example.com/a?b=1&c=2". '.self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $content = Post::query()->sole()->content;

        $this->assertStringContainsString('<p>Важно съобщение<br>', $content);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $content);
        $this->assertStringNotContainsString('<script>', $content);
        $this->assertStringContainsString(
            '&quot;<a href="https://example.com/a?b=1&amp;c=2" target="_blank" rel="noopener">https://example.com/a?b=1&amp;c=2</a>&quot;.',
            $content,
        );
        $this->assertSame(2, substr_count($content, '<p>'));
    }

    public function test_cover_falls_back_to_full_picture_and_a_broken_image_does_not_block_the_import(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', "Статия със споделен линк\n\n".self::FILLER, [
                'attachments' => ['data' => [['media_type' => 'link', 'type' => 'share', 'unshimmed_url' => 'https://example.com']]],
            ]),
            $this->facebookPost('2', "Статия със счупена снимка\n\n".self::FILLER, [
                'full_picture' => 'https://scontent.example/missing.jpg',
            ]),
        ]], extraStubs: [
            'scontent.example/missing.jpg' => Http::response('', 404),
        ]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $this->assertSame('blogs/facebook-'.self::PAGE_ID.'_1.jpg', Post::query()->where('facebook_post_id', self::PAGE_ID.'_1')->value('image'));
        $this->assertNull(Post::query()->where('facebook_post_id', self::PAGE_ID.'_2')->value('image'));
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://scontent.example/full-picture.jpg');
    }

    public function test_a_reel_is_imported_with_its_video_and_its_cover_as_the_poster(): void
    {
        $this->fakeFacebook([[
            $this->reelPost('1', "Нашата 2026 🧡\n\n".self::FILLER, 'https://video.example/reel.mp4'),
        ]], extraStubs: [
            'video.example/*' => Http::response('fake-mp4-bytes', 200, ['Content-Type' => 'video/mp4']),
        ]);

        $this->artisan('facebook:sync-posts')->expectsOutputToContain('Нови статии: 1')->assertSuccessful();

        $post = Post::query()->sole();

        $this->assertSame('blogs/facebook-'.self::PAGE_ID.'_1.mp4', $post->video);
        $this->assertSame('blogs/facebook-'.self::PAGE_ID.'_1.jpg', $post->image);
        $this->assertSame('fake-mp4-bytes', Storage::disk('public')->get($post->video));
        Storage::disk('public')->assertMissing($post->video.'.part');
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/'.self::PAGE_ID.'/posts')
            && str_contains($request['fields'], 'media{source}'));
    }

    public function test_a_reel_imported_before_videos_were_supported_gets_its_video_once(): void
    {
        $imported = PostFactory::new()->fromFacebook(self::PAGE_ID.'_1')->create([
            'title' => 'Заглавие, редактирано в админа',
            'image' => 'blogs/facebook-'.self::PAGE_ID.'_1.jpg',
        ]);

        $this->fakeFacebook([[
            $this->reelPost('1', "Нашата 2026 🧡\n\n".self::FILLER, 'https://video.example/reel.mp4'),
        ]], runs: 3, extraStubs: [
            'video.example/*' => Http::response('fake-mp4-bytes', 200, ['Content-Type' => 'video/mp4']),
        ]);

        $this->artisan('facebook:sync-posts', ['--dry-run' => true])->assertSuccessful();
        $this->assertNull($imported->refresh()->video);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('Нови статии: 0, вече са на сайта: 0, вече импортирани: 1')
            ->expectsOutputToContain('Добавени видеа към вече импортирани статии: 1.')
            ->assertSuccessful();

        $this->artisan('facebook:sync-posts')
            ->doesntExpectOutputToContain('Добавени видеа')
            ->assertSuccessful();

        $imported->refresh();
        $this->assertSame('blogs/facebook-'.self::PAGE_ID.'_1.mp4', $imported->video);
        $this->assertSame('Заглавие, редактирано в админа', $imported->title);
        Http::assertSentCount(4);
    }

    public function test_shared_and_oversized_videos_are_left_out_without_blocking_the_import(): void
    {
        config(['services.facebook.max_video_mb' => 1]);

        $this->fakeFacebook([[
            $this->reelPost('1', "Видео от YouTube\n\n".self::FILLER, 'https://www.youtube.com/embed/abc'),
            $this->reelPost('2', "Твърде дълго видео\n\n".self::FILLER, 'https://video.example/huge.mp4'),
            $this->reelPost('3', "Видео, което липсва\n\n".self::FILLER, 'https://video.example/gone.mp4'),
        ]], extraStubs: [
            'www.youtube.com/*' => Http::response('<html>player</html>', 200, ['Content-Type' => 'text/html']),
            'video.example/huge.mp4' => Http::response(str_repeat('x', 1024 * 1024 + 1), 200, ['Content-Type' => 'video/mp4']),
            'video.example/gone.mp4' => Http::response('', 404),
        ]);

        $this->artisan('facebook:sync-posts')->expectsOutputToContain('Нови статии: 3')->assertSuccessful();

        $this->assertSame([null, null, null], Post::query()->orderBy('facebook_post_id')->pluck('video')->all());
        $this->assertSame(3, Post::query()->whereNotNull('image')->count());
        $this->assertSame([], array_values(array_filter(
            Storage::disk('public')->allFiles(),
            fn (string $file): bool => ! str_ends_with($file, '.jpg'),
        )));
    }

    public function test_draft_option_keeps_imported_posts_off_the_site_until_published(): void
    {
        $this->fakeFacebook([[$this->facebookPost('1', "Нов апарат за ехокардиография\n\n".self::FILLER)]]);

        $this->artisan('facebook:sync-posts', ['--draft' => true])->assertSuccessful();

        $post = Post::query()->sole();
        $this->assertTrue($post->is_draft);

        $this->get(route('blog'))->assertOk()->assertDontSee($post->title);
        $this->get(route('blog.show', $post->slug))->assertNotFound();

        $this->actingAsPanelAdmin();
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee($post->title);
    }

    public function test_default_run_reads_only_the_latest_posts(): void
    {
        $this->fakeFacebook([
            [$this->facebookPost('2', "По-нов пост за здравето на сърцето\n\n".self::FILLER)],
            [$this->facebookPost('1', "По-стар пост за здравето на ставите\n\n".self::FILLER)],
        ]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $this->assertSame(['По-нов пост за здравето на сърцето'], Post::query()->pluck('title')->all());
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'after=cursor'));
    }

    public function test_all_option_walks_the_whole_page_history(): void
    {
        $this->fakeFacebook([
            [$this->facebookPost('3', "Най-нов пост\n\n".self::FILLER)],
            [$this->facebookPost('2', "По-стар пост\n\n".self::FILLER)],
            [$this->facebookPost('1', "Най-стар пост\n\n".self::FILLER)],
        ]);

        $this->artisan('facebook:sync-posts', ['--all' => true])
            ->expectsOutputToContain('Нови статии: 3')
            ->assertSuccessful();

        $this->assertSame(3, Post::query()->count());
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/posts') && (int) $request['limit'] === 100);
    }

    public function test_posts_that_repeat_an_article_already_on_the_site_are_skipped(): void
    {
        PostFactory::new()->create(['title' => 'Как да предпазим ставите през зимата', 'slug' => 'kak-da-predpazim-stavite']);
        PostFactory::new()->create(['title' => '🚭🫀 Тютюнопушенето – тихият враг на твоето сърце!', 'slug' => 'tiutiunopuseneto']);
        PostFactory::new()->create([
            'title' => 'Д-р Гоновски на курс в Белгия',
            'slug' => 'kurs-v-belgiia',
            'content' => '<p><strong>Д-р Гоновски участва в специализиран обучителен курс BioSkills: Revision Hip в Льовен, Белгия.</strong></p>'
                .'<p>Курсът е посветен на ревизионното ендопротезиране на тазобедрената става и събира водещи ортопеди от цяла Европа. '
                .'Участниците работят върху анатомични препарати под ръководството на опитни лектори и обменят опит за най-сложните случаи.</p>',
        ]);

        $this->fakeFacebook([[
            $this->facebookPost('1', 'Нова статия в нашия блог! Прочетете повече на сайта: '
                .'https://doctorsgonovski.bg/blog/kak-da-predpazim-stavite'."\n\n".self::FILLER),
            $this->facebookPost('2', "🚭🫀 Тютюнопушенето – тихият враг на твоето сърце! ❗\n\n".self::FILLER),
            $this->facebookPost('3', '🎓 Д-р Гоновски участва в специализиран обучителен курс BioSkills: Revision Hip в Льовен, Белгия! '
                .'Курсът е посветен на ревизионното ендопротезиране на тазобедрената става и събира водещи ортопеди от цяла Европа. '
                .'Участниците работят върху анатомични препарати под ръководството на опитни лектори 👏'),
            $this->facebookPost('4', "Нов апарат за ехокардиография\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('вече е на сайта: /blog/kak-da-predpazim-stavite')
            ->expectsOutputToContain('вече е на сайта: /blog/tiutiunopuseneto')
            ->expectsOutputToContain('вече е на сайта: /blog/kurs-v-belgiia')
            ->expectsOutputToContain('Нови статии: 1, вече са на сайта: 3')
            ->assertSuccessful();

        $this->assertSame(['Нов апарат за ехокардиография'], Post::query()->whereNotNull('facebook_post_id')->pluck('title')->all());
    }

    public function test_a_post_citing_the_same_source_as_an_article_is_skipped(): void
    {
        PostFactory::new()->withExternalUrl('https://darik.bg/d-r-gonovski-stavite~535396.html')
            ->create(['title' => 'Д-р Гоновски пред Дарик', 'slug' => 'gonovski-pred-darik']);

        $this->fakeFacebook([[
            $this->facebookPost('1', "„Най-големият враг на ставите вече не е възрастта.“\n\n".self::FILLER
                ."\n\nПрочетете цялото интервю тук:\nhttp://www.darik.bg/d-r-gonovski-stavite~535396.html/"),
        ]]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('вече е на сайта: /blog/gonovski-pred-darik')
            ->assertSuccessful();
    }

    public function test_a_rewritten_copy_of_an_article_is_recognised(): void
    {
        PostFactory::new()->create([
            'title' => 'Д-р Гоновски участва в курс в Белгия',
            'slug' => 'kurs-v-belgiia',
            'content' => '<p>Д-р Гоновски взе участие в престижния обучителен курс BioSkills: Revision Hip, който се проведе в Льовен, Белгия. '
                .'Събитието събра водещи ортопедични хирурзи от цяла Европа, които обмениха знания и опит в областта на ревизионното '
                .'тазобедрено ендопротезиране. По време на курса бяха представени съвременни имплантни системи, използвани при '
                .'комплексни ревизии и случаи с костни дефицити.</p>',
        ]);

        $this->fakeFacebook([[
            $this->facebookPost('1', "🔧 Д-р Гоновски – участник в международния курс по ревизионно ендопротезиране в Льовен!\n\n"
                .'Д-р Гоновски взе участие в специализирания обучителен курс BioSkills: Revision Hip, организиран в Льовен, Белгия. '
                .'Събитието събра водещи ортопедични хирурзи от цяла Европа за обмяна на знания, опит и добри практики при '
                .'ревизионно тазобедрено ендопротезиране. ✅ Работа с модерни имплантни системи при комплексни ревизии и костни дефицити.'),
            $this->facebookPost('2', "Д-р Гоновска взе участие в конгреса по кардиология в Мюнхен\n\n"
                .'Събитието събра водещи кардиолози от цяла Европа, които обмениха опит в областта на сърдечната недостатъчност '
                .'и превенцията. Д-р Гоновска взе участие в дискусии за съвременните методи на лечение.'),
        ]]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('вече е на сайта: /blog/kurs-v-belgiia')
            ->expectsOutputToContain('Нови статии: 1, вече са на сайта: 1')
            ->assertSuccessful();
    }

    public function test_holiday_greetings_are_saved_as_drafts_instead_of_published(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', "Честит Гергьовден! 🐑\n\nНа този светъл празник пожелаваме на всички именници здраве. ".self::FILLER),
            $this->facebookPost('2', "Христос Воскресе!\nЧестит Великден!\n\n".self::FILLER),
            $this->facebookPost('3', "След празниците – грижа за сърцето и холестерола\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('Честит Гергьовден!  (поздрав → чернова)')
            ->expectsOutputToContain('От новите 2 са празнични поздрави и се записват като чернови.')
            ->assertSuccessful();

        $this->assertSame(
            ['Честит Гергьовден!' => true, 'Христос Воскресе!' => true, 'След празниците – грижа за сърцето и холестерола' => false],
            Post::query()->orderBy('facebook_post_id')->pluck('is_draft', 'title')->all(),
        );
    }

    public function test_salutations_are_dropped_and_short_headings_are_completed_in_titles(): void
    {
        $this->fakeFacebook([[
            $this->facebookPost('1', "Здравейте!\n\nИмаме удоволствието да ви представим д-р Кристиян Гоновски\n\n".self::FILLER),
            $this->facebookPost('2', 'Здравейте, приятели и последователи! Днес искаме да ви запознаем с новия апарат за ехография. '.self::FILLER),
            $this->facebookPost('3', "Скъпи приятели, пациенти и колеги,\nРадваме се да ви съобщим, че кабинетът се разширява\n\n".self::FILLER),
            $this->facebookPost('4', "НОВИНИ!\nРадваме се да ви представим обновения ни сайт.\n\n".self::FILLER),
            $this->facebookPost('5', "Новост при нас\nВече разполагаме с анализатор на телесния състав\n\n".self::FILLER),
            $this->facebookPost('6', "Здравейте, днес ще ви разкажем за нещо важно, което често се подценява\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')->assertSuccessful();

        $this->assertSame([
            'Имаме удоволствието да ви представим д-р Кристиян Гоновски',
            'Днес искаме да ви запознаем с новия апарат за ехография',
            'Радваме се да ви съобщим, че кабинетът се разширява',
            'НОВИНИ! Радваме се да ви представим обновения ни сайт',
            'Новост при нас: Вече разполагаме с анализатор на телесния състав',
            'Днес ще ви разкажем за нещо важно, което често се подценява',
        ], Post::query()->orderBy('facebook_post_id')->pluck('title')->all());
    }

    public function test_a_link_to_a_longer_slug_is_not_mistaken_for_an_existing_article(): void
    {
        PostFactory::new()->create(['title' => 'Кратко', 'slug' => 'stavi']);

        $this->fakeFacebook([[
            $this->facebookPost('1', "Нов апарат за ехокардиография\nhttps://doctorsgonovski.bg/blog/stavi-i-sport\n\n".self::FILLER),
        ]]);

        $this->artisan('facebook:sync-posts')->expectsOutputToContain('Нови статии: 1')->assertSuccessful();
    }

    public function test_dry_run_lists_the_posts_without_saving_anything(): void
    {
        $this->fakeFacebook([[$this->facebookPost('1', "Нов апарат за ехокардиография\n\n".self::FILLER)]]);

        $this->artisan('facebook:sync-posts', ['--dry-run' => true])
            ->expectsOutputToContain('+ 14.03.2026  Нов апарат за ехокардиография')
            ->expectsOutputToContain('Пробно пускане, нищо не е записано. Ще бъдат импортирани: 1')
            ->assertSuccessful();

        $this->assertSame(0, Post::query()->count());
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'scontent.example'));
        Storage::disk('public')->assertDirectoryEmpty('/');
    }

    public function test_an_api_error_fails_the_run_and_sends_one_alert_until_the_sync_recovers(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::sequence()
                ->push(['error' => ['message' => 'Error validating access token: Session has expired', 'code' => 190]], 400)
                ->push(['error' => ['message' => 'Error validating access token: Session has expired', 'code' => 190]], 400)
                ->push(['data' => []]),
        ]);

        $this->artisan('facebook:sync-posts')->expectsOutputToContain('грешка 190')->assertFailed();
        $this->artisan('facebook:sync-posts')->assertFailed();

        Mail::assertSent(FacebookSyncFailedMail::class, 1);
        Mail::assertSent(FacebookSyncFailedMail::class, fn (FacebookSyncFailedMail $mail): bool => $mail->hasTo('alerts@example.com')
            && str_contains($mail->reason, 'Session has expired'));

        $this->artisan('facebook:sync-posts')->assertSuccessful();
        $this->assertFalse(Cache::has(SyncFacebookPosts::ALERT_CACHE_KEY));
    }

    public function test_the_token_never_leaks_into_the_alert(): void
    {
        Sleep::fake();
        Http::fake(function (): never {
            throw new ConnectionException('cURL error 28: timed out for https://graph.facebook.com/v25.0/'
                .self::PAGE_ID.'/posts?access_token='.self::TOKEN.'&limit=25');
        });

        $this->artisan('facebook:sync-posts')->assertFailed();

        Mail::assertSent(FacebookSyncFailedMail::class, fn (FacebookSyncFailedMail $mail): bool => ! str_contains($mail->reason, self::TOKEN)
            && str_contains($mail->reason, 'access_token=***'));
    }

    public function test_the_alert_rendering_shows_the_reason(): void
    {
        $html = (new FacebookSyncFailedMail('Facebook API върна грешка 190: Session has expired'))->render();

        $this->assertStringContainsString('Session has expired', $html);
        $this->assertStringContainsString('FACEBOOK_PAGE_TOKEN', $html);
    }

    public function test_it_refuses_to_run_without_page_credentials(): void
    {
        config(['services.facebook.page_token' => null]);

        $this->artisan('facebook:sync-posts')
            ->expectsOutputToContain('FACEBOOK_PAGE_TOKEN')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_the_sync_is_scheduled_every_fifteen_minutes_only_when_configured(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'facebook:sync-posts'));

        $this->assertNotNull($event);
        $this->assertSame('*/15 * * * *', $event->expression);
        $this->assertTrue($event->filtersPass($this->app));

        config(['services.facebook.page_token' => '']);
        $this->assertFalse($event->filtersPass($this->app));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function facebookPost(string $id, string $message, array $overrides = []): array
    {
        return array_merge([
            'id' => self::PAGE_ID.'_'.$id,
            'message' => $message,
            'created_time' => '2026-03-14T08:30:00+0000',
            'permalink_url' => 'https://www.facebook.com/'.self::PAGE_ID.'/posts/'.$id,
            'full_picture' => 'https://scontent.example/full-picture.jpg',
        ], $overrides);
    }

    /**
     * A reel as the Graph API returns it: a video attachment whose media.source is the MP4.
     *
     * @return array<string, mixed>
     */
    private function reelPost(string $id, string $message, string $videoUrl): array
    {
        return $this->facebookPost($id, $message, [
            'permalink_url' => 'https://www.facebook.com/reel/'.$id.'/',
            'attachments' => ['data' => [[
                'media_type' => 'video',
                'type' => 'video_inline',
                'target' => ['id' => 'reel-'.$id],
                'media' => ['source' => $videoUrl],
            ]]],
        ]);
    }

    /**
     * Fakes the Graph API. Each entry of $pages is one page of the /posts feed (a list of
     * posts); consecutive pages are linked with paging.next. $runs repeats the feed for
     * commands that run more than once.
     *
     * @param  list<list<array<string, mixed>>>  $pages
     * @param  array<string, mixed>  $extraStubs  matched before the defaults
     */
    private function fakeFacebook(array $pages, int $runs = 1, array $extraStubs = []): void
    {
        $feed = Http::sequence();

        for ($run = 0; $run < $runs; $run++) {
            foreach ($pages as $index => $posts) {
                $payload = ['data' => $posts];

                if ($index < count($pages) - 1) {
                    $payload['paging'] = ['next' => 'https://graph.facebook.com/v25.0/'.self::PAGE_ID.'/posts'
                        .'?access_token='.self::TOKEN.'&limit=100&after=cursor'.($index + 1)];
                }

                $feed->push($payload);
            }
        }

        Http::fake($extraStubs + [
            'graph.facebook.com/v25.0/'.self::PAGE_ID.'/posts*' => $feed,
            'graph.facebook.com/v25.0/'.self::PHOTO_ID.'*' => Http::response(['images' => [
                ['width' => 720, 'height' => 405, 'source' => 'https://scontent.example/photo-720.jpg'],
                ['width' => 2048, 'height' => 1152, 'source' => 'https://scontent.example/photo-2048.jpg'],
            ]]),
            'scontent.example/*' => Http::response('fake-jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
        ]);
    }
}
