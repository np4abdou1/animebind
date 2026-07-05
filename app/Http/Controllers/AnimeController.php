<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\JsonResponse;

final class AnimeController
{
    private const HEADERS = [
        "Client-Id" => "android-app2",
        "Client-Secret" => "7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd",
        "Accept" => "application/json"
    ];
    private const BASE_URL = "https://anslayer.com/anime/public";

    public function index(Request $request)
    {
        // Fetch latest episodes (order by episode_id desc)
        $latestEpisodes = DB::table('episodes')
            ->join('animes', 'episodes.anime_id', '=', 'animes.anime_id')
            ->select('episodes.*', 'animes.anime_name', 'animes.anime_cover_image_url')
            ->orderBy('episodes.episode_id', 'desc')
            ->limit(20)
            ->get();

        // Fetch top rated AnimeSlayer
        $topAnime = DB::table('anime_lists')
            ->join('animes', 'anime_lists.anime_id', '=', 'animes.anime_id')
            ->where('anime_lists.list_type', '=', 'top_anime')
            ->select('animes.*')
            ->orderBy('anime_lists.rank_position', 'asc')
            ->limit(10)
            ->get();

        // Fetch genres for filter dropdown
        $genres = DB::table('genres')->get();
        $years = DB::table('years')->orderBy('name', 'desc')->get();
        $studios = DB::table('studios')->get();

        return view('home', compact('latestEpisodes', 'topAnime', 'genres', 'years', 'studios'));
    }

    public function show(int $id)
    {
        $anime = DB::table('animes')->where('anime_id', $id)->first();
        if (!$anime) {
            abort(404, 'Anime not found');
        }

        $episodes = DB::table('episodes')
            ->where('anime_id', $id)
            ->orderBy('episode_number', 'asc')
            ->get();

        $characters = DB::table('anime_characters_actors')
            ->join('characters', 'anime_characters_actors.character_id', '=', 'characters.character_id')
            ->leftJoin('actors', 'anime_characters_actors.actor_id', '=', 'actors.actor_id')
            ->where('anime_characters_actors.anime_id', $id)
            ->where('anime_characters_actors.character_id', '!=', 0)
            ->select('characters.name as char_name', 'characters.image_url as char_image', 'actors.name as actor_name', 'actors.image_url as actor_image', 'anime_characters_actors.role')
            ->get();

        $related = DB::table('related_animes')
            ->join('animes', 'related_animes.related_anime_id', '=', 'animes.anime_id')
            ->where('related_animes.anime_id', $id)
            ->select('animes.*', 'related_animes.relation_type')
            ->get();

        $recommendations = DB::table('related_recommendations')
            ->join('recommendations', 'related_recommendations.recommendation_id', '=', 'recommendations.id')
            ->join('animes', 'recommendations.recommended_anime_id', '=', 'animes.anime_id')
            ->where('related_recommendations.anime_id', $id)
            ->select('animes.anime_id', 'animes.anime_name', 'animes.anime_cover_image_url', 'recommendations.comments as recommendation_comments')
            ->get();

        return view('anime', compact('anime', 'episodes', 'characters', 'related', 'recommendations'));
    }

    public function episode(int $id)
    {
        $episode = DB::table('episodes')->where('episode_id', $id)->first();
        if (!$episode) {
            abort(404, 'Episode not found');
        }

        $anime = DB::table('animes')->where('anime_id', $episode->anime_id)->first();
        $streams = DB::table('streams')->where('episode_id', $id)->get();
        
        $expandedStreams = [];
        foreach ($streams as $stream) {
            if ($stream->server_name === 'muilt') {
                // Fetch muilt JSON and expand into multiple servers
                try {
                    $response = Http::timeout(10)->get($stream->url);
                    if ($response->successful()) {
                        $links = $response->json();
                        if (is_array($links)) {
                            foreach ($links as $link) {
                                $label = 'سيرفر';
                                if (str_contains($link, 'mediafire.com')) {
                                    if (str_contains($link, 'uhd') || str_contains($link, '1080')) {
                                        $label = 'MF - 1080p';
                                    } elseif (str_contains($link, 'h.mp4') || str_contains($link, '720')) {
                                        $label = 'MF - 720p';
                                    } else {
                                        $label = 'MF';
                                    }
                                } elseif (str_contains($link, 'streamtape')) {
                                    $label = 'ST';
                                } elseif (str_contains($link, 'ok.ru')) {
                                    $label = 'OK.ru';
                                } elseif (str_contains($link, 'goodstream')) {
                                    $label = 'GDS';
                                } elseif (str_contains($link, 'vinovo')) {
                                    $label = 'VNO';
                                } elseif (str_contains($link, 'voe')) {
                                    $label = 'VOE';
                                } elseif (str_contains($link, 'pixeldrain')) {
                                    $label = 'PixelDrain';
                                } elseif (str_contains($link, 'lulustream')) {
                                    $label = 'Lulu';
                                } elseif (str_contains($link, 'streamwish')) {
                                    $label = 'StreamWish';
                                } elseif (str_contains($link, 'vidmoly')) {
                                    $label = 'VidMoly';
                                } elseif (str_contains($link, 'vidoza')) {
                                    $label = 'Vidoza';
                                }
                                $expandedStreams[] = (object)['server_name' => $label, 'url' => $link];
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Fallback: keep the original muilt entry
                    $expandedStreams[] = $stream;
                }
            } else {
                $expandedStreams[] = $stream;
            }
        }
        $streams = $expandedStreams;

        return view('episode', compact('episode', 'anime', 'streams'));
    }

    public function search(Request $request)
    {
        $query = DB::table('animes');

        if ($request->filled('q')) {
            $query->where('anime_name', 'like', '%' . $request->q . '%')
                  ->orWhere('anime_english_title', 'like', '%' . $request->q . '%');
        }

        if ($request->filled('genre')) {
            $query->whereIn('anime_id', function ($q) use ($request) {
                $q->select('anime_id')->from('anime_genres_map')->where('genre_id', $request->genre);
            });
        }

        if ($request->filled('year')) {
            $query->where('anime_release_year', $request->year);
        }

        if ($request->filled('studio')) {
            $query->whereIn('anime_id', function ($q) use ($request) {
                $q->select('anime_id')->from('anime_studios_map')->where('studio_id', $request->studio);
            });
        }

        $animes = $query->paginate(24);

        return view('search', compact('animes'));
    }

    public function rankings(Request $request)
    {
        $type = $request->input('type', 'top_anime');
        
        $animes = DB::table('anime_lists')
            ->join('animes', 'anime_lists.anime_id', '=', 'animes.anime_id')
            ->where('anime_lists.list_type', '=', $type)
            ->select('animes.*', 'anime_lists.rank_position')
            ->orderBy('anime_lists.rank_position', 'asc')
            ->paginate(30);

        return view('rankings', compact('animes', 'type'));
    }

    public function seasons(Request $request)
    {
        $season = $request->input('season', 'Summer');
        $year = $request->input('year', '2024');

        $animes = DB::table('animes')
            ->where('anime_season', '=', $season)
            ->where('anime_release_year', '=', $year)
            ->orderBy('anime_rating', 'desc')
            ->paginate(30);

        $seasons = ['Winter', 'Spring', 'Summer', 'Fall'];
        $years = DB::table('years')->orderBy('name', 'desc')->get();

        return view('seasons', compact('animes', 'season', 'year', 'seasons', 'years'));
    }

    public function news()
    {
        $news = DB::table('news')->orderBy('news_id', 'desc')->paginate(15);
        return view('news', compact('news'));
    }

    public function recommendations()
    {
        $recommendations = DB::table('recommendations')
            ->join('animes as a1', 'recommendations.anime_id', '=', 'a1.anime_id')
            ->join('animes as a2', 'recommendations.recommended_anime_id', '=', 'a2.anime_id')
            ->select('recommendations.*', 'a1.anime_name as anime_name_1', 'a1.anime_cover_image_url as anime_cover_1', 'a2.anime_name as anime_name_2', 'a2.anime_cover_image_url as anime_cover_2')
            ->orderBy('recommendations.id', 'desc')
            ->paginate(15);

        return view('recommendations', compact('recommendations'));
    }

    public function resolveStream(Request $request): JsonResponse
    {
        $url = $request->input('url');
        if (!$url) {
            return response()->json(['error' => 'URL parameter required'], 400);
        }

        // Parse query params from the URL (f and e)
        $parsedUrl = parse_url($url);
        if (!isset($parsedUrl['query'])) {
            return response()->json(['error' => 'Invalid stream URL'], 400);
        }
        parse_str($parsedUrl['query'], $queryParams);
        $f = $queryParams['f'] ?? null;
        $e = $queryParams['e'] ?? null;

        if (!$f || !$e) {
            return response()->json(['error' => 'Missing f or e params'], 400);
        }

        try {
            // 1. Fetch seed
            $seedResponse = Http::get("https://anslayer.com/anime/public/google.php");
            if ($seedResponse->failed()) {
                return response()->json(['error' => 'Failed to fetch seed from google.php'], 502);
            }
            $seed = trim($seedResponse->body());

            // 2. Generate inf payload
            $certSha1 = "44D8B79265DDBB9C887320F64521A76D72F6D7D4";
            $rawJson = json_encode([
                "uhy" => "com.anslayer",
                "dma" => 47,
                "mvd" => "1.5.10",
                "vko" => $certSha1
            ], JSON_UNESCAPED_SLASHES);

            // AES-128 key derivation
            $derivedKeyStr = substr($seed, 0, 10) . substr($certSha1, 0, 22);
            $aesKey = substr($derivedKeyStr, 0, 16);

            // Encrypt using AES-128-ECB
            $ciphertext = openssl_encrypt($rawJson, 'aes-128-ecb', $aesKey, OPENSSL_RAW_DATA);
            $base64Ciphertext = base64_encode($ciphertext);

            $inf = json_encode([
                "a" => $base64Ciphertext,
                "b" => $seed
            ]);

            // 3. POST to v-qs.php
            $postResponse = Http::asForm()->post("https://anslayer.com/anime/public/v-qs.php", [
                "f" => $f,
                "e" => $e,
                "inf" => $inf
            ]);

            if ($postResponse->failed()) {
                return response()->json(['error' => 'Failed to post to v-qs.php'], 502);
            }

            // 4. Decrypt the RNCryptor v3 payload
            $encryptedBase64 = $postResponse->body();
            $encryptedBytes = base64_decode($encryptedBase64);

            if (strlen($encryptedBytes) < 66) {
                return response()->json(['error' => 'Invalid ciphertext length'], 500);
            }

            // Parse RNCryptor fields
            $version = ord($encryptedBytes[0]);
            $options = ord($encryptedBytes[1]);
            $encSalt = substr($encryptedBytes, 2, 8);
            $hmacSalt = substr($encryptedBytes, 10, 8);
            $iv = substr($encryptedBytes, 18, 16);
            $ciphertext = substr($encryptedBytes, 34, -32);
            $hmacSignature = substr($encryptedBytes, -32);

            $password = "android-app9>E>VBa=X%;[5BX~=Q~K";

            // Derivations using PBKDF2-HMAC-SHA1
            $encKey = hash_pbkdf2('sha1', $password, $encSalt, 10000, 32, true);
            $hmacKey = hash_pbkdf2('sha1', $password, $hmacSalt, 10000, 32, true);

            // Verify HMAC
            $expectedHmac = hash_hmac('sha256', substr($encryptedBytes, 0, -32), $hmacKey, true);
            if (!hash_equals($expectedHmac, $hmacSignature)) {
                return response()->json(['error' => 'HMAC verification failed'], 400);
            }

            // Decrypt AES-256-CBC
            $decrypted = openssl_decrypt($ciphertext, 'aes-256-cbc', $encKey, OPENSSL_RAW_DATA, $iv);
            if ($decrypted === false) {
                return response()->json(['error' => 'AES decryption failed'], 500);
            }

            $links = json_decode($decrypted, true);
            return response()->json($links);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
