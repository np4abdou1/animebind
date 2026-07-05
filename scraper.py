import requests
import json
import sqlite3
import time
import os
from concurrent.futures import ThreadPoolExecutor, as_completed
import colorama
from colorama import Fore, Style
from rich.console import Console
from rich.progress import Progress, SpinnerColumn, BarColumn, TextColumn, TimeElapsedColumn, TimeRemainingColumn

# Initialize terminal colors and Rich console
colorama.init(autoreset=True)
console = Console()

DB_FILE = "anime_catalog.db"
HEADERS = {
    "Client-Id": "android-app2",
    "Client-Secret": "7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd",
    "Accept": "application/json"
}
BASE_URL = "https://anslayer.com/anime/public"

def init_db():
    conn = sqlite3.connect(DB_FILE)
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
        res = requests.get(f"{BASE_URL}/animes/get-anime-dropdowns", headers=HEADERS)
        if res.status_code != 200: 
            console.print(f"[{Fore.RED}ERROR{Style.RESET_ALL}] Failed to fetch dropdowns.")
            return
        data = res.json().get("response", {})
        
        conn = sqlite3.connect(DB_FILE)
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
        except Exception as e:
            console.print(f"[{Fore.YELLOW}WARNING{Style.RESET_ALL}] Season parsing skipped: {e}")
                
        conn.commit()
        conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Dropdowns metadata safely persisted to database.")

def fetch_all_anime_ids():
    offset = 0
    limit = 100
    ids = []
    
    with console.status(f"[{Fore.CYAN}SCANNING{Style.RESET_ALL}] Discovering full anime catalog footprint...") as status:
        while True:
            payload = {"list_type": "filter", "_limit": limit, "_offset": offset, "_order_by": "latest_first"}
            res = requests.get(f"{BASE_URL}/animes/get-published-animes", headers=HEADERS, params={"json": json.dumps(payload)})
            if res.status_code != 200: break
            
            data = res.json().get("response", {})
            if isinstance(data, list) or not data.get("data"): break
            
            shows = data["data"]
            for s in shows:
                ids.append(int(s["anime_id"]))
                
            status.update(f"[{Fore.CYAN}SCANNING{Style.RESET_ALL}] Discovering full anime catalog footprint... Scanned offset {offset} (Found {len(ids)} shows)")
            offset += limit
            
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Found exactly [bold magenta]{len(ids)}[/bold magenta] unique shows available in the catalog.")
    return ids

def fetch_news():
    offset = 0
    limit = 100
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    with console.status(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Global News Announcements...") as status:
        while True:
            payload = {"limit": limit, "offset": offset}
            res = requests.get(f"{BASE_URL}/news/get-published-news", headers=HEADERS, params={"json": json.dumps(payload)})
            if res.status_code != 200: break
            
            data = res.json().get("response", {})
            if isinstance(data, list) or not data.get("data"): break
            
            for n in data["data"]:
                c.execute("INSERT OR REPLACE INTO news VALUES (?,?,?,?,?)", 
                    (n.get("news_id"), n.get("news_title"), n.get("news_content"), n.get("news_image_url"), n.get("published_at")))
                
            offset += limit
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Global News synced successfully.")

def fetch_recommendations():
    offset = 0
    limit = 100
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    with console.status(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Community Recommendations...") as status:
        while True:
            payload = {"limit": limit, "offset": offset}
            res = requests.get(f"{BASE_URL}/recommendations/get-published-recommendations", headers=HEADERS, params={"json": json.dumps(payload)})
            if res.status_code != 200: break
            
            data = res.json().get("response", {})
            if isinstance(data, list) or not data.get("data"): break
            
            for r in data["data"]:
                c.execute("INSERT OR REPLACE INTO recommendations VALUES (?,?,?,?,?)", 
                    (r.get("anime_recommendation_id"), r.get("anime_id"), r.get("recommended_anime_id"), r.get("recommendation_comments"), r.get("likes_count")))
                
            offset += limit
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] Global Recommendations synced successfully.")

def fetch_ranking_lists():
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    ranking_types = [
        "top_anime", "top_currently_airing", "top_series", "top_movie", "top_upcoming",
        "top_anime_mal", "top_currently_airing_mal", "top_tv_mal", "top_movie_mal"
    ]
    
    with Progress(
        SpinnerColumn(),
        TextColumn("[progress.description]{task.description}"),
        BarColumn(),
        TextColumn("[progress.percentage]{task.percentage:>3.0f}%"),
        TextColumn("({task.completed}/{task.total})"),
        console=console
    ) as progress:
        task_id = progress.add_task(f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Ranking lists", total=len(ranking_types))
        
        for r_type in ranking_types:
            offset = 0
            limit = 100
            rank_pos = 1
            progress.update(task_id, description=f"[{Fore.CYAN}FETCHING{Style.RESET_ALL}] Ranking lists (Current: {r_type})")
            while True:
                payload = {"list_type": r_type, "_limit": limit, "_offset": offset}
                res = requests.get(f"{BASE_URL}/animes/get-published-animes", headers=HEADERS, params={"json": json.dumps(payload)})
                if res.status_code != 200: break
                
                data = res.json().get("response", {})
                if isinstance(data, list) or not data.get("data"): break
                
                shows = data["data"]
                for s in shows:
                    c.execute("INSERT OR REPLACE INTO anime_lists (list_type, anime_id, rank_position) VALUES (?, ?, ?)", 
                              (r_type, int(s["anime_id"]), rank_pos))
                    rank_pos += 1
                    
                if len(shows) < limit: break
                offset += limit
                time.sleep(0.05)
            progress.advance(task_id)
            
    conn.commit()
    conn.close()
    console.print(f"[{Fore.GREEN}OK{Style.RESET_ALL}] All ranking lists safely mapped.")

def fetch_anime_details(anime_id):
    res = requests.get(f"{BASE_URL}/anime/get-anime-details", headers=HEADERS, params={"anime_id": anime_id, "fetch_episodes": "Yes", "more_info": "Yes"})
    if res.status_code != 200: return None
    return res.json().get("response")

def worker(anime_id):
    try:
        details = fetch_anime_details(anime_id)
        if not details: return None
        
        anime_genres_str = details.get("anime_genres", "")
        anime_genres_ids_str = details.get("anime_genre_ids", "")
        anime_studios_ids_str = details.get("more_info_result", {}).get("anime_studio_ids", "")
        
        anime_data = (
            details.get("anime_id"),
            details.get("anime_name"),
            details.get("anime_english_title"),
            details.get("anime_type"),
            details.get("anime_status"),
            details.get("anime_release_day"),
            details.get("anime_release_year"),
            details.get("anime_season"),
            details.get("anime_age_rating"),
            details.get("anime_rating"),
            details.get("anime_rating_user_count"),
            details.get("anime_description"),
            details.get("anime_cover_image_url"),
            details.get("anime_banner_image_url"),
            details.get("just_info"),
            details.get("more_info_result", {}).get("anime_trailer_url", ""),
            details.get("more_info_result", {}).get("anime_duration", ""),
            details.get("more_info_result", {}).get("anime_studios", ""),
            anime_genres_str
        )
        
        anime_genres_data = []
        if anime_genres_ids_str:
            for gid in anime_genres_ids_str.split(","):
                if gid.strip():
                    anime_genres_data.append((anime_id, int(gid.strip())))
                    
        anime_studios_data = []
        if anime_studios_ids_str:
            for sid in anime_studios_ids_str.split(","):
                if sid.strip():
                    anime_studios_data.append((anime_id, int(sid.strip())))
        
        episodes_data = []
        streams_data = []
        
        eps = details.get("episodes", {}).get("data", []) if isinstance(details.get("episodes"), dict) else []
        for ep in eps:
            episodes_data.append((
                ep.get("episode_id"),
                anime_id,
                ep.get("episode_name"),
                ep.get("episode_number"),
                ep.get("allow_comment"),
                ep.get("skip_from"),
                ep.get("skip_to")
            ))
            for stream in ep.get("episode_urls", []):
                streams_data.append((
                    ep.get("episode_id"),
                    stream.get("episode_server_name"),
                    stream.get("episode_url")
                ))
                
        related_animes_data = []
        rel_animes = details.get("related_animes", {}).get("data", []) if isinstance(details.get("related_animes"), dict) else []
        for rel in rel_animes:
            related_animes_data.append((
                anime_id,
                rel.get("anime_id"),
                rel.get("relation_type")
            ))
            
        related_recommendations_data = []
        rel_recs = details.get("related_recommendations", {}).get("data", []) if isinstance(details.get("related_recommendations"), dict) else []
        for rec in rel_recs:
            related_recommendations_data.append((
                anime_id,
                rec.get("anime_recommendation_id")
            ))
            
        characters_data = []
        actors_data = []
        anime_characters_actors_data = []
        
        char_res = requests.get(f"{BASE_URL}/animes/get-anime-characters", headers=HEADERS, params={"json": json.dumps({"anime_id": anime_id, "type": "all"})})
        if char_res.status_code == 200:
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
            "anime": anime_data, 
            "episodes": episodes_data, 
            "streams": streams_data,
            "related_animes": related_animes_data,
            "related_recommendations": related_recommendations_data,
            "anime_genres_map": anime_genres_data,
            "anime_studios_map": anime_studios_data,
            "characters": characters_data,
            "actors": actors_data,
            "anime_characters_actors": anime_characters_actors_data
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
        TextColumn("[progress.description]{task.description}"),
        BarColumn(),
        TextColumn("[progress.percentage]{task.percentage:>3.0f}%"),
        TextColumn("[bold green]({task.completed}/{task.total})[/bold green]"),
        TimeElapsedColumn(),
        TimeRemainingColumn(),
        console=console
    ) as progress:
        task_id = progress.add_task(f"[{Fore.BLUE}EXTRACTING{Style.RESET_ALL}] Anime Details, Episodes, & Streams...", total=len(ids))
        
        with ThreadPoolExecutor(max_workers=20) as executor:
            futures = {executor.submit(worker, aid): aid for aid in ids}
            for future in as_completed(futures):
                aid = futures[future]
                res = future.result()
                if res and "error" not in res:
                    c.execute('''INSERT OR REPLACE INTO animes VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)''', res["anime"])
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
                    progress.update(task_id, description=f"[{Fore.BLUE}EXTRACTING{Style.RESET_ALL}] [dim]{res['anime'][1]}[/dim]")
                else:
                    progress.console.print(f"[{Fore.RED}ERROR{Style.RESET_ALL}] Failed to fetch Anime ID {aid}: {res.get('error', 'Unknown Error')}")
                progress.advance(task_id)
                
    conn.close()
    console.print(f"\n[bold green]✓ Scraping Complete![/bold green] All {len(ids)} shows and associations successfully dumped to [bold cyan]{DB_FILE}[/bold cyan]!")

if __name__ == "__main__":
    main()
