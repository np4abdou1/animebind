# Anime Slayer (Anslayer) v1.5.10 API & Client Reference Handoff

This document is a comprehensive, 100% reference for the decompiled Anime Slayer Android APK (`com.anslayer`, Version `1.5.10`, Version Code `47`, targetSDK `35`) and its backend APIs. It is designed to allow a subsequent AI agent to implement a fully functional, complete web application matching the APK features and integrating with its live APIs.

---

## 1. System Overview & Credentials

All communications are fronted by Cloudflare. The metadata endpoints use a Laravel-based PHP API, while video playback relies on both third-party stream resolvers and an encrypted first-party backup CDN.

### Base URLs
*   **Primary REST API Gateway:** `https://anslayer.com/anime/public/`
*   **Media/Cover Image CDN:** `https://img.anslayer.com/` (or via Cloudflare proxy)
*   **Content CDN (Kunaiu):** `https://uc.kunaiu.com`
*   **Zipline manifest URL:** `https://anslayer.com/zipline/manifest.zipline.json`
*   **Dynamic JS Files:** `https://anslayer.com/anime/public/r/ol6.js` (Base64 encoded configuration links)
*   **Backup Server (CDN) resolver:** `https://anslayer.com/anime/public/v-qs.php`
*   **Backup Server seed:** `https://anslayer.com/anime/public/google.php`

### Hardcoded App Credentials & Secrets
*   **Client-Id:** `android-app2`
*   **Client-Secret:** `7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd`
*   **Google API Key:** `AIzaSyCTHa1VY7QVChsvHrNmBV0CEhX3lkDZ6mA` (Used for Firebase/Google Play integration)
*   **Google App ID:** `1:80420911748:android:7f65105dd42cf8a9`
*   **Firebase Realtime DB:** `https://anslayer-be319.firebaseio.com`
*   **Firebase Storage Bucket:** `anslayer-be319.appspot.com`
*   **Unity Game ID:** `6051234` (Ads config)
*   **RNCryptor Backup Password:** `android-app9>E>VBa=X%;[5BX~=Q~K`
*   **APK Certificate SHA-1:** `44D8B79265DDBB9C887320F64521A76D72F6D7D4`

---

## 2. App Structure & Sections

The application UI is structured around a main navigation drawer (Sidebar) coupled with contextual tabs and sub-pages:

### 2.1 Navigation Drawer (Sidebar) Sections
1.  **Latest Episodes (`nav_latest_episodes` / `BrowseFragment`):** Paginated feed showing the latest uploaded episodes. Fetches from `animes/get-published-animes` using parameter `{"list_type":"latest_updated_episode_new","order":"latest_first"}`.
2.  **Anime List (`nav_anime_list` / `BrowseFragment`):** Browse all anime catalog. Fetches using parameter `{"list_type":"anime_list","order":"latest_first"}`.
3.  **Anime Seasons (`nav_anime_season` / `SeasonsFragment`):** Browse anime by release seasons (Winter, Spring, Summer, Fall) categorized by year.
4.  **Top Characters (`nav_top_characters` / `BrowseAnimeCharacterFragment`):** Grid of most popular/favorited anime characters.
5.  **MAL Ranking (`nav_mal_ranking` / `MyAnimeListRankingFragment`):** Anime charts fetched using MyAnimeList scores.
6.  **AS Ranking (`nav_as_ranking` / `AnimeSlayerRankingFragment`):** Native Anime Slayer user ranking charts (Top Favorites, Top Rating, etc.).
7.  **My List (`nav_my_list`):** User's personal tracking watchlist (Watching, Plan to Watch, Watched, Dropped, On Hold).
8.  **Custom Lists (`nav_custom_list`):** User-curated custom collections of anime (Public/Private).
9.  **My Favourites (`nav_my_favourites`):** Favorite series list.
10. **Fav Characters (`nav_fav_characters`):** User's favorited characters.
11. **My History (`nav_my_history`):** Recently watched episode history.
12. **Recommendations (`nav_recommendations` / `RecommendsFragment`):** Feed of user-submitted anime recommendations.
13. **Schedule (`nav_schedule` / `ScheduleFragment`):** Weekly airing calendar categorized by weekdays (Saturday to Friday).
14. **My Downloads (`nav_my_downloads` / `DownloadsFragment`):** Local offline files download manager.
15. **Settings (`nav_settings` / `SettingsActivity`):** Layout settings (Theme: Light/Dark/System, filter filler episodes, notifications flags, video player preference).

### 2.2 Core Components & Sub-Pages
*   **Anime Details Screen (`com.anslayer.ui.anime`):**
    *   *Info Tab:* Detailed description, rating, age rating, genres, air day, release year, stats (favorites/watching count).
    *   *Episodes Tab:* Grid of available episodes.
    *   *Characters Tab:* Characters list with voice actors.
    *   *Stats Tab:* Graphical rating distribution charts.
*   **Search Screen (`com.anslayer.ui.search`):** Advanced filter panel (Genre chips, Year dropdown, Category type, Studio selection, Status selection, Sorting by rating/release).
*   **Comment Section (`com.anslayer.ui.comment`):** Integrated within Anime & Episode Details. Supports nested replies, likes/dislikes counters, spoiler warning flags (hides comment content until tapped), and report flags.
*   **Server Selector Screen (`com.anslayer.ui.servers`):** Displays when choosing an episode. Shows list of available quality tiers and hosts (GDS, MF, ST, VNO, OK.ru, First-party Backup Server).

---

## 3. Complete API Endpoint Inventory

All endpoints expect static headers injected into every request:
```http
Client-Id: android-app2
Client-Secret: 7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd
Accept: application/json
```
For authenticated routes, inject the authorization header:
```http
Authorization: Bearer <access_token>
```
*Note: In Retrofit signatures, `Continuation<? super Container<T>>` indicates Kotlin coroutine suspend methods. `i0` is the obfuscated symbol for Kotlin's `Unit` representing success with no body.*

### 3.1 `ConfigurationEndpoint`
Handles server checks and feature flag settings.

*   **Get App Configuration:**
    *   **Method/Path:** `GET configs/get-android-config`
    *   **Return Type:** `Container<AppConfig>`
    *   **Auth Required:** No
*   **Check Server Status:**
    *   **Method/Path:** `GET configs/check-server`
    *   **Return Type:** `Container<List<ServerConfig>>`
    *   **Auth Required:** No

### 3.2 `AuthEndpoint`
Handles user session creation and account mapping.

*   **Login (Email/Password):**
    *   **Method/Path:** `POST oauth/login` (FormUrlEncoded)
    *   **Fields:** `username` (string), `password` (string), `device_id` (string)
    *   **Return Type:** `Container<AuthTokenUser>`
    *   **Auth Required:** No
*   **Google Login:**
    *   **Method/Path:** `POST oauth/google-login` (FormUrlEncoded)
    *   **Fields:** `google_access_token` (string), `device_id` (string)
    *   **Return Type:** `Container<AuthTokenUser>`
    *   **Auth Required:** No
*   **Twitter Login:**
    *   **Method/Path:** `POST oauth/twitter-login` (FormUrlEncoded)
    *   **Fields:** `twitter_access_token` (string), `twitter_access_token_secret` (string), `device_id` (string)
    *   **Return Type:** `Container<AuthTokenUser>`
    *   **Auth Required:** No
*   **Token Refresh:**
    *   **Method/Path:** `POST oauth/refresh-token` (FormUrlEncoded)
    *   **Fields:** `refresh_token` (string)
    *   **Return Type:** `Container<WebToken>`
    *   **Auth Required:** Mixed
*   **Forgot Password:**
    *   **Method/Path:** `POST oauth/forgot-password` (FormUrlEncoded)
    *   **Fields:** `email` (string)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** No
*   **Change Password:**
    *   **Method/Path:** `POST oauth/change-password` (FormUrlEncoded)
    *   **Fields:** `current_password` (string), `new_password` (string), `confirm_password` (string)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes
*   **Link Google Account:**
    *   **Method/Path:** `POST oauth/google-link` (FormUrlEncoded)
    *   **Fields:** `google_access_token` (string)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes
*   **Link Twitter Account:**
    *   **Method/Path:** `POST oauth/twitter-link` (FormUrlEncoded)
    *   **Fields:** `twitter_access_token` (string), `twitter_access_token_secret` (string)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes
*   **Restore Facebook Sync:**
    *   **Method/Path:** `POST oauth/restore-fb` (FormUrlEncoded)
    *   **Fields:** `token` (string)
    *   **Return Type:** `Container<List<FacebookUser>>`
    *   **Auth Required:** Yes
*   **Logout:**
    *   **Method/Path:** `POST oauth/logout` (FormUrlEncoded)
    *   **Fields:** `access_token_` (string), `refresh_token_` (string)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes

### 3.3 `SeriesEndpoint`
Fetches catalog items, schedules, actor information, and updates personal tracking statuses.

*   **Get Anime Details:**
    *   **Method/Path:** `GET anime/get-anime-details`
    *   **Queries:** `anime_id` (long), `fetch_episodes` (string: "Yes"|"No"), `more_info` (string: "Yes"|"No")
    *   **Return Type:** `Container<Series>`
    *   **Auth Required:** No
*   **Get Airing Schedule:**
    *   **Method/Path:** `GET animes/get-published-animes`
    *   **Queries:** `json` (URL-encoded JSON payload listing target date boundaries/schedule parameters)
    *   **Return Type:** `Container<Data<Map<String, List<Series>>>>`
    *   **Auth Required:** No
*   **Get Published Anime Catalog:**
    *   **Method/Path:** `GET animes/get-published-animes`
    *   **Queries:** `json` (URL-encoded JSON query like `{"list_type":"anime_list","limit":30,"offset":0}`)
    *   **Return Type:** `Container<Data<List<Series>>>`
    *   **Auth Required:** No
*   **Get Episodes (Legacy fallback):**
    *   **Method/Path:** `GET episodes/get-episodes`
    *   **Queries:** `json` (encoded parameters containing `anime_id`)
    *   **Return Type:** `Container<Data<List<Episode>>>`
    *   **Auth Required:** No
*   **Get Episodes (New):**
    *   **Method/Path:** `POST episodes/get-episodes-new` (FormUrlEncoded)
    *   **Fields:** `inf` (encrypted metadata payload string), `json` (encoded parameters like `{"anime_id":485,"episode_ids":[11150],"limit":1}`)
    *   **Return Type:** `Container<Data<List<Episode>>>`
    *   **Auth Required:** No
*   **Get Advanced Search Filters:**
    *   **Method/Path:** `GET animes/get-anime-dropdowns`
    *   **Return Type:** `Container<FilterOption>`
    *   **Auth Required:** No
*   **Get Anime Performance Stats:**
    *   **Method/Path:** `GET animes/get-anime-stats`
    *   **Queries:** `anime_id` (long)
    *   **Return Type:** `AnimeStats`
    *   **Auth Required:** No
*   **Get Series Rating Distribution Status:**
    *   **Method/Path:** `GET anime/get-anime-status`
    *   **Queries:** `anime_id` (long)
    *   **Return Type:** `Container<SeriesStats>`
    *   **Auth Required:** No
*   **Get Anime Characters and Staff:**
    *   **Method/Path:** `GET animes/get-anime-characters`
    *   **Queries:** `json` (JSON string with `anime_id`)
    *   **Return Type:** `AnimeCharactersStaff`
    *   **Auth Required:** No
*   **Get Character Detailed Biography:**
    *   **Method/Path:** `GET animes/get-characters-details`
    *   **Queries:** `character_id` (int)
    *   **Return Type:** `CharacterDetails`
    *   **Auth Required:** No
*   **Get Voice Actor Detailed Profile:**
    *   **Method/Path:** `GET animes/get-actors-details`
    *   **Queries:** `actor_id` (int)
    *   **Return Type:** `ActorDetails`
    *   **Auth Required:** No
*   **Submit Anime Review Ratings:**
    *   **Method/Path:** `POST anime/save-anime-rating` (FormUrlEncoded)
    *   **Fields:** `anime_id` (string), `anime_rating` (int), `story_rating_by_user` (int), `art_rating_by_user` (int), `characters_rating_by_user` (int), `ost_rating_by_user` (int)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes
*   **Save Episode Rating:**
    *   **Method/Path:** `POST episode/save-episode-rating` (FormUrlEncoded)
    *   **Fields:** `episode_id` (string), `episode_rating` (int)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes
*   **Add Episode to Watch History:**
    *   **Method/Path:** `POST episode/save-episode-to-watched-history` (FormUrlEncoded)
    *   **Fields:** `episode_id` (long)
    *   **Return Type:** `i0` (Unit)
    *   **Auth Required:** Yes
*   **Watchlist Status Mutation Updates:**
    *   **Plan to Watch:** `POST anime/save-anime-to-plan-to-watch` (Fields: `anime_id` string)
    *   **Watching:** `POST anime/save-anime-to-watching` (Fields: `anime_id` string)
    *   **Watched:** `POST anime/save-anime-to-watched` (Fields: `anime_id` string)
    *   **Dropped:** `POST anime/save-anime-to-dropped` (Fields: `anime_id` string)
    *   **On Hold:** `POST anime/save-anime-to-on-hold` (Fields: `anime_id` string)
    *   **Favorites:** `POST anime/save-anime-to-favorites` (Fields: `anime_id` long)
    *   **Return Type:** `i0` or `Container<i0>`
    *   **Auth Required:** Yes
*   **Delete Anime from Tracking Lists (Bulk/Single):**
    *   **From Dropped:** `DELETE anime/delete-anime-from-dropped` (Fields: `anime_ids` comma-separated string)
    *   **From Favorites:** `DELETE anime/delete-anime-from-favorites` (Fields: `anime_ids` comma-separated string)
    *   **From On Hold:** `DELETE anime/delete-anime-from-on-hold` (Fields: `anime_ids` comma-separated string)
    *   **From Plan to Watch:** `DELETE anime/delete-anime-from-plan-to-watch` (Fields: `anime_ids` comma-separated string)
    *   **From Watched:** `DELETE anime/delete-anime-from-watched` (Fields: `anime_ids` comma-separated string)
    *   **From Watching:** `DELETE anime/delete-anime-from-watching` (Fields: `anime_ids` comma-separated string)
    *   **From Watch History:** `DELETE anime/delete-anime-from-watched-history` (Fields: `anime_ids` comma-separated string)
    *   **Delete Episode from History:** `DELETE episode/delete-episode-from-watched-history` (Fields: `episode_ids` comma-separated string)
    *   **Return Type:** `Call<i0>`
    *   **Auth Required:** Yes
*   **Favorite a Character:**
    *   **Method/Path:** `POST animes/favorite-character` (FormUrlEncoded)
    *   **Fields:** `character_id` (int)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Remove Character from Favorites:**
    *   **Method/Path:** `DELETE animes/un-favorite-character` (FormUrlEncoded)
    *   **Fields:** `character_id` (int)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Get User Airing List Favorites:**
    *   **Method/Path:** `GET animes/get-favorite-characters`
    *   **Queries:** `json` (encoded query payload)
    *   **Return Type:** `CharactersMoreDataContainer`
    *   **Auth Required:** Yes

### 3.4 `UserEndpoint`
Manages user accounts, avatars, notifications, and social linkages.

*   **Get Authenticated User Profile Data:**
    *   **Method/Path:** `GET user/get-user`
    *   **Return Type:** `Container<User>`
    *   **Auth Required:** Yes
*   **Get Custom Watchlists of Another User:**
    *   **Method/Path:** `GET animes/get-users-lists`
    *   **Queries:** `user_id` (long)
    *   **Return Type:** `PeopleList`
    *   **Auth Required:** No
*   **Get External Profile Status:**
    *   **Method/Path:** `GET user/get-user-status`
    *   **Queries:** `user_id` (string)
    *   **Return Type:** `Container<User>`
    *   **Auth Required:** No
*   **Sync Cloud Messaging Tokens:**
    *   **Method/Path:** `POST user/sync-fcm-token` (FormUrlEncoded)
    *   **Fields:** `device_id` (string), `fcm_token` (string)
    *   **Return Type:** `Call<i0>`
    *   **Auth Required:** No
*   **Update Notification Settings / Profile flags:**
    *   **Method/Path:** `PUT user/update-user` (FormUrlEncoded)
    *   **Fields:** `email` (string), `user_full_name` (string), `user_favorite_notification` (string "Yes"|"No"), `user_news_notification` (string "Yes"|"No"), `show_mylist_details` (string "Yes"|"No")
    *   **Return Type:** `Call<Container<User>>`
    *   **Auth Required:** Yes
*   **Update Biography/Details & Upload Avatar/Cover:**
    *   **Method/Path:** `POST user/update-profilev2` (Multipart)
    *   **Parts:** `user_full_name` (RequestBody), `user_handle` (RequestBody), `bio` (RequestBody), `location` (RequestBody), `birthdate` (RequestBody), `user_image` (MultipartBody.Part), `user_cover` (MultipartBody.Part)
    *   **Return Type:** `Container<Data<User>>`
    *   **Auth Required:** Yes
*   **Check Username Handle Availability:**
    *   **Method/Path:** `GET user/check-username`
    *   **Queries:** `user_handle` (string)
    *   **Return Type:** `i0` (Success = 200, Taken = 422)
    *   **Auth Required:** No
*   **Get Blocked Users:**
    *   **Method/Path:** `GET users/get-blocked-users`
    *   **Queries:** `json` (paged boundary)
    *   **Return Type:** `Container<Data<List<BlockedUser>>>`
    *   **Auth Required:** Yes
*   **Block User:**
    *   **Method/Path:** `POST users/block-user` (FormUrlEncoded)
    *   **Fields:** `user_id` (long)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Unblock User:**
    *   **Method/Path:** `DELETE users/unblock-user` (FormUrlEncoded)
    *   **Fields:** `user_id` (long)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Get User Notifications Feed:**
    *   **Method/Path:** `GET user/get-user-notifications`
    *   **Queries:** `json` (paging boundaries)
    *   **Return Type:** `Call<Container<Data<List<Notification>>>>`
    *   **Auth Required:** Yes
*   **Delete Specific/All Notifications:**
    *   **Method/Path:** `DELETE user/delete-user-notification` (FormUrlEncoded)
    *   **Fields:** `notification_id` (Long), `all` (string "Yes"|"No")
    *   **Return Type:** `Call<i0>`
    *   **Auth Required:** Yes

### 3.5 `SeriesCommentEndpoint`
Comments engine associated with the anime entries.

*   **Get Series Comments Feed:**
    *   **Method/Path:** `GET anime-comments/get-anime-comments`
    *   **Queries:** `json` (e.g. `{"anime_id":100,"limit":20,"offset":0}`)
    *   **Return Type:** `Call<Container<Data<List<Comment>>>>`
    *   **Auth Required:** No
*   **Get Series Comment Replies:**
    *   **Method/Path:** `GET anime-comments/get-anime-comment-replies`
    *   **Queries:** `json` (e.g. `{"anime_comment_id":1200}`)
    *   **Return Type:** `Call<Container<Data<List<Comment>>>>`
    *   **Auth Required:** No
*   **Create Series Comment:**
    *   **Method/Path:** `POST anime-comments/create-anime-comment` (FormUrlEncoded)
    *   **Fields:** `anime_id` (long), `comment_text` (string), `spoiler` (string "Yes"|"No")
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Create Comment Reply:**
    *   **Method/Path:** `POST anime-comments/create-anime-comment-reply` (FormUrlEncoded)
    *   **Fields:** `anime_comment_id` (long), `reply_text` (string), `spoiler` (string "Yes"|"No"), `recipient_id` (string), `notification_type` (string)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Like Series Comment:**
    *   **Method/Path:** `POST anime-comments/anime-comment-like` (FormUrlEncoded)
    *   **Fields:** `anime_comment_id` (long)
    *   **Return Type:** `Container<Data<Comment>>`
    *   **Auth Required:** Yes
*   **Dislike Series Comment:**
    *   **Method/Path:** `POST anime-comments/anime-comment-dislike` (FormUrlEncoded)
    *   **Fields:** `anime_comment_id` (long)
    *   **Return Type:** `Container<Data<Comment>>`
    *   **Auth Required:** Yes

### 3.6 `EpisodeCommentEndpoint`
Comments engine associated with specific episodes.

*   **Get Episode Comments Feed:**
    *   **Method/Path:** `GET episode-comments/get-episode-comments`
    *   **Queries:** `json` (e.g. `{"episode_id":11150}`)
    *   **Return Type:** `Call<Container<Data<List<Comment>>>>`
    *   **Auth Required:** No
*   **Get Episode Comment Replies:**
    *   **Method/Path:** `GET episode-comments/get-episode-comment-replies`
    *   **Queries:** `json` (e.g. `{"episode_comment_id":4500}`)
    *   **Return Type:** `Call<Container<Data<List<Comment>>>>`
    *   **Auth Required:** No
*   **Create Episode Comment:**
    *   **Method/Path:** `POST episode-comments/create-episode-comment` (FormUrlEncoded)
    *   **Fields:** `episode_id` (long), `comment_text` (string), `spoiler` (string "Yes"|"No")
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Create Comment Reply:**
    *   **Method/Path:** `POST episode-comments/create-episode-comment-reply` (FormUrlEncoded)
    *   **Fields:** `episode_comment_id` (long), `reply_text` (string), `spoiler` (string "Yes"|"No"), `recipient_id` (string), `notification_type` (string)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Like Episode Comment:**
    *   **Method/Path:** `POST episode-comments/episode-comment-like` (FormUrlEncoded)
    *   **Fields:** `episode_comment_id` (long)
    *   **Return Type:** `Container<Data<Comment>>`
    *   **Auth Required:** Yes
*   **Dislike Episode Comment:**
    *   **Method/Path:** `POST episode-comments/episode-comment-dislike` (FormUrlEncoded)
    *   **Fields:** `episode_comment_id` (long)
    *   **Return Type:** `Container<Data<Comment>>`
    *   **Auth Required:** Yes

### 3.7 `RecommendationEndpoint`
Allows users to suggest associated titles.

*   **Create Recommendation:**
    *   **Method/Path:** `POST recommendations/create-recommendation` (FormUrlEncoded)
    *   **Fields:** `anime_id` (long), `recommended_anime_id` (long), `recommendation_comments` (string)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Delete Recommendation:**
    *   **Method/Path:** `DELETE recommendations/delete-user-recommendation` (FormUrlEncoded)
    *   **Fields:** `anime_recommendation_id` (long)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Get Published Recommendations:**
    *   **Method/Path:** `GET recommendations/get-published-recommendations`
    *   **Queries:** `json` (paging bounds)
    *   **Return Type:** `Call<Container<Data<List<Recommendation>>>>`
    *   **Auth Required:** No
*   **Like Recommendation:**
    *   **Method/Path:** `POST recommendations/anime-recommendation-like` (FormUrlEncoded)
    *   **Fields:** `anime_recommendation_id` (long)
    *   **Return Type:** `Call<i0>`
    *   **Auth Required:** Yes

### 3.8 `CustomListEndPoint`
Watchlists configured by users.

*   **Get Custom Lists:**
    *   **Method/Path:** `GET animes/get-custom-lists`
    *   **Queries:** `json`
    *   **Return Type:** `Container<Data<List<CustomList>>>`
    *   **Auth Required:** Yes
*   **Create Custom List:**
    *   **Method/Path:** `POST animes/create-custom-list` (FormUrlEncoded)
    *   **Fields:** `title` (string), `description` (string)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Add Anime to Custom List:**
    *   **Method/Path:** `POST animes/add-to-custom-list` (FormUrlEncoded)
    *   **Fields:** `custom_list_id` (long), `anime_id` (long)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Remove Anime from Custom List:**
    *   **Method/Path:** `DELETE animes/remove-from-custom-list` (FormUrlEncoded)
    *   **Fields:** `custom_list_id` (long), `anime_id` (string)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes
*   **Delete Custom List:**
    *   **Method/Path:** `DELETE animes/remove-custom-list` (FormUrlEncoded)
    *   **Fields:** `custom_list_id` (long)
    *   **Return Type:** `i0`
    *   **Auth Required:** Yes

### 3.9 `NewsEndpoint`
Global news aggregator.

*   **Get News:**
    *   **Method/Path:** `GET news/get-published-news`
    *   **Queries:** `json` (paging config)
    *   **Return Type:** `Call<Container<Data<List<News>>>>`
    *   **Auth Required:** No

---

## 4. Outer Response Envelopes

API responses wrap collections inside specific generic wrapper bodies:

### `Container<T>`
```json
{
  "response": T
}
```

### `Data<T>`
```json
{
  "count": 150,
  "data": T,
  "meta_data": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 30,
    "total": 150
  },
  "notify": {
    "title": "Notification title",
    "message": "Notification details"
  }
}
```

---

## 5. Primary Data Models

### 5.1 Series (Anime Details) Model
Maps details of a specific anime catalog.

```typescript
interface Series {
  anime_id: number;
  anime_name: string;                // Native Arabic title or original title
  anime_english_title?: string;
  anime_type: string;                 // "TV" | "Movie" | "OVA" | "ONA" | "Special" | "Music"
  anime_status: string;               // "Finished Airing" | "Currently Airing" | "Not Yet Aired"
  anime_release_day: string;          // Weekday name ("Saturday", "Sunday", etc. or Empty)
  anime_release_year?: string;
  anime_season?: string;              // "Winter" | "Spring" | "Summer" | "Fall"
  anime_age_rating?: string;          // "G" | "PG-13" | "R+" etc. ("All" maps to "للجميع")
  anime_rating?: string;              // e.g. "8.78"
  anime_rating_user_count?: string;   // e.g. "12450"
  anime_description?: string;
  anime_cover_image_url: string;
  anime_banner_image_url?: string;
  anime_genres?: string;              // Comma-separated list: "Action, Adventure, Fantasy"
  anime_genre_ids?: string;           // Comma-separated genre indices: "1,2,10"
  
  // Authenticated user relationship properties ("Yes" | "No" | null)
  anime_favorite_by_user?: string;
  anime_watched_by_user?: string;
  anime_watching_by_user?: string;
  anime_plan_to_watch_by_user?: string;
  anime_dropped_by_user?: string;
  anime_on_hold_by_user?: string;
  anime_rated_by_user?: string;       // "Yes" | "No"
  anime_rating_by_user?: string;      // User score (e.g. "9")
  
  // Relations/Nested lists
  related_animes?: Data<Series[]>;
  related_recommendations?: Data<Recommendation[]>;
  related_news?: Data<News[]>;
  content_rating?: ContentRating[];
  top_anime_contributors?: Contributor[];
  more_info_result?: MalExtraInfo;    // External scraped details (studios, producers, length)
}
```

#### English-to-Arabic Visual Translation Mappings
The Android app performs translation rendering:
*   **Status (`anime_status`):**
    *   `Currently Airing` $\rightarrow$ `مستمر`
    *   `Finished Airing` $\rightarrow$ `مكتمل`
    *   `Not Yet Aired` $\rightarrow$ `لم يتم بثه بعد`
*   **Type (`anime_type`):**
    *   `TV` $\rightarrow$ `مسلسل` | `Movie` $\rightarrow$ `فلم` | `OVA` $\rightarrow$ `اوفا` | `ONA` $\rightarrow$ `اونا` | `Special` $\rightarrow$ `خاصة` | `Music` $\rightarrow$ `موسيقي`
*   **Release Day (`anime_release_day`):**
    *   `Saturday` $\rightarrow$ `السبت` | `Sunday` $\rightarrow$ `الاحد` | `Monday` $\rightarrow$ `الاثنين` | `Tuesday` $\rightarrow$ `الثلاثاء` | `Wednesday` $\rightarrow$ `الاربعاء` | `Thursday` $\rightarrow$ `الخميس` | `Friday` $\rightarrow$ `الجمعة`

---

### 5.2 Episode Model
```typescript
interface Episode {
  episode_id: number;
  episode_name: string;               // e.g. "الحلقة 1"
  episode_number: number;
  episode_rating?: string;
  episode_rating_by_user?: string;
  episode_rating_user_count?: string;
  episode_watched_history?: string;   // "Yes" | "No" (Indicates watched state)
  episode_urls?: Streamer[];          // Video stream provider entries
  next_episode?: SubEpisode[];        // Next episode info link
  previous_episode?: SubEpisode[];    // Previous episode info link
  skip_from?: number;                 // Intro skip start (seconds)
  skip_to?: number;                   // Intro skip end (seconds)
  allow_comment: string;              // "Yes" | "No"
}

interface Streamer {
  id: number;
  name: string;                       // Provider label (GDS, OK.ru, etc.)
  url: string;                        // Streaming page link (unparsed)
}
```

---

### 5.3 User Model
```typescript
interface User {
  user_id: number;
  username?: string;
  user_full_name: string;
  user_handle: string;
  user_image_url: string;
  user_cover_url: string;
  bio?: string;
  location?: string;
  birthdate?: string;
  user_created_at: string;
  points?: string;
  role?: string;                      // "admin" | "moderator" | "user" etc.
  
  // Watchlist count aggregates
  total_animes_user_favorites?: number;
  total_animes_user_watching?: number;
  total_animes_user_plan_to_watch?: number;
  total_animes_user_watched?: number;
  total_animes_user_dropped?: number;
  total_animes_user_on_hold?: number;
  total_animes_user_episodes_watched?: number;
  
  // Social link state
  facebook_linked: boolean;
  twitter_linked: boolean;
  google_linked: boolean;
}
```

---

### 5.4 Comment Model
```typescript
interface Comment {
  comment_id: number;
  comment_reply_id: number;           // 0 if parent comment
  anime_id: number;
  episode_id: number;                 // 0 if series comment
  user_id: number;
  user_full_name: string;
  user_handle: string;
  user_image_url: string;
  comment_at: string;                 // ISO date timestamp
  comment_text: string;
  spoiler: string;                    // "Yes" | "No"
  likes_count: number;
  dislikes_count: number;
  replies_count: number;
  user_has_liked: string;             // "Yes" | "No"
  user_has_disliked: string;          // "Yes" | "No"
  user_has_flaged: string;            // "Yes" | "No"
  parent_comment?: Comment;
}
```

---

## 6. Client Databases & Local SharedPreferences

The client application operates a single SQLite Room database with simple SharedPreferences records for app settings.

### 6.1 Database Schema (Room)
*   **Database Name:** `an_slayer`
*   **Table:** `BlockedWordEntity`
    *   `id` (`INTEGER` PRIMARY KEY AUTOINCREMENT)
    *   `word` (`TEXT` NOT NULL)
    *   *Purpose:* Local filter to block specific keywords or users in comments.

### 6.2 SharedPreferences Keys (`PreferenceKeys`)
Key value configurations stored locally:
*   `configuration`: Cached `AppConfig` details.
*   `authWebToken`: User authentication credentials containing access and refresh tokens.
*   `authUser`: User profile details serialized as JSON.
*   `pref_theme_mode_key`: UI theme setting (Light / Dark / Auto).
*   `_hide_filler_episode`: Filters filler episodes from listings ("Yes" | "No").
*   `_hide_watched_episode`: Filters watched episodes from lists ("Yes" | "No").
*   `notification_count`: Unread notification badge number.
*   `years` / `genres` / `app_studios` / `app_seasons`: Cached filter configurations.

---

## 7. Video Stream Resolving & Proxying

Metadata episode requests yield server records (`episode_urls`) mapping to third-party players or first-party backup files.

### 7.1 Dynamic Extractor PRESENTERS (Zipline Manifest)
The Android client fetches a compiled Cash App Zipline Kotlin/JS payload from `https://anslayer.com/zipline/manifest.zipline.json`.
Extractors defined inside `stream-server-backend-presenters.zipline` include:
*   `BackupCdn`, `Goodstream`, `Lulustream`, `Mediafire`, `Okru`, `Pixeldrain`, `StreamWish`, `Streamtape`, `Telegram`, `VidMoly`, `Vidoza`, `Vinovo`, `Voe`, `Zxhulu`.

### 7.2 Scraping & Resolution Strategies
For web players, the application should process streaming URLs as follows:
*   **MediaFire:** Scrapes the target page containing raw file download link:
    ```regex
    https:\/\/download\d+\.mediafire\.com\/[^\/]+\/[^\/]+\.mp4
    ```
*   **Streamtape:** Scrapes page HTML containing stream path segments, stitching the final address:
    ```javascript
    // Recreate the token dynamic assignment from document.getElementById('videolink').innerHTML
    ```
*   **Goodstream / Vinovo:** Emits standard iframe web embed tags.
*   **OK.ru:** Queries OK.ru open metadata endpoint:
    `https://ok.ru/dk?cmd=videoPlayerMetadata&mid=<media_id>`

---

### 7.3 First-Party Backup CDN Decryption Flow (`cdn`)

When `episode_urls` lists a record type `cdn`, the resolver initiates a secure call to retrieve first-party MP4 media links:

1.  **Retrieve Target CDN Config parameters:**
    *   Find the configuration values: `f` (anime identifier, e.g. `death_note_2006`) and `e` (episode identifier, e.g. `6|b12`). These are extracted from the original `cdn` URL path:
        `https://anslayer.com/anime/public/vq.php?f=death_note_2006&e=6|b12`
2.  **Fetch Seed String:**
    *   Perform a `GET` request to `https://anslayer.com/anime/public/google.php` to obtain the dynamic key seed (e.g. `84.8.219.65`).
3.  **Construct `inf` Auth Token:**
    *   Format a compact, minified JSON block containing the APK Identity values:
        `{"uhy":"com.anslayer","dma":47,"mvd":"1.5.10","vko":"44D8B79265DDBB9C887320F64521A76D72F6D7D4"}`
    *   **Derive AES-128 Key:**
        Take first 10 characters of the google seed string + first 22 characters of the SHA-1 Certificate.
        Keep only the first 16 bytes of this derivation string.
        *Example (for seed `84.8.219.65`):* `84.8.219.65` $\rightarrow$ `84.8.219.6544D8B79265DDBB` $\rightarrow$ key is `84.8.219.644D8B7`.
    *   **Encrypt Payload:**
        Encrypt the minified JSON block using **AES-128-ECB** with **PKCS#7** padding.
        Base64-encode the resulting ciphertext.
    *   **Format HTTP inf parameter:**
        Form a JSON wrapper:
        `{"a":"<Base64 Ciphertext>","b":"<Google Seed String>"}`
        URL-encode this entire string as the `inf` field value.
4.  **Send Handoff Request:**
    *   Submit a `POST` (application/x-www-form-urlencoded) request to the resolver:
        *URL:* `https://anslayer.com/anime/public/v-qs.php`
        *Body fields:*
        *   `f`: `death_note_2006`
        *   `e`: `6|b12`
        *   `inf`: `<Encrypted JSON wrapper>`
5.  **Decrypt Response Envelope (RNCryptor):**
    *   The request returns a Base64 string representing a custom RNCryptor v3 payload.
    *   **Decode Base64** to obtain raw byte array.
    *   **Parse Payload Envelope Structure:**
        *   `Byte 0`: Version (should equal `3`)
        *   `Byte 1`: Options (should equal `1`)
        *   `Bytes 2 to 9`: Encryption Salt
        *   `Bytes 10 to 17`: HMAC Salt
        *   `Bytes 18 to 33`: AES-CBC Initialization Vector (IV)
        *   `Bytes 34 to (Length - 33)`: Encrypted Ciphertext
        *   `Last 32 Bytes`: HMAC-SHA256 signature
    *   **Derive Key Material (PBKDF2):**
        Use password `android-app9>E>VBa=X%;[5BX~=Q~K`:
        *   `encryptionKey` = `PBKDF2-HMAC-SHA1(password, Encryption Salt, 10000 iterations, 32 bytes)`
        *   `hmacKey` = `PBKDF2-HMAC-SHA1(password, HMAC Salt, 10000 iterations, 32 bytes)`
    *   **Verify HMAC Signature:**
        Generate `HMAC-SHA256(hmacKey, raw bytes up to (Length - 32))`. Compare with the final 32 bytes of the payload.
    *   **Decrypt Ciphertext:**
        Decrypt utilizing **AES-256-CBC** with the derived `encryptionKey` and the parsed IV.
6.  **Parse Decrypted Quality Links:**
    *   The decrypted output is a JSON dictionary containing the qualities:
        ```json
        {
          "m.mp4": "https://b3.ab-hunter.com:8443/death_note_2006/6/m.mp4?token=...",
          "s.mp4": "https://b3.ab-hunter.com:8443/death_note_2006/6/s.mp4?token=...",
          "h.mp4": "https://b3.ab-hunter.com:8443/death_note_2006/6/h.mp4?token=..."
        }
        ```
    *   **Quality Map:**
        *   `m.mp4` $\rightarrow$ Low Quality
        *   `s.mp4` $\rightarrow$ Medium Quality
        *   `h.mp4` $\rightarrow$ High Quality
        *   `hh.mp4` $\rightarrow$ Very High Quality (Optional)

---

## 8. Web Handoff Proxy Strategy

Due to CORS restrictions and domain security tokens on direct media hosts (`*.ab-hunter.com`, `*.mediafire.com`, `*.streamtape.to`), the web application cannot play these URLs directly inside standard `<video>` elements.

The frontend player should utilize a server-side byte-range media proxy endpoint:
```http
GET /api/stream?url=<encoded-target-url>
```
*   **Header Forwarding:** Forward `Range` headers to support seeking, along with an official `User-Agent`.
*   **Response Headers:** Retain `accept-ranges`, `content-length`, `content-range`, and `content-type` headers.
*   **Allowlist Check:** Restrict request targets to allowed domain patterns (`*.ab-hunter.com`, `*.mediafire.com`, `*.streamtape.to`, `*.tapecontent.net`) to prevent unauthorized server proxy abuse.
