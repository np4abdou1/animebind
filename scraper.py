import requests
import json
import sqlite3
import time
import os
from concurrent.futures import ThreadPoolExecutor, as_completed

DB_FILE = "anime_catalog.db"

def init_db():
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    c.executescript("""
    CREATE TABLE IF NOT EXISTS genres (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE IF NOT EXISTS years (id INTEGER PRIMARY KEY, name TEXT);
    CREATE TABLE IF NOT EXISTS studios (id INTEGER PRIMARY KEY, name TEXT);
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

HEADERS = {
    "Client-Id": "android-app2",
    "Client-Secret": "7befba6263cc14c90d2f1d6da2c5cf9b251bfbbd",
    "Accept": "application/json"
}
BASE_URL = "https://anslayer.com/anime/public"

def fetch_dropdowns():
    print("Fetching dropdowns...")
    res = requests.get(f"{BASE_URL}/animes/get-anime-dropdowns", headers=HEADERS)
    if res.status_code != 200: return
    data = res.json().get("response", {})
    
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    for t_key, table in [("anime_genres", "genres"), ("anime_release_years", "years"), ("anime_studio_ids", "studios")]:
        items = data.get(t_key, {}).get("data", [])
        for item in items:
            c.execute(f"INSERT OR REPLACE INTO {table} (id, name) VALUES (?, ?)", (item["value"], item["option"]))
            
    conn.commit()
    conn.close()
    print("Dropdowns saved.")

def fetch_all_anime_ids():
    print("Discovering all anime IDs...")
    offset = 0
    limit = 100
    ids = []
    
    while True:
        payload = {"list_type": "filter", "_limit": limit, "_offset": offset, "_order_by": "latest_first"}
        res = requests.get(f"{BASE_URL}/animes/get-published-animes", headers=HEADERS, params={"json": json.dumps(payload)})
        if res.status_code != 200: break
        
        data = res.json().get("response", {})
        if isinstance(data, list) or not data.get("data"): break
        
        shows = data["data"]
        for s in shows:
            ids.append(int(s["anime_id"]))
            
        print(f"Scraped offset {offset}...")
        offset += limit
    
    print(f"Found {len(ids)} shows total.")
    return ids

def fetch_anime_details(anime_id):
    res = requests.get(f"{BASE_URL}/anime/get-anime-details", headers=HEADERS, params={"anime_id": anime_id, "fetch_episodes": "Yes", "more_info": "Yes"})
    if res.status_code != 200: return None
    return res.json().get("response")

def worker(anime_id):
    try:
        details = fetch_anime_details(anime_id)
        if not details: return None
        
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
            details.get("anime_genres", "")
        )
        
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
                
        return {
            "anime": anime_data, 
            "episodes": episodes_data, 
            "streams": streams_data,
            "related_animes": related_animes_data,
            "related_recommendations": related_recommendations_data
        }
    except Exception as e:
        print(f"Failed parsing ID {anime_id}: {e}")
        return None

def fetch_news():
    print("Fetching news...")
    offset = 0
    limit = 100
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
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

def fetch_recommendations():
    print("Fetching recommendations...")
    offset = 0
    limit = 100
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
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

def fetch_ranking_lists():
    print("Fetching ranking lists...")
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    ranking_types = [
        "top_anime", "top_currently_airing", "top_series", "top_movie", "top_upcoming",
        "top_anime_mal", "top_currently_airing_mal", "top_tv_mal", "top_movie_mal"
    ]
    
    for r_type in ranking_types:
        offset = 0
        limit = 100
        rank_pos = 1
        print(f"Scraping ranking: {r_type}...")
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
            
    conn.commit()
    conn.close()
    print("Ranking lists saved.")

def main():
    if os.path.exists(DB_FILE):
        os.remove(DB_FILE)
    init_db()
    fetch_dropdowns()
    fetch_news()
    fetch_recommendations()
    fetch_ranking_lists()
    
    ids = fetch_all_anime_ids()
    
    print("Fetching details for all animes concurrently...")
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    
    completed = 0
    with ThreadPoolExecutor(max_workers=20) as executor:
        futures = {executor.submit(worker, aid): aid for aid in ids}
        for future in as_completed(futures):
            res = future.result()
            completed += 1
            if res:
                c.execute('''INSERT OR REPLACE INTO animes VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)''', res["anime"])
                c.executemany('''INSERT OR REPLACE INTO episodes VALUES (?,?,?,?,?,?,?)''', res["episodes"])
                c.executemany('''INSERT INTO streams (episode_id, server_name, url) VALUES (?,?,?)''', res["streams"])
                c.executemany('''INSERT OR REPLACE INTO related_animes VALUES (?,?,?)''', res["related_animes"])
                c.executemany('''INSERT OR REPLACE INTO related_recommendations VALUES (?,?)''', res["related_recommendations"])
                conn.commit()
            if completed % 100 == 0:
                print(f"Processed {completed}/{len(ids)} shows.")
                
    conn.close()
    print("Anime and Episode Scraping Complete!")

if __name__ == "__main__":
    main()
