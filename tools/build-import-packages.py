#!/usr/bin/env python3
"""
Build WXR import packages for the new site from the harvested exports.

Inputs (relative to migration/):
  02-content/*.xml      — WXR content export (post dates for tweet curation; events pages)
  04-tweets/wp_twitter.csv        — old cached-tweet table
  04-tweets/twitter-archive/data/tweets.js  — optional: personal X archive (preferred source)

Outputs (migration/06-import/):
  tweets-part-N.xml     — tweet CPT items; featured tweets 'publish', the rest 'draft'
  events.xml            — event CPT items parsed from the six year-bracket pages
  events-review.csv     — flat list of parsed events for human review
"""

import csv, glob, html, json, os, re, sys
from datetime import datetime, timedelta

HERE = os.path.dirname(os.path.abspath(__file__))
MIG = os.path.dirname(HERE)
OUT = HERE

# ---------------------------------------------------------------- helpers

def cdata(s: str) -> str:
    return '<![CDATA[' + s.replace(']]>', ']]]]><![CDATA[>') + ']]>'

def wxr_header(title: str) -> str:
    return f'''<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0"
  xmlns:content="http://purl.org/rss/1.0/modules/content/"
  xmlns:dc="http://purl.org/dc/elements/1.1/"
  xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
  <title>{title}</title>
  <wp:wxr_version>1.2</wp:wxr_version>
  <wp:author><wp:author_login>labarba</wp:author_login></wp:author>
'''

WXR_FOOTER = '</channel>\n</rss>\n'

def wxr_item(title, post_type, status, date, content, meta=None, name=''):
    metas = ''.join(
        f'\n    <wp:postmeta><wp:meta_key>{k}</wp:meta_key><wp:meta_value>{cdata(str(v))}</wp:meta_value></wp:postmeta>'
        for k, v in (meta or {}).items())
    name_tag = f'\n    <wp:post_name>{cdata(name)}</wp:post_name>' if name else ''
    return f'''  <item>
    <title>{cdata(title)}</title>
    <dc:creator>{cdata('labarba')}</dc:creator>
    <content:encoded>{cdata(content)}</content:encoded>
    <wp:post_date>{cdata(date)}</wp:post_date>
    <wp:post_date_gmt>{cdata(date)}</wp:post_date_gmt>
    <wp:status>{cdata(status)}</wp:status>
    <wp:post_type>{cdata(post_type)}</wp:post_type>
    <wp:comment_status>{cdata('closed')}</wp:comment_status>
    <wp:ping_status>{cdata('closed')}</wp:ping_status>{name_tag}{metas}
  </item>
'''

# ---------------------------------------------------------------- load content WXR

wxr_files = glob.glob(os.path.join(MIG, '02-content', '*.xml'))
if not wxr_files:
    sys.exit('No content WXR found in 02-content/')
content_xml = open(wxr_files[0], encoding='utf-8').read()
items = re.findall(r'<item>(.*?)</item>', content_xml, re.S)

def field(it, tag):
    m = re.search(rf'<{tag}><!\[CDATA\[(.*?)\]\]></{tag}>', it, re.S)
    return m.group(1) if m else ''

post_dates = []
for it in items:
    if field(it, 'wp:post_type') == 'post' and field(it, 'wp:status') == 'publish':
        d = field(it, 'wp:post_date')
        if d:
            post_dates.append(datetime.strptime(d, '%Y-%m-%d %H:%M:%S'))

# ---------------------------------------------------------------- tweets

tweets = {}  # id -> dict(date, text, username, source)

csv_path = os.path.join(MIG, '04-tweets', 'wp_twitter.csv')
if os.path.exists(csv_path):
    with open(csv_path, encoding='utf-8') as f:
        for row in csv.DictReader(f):
            tid = row['tweet_id'].strip()
            if not tid or tid == '0':
                continue
            tweets[tid] = dict(
                date=row['status_time'],
                text=row['tweet_text'],
                username=row['username'] or 'LorenaABarba',
                source='cache')

# Personal X archive (preferred: complete, and t.co links can be expanded).
arch_path = os.path.join(MIG, '04-tweets', 'twitter-archive', 'data', 'tweets.js')
if os.path.exists(arch_path):
    raw = open(arch_path, encoding='utf-8').read()
    raw = raw[raw.index('['):]  # strip "window.YTD.tweets.part0 = "
    for entry in json.loads(raw):
        t = entry.get('tweet', entry)
        tid = t['id_str']
        text = t.get('full_text') or t.get('text', '')
        if text.startswith('RT @'):
            continue  # skip retweets in the archive; curate manually if wanted
        # Expand t.co URLs from entities, then autolink.
        for u in (t.get('entities', {}) or {}).get('urls', []):
            if u.get('url') and u.get('expanded_url'):
                text = text.replace(u['url'], u['expanded_url'])
        text = html.escape(html.unescape(text), quote=False)
        text = re.sub(r'(https?://\S+)', r'<a href="\1">\1</a>', text)
        date = datetime.strptime(t['created_at'], '%a %b %d %H:%M:%S %z %Y')
        tweets[tid] = dict(
            date=date.strftime('%Y-%m-%d %H:%M:%S'),
            text=text,
            username='LorenaABarba',
            source='archive')

# Curation: feature the tweet closest to each post's date (±2 days), like the old site.
by_date = sorted(tweets.items(), key=lambda kv: kv[1]['date'])
featured = set()
for pd in post_dates:
    best, best_dt = None, timedelta(days=2)
    for tid, tw in by_date:
        if tid in featured:
            continue
        delta = abs(datetime.strptime(tw['date'], '%Y-%m-%d %H:%M:%S') - pd)
        if delta <= best_dt:
            best, best_dt = tid, delta
    if best:
        featured.add(best)

CHUNK = 2500
sorted_tweets = sorted(tweets.items(), key=lambda kv: kv[1]['date'], reverse=True)
for n in range(0, len(sorted_tweets), CHUNK):
    part = sorted_tweets[n:n + CHUNK]
    fn = os.path.join(OUT, f'tweets-part-{n // CHUNK + 1}.xml')
    with open(fn, 'w', encoding='utf-8') as f:
        f.write(wxr_header('Barba group — archived tweets'))
        for tid, tw in part:
            title = re.sub(r'<[^>]+>', '', tw['text'])[:60]
            status = 'publish' if tid in featured else 'draft'
            f.write(wxr_item(title, 'tweet', status, tw['date'], tw['text'],
                             meta={'tweet_id': tid, 'tweet_username': tw['username']}))
        f.write(WXR_FOOTER)
    print(f'{os.path.basename(fn)}: {len(part)} tweets')

print(f'tweets total: {len(tweets)} ({sum(1 for _, t in tweets.items() if t["source"]=="archive")} from archive), featured: {len(featured)}')

# ---------------------------------------------------------------- events

MONTHS = {m: i + 1 for i, m in enumerate(
    ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'])}

def parse_day(strong_text, year):
    """'Jan. 22–23' / 'Feb. 11:' / 'June 3–6' -> (iso_date, display)."""
    display = strong_text.strip().rstrip(':').strip()
    m = re.search(r'([A-Za-z]+)\.?\s+(\d{1,2})', display)
    if not m:
        return f'{year}-01-01', display
    mon = MONTHS.get(m.group(1)[:3].lower(), 1)
    day = int(m.group(2))
    try:
        datetime(year, mon, day)
    except ValueError:
        day = 1
    return f'{year}-{mon:02d}-{day:02d}', display

events, review = [], []
for it in items:
    link = re.search(r'<link>(.*?)</link>', it)
    if not (link and field(it, 'wp:post_type') == 'page'):
        continue
    if not re.search(r'/events/\d{4}', link.group(1)):
        continue
    body = field(it, 'content:encoded')
    # Split into year sections at h2/h3 "Events in YYYY" (or headings containing a year).
    sections = re.split(r'<h[23][^>]*>', body)
    for sec in sections:
        ym = re.match(r'[^<]*?(\d{4})[^<]*?</h[23]>', sec)
        if not ym:
            continue
        if 'twitter' in sec[:120].lower():
            continue  # "Featured on Twitter" sections: covered by the tweet archive
        year = int(ym.group(1))
        for li in re.findall(r'<li>(.*?)</li>', sec, re.S):
            sm = re.match(r'\s*<strong>(.*?)</strong>\s*:?\s*(.*)', li, re.S)
            if not sm:
                continue
            iso, display = parse_day(re.sub(r'<[^>]+>', '', sm.group(1)), year)
            desc = sm.group(2).strip()
            badge = ''
            if re.search(r'\bCANCEL+ED\b', desc):
                badge = 'canceled'
            elif re.search(r'\bPOSTPONED\b', desc):
                badge = 'postponed'
            elif re.search(r'dissertation|defen[sc]e|graduat|commencement', desc, re.I):
                badge = 'milestone'
            desc = re.sub(r'\s*<em>\s*(CANCEL+ED|POSTPONED)\s*\*?\s*</em>', '', desc)
            desc = re.sub(r'\s*\*(CANCEL+ED|POSTPONED)\*', '', desc)
            title = re.sub(r'<[^>]+>', '', desc)[:80]
            events.append((iso, display, badge, title, desc))
            review.append((iso, display, badge, re.sub(r'<[^>]+>', '', desc)[:120]))

events.sort(reverse=True)
with open(os.path.join(OUT, 'events.xml'), 'w', encoding='utf-8') as f:
    f.write(wxr_header('Barba group — events'))
    for iso, display, badge, title, desc in events:
        f.write(wxr_item(title, 'event', 'publish', iso + ' 12:00:00', desc,
                         meta={'event_date': iso, 'date_display': display, 'badge': badge}))
    f.write(WXR_FOOTER)

with open(os.path.join(OUT, 'events-review.csv'), 'w', newline='', encoding='utf-8') as f:
    w = csv.writer(f)
    w.writerow(['event_date', 'date_display', 'badge', 'description'])
    w.writerows(sorted(review, reverse=True))

print(f'events: {len(events)} parsed -> events.xml + events-review.csv')
