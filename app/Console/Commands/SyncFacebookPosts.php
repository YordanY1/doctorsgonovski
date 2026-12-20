<?php

namespace App\Console\Commands;

use App\Mail\FacebookSyncFailedMail;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Mirrors the posts of the clinic's Facebook Page into the blog.
 *
 * The scheduler runs it every 15 minutes (latest posts only). The one-time
 * backfill of the whole history is `facebook:sync-posts --all --draft`.
 * Posts already imported are never overwritten, so edits made in the admin
 * stay; the only exception is a missing video (reels imported before videos
 * were supported), which is downloaded on the next run. Posts that repeat an
 * article already on the site (linked to it, quote its title, or share its
 * text) are skipped as well, and holiday greetings are saved as drafts
 * instead of being published. Reels and other uploaded videos are saved
 * next to the cover and played in the article.
 */
class SyncFacebookPosts extends Command
{
    protected $signature = 'facebook:sync-posts
        {--all : Обхожда цялата история на страницата, не само последните постове}
        {--draft : Записва новите статии като чернови (скрити, докато не се публикуват от админа)}
        {--dry-run : Само показва какво би се импортирало, без да записва нищо}';

    protected $description = 'Импортира постовете от Facebook страницата като статии в блога';

    public const ALERT_CACHE_KEY = 'facebook-sync:alert-sent';

    private const RECENT_LIMIT = 25;

    private const HISTORY_PAGE_SIZE = 100;

    private const TITLE_MAX_LENGTH = 140;

    private const POST_FIELDS = 'id,message,created_time,permalink_url,full_picture,'
        .'attachments{media_type,type,unshimmed_url,target{id},media{source},subattachments{media_type,type,target{id}}}';

    /**
     * Share of the post's word triples that must appear in an existing article for
     * the post to count as already on the site. Measured on the real page (97 posts
     * × 12 articles): posts copied or rewritten into the blog score 0.28–0.98,
     * unrelated posts never more than 0.12.
     */
    private const DUPLICATE_TEXT_THRESHOLD = 0.25;

    /**
     * Greetings open with the wish itself; checking only the opening keeps posts
     * such as the clinic opening ("…водосвет… празник" further down) as articles.
     */
    private const GREETING_WINDOW = 120;

    /**
     * Matched against the normalised opening of a post. "празник" deliberately
     * does not match "празници" ("След празниците – грижа за сърцето" is an article).
     */
    private const GREETING_PATTERN = '/(?:^| )(?:честит|христос воскресе|весела коледа|весели празници|нова година|новата година|празник)/u';

    /**
     * @var array{new: int, on_site: int, existing: int, skipped: int, greetings: int, videos: int}
     */
    private array $stats = ['new' => 0, 'on_site' => 0, 'existing' => 0, 'skipped' => 0, 'greetings' => 0, 'videos' => 0];

    /**
     * Hand-written articles, normalised once per run for duplicate detection.
     *
     * @var Collection<int, array{slug: string, title: string, external_url: string, shingles: array<string, true>}>|null
     */
    private ?Collection $siteArticles = null;

    public function handle(): int
    {
        $this->stats = ['new' => 0, 'on_site' => 0, 'existing' => 0, 'skipped' => 0, 'greetings' => 0, 'videos' => 0];
        $this->siteArticles = null;

        if (blank(config('services.facebook.page_id')) || blank(config('services.facebook.page_token'))) {
            $this->error('Липсват FACEBOOK_PAGE_ID и/или FACEBOOK_PAGE_TOKEN в .env.');

            return self::FAILURE;
        }

        try {
            $this->syncPosts();
        } catch (Throwable $exception) {
            $this->reportFailure($exception);

            return self::FAILURE;
        }

        Cache::forget(self::ALERT_CACHE_KEY);

        $this->info(sprintf(
            '%s %d, вече са на сайта: %d, вече импортирани: %d, прескочени (кратки или без текст): %d.',
            $this->option('dry-run') ? 'Пробно пускане, нищо не е записано. Ще бъдат импортирани:' : 'Нови статии:',
            $this->stats['new'],
            $this->stats['on_site'],
            $this->stats['existing'],
            $this->stats['skipped'],
        ));

        if ($this->stats['greetings'] > 0 && ! $this->option('draft')) {
            $this->info("От новите {$this->stats['greetings']} са празнични поздрави и се записват като чернови.");
        }

        if ($this->stats['videos'] > 0) {
            $this->info("Добавени видеа към вече импортирани статии: {$this->stats['videos']}.");
        }

        return self::SUCCESS;
    }

    private function syncPosts(): void
    {
        $readWholeHistory = (bool) $this->option('all');

        $url = $this->graphUrl(config('services.facebook.page_id').'/posts');
        $query = [
            'fields' => self::POST_FIELDS,
            'limit' => $readWholeHistory ? self::HISTORY_PAGE_SIZE : self::RECENT_LIMIT,
        ];

        do {
            $payload = $this->graphGet($url, $query);

            foreach ($payload['data'] ?? [] as $facebookPost) {
                $this->importPost($facebookPost);
            }

            $url = $readWholeHistory ? ($payload['paging']['next'] ?? null) : null;
            $query = [];
        } while ($url !== null);
    }

    /**
     * @param  array<string, mixed>  $facebookPost
     */
    private function importPost(array $facebookPost): void
    {
        $facebookPostId = (string) ($facebookPost['id'] ?? '');
        $message = trim((string) ($facebookPost['message'] ?? ''));

        $importedPost = $facebookPostId !== '' ? Post::query()->where('facebook_post_id', $facebookPostId)->first() : null;

        if ($importedPost !== null) {
            $this->stats['existing']++;
            $this->attachMissingVideo($importedPost, $facebookPost);

            return;
        }

        $postedAt = Carbon::parse($facebookPost['created_time'] ?? 'now')->timezone(config('app.timezone'));
        $date = $postedAt->format('d.m.Y');

        if ($facebookPostId === '' || mb_strlen($message) < (int) config('services.facebook.min_length')) {
            $this->stats['skipped']++;
            $this->line("  - {$date}  (прескочен) ".Str::limit(Str::squish($message), 70), verbosity: 'v');

            return;
        }

        $isGreeting = $this->isHolidayGreeting($message);
        $title = $this->titleFrom($message, $postedAt, $isGreeting);

        if (($articleSlug = $this->matchingSiteArticle($facebookPost, $message, $title)) !== null) {
            $this->stats['on_site']++;
            $this->line("  = {$date}  {$title}  → вече е на сайта: /blog/{$articleSlug}");

            return;
        }

        $this->stats['new']++;
        $this->stats['greetings'] += (int) $isGreeting;
        $this->line("  + {$date}  {$title}".($isGreeting && ! $this->option('draft') ? '  (поздрав → чернова)' : ''));

        if ($this->option('dry-run')) {
            return;
        }

        Post::query()->create([
            'title' => $title,
            'slug' => $this->uniqueSlug($title),
            'excerpt' => config('services.facebook.category'),
            'content' => $this->contentFrom($message),
            'external_url' => $this->permalinkFor($facebookPost),
            'facebook_post_id' => $facebookPostId,
            'image' => $this->storeImage($facebookPost),
            'video' => $this->storeVideo($facebookPost),
            'published_at' => $postedAt->toDateTimeString(),
            'is_draft' => $this->option('draft') || $isGreeting,
            'created_at' => $postedAt,
        ]);
    }

    /**
     * `external_url` is varchar(191) in production; facebook.com/{post-id}
     * redirects to the post and always fits.
     *
     * @param  array<string, mixed>  $facebookPost
     */
    private function permalinkFor(array $facebookPost): string
    {
        $permalink = (string) ($facebookPost['permalink_url'] ?? '');

        return $permalink !== '' && mb_strlen($permalink) <= 191
            ? $permalink
            : 'https://www.facebook.com/'.$facebookPost['id'];
    }

    private function isHolidayGreeting(string $message): bool
    {
        return preg_match(self::GREETING_PATTERN, mb_substr($this->normalized($message), 0, self::GREETING_WINDOW)) === 1;
    }

    /**
     * Returns the slug of a hand-written article the Facebook post repeats: it
     * links to the article (or to the same source the article cites), the two
     * share a title, or they share a large part of their wording.
     *
     * @param  array<string, mixed>  $facebookPost
     */
    private function matchingSiteArticle(array $facebookPost, string $message, string $postTitle): ?string
    {
        $this->siteArticles ??= Post::query()
            ->whereNull('facebook_post_id')
            ->get(['slug', 'title', 'content', 'external_url'])
            ->map(fn (Post $article): array => [
                'slug' => (string) $article->slug,
                'title' => $this->normalized((string) $article->title),
                'external_url' => $this->comparableUrl((string) $article->external_url),
                'shingles' => $this->shingles($this->normalized(html_entity_decode(strip_tags((string) $article->content)))),
            ]);

        $linkedText = $this->comparableUrl(urldecode(implode(' ', [
            $message,
            $facebookPost['permalink_url'] ?? '',
            ...collect($facebookPost['attachments']['data'] ?? [])->pluck('unshimmed_url')->filter()->all(),
        ])));
        $normalizedMessage = $this->normalized($message);
        $normalizedPostTitle = $this->normalized($postTitle);
        $postShingles = $this->shingles($normalizedMessage);

        foreach ($this->siteArticles as $article) {
            $linksToArticle = preg_match('~/blog/'.preg_quote($article['slug'], '~').'(?![\w-])~', $linkedText) === 1;
            $citesSameSource = mb_strlen($article['external_url']) >= 12 && str_contains($linkedText, $article['external_url']);
            $sharesTitle = (mb_strlen($article['title']) >= 15 && str_contains($normalizedMessage, $article['title']))
                || (mb_strlen($normalizedPostTitle) >= 25 && str_contains($article['title'], $normalizedPostTitle));
            $sharesText = count($postShingles) >= 10
                && count(array_intersect_key($postShingles, $article['shingles'])) / count($postShingles) >= self::DUPLICATE_TEXT_THRESHOLD;

            if ($linksToArticle || $citesSameSource || $sharesTitle || $sharesText) {
                return $article['slug'];
            }
        }

        return null;
    }

    /**
     * Lower-cased, without scheme, "www." and trailing slashes, so the same
     * link written two ways still matches.
     */
    private function comparableUrl(string $text): string
    {
        return (string) preg_replace(['~https?://(www\.)?~i', '~/+(?=\s|$)~'], ['', ''], mb_strtolower(trim($text)));
    }

    private function normalized(string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }

    /**
     * Set of consecutive word triples, used to compare texts that were rewritten.
     *
     * @return array<string, true>
     */
    private function shingles(string $normalizedText): array
    {
        $words = preg_split('/\s+/u', $normalizedText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $shingles = [];

        for ($index = 0; $index + 2 < count($words); $index++) {
            $shingles[$words[$index].' '.$words[$index + 1].' '.$words[$index + 2]] = true;
        }

        return $shingles;
    }

    /**
     * Facebook posts have no title, so the first meaningful line becomes one:
     * emojis, hashtags and salutations ("Здравейте!") are dropped, a too short
     * heading ("НОВИНИ!") is joined with the next line, and long lines are cut
     * at the first sentence end (or at a word boundary).
     */
    private function titleFrom(string $message, Carbon $postedAt, bool $isGreeting = false): string
    {
        $lines = Str::of($message)
            ->explode("\n")
            ->map(fn (string $line): string => $this->withoutSalutation($this->withoutDecorations($line)))
            ->filter(fn (string $line): bool => mb_strlen($line) >= 3)
            ->values();

        if ($lines->isEmpty()) {
            return 'Новина от '.$postedAt->format('d.m.Y');
        }

        $firstLine = $lines[0];

        if (! $isGreeting && mb_strlen($firstLine) < 20 && $lines->has(1)) {
            $firstLine .= (preg_match('/[.!?:]$/u', $firstLine) ? ' ' : ': ').$lines[1];
        }

        if (mb_strlen($firstLine) > self::TITLE_MAX_LENGTH) {
            $firstLine = preg_match('/^(.{30,'.self::TITLE_MAX_LENGTH.'}?[.!?…])(?:\s|$)/u', $firstLine, $sentence)
                ? $sentence[1]
                : Str::limit($firstLine, self::TITLE_MAX_LENGTH - 10, '…', preserveWords: true);
        }

        return (string) preg_replace('/[\s.,:;\-–—]+$/u', '', $firstLine);
    }

    /**
     * "Скъпи приятели, пациенти и колеги," on its own line is dropped; in a longer
     * line only the greeting up to the first "!" ("Здравейте, приятели и
     * последователи! Днес…") or the bare "Здравейте," is removed.
     */
    private function withoutSalutation(string $line): string
    {
        $salutation = '(?:здравейте|здравей|скъпи|драги|уважаеми)';

        if (preg_match('/^'.$salutation.'(?![\p{L}])/iu', $line) !== 1) {
            return $line;
        }

        if (mb_strlen($line) <= 45 && ! str_ends_with($line, '?')) {
            return '';
        }

        $line = (string) preg_replace('/^'.$salutation.'[^!.?]{0,40}!\s*/iu', '', $line, 1, $removed);

        if ($removed === 0) {
            $line = (string) preg_replace('/^'.$salutation.'\s*,\s*/iu', '', $line);
        }

        return Str::ucfirst(trim($line));
    }

    /**
     * Multibyte-safe on purpose: PHP's trim() works on bytes and would cut
     * Cyrillic letters that share a trailing byte with "–" or "•".
     */
    private function withoutDecorations(string $line): string
    {
        $line = preg_replace('/#[\p{L}\p{N}_]+/u', '', $line);
        $line = preg_replace('/[\p{So}\p{Sk}\p{Cs}\p{Co}\x{FE0F}\x{200D}\x{20E3}]/u', '', (string) $line);
        $line = preg_replace('/^[\s\-–—•*|]+|[\s\-–—•*|]+$/u', '', (string) $line);

        return Str::squish((string) $line);
    }

    private function uniqueSlug(string $title): string
    {
        $base = rtrim(Str::limit(Str::slug($title), 90, ''), '-') ?: 'novina';
        $slug = $base;
        $suffix = 2;

        while (Post::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * Plain post text → safe HTML: escaped, blank lines become paragraphs,
     * single line breaks become <br>, and http(s) links become anchors.
     */
    private function contentFrom(string $message): string
    {
        return collect(preg_split('/\n\s*\n/u', str_replace("\r\n", "\n", $message)))
            ->map(fn (string $paragraph): string => trim($paragraph))
            ->filter()
            ->map(fn (string $paragraph): string => '<p>'.nl2br($this->linkify(e($paragraph)), false).'</p>')
            ->implode("\n");
    }

    private function linkify(string $escapedText): string
    {
        return (string) preg_replace_callback('~https?://(?:(?!&quot;|&#039;|&lt;|&gt;)[^\s<])+~u', function (array $match): string {
            $url = rtrim($match[0], '.,!?:;)');
            $trailing = substr($match[0], strlen($url));

            return '<a href="'.$url.'" target="_blank" rel="noopener">'.$url.'</a>'.$trailing;
        }, $escapedText);
    }

    /**
     * Facebook CDN image links expire after a few days, so the cover is
     * downloaded to the public disk. A missing image never blocks the import.
     *
     * @param  array<string, mixed>  $facebookPost
     */
    private function storeImage(array $facebookPost): ?string
    {
        $imageUrl = $this->largestPhotoUrl($facebookPost) ?? ($facebookPost['full_picture'] ?? null);

        if (blank($imageUrl)) {
            return null;
        }

        try {
            $response = Http::timeout(30)->get($imageUrl);
        } catch (Throwable) {
            return null;
        }

        $extension = match (Str::lower(trim(Str::before((string) $response->header('Content-Type'), ';')))) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };

        if (! $response->successful() || $extension === null) {
            return null;
        }

        $path = $this->mediaPath($facebookPost, $extension);

        Storage::disk('public')->put($path, $response->body());

        return $path;
    }

    /**
     * Reels and other videos uploaded to the Page are downloaded as well (their
     * CDN links expire like the images do) and streamed straight to disk. Shared
     * links (YouTube…) and videos over FACEBOOK_MAX_VIDEO_MB are left out: the
     * article then keeps its cover and the link to the original post. A failed
     * download never blocks the import.
     *
     * @param  array<string, mixed>  $facebookPost
     */
    private function storeVideo(array $facebookPost): ?string
    {
        $attachment = $facebookPost['attachments']['data'][0] ?? [];
        $videoUrl = $attachment['media']['source'] ?? null;

        if (($attachment['media_type'] ?? null) !== 'video' || blank($videoUrl)) {
            return null;
        }

        $disk = Storage::disk('public');
        $path = $this->mediaPath($facebookPost, 'mp4');
        $partialPath = $path.'.part';
        $maxBytes = (int) config('services.facebook.max_video_mb') * 1024 * 1024;

        try {
            $disk->makeDirectory(dirname($path));

            $response = Http::timeout(300)
                ->withOptions(['on_headers' => function (ResponseInterface $response) use ($maxBytes): void {
                    if ((int) $response->getHeaderLine('Content-Length') > $maxBytes) {
                        throw new RuntimeException('The video is larger than FACEBOOK_MAX_VIDEO_MB.');
                    }
                }])
                ->sink($disk->path($partialPath))
                ->get($videoUrl);

            $isMp4 = Str::lower(trim(Str::before((string) $response->header('Content-Type'), ';'))) === 'video/mp4';

            if (! $response->successful() || ! $isMp4 || $disk->size($partialPath) === 0 || $disk->size($partialPath) > $maxBytes) {
                return null;
            }

            $disk->delete($path);
            $disk->move($partialPath, $path);

            return $path;
        } catch (Throwable) {
            return null;
        } finally {
            $disk->delete($partialPath);
        }
    }

    /**
     * Imported posts are never overwritten, but one that was imported before
     * videos were supported gets its video on the next run.
     *
     * @param  array<string, mixed>  $facebookPost
     */
    private function attachMissingVideo(Post $importedPost, array $facebookPost): void
    {
        if (filled($importedPost->video) || $this->option('dry-run')) {
            return;
        }

        $video = $this->storeVideo($facebookPost);

        if ($video === null) {
            return;
        }

        $importedPost->update(['video' => $video]);
        $this->stats['videos']++;
        $this->line("  ▶ {$importedPost->title}  (добавено видео)");
    }

    /**
     * @param  array<string, mixed>  $facebookPost
     */
    private function mediaPath(array $facebookPost, string $extension): string
    {
        return 'blogs/facebook-'.preg_replace('/[^0-9A-Za-z_]/', '', (string) $facebookPost['id']).'.'.$extension;
    }

    /**
     * `full_picture` is capped at 720px; for photo and album posts the
     * original upload is looked up to get a sharper cover.
     *
     * @param  array<string, mixed>  $facebookPost
     */
    private function largestPhotoUrl(array $facebookPost): ?string
    {
        $attachment = $facebookPost['attachments']['data'][0] ?? [];
        $photo = $attachment['subattachments']['data'][0] ?? $attachment;
        $photoId = $photo['target']['id'] ?? null;

        if (blank($photoId) || ! in_array('photo', [$photo['media_type'] ?? null, $photo['type'] ?? null], true)) {
            return null;
        }

        try {
            $images = $this->graphGet($this->graphUrl((string) $photoId), ['fields' => 'images'])['images'] ?? [];
        } catch (Throwable) {
            return null;
        }

        return collect($images)->sortByDesc('width')->first()['source'] ?? null;
    }

    private function graphUrl(string $path): string
    {
        return 'https://graph.facebook.com/'.config('services.facebook.graph_version').'/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function graphGet(string $url, array $query = []): array
    {
        if (! str_contains($url, 'access_token=')) {
            $query['access_token'] = config('services.facebook.page_token');
        }

        $response = Http::acceptJson()
            ->timeout(30)
            ->retry(3, 2000, fn (Throwable $exception): bool => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()), throw: false)
            ->get($url, $query);

        if ($response->failed()) {
            throw new RuntimeException(sprintf(
                'Facebook API върна грешка %s: %s',
                $response->json('error.code') ?? $response->status(),
                $response->json('error.message') ?? 'няма описание',
            ));
        }

        return $response->json() ?? [];
    }

    private function reportFailure(Throwable $exception): void
    {
        $reason = (string) preg_replace('/access_token=[^&\s"\']+/', 'access_token=***', $exception->getMessage());

        Log::error('Facebook sync failed: '.$reason);
        $this->error($reason);

        $recipient = config('services.facebook.alert_email');

        if (blank($recipient) || ! Cache::add(self::ALERT_CACHE_KEY, true, now()->addDay())) {
            return;
        }

        try {
            Mail::to($recipient)->send(new FacebookSyncFailedMail($reason));
        } catch (Throwable $mailException) {
            Log::error('Facebook sync alert e-mail could not be sent: '.$mailException->getMessage());
        }
    }
}
