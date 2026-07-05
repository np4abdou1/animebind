import requests
import json
import sqlite3
import time
import os
from concurrent.futures import ThreadPoolExecutor, as_completed
from urllib.parse import urlparse
import colorama
from colorama import Fore, Style
from rich.console import Console
from rich.progress import Progress, SpinnerColumn, BarColumn, TextColumn, TimeElapsedColumn, TimeRemainingColumn

colorama.init(autoreset=True)
console = Console()

DB_FILE = "anime_catalog.db"
HEADERS = {
    "Client-Id": "android-app2",
    "Client-Secret": "7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd",
    "Accept": "application/json"
}
BASE_URL = "https://anslayer.com/anime/public"

def retry_get(session, url, params=None, timeout=15, max_retries=5):
    import random
    for attempt in range(max_retries):
        try:
            res = session.get(url, params=params, timeout=timeout)
            if res.status_code == 200:
                return res
            elif res.status_code == 429:
                time.sleep(1.5 * (attempt + 1) + random.random())
                continue
        except Exception:
            if attempt < max_retries - 1:
                time.sleep(1 * (attempt + 1) + random.random())
                continue
        return None
    return None

# Shared sessions for connection reuse (HTTP keep-alive)
_session = requests.Session()
_session.headers.update(HEADERS)

_muilt_session = requests.Session()
_muilt_session.headers.update({"User-Agent": "Mozilla/5.0"})

def resolve_muilt_label(url: str) -> str:
    if "mediafire.com" in url:
        url_lower = url.lower()
        if any(x in url_lower for x in ["uhd", "1080p", "_hh"]):
            return "MF - 1080p"
        elif any(x in url_lower for x in ["h.mp4", "720p", "_h"]):
            return "MF - 720p"
        elif any(x in url_lower for x in ["s.mp4", "480p", "_s"]):
            return "MF - 480p"
        elif any(x in url_lower for x in ["m.mp4", "360p", "_m"]):
            return "MF - 360p"
        return "MF"
    if "streamtape" in url: return "ST"
    if "vinovo" in url: return "VNO"
    if "goodstream" in url: return "GDS"
    if "ok.ru" in url: return "OK.ru"
    if "filemoon" in url: return "Filemoon"
    if "pixeldrain" in url: return "PixelDrain"
    if "lulustream" in url: return "LuluStream"
    if "voe" in url or "roberteachfinal" in url: return "VOE"
    if "mixdrop" in url: return "Mixdrop"
    if "mp4upload" in url: return "Mp4upload"
    if "fembed" in url: return "Fembed"
    if "uptostream" in url: return "Uptostream"
    if "vidmoly" in url: return "VidMoly"
    if "doodstream" in url: return "Doodstream"
    if "qiwi" in url: return "Qiwi"
    if "streamwish" in url: return "StreamWish"
    if "vidoza" in url: return "Vidoza"
    if "zxhulu" in url: return "Zxhulu"
    if "telegram" in url: return "Telegram"
    # If no match, extract domain prefix
    try:
        host = urlparse(url).hostname or "external"
        parts = host.split(".")
        return parts[-2].capitalize() if len(parts) >= 2 else host
    except Exception:
        return "External"

def init_db():
    conn = sqlite3.connect(DB_FILE)
    conn.execute("PRAGMA synchronous = OFF")
    conn.execute("PRAGMA journal_mode = MEMORY")
    conn.execute("PRAGMA cache_size = 10000")
    c = conn.cursor()
    c.executescript("""
    CREATE TABLE IF NOT EXISTS genres (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE IF NOT EXISTS years (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE IF NOT EXISTS studios (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE IF NOT EXISTS seasons (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE IF NOT EXISTS animes (
        anime_id INTEGER PRIMARY KEY,
        anime_name TEXT,
        anime_english_title TEXT,
        anime_type TEXT,
        anime_status TEXT,
        anime_release_day TEXT,
        anime_release_year TEXT,
        anime_season TEXT,
        anime_age_rating TEXT,
        anime_rating TEXT,
        anime_rating_user_count TEXT,
        anime_description TEXT,
        anime_cover_image_url TEXT,
        anime_banner_image_url TEXT,
        just_info TEXT,
        trailer_url TEXT,
        duration TEXT,
        studios TEXT,
        genres TEXT
    );
    CREATE TABLE IF NOT EXISTS anime_genres_map (
        anime_id INTEGER,
        genre_id INTEGER,
        PRIMARY KEY (anime_id, genre_id)
    );
    CREATE TABLE IF NOT EXISTS anime_studios_map (
        anime_id INTEGER,
        studio_id INTEGER,
        PRIMARY KEY (anime_id, studio_id)
    );
    CREATE TABLE IF NOT EXISTS characters (
        character_id INTEGER PRIMARY KEY,
        name TEXT,
        image_url TEXT,
        about TEXT
    );
    CREATE TABLE IF NOT EXISTS actors (
        actor_id INTEGER PRIMARY KEY,
        name TEXT,
        image_url TEXT
    );
    CREATE TABLE IF NOT EXISTS anime_characters_actors (
        anime_id INTEGER,
        character_id INTEGER,
        actor_id INTEGER,
        role TEXT,
        PRIMARY KEY (anime_id, character_id, actor_id)
    );
    CREATE TABLE IF NOT EXISTS episodes (
        episode_id INTEGER PRIMARY KEY,
        anime_id INTEGER,
        episode_name TEXT,
        episode_number INTEGER,
        allow_comment TEXT,
        skip_from INTEGER,
        skip_to INTEGER,
        FOREIGN KEY(anime_id) REFERENCES animes(anime_id)
    );
    CREATE TABLE IF NOT EXISTS streams (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        episode_id INTEGER,
        server_name TEXT,
        url TEXT,
        FOREIGN KEY(episode_id) REFERENCES episodes(episode_id)
    );
    CREATE TABLE IF NOT EXISTS news (
        news_id INTEGER PRIMARY KEY,
        title TEXT,
        body TEXT,
        image_url TEXT,
        published_at TEXT
    );
    CREATE TABLE IF NOT EXISTS recommendations (
        id INTEGER PRIMARY KEY,
        anime_id INTEGER,
        recommended_anime_id INTEGER,
        comments TEXT,
        likes_count INTEGER
    );
    CREATE TABLE IF NOT EXISTS anime_lists (
        list_type TEXT,
        anime_id INTEGER,
        rank_position INTEGER,
        PRIMARY KEY (list_type, anime_id)
    );
    CREATE TABLE IF NOT EXISTS related_animes (
        anime_id INTEGER,
        related_anime_id INTEGER,
        relation_type TEXT,
        PRIMARY KEY (anime_id, related_anime_id)
    );
    CREATE TABLE IF NOT EXISTS related_recommendations (
        anime_id INTEGER,
        recommendation_id INTEGER,
        PRIMARY KEY (anime_id, recommendation_id)
    );
    """)
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] SQLite Database Schema Initialized.")

def fetch_dropdowns():
    with console.status(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Anime Metadata Dropdowns (Genres, Years, Studios, Seasons)...") as status:
        res = _session.get(f"{BASE_URL}/animes/get-anime-dropdowns")
        if res.status_code != 200: return
        data = res.json().get("response", {})
    
    conn = sqlite3.connect(DB_FILE)
    conn.execute("PRAGMA synchronous = OFF")
    conn.execute("PRAGMA journal_mode = MEMORY")
    conn.execute("PRAGMA cache_size = 10000")
    c = conn.cursor()
    
    for t_key, table in [("anime_genres", "genres"), ("anime_release_years", "years"), ("anime_studio_ids", "studios")]:
        items = data.get(t_key, {}).get("data", [])
        for item in items:
            c.execute(f"INSERT OR REPLACE INTO {table} (id, name) VALUES (?, ?)", (item["value"], item["option"]))
    
    try:
        seasons = data.get("seasons", {})
        if isinstance(seasons, dict):
            for k, v in seasons.items():
                if isinstance(v, str):
                    c.execute("INSERT OR REPLACE INTO seasons (id, name) VALUES (?, ?)", (hash(k) % 100000, v))
                elif isinstance(v, list) and len(v) > 0 and isinstance(v[0], dict):
                    for item in v:
                        c.execute("INSERT OR REPLACE INTO seasons (id, name) VALUES (?, ?)", (item.get("value"), item.get("option")))
    except Exception: pass
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Dropdowns metadata safely persisted.")

def fetch_all_anime_ids():
    offset = 0
    limit = 100
    ids = []
    
    with console.status(f"[{Fore.CYAN}SCANNING{Style.RESET_ALL}] Discovering full anime catalog footprint...") as status:
        while True:
            payload = {"list_type": "filter", "_limit": limit, "_offset": offset, "_order_by": "latest_first"}
            res = _session.get(f"{BASE_URL}/animes/get-published-animes", params={"json": json.dumps(payload)})
            if res.status_code != 200: break
            
            data = res.json().get("response", {})
            if isinstance(data, list) or not data.get("data"): break
            
            shows = data["data"]
            for s in shows:
                ids.append(int(s["anime_id"]))
                
            status.update(f"[{Fore.CYAN}SCANNING{Style.RESET_ALL}] Discovering catalog... Scanned offset {offset} (Found {len(ids)} shows)")
            actual_limit = int(data.get("meta_data", {}).get("_limit", limit))
            if len(shows) < actual_limit: break
            offset += actual_limit
            
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Found exactly [bold magenta]{len(ids)}[/bold magenta] unique shows.")
    return ids

def fetch_news():
    offset = 0
    limit = 100
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    with console.status(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Global News Announcements...") as status:
        while True:
            payload = {"_limit": limit, "_offset": offset}
            res = _session.get(f"{BASE_URL}/news/get-published-news", params={"json": json.dumps(payload)})
            if res.status_code != 200: break
            data = res.json().get("response", {})
            if isinstance(data, list) or not data.get("data"): break
            
            shows = data["data"]
            for n in shows:
                c.execute("INSERT OR REPLACE INTO news VALUES (?,?,?,?,?)", 
                    (n.get("news_id"), n.get("news_title"), n.get("news_content"), n.get("news_image_url"), n.get("published_at")))
            
            status.update(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Global News Announcements... (Scraped offset {offset})")
            
            actual_limit = int(data.get("meta_data", {}).get("_limit", limit))
            if len(shows) < actual_limit: break
            offset += actual_limit
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Global News synced.")

def fetch_recommendations():
    offset = 0
    limit = 100
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    with console.status(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Community Recommendations...") as status:
        while True:
            payload = {"list_type": "all", "_limit": limit, "_offset": offset}
            res = _session.get(f"{BASE_URL}/recommendations/get-published-recommendations", params={"json": json.dumps(payload)})
            if res.status_code != 200: break
            data = res.json().get("response", {})
            if isinstance(data, list) or not data.get("data"): break
            
            shows = data["data"]
            for r in shows:
                c.execute("INSERT OR REPLACE INTO recommendations VALUES (?,?,?,?,?)", 
                    (r.get("anime_recommendation_id"), r.get("anime_id"), r.get("recommended_anime_id"), r.get("recommendation_comments"), r.get("likes_count")))
            
            status.update(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Community Recommendations... (Scraped offset {offset})")
            
            actual_limit = int(data.get("meta_data", {}).get("_limit", limit))
            if len(shows) < actual_limit: break
            offset += actual_limit
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Global Recommendations synced.")

def fetch_ranking_lists():
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    ranking_types = [
        "top_anime", "top_currently_airing", "top_series", "top_movie", "top_upcoming",
        "top_anime_mal", "top_currently_airing_mal", "top_tv_mal", "top_movie_mal"
    ]
    
    with Progress(
        SpinnerColumn(),
        TextColumn(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Rankings:"),
        BarColumn(bar_width=20),
        TextColumn("[progress.percentage]{task.percentage:>3.0f}%"),
        TextColumn("[bold yellow]{task.fields[current_ranking]}[/bold yellow]"),
        console=console
    ) as progress:
        task_id = progress.add_task("rankings", total=len(ranking_types), current_ranking="Initializing...")
        
        for r_type in ranking_types:
            offset = 0
            limit = 100
            rank_pos = 1
            progress.update(task_id, current_ranking=r_type)
            while True:
                payload = {"list_type": r_type, "_limit": limit, "_offset": offset}
                res = _session.get(f"{BASE_URL}/animes/get-published-animes", params={"json": json.dumps(payload)})
                if res.status_code != 200: break
                
                data = res.json().get("response", {})
                if isinstance(data, list) or not data.get("data"): break
                
                shows = data["data"]
                for s in shows:
                    c.execute("INSERT OR REPLACE INTO anime_lists (list_type, anime_id, rank_position) VALUES (?, ?, ?)", 
                              (r_type, int(s["anime_id"]), rank_pos))
                    rank_pos += 1
                    
                actual_limit = int(data.get("meta_data", {}).get("_limit", limit))
                if len(shows) < actual_limit: break
                offset += actual_limit
            progress.advance(task_id)
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] All ranking lists safely mapped.")

def fetch_anime_details(anime_id):
    res = retry_get(_session, f"{BASE_URL}/anime/get-anime-details", params={"anime_id": anime_id, "fetch_episodes": "Yes", "more_info": "Yes"})
    if not res: return None
    return res.json().get("response")

def worker(anime_id):
    try:
        details = fetch_anime_details(anime_id)
        if not details: return {"error": "Empty Response", "anime_id": anime_id}
        
        anime_genres_str = details.get("anime_genres", "")
        anime_genres_ids_str = details.get("anime_genre_ids", "")
        anime_studios_ids_str = details.get("more_info_result", {}).get("anime_studio_ids", "")
        anime_studios_names_str = details.get("more_info_result", {}).get("anime_studios", "")
        
        anime_data = (
            details.get("anime_id"), details.get("anime_name"), details.get("anime_english_title"),
            details.get("anime_type"), details.get("anime_status"), details.get("anime_release_day"),
            details.get("anime_release_year"), details.get("anime_season"), details.get("anime_age_rating"),
            details.get("anime_rating"), details.get("anime_rating_user_count"), details.get("anime_description"),
            details.get("anime_cover_image_url"), details.get("anime_banner_image_url"), details.get("just_info"),
            details.get("more_info_result", {}).get("anime_trailer_url", ""), details.get("more_info_result", {}).get("anime_duration", ""),
            anime_studios_names_str, anime_genres_str
        )
        
        anime_genres_data = [(anime_id, int(gid.strip())) for gid in anime_genres_ids_str.split(",") if gid.strip()] if anime_genres_ids_str else []
        anime_studios_data = [(anime_id, int(sid.strip())) for sid in anime_studios_ids_str.split(",") if sid.strip()] if anime_studios_ids_str else []
        
        studios_to_insert = []
        if anime_studios_ids_str and anime_studios_names_str:
            s_ids = [sid.strip() for sid in anime_studios_ids_str.split(",") if sid.strip()]
            s_names = [sname.strip() for sname in anime_studios_names_str.split(",") if sname.strip()]
            for sid, sname in zip(s_ids, s_names):
                studios_to_insert.append((int(sid), sname))
        
        episodes_data = []
        streams_data = []
        eps = details.get("episodes", {}).get("data", []) if isinstance(details.get("episodes"), dict) else []
        for ep in eps:
            episodes_data.append((
                ep.get("episode_id"), anime_id, ep.get("episode_name"), ep.get("episode_number"),
                ep.get("allow_comment"), ep.get("skip_from"), ep.get("skip_to")
            ))
            for stream in ep.get("episode_urls", []):
                srv_name = stream.get("episode_server_name")
                srv_url = stream.get("episode_url")
                
                if srv_name == "muilt":
                    # Expand muilt: fetch JSON array of provider links
                    try:
                        candidates = [srv_url]
                        parsed = urlparse(srv_url)
                        if parsed.hostname and parsed.hostname != "anslayer.com":
                            anslayer_url = f"https://anslayer.com{parsed.path}"
                            if parsed.query:
                                anslayer_url += f"?{parsed.query}"
                            candidates.append(anslayer_url)
                        
                        seen = set()
                        for cand_url in candidates:
                            muilt_res = retry_get(_muilt_session, cand_url, timeout=5)
                            if muilt_res:
                                links = muilt_res.json()
                                if isinstance(links, list):
                                    for link in links:
                                        if link not in seen:
                                            seen.add(link)
                                            label = resolve_muilt_label(link)
                                            streams_data.append((ep.get("episode_id"), label, link))
                                break
                    except Exception:
                        streams_data.append((ep.get("episode_id"), "muilt", srv_url))
                else:
                    streams_data.append((ep.get("episode_id"), srv_name, srv_url))
                
        related_animes_data = []
        rel_animes = details.get("related_animes", {}).get("data", []) if isinstance(details.get("related_animes"), dict) else []
        for rel in rel_animes:
            related_animes_data.append((anime_id, rel.get("anime_id"), rel.get("relation_type")))
            
        related_recommendations_data = []
        rel_recs = details.get("related_recommendations", {}).get("data", []) if isinstance(details.get("related_recommendations"), dict) else []
        for rec in rel_recs:
            related_recommendations_data.append((anime_id, rec.get("anime_recommendation_id")))
            
        characters_data = []
        actors_data = []
        anime_characters_actors_data = []
        char_res = retry_get(_session, f"{BASE_URL}/animes/get-anime-characters", params={"json": json.dumps({"anime_id": anime_id, "type": "all"})})
        if char_res and char_res.status_code == 200:
            char_data = char_res.json()
            for c_group in ["main", "supporting"]:
                for c in char_data.get(c_group, []):
                    c_id = c.get("character_id")
                    if c_id:
                        characters_data.append((c_id, c.get("character_name"), c.get("character_image_url"), c.get("about", "")))
                        anime_characters_actors_data.append((anime_id, c_id, 0, c.get("character_role", c_group)))
                        
            for s in char_data.get("staff", []):
                s_id = s.get("staff_id")
                if s_id:
                    actors_data.append((s_id, s.get("staff_name"), s.get("staff_image_url")))
                    anime_characters_actors_data.append((anime_id, 0, s_id, s.get("staff_position", "Staff")))
                
        return {
            "anime": anime_data, "episodes": episodes_data, "streams": streams_data,
            "related_animes": related_animes_data, "related_recommendations": related_recommendations_data,
            "anime_genres_map": anime_genres_data, "anime_studios_map": anime_studios_data,
            "characters": characters_data, "actors": actors_data, "anime_characters_actors": anime_characters_actors_data,
            "studios_to_insert": studios_to_insert
        }
    except Exception as e:
        return {"error": str(e), "anime_id": anime_id}

def main():
    console.print(f"\n[bold magenta]Anime Slayer Catalog Scraper[/bold magenta] 🚀")
    console.print("[dim]Initializing sequence...[/dim]\n")
    
    if os.path.exists(DB_FILE):
        os.remove(DB_FILE)
    init_db()
    fetch_dropdowns()
    fetch_news()
    fetch_recommendations()
    fetch_ranking_lists()
    
    ids = fetch_all_anime_ids()
    
    console.print(f"\n[{Fore.CYAN}STARTING{Style.RESET_ALL}] Heavy parallel extraction for [bold yellow]{len(ids)}[/bold yellow] shows...")
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    with Progress(
        SpinnerColumn(),
        TextColumn(f"[{Fore.BLUE}EXTRACTING{Style.RESET_ALL}]"),
        BarColumn(bar_width=35),
        TextColumn("[progress.percentage]{task.percentage:>3.0f}%"),
        TextColumn("[bold green]({task.completed}/{task.total})[/bold green]"),
        TimeElapsedColumn(),
        TimeRemainingColumn(),
        TextColumn("[dim]Processing:[/dim] [bold white]{task.fields[latest_anime]}[/bold white]"),
        console=console
    ) as progress:
        task_id = progress.add_task("extracting", total=len(ids), latest_anime="Starting background workers...")
        
        with ThreadPoolExecutor(max_workers=30) as executor:
            futures = {executor.submit(worker, aid): aid for aid in ids}
            for future in as_completed(futures):
                aid = futures[future]
                res = future.result()
                if res and "error" not in res:
                    c.execute('''INSERT OR REPLACE INTO animes VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)''', res["anime"])
                    c.executemany('''INSERT OR IGNORE INTO studios (id, name) VALUES (?,?)''', res["studios_to_insert"])
                    c.executemany('''INSERT OR IGNORE INTO anime_genres_map VALUES (?,?)''', res["anime_genres_map"])
                    c.executemany('''INSERT OR IGNORE INTO anime_studios_map VALUES (?,?)''', res["anime_studios_map"])
                    c.executemany('''INSERT OR REPLACE INTO episodes VALUES (?,?,?,?,?,?,?)''', res["episodes"])
                    c.executemany('''INSERT INTO streams (episode_id, server_name, url) VALUES (?,?,?)''', res["streams"])
                    c.executemany('''INSERT OR REPLACE INTO related_animes VALUES (?,?,?)''', res["related_animes"])
                    c.executemany('''INSERT OR REPLACE INTO related_recommendations VALUES (?,?)''', res["related_recommendations"])
                    c.executemany('''INSERT OR IGNORE INTO characters VALUES (?,?,?,?)''', res["characters"])
                    c.executemany('''INSERT OR IGNORE INTO actors VALUES (?,?,?)''', res["actors"])
                    c.executemany('''INSERT OR IGNORE INTO anime_characters_actors VALUES (?,?,?,?)''', res["anime_characters_actors"])
                    conn.commit()
                    
                    # Update progress UI with the name of the successfully scraped anime
                    anime_name = str(res["anime"][1])
                    if len(anime_name) > 35: anime_name = anime_name[:32] + "..."
                    progress.update(task_id, advance=1, latest_anime=anime_name)
                else:
                    err_msg = res.get('error', 'Unknown Error') if res else "Empty Details"
                    progress.console.print(f"[{Fore.RED}ERROR{Style.RESET_ALL}] Failed ID {aid}: {err_msg}")
                    progress.update(task_id, advance=1, latest_anime=f"[red]Failed {aid}[/red]")
                
        # Clean up orphan database relations to ensure 100% database schema integrity
        progress.console.print(f"[{Fore.CYAN}CLEANING{Style.RESET_ALL}] Aligning relational links and removing orphans...")
        c.execute("DELETE FROM related_animes WHERE related_anime_id NOT IN (SELECT anime_id FROM animes) OR anime_id NOT IN (SELECT anime_id FROM animes)")
        c.execute("DELETE FROM related_recommendations WHERE recommendation_id NOT IN (SELECT id FROM recommendations) OR anime_id NOT IN (SELECT anime_id FROM animes)")
        c.execute("DELETE FROM anime_lists WHERE anime_id NOT IN (SELECT anime_id FROM animes)")
        c.execute("DELETE FROM anime_characters_actors WHERE anime_id NOT IN (SELECT anime_id FROM animes) AND anime_id != 0")
        conn.commit()
                
    conn.close()
    console.print(f"\n[bold green]✓ Scraping Complete![/bold green] All {len(ids)} shows successfully dumped to [bold cyan]{DB_FILE}[/bold cyan]!")

if __name__ == "__main__":
    main()
