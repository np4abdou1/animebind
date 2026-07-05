<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

final class AnimeController
{
    private const array HEADERS = [
        'Client-Id' => 'android-app2',
        'Client-Secret' => '7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd',
        'Accept' => 'application/json',
    ];

    private const string BASE_URL = 'https://anslayer.com/anime/public';

    private function api(string $path, array $params = []): ?array
    {
        $key = 'api_'.md5($path.json_encode($params));
        return Cache::remember($key, now()->addMinutes(5), function () use ($path, $params) {
            $response = Http::withHeaders(self::HEADERS)
                ->timeout(15)
                ->get(self::BASE_URL.'/'.$path, $params);
            return $response->successful() ? $response->json() : null;
        });
    }

    private function apiPost(string $path, array $formParams): ?array
    {
        $response = Http::withHeaders(self::HEADERS)
            ->timeout(15)
            ->asForm()
            ->post(self::BASE_URL.'/'.$path, $formParams);
        return $response->successful() ? $response->json() : null;
    }

    public function index(): View
    {
        $latestRaw = $this->api('animes/get-published-animes', [
            'json' => json_encode(['list_type' => 'latest_updated_episode_new', '_limit' => 20])
        ]);
        $latestShows = $latestRaw['response']['data'] ?? [];
        $latestEpisodes = [];
        foreach ($latestShows as $s) {
            $ep = new \stdClass();
            $ep->episode_id = $s['latest_episode_id'] ?? $s['anime_id'];
            $ep->episode_name = $s['latest_episode_name'] ?? 'الحلقة الأخيرة';
            $ep->episode_number = 0;
            $ep->anime_id = $s['anime_id'];
            $ep->anime_name = $s['anime_name'];
            $ep->anime_cover_image_url = $s['anime_cover_image_url'] ?? '';
            $latestEpisodes[] = $ep;
        }

        $topRaw = $this->api('animes/get-published-animes', [
            'json' => json_encode(['list_type' => 'top_anime', '_limit' => 10])
        ]);
        $topAnime = [];
        foreach ($topRaw['response']['data'] ?? [] as $s) {
            $a = new \stdClass();
            $a->anime_id = $s['anime_id'];
            $a->anime_name = $s['anime_name'];
            $a->anime_cover_image_url = $s['anime_cover_image_url'] ?? '';
            $a->anime_rating = $s['anime_rating'] ?? '--';
            $topAnime[] = $a;
        }

        $dropdowns = $this->api('animes/get-anime-dropdowns');
        $genres = $this->mapDropdown($dropdowns['response']['anime_genres']['data'] ?? []);
        $years = $this->mapDropdown($dropdowns['response']['anime_release_years']['data'] ?? []);
        $studios = $this->mapDropdown($dropdowns['response']['anime_studio_ids']['data'] ?? []);

        return view('home', compact('latestEpisodes', 'topAnime', 'genres', 'years', 'studios'));
    }

    public function show(int $id): View
    {
        $raw = $this->api('anime/get-anime-details', [
            'anime_id' => $id, 'fetch_episodes' => 'Yes', 'more_info' => 'Yes'
        ]);
        $data = $raw['response'] ?? null;
        abort_if(!$data, 404, 'Anime not found');

        $anime = new \stdClass();
        $anime->anime_id = $data['anime_id'];
        $anime->anime_name = $data['anime_name'];
        $anime->anime_english_title = $data['anime_english_title'] ?? null;
        $anime->anime_type = $data['anime_type'] ?? '';
        $anime->anime_status = $data['anime_status'] ?? '';
        $anime->anime_release_day = $data['anime_release_day'] ?? '';
        $anime->anime_release_year = $data['anime_release_year'] ?? '';
        $anime->anime_season = $data['anime_season'] ?? '';
        $anime->anime_age_rating = $data['anime_age_rating'] ?? '';
        $anime->anime_rating = $data['anime_rating'] ?? '--';
        $anime->anime_rating_user_count = $data['anime_rating_user_count'] ?? '';
        $anime->anime_description = $data['anime_description'] ?? '';
        $anime->anime_cover_image_url = $data['anime_cover_image_url'] ?? '';
        $anime->anime_banner_image_url = $data['more_info_result']['anime_trailer_url'] ?? null;

        $episodes = [];
        foreach ($data['episodes']['data'] ?? [] as $ep) {
            $e = new \stdClass();
            $e->episode_id = $ep['episode_id'];
            $e->anime_id = $id;
            $e->episode_name = $ep['episode_name'];
            $e->episode_number = $ep['episode_number'];
            $e->allow_comment = $ep['allow_comment'] ?? 'No';
            $e->skip_from = $ep['skip_from'] ?? null;
            $e->skip_to = $ep['skip_to'] ?? null;
            $episodes[] = $e;
        }

        // Fetch characters
        $characters = [];
        $charRaw = $this->api('animes/get-anime-characters', [
            'json' => json_encode(['anime_id' => $id, 'type' => 'all'])
        ]);
        if ($charRaw) {
            foreach (['main', 'supporting'] as $group) {
                foreach ($charRaw[$group] ?? [] as $c) {
                    $ch = new \stdClass();
                    $ch->char_name = $c['character_name'] ?? '';
                    $ch->char_image = $c['character_image_url'] ?? '';
                    $ch->actor_name = null;
                    $ch->actor_image = null;
                    $ch->role = $c['character_role'] ?? $group;
                    $characters[] = $ch;
                }
            }
            // Staff as actors
            foreach ($charRaw['staff'] ?? [] as $s) {
                $ch = new \stdClass();
                $ch->char_name = $s['staff_name'] ?? '';
                $ch->char_image = $s['staff_image_url'] ?? '';
                $ch->actor_name = null;
                $ch->actor_image = null;
                $ch->role = $s['staff_position'] ?? 'Staff';
                $characters[] = $ch;
            }
        }

        // Related animes
        $related = [];
        foreach ($data['related_animes']['data'] ?? [] as $rel) {
            $r = new \stdClass();
            $r->anime_id = $rel['anime_id'];
            $r->anime_name = $rel['anime_name'] ?? '';
            $r->anime_cover_image_url = $rel['anime_cover_image_url'] ?? '';
            $r->relation_type = $rel['relation_type'] ?? null;
            $related[] = $r;
        }

        $recommendations = [];
        foreach ($data['related_recommendations']['data'] ?? [] as $rec) {
            $r = new \stdClass();
            $r->anime_id = $rec['recommended_anime_id'] ?? '';
            $r->anime_name = $rec['recommended_anime_name'] ?? '';
            $r->anime_cover_image_url = $rec['recommended_anime_cover_image_url'] ?? '';
            $r->recommendation_comments = $rec['recommendation_comments'] ?? '';
            $recommendations[] = $r;
        }

        return view('anime', [
            'anime' => $anime,
            'episodes' => collect($episodes),
            'characters' => collect($characters),
            'related' => collect($related),
            'recommendations' => collect($recommendations),
        ]);
    }

    public function episode(int $anime, int $episode): View
    {
        $cacheKey = 'episode_'.$anime.'_'.$episode;
        $data = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($anime, $episode) {
            $raw = $this->apiPost('episodes/get-episodes-new', [
                'json' => json_encode(['anime_id' => $anime, 'episode_ids' => [$episode], 'limit' => 1])
            ]);
            return $raw['response']['data'][0] ?? null;
        });
        abort_if(!$data, 404, 'Episode not found');

        $episode = new \stdClass();
        $episode->episode_id = $data['episode_id'];
        $episode->episode_name = $data['episode_name'];
        $episode->episode_number = $data['episode_number'];
        $episode->allow_comment = $data['allow_comment'] ?? 'No';
        $episode->skip_from = $data['skip_from'] ?? null;
        $episode->skip_to = $data['skip_to'] ?? null;
        $episode->anime_id = $data['seriesId'] ?? 0;

        $anime = new \stdClass();
        $anime->anime_id = $episode->anime_id;
        $anime->anime_name = $data['anime_name'] ?? (string) $episode->anime_id;
        $anime->anime_cover_image_url = '';

        $streams = [];
        foreach ($data['episode_urls'] ?? [] as $srv) {
            $isMuilt = ($srv['episode_server_name'] ?? '') === 'muilt';

            // Expand muilt inline, skip storing the raw muilt entry
            if ($isMuilt) {
                try {
                    $muiltResp = Http::timeout(10)->get($srv['episode_url']);
                    if ($muiltResp->successful()) {
                        $links = $muiltResp->json();
                        if (is_array($links)) {
                            foreach ($links as $link) {
                                $label = $this->resolveLabel($link);
                                $streams[] = (object)[
                                    'server_name' => $label,
                                    'url' => $link,
                                ];
                            }
                        }
                    }
                } catch (\Exception) {}
            } else {
                $streams[] = (object)[
                    'server_name' => $srv['episode_server_name'] ?? 'unknown',
                    'url' => $srv['episode_url'] ?? '',
                ];
            }
        }

        return view('episode', compact('episode', 'anime', 'streams'));
    }

    public function search(Request $request): View
    {
        $filters = ['list_type' => 'filter', '_limit' => 24, '_offset' => 0];

        if ($request->filled('q')) {
            $filters['anime_name'] = $request->query('q');
        }
        if ($request->filled('genre')) {
            $filters['anime_genre_ids'] = $request->query('genre');
        }
        if ($request->filled('year')) {
            $filters['anime_release_years'] = $request->query('year');
        }
        if ($request->filled('studio')) {
            $filters['anime_studio_ids'] = $request->query('studio');
        }

        $raw = $this->api('animes/get-published-animes', ['json' => json_encode($filters)]);
        $shows = $raw['response']['data'] ?? [];

        $animes = [];
        foreach ($shows as $s) {
            $a = new \stdClass();
            $a->anime_id = $s['anime_id'];
            $a->anime_name = $s['anime_name'];
            $a->anime_cover_image_url = $s['anime_cover_image_url'] ?? '';
            $a->anime_type = $s['anime_type'] ?? '';
            $a->anime_rating = $s['anime_rating'] ?? '--';
            $animes[] = $a;
        }

        return view('search', ['animes' => $this->wrapPaginated($animes)]);
    }

    public function rankings(Request $request): View
    {
        $type = $request->query('type', 'top_anime');
        $raw = $this->api('animes/get-published-animes', [
            'json' => json_encode(['list_type' => $type, '_limit' => 30])
        ]);
        $shows = $raw['response']['data'] ?? [];

        $animes = [];
        $pos = 1;
        foreach ($shows as $s) {
            $a = new \stdClass();
            $a->anime_id = $s['anime_id'];
            $a->anime_name = $s['anime_name'];
            $a->anime_cover_image_url = $s['anime_cover_image_url'] ?? '';
            $a->anime_type = $s['anime_type'] ?? '';
            $a->anime_season = $s['anime_season'] ?? '';
            $a->anime_release_year = $s['anime_release_year'] ?? '';
            $a->anime_rating = $s['anime_rating'] ?? '--';
            $a->rank_position = $pos++;
            $animes[] = $a;
        }

        return view('rankings', ['animes' => $this->wrapPaginated($animes), 'type' => $type]);
    }

    public function seasons(Request $request): View
    {
        $season = $request->query('season', 'Summer');
        $year = $request->query('year', '2026');

        $raw = $this->api('animes/get-published-animes', [
            'json' => json_encode([
                'list_type' => 'filter',
                'anime_season' => $season,
                'anime_release_years' => $year,
                '_limit' => 30,
                '_order_by' => 'anime_rating_desc'
            ])
        ]);
        $shows = $raw['response']['data'] ?? [];

        $animes = [];
        foreach ($shows as $s) {
            $a = new \stdClass();
            $a->anime_id = $s['anime_id'];
            $a->anime_name = $s['anime_name'];
            $a->anime_cover_image_url = $s['anime_cover_image_url'] ?? '';
            $a->anime_type = $s['anime_type'] ?? '';
            $a->anime_rating = $s['anime_rating'] ?? '--';
            $animes[] = $a;
        }

        $seasons = ['Winter', 'Spring', 'Summer', 'Fall'];
        $dropdowns = $this->api('animes/get-anime-dropdowns');
        $years_raw = $dropdowns['response']['anime_release_years']['data'] ?? [];
        $years = $this->mapDropdown($years_raw);

        return view('seasons', ['animes' => $this->wrapPaginated($animes), 'season' => $season, 'year' => $year, 'seasons' => $seasons, 'years' => $years]);
    }

    public function news(): View
    {
        $raw = $this->api('news/get-published-news', ['json' => json_encode(['_limit' => 15])]);
        $items = $raw['response']['data'] ?? [];

        $news = [];
        foreach ($items as $n) {
            $item = new \stdClass();
            $item->title = $n['news_title'] ?? '';
            $item->image_url = $n['news_image_url'] ?? '';
            $item->published_at = $n['published_at'] ?? '';
            $item->body = $n['news_content'] ?? '';
            $news[] = $item;
        }

        return view('news', ['news' => $this->wrapPaginated($news, 15)]);
    }

    public function recommendations(): View
    {
        $raw = $this->api('recommendations/get-published-recommendations', [
            'json' => json_encode(['list_type' => 'all', '_limit' => 15])
        ]);
        $items = $raw['response']['data'] ?? [];

        $recommendations = [];
        foreach ($items as $r) {
            $rec = new \stdClass();
            $rec->anime_id = $r['anime_id'] ?? 0;
            $rec->recommended_anime_id = $r['recommended_anime_id'] ?? 0;
            $rec->anime_name_1 = $r['anime_name'] ?? '';
            $rec->anime_cover_1 = $r['anime_cover_image_url'] ?? '';
            $rec->anime_name_2 = $r['recommended_anime_name'] ?? '';
            $rec->anime_cover_2 = $r['recommended_anime_cover_image_url'] ?? '';
            $rec->comments = $r['recommendation_comments'] ?? '';
            $rec->likes_count = $r['likes_count'] ?? 0;
            $recommendations[] = $rec;
        }

        return view('recommendations', ['recommendations' => $this->wrapPaginated($recommendations, 15)]);
    }

    public function resolveStream(Request $request): JsonResponse
    {
        $url = $request->query('url');
        if (!$url) return response()->json(['error' => 'URL required'], 400);

        $parsed = parse_url($url);
        if (!isset($parsed['query'])) return response()->json(['error' => 'Invalid URL'], 400);
        parse_str($parsed['query'], $q);
        $f = $q['f'] ?? null;
        $e = $q['e'] ?? null;
        if (!$f || !$e) return response()->json(['error' => 'Missing f/e'], 400);

        try {
            $seed = trim(Http::timeout(10)->get(self::BASE_URL.'/google.php')->body());
            $certSha1 = '44D8B79265DDBB9C887320F64521A76D72F6D7D4';
            $rawJson = json_encode(['uhy' => 'com.anslayer', 'dma' => 47, 'mvd' => '1.5.10', 'vko' => $certSha1], JSON_UNESCAPED_SLASHES);
            $aesKey = substr(substr($seed, 0, 10).substr($certSha1, 0, 22), 0, 16);
            $inf = json_encode(['a' => base64_encode(openssl_encrypt($rawJson, 'aes-128-ecb', $aesKey, OPENSSL_RAW_DATA)), 'b' => $seed]);

            $resp = Http::asForm()->timeout(15)->post(self::BASE_URL.'/v-qs.php', ['f' => $f, 'e' => $e, 'inf' => $inf]);
            if ($resp->failed()) return response()->json(['error' => 'v-qs.php failed'], 502);

            $raw = base64_decode($resp->body());
            if (strlen($raw) < 66) return response()->json(['error' => 'Invalid payload'], 500);

            $password = 'android-app9>E>VBa=X%;[5BX~=Q~K';
            $encKey = hash_pbkdf2('sha1', $password, substr($raw, 2, 8), 10000, 32, true);
            $hmacKey = hash_pbkdf2('sha1', $password, substr($raw, 10, 8), 10000, 32, true);
            $iv = substr($raw, 18, 16);
            $ciphertext = substr($raw, 34, -32);
            $hmacSig = substr($raw, -32);

            if (!hash_equals(hash_hmac('sha256', substr($raw, 0, -32), $hmacKey, true), $hmacSig)) {
                return response()->json(['error' => 'HMAC mismatch'], 400);
            }

            $decrypted = openssl_decrypt($ciphertext, 'aes-256-cbc', $encKey, OPENSSL_RAW_DATA, $iv);
            return response()->json($decrypted ? json_decode($decrypted, true) : ['error' => 'Decrypt failed']);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function mapDropdown(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            $obj = new \stdClass();
            $obj->id = $item['value'] ?? 0;
            $obj->name = $item['option'] ?? '';
            $result[] = $obj;
        }
        return $result;
    }

    private function wrapPaginated(array $items, int $perPage = 30): LengthAwarePaginator
    {
        $page = (int) request()->query('page', 1);
        return new LengthAwarePaginator(
            $items,
            count($items),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    private function resolveLabel(string $url): string
    {
        if (str_contains($url, 'mediafire.com')) {
            $u = strtolower($url);
            if (str_contains($u, 'uhd') || str_contains($u, '1080p')) return 'MF - 1080p';
            if (str_contains($u, '720p') || str_contains($u, '_h.mp4')) return 'MF - 720p';
            if (str_contains($u, '480p') || str_contains($u, '_s.mp4')) return 'MF - 480p';
            return 'MF';
        }
        if (str_contains($url, 'streamtape')) return 'ST';
        if (str_contains($url, 'vinovo')) return 'VNO';
        if (str_contains($url, 'goodstream')) return 'GDS';
        if (str_contains($url, 'ok.ru')) return 'OK.ru';
        if (str_contains($url, 'filemoon')) return 'Filemoon';
        if (str_contains($url, 'pixeldrain')) return 'PixelDrain';
        if (str_contains($url, 'voe')) return 'VOE';
        if (str_contains($url, 'mixdrop')) return 'Mixdrop';
        if (str_contains($url, 'fembed')) return 'Fembed';
        if (str_contains($url, 'vidmoly')) return 'VidMoly';
        if (str_contains($url, 'lulustream')) return 'LuluStream';
        if (str_contains($url, 'doodstream')) return 'Doodstream';
        return 'External';
    }
}
